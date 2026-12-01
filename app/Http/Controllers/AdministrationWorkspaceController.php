<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Authorization\ScopedAuthorization;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Services\Directory\AdministrationWorkspaceQueryService;
use App\Services\Directory\SyntheticInstitutionFieldDefinitionCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AdministrationWorkspaceController extends Controller
{
    public function index(
        Request $request,
        ScopedAuthorization $authorization,
        AdministrationWorkspaceQueryService $workspace,
        SyntheticInstitutionFieldDefinitionCatalog $fieldDefinitions,
    ): Response {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active && $user->email_verified_at !== null, 403);

        $requestedLocale = $request->query('lang', $request->session()->get('directory_locale', 'en'));
        $locale = is_string($requestedLocale) && in_array($requestedLocale, ['en', 'ur'], true)
            ? $requestedLocale
            : 'en';
        $request->session()->put('directory_locale', $locale);
        App::setLocale($locale);

        $assignments = RoleAssignment::query()
            ->where('user_id', $user->getKey())
            ->whereIn('role', ['institution_representative', 'data_reviewer'])
            ->where('scope_type', 'institution')
            ->whereNotNull('scope_id')
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->get(['role', 'scope_id']);
        $staffingAdministrator = $authorization->allows($user, 'roles.manage', 'user', (string) $user->getKey());

        $representativeScopes = [];
        $reviewerScopes = [];
        $scopeIds = $assignments->pluck('scope_id')->unique()->values()->all();
        $eligibleInstitutions = $workspace->eligibleUniversityInstitutionIds($scopeIds);

        foreach ($assignments as $assignment) {
            $scopeId = (string) $assignment->scope_id;
            if (! in_array($scopeId, $eligibleInstitutions, true)) {
                continue;
            }

            if ($assignment->role === 'institution_representative'
                && $authorization->allows($user, 'institution.claim.submit', 'institution', $scopeId)) {
                $representativeScopes[] = $scopeId;
            }

            if ($assignment->role === 'data_reviewer'
                && $authorization->allows($user, 'claim.review', 'institution', $scopeId)) {
                $reviewerScopes[] = $scopeId;
            }
        }

        $representativeScopes = array_values(array_unique($representativeScopes));
        $reviewerScopes = array_values(array_unique($reviewerScopes));
        abort_unless($representativeScopes !== [] || $reviewerScopes !== [] || $staffingAdministrator, 403);

        $ownRoleAssignments = RoleAssignment::query()
            ->with('user')
            ->where('user_id', $user->getKey())
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();
        $staffRoleAssignments = $staffingAdministrator
            ? RoleAssignment::query()->with('user')->orderByDesc('created_at')->limit(100)->get()
            : collect();
        $entityScopeIds = $ownRoleAssignments->merge($staffRoleAssignments)
            ->filter(static fn (RoleAssignment $assignment): bool => in_array($assignment->scope_type, ['institution', 'provider'], true))
            ->pluck('scope_id');
        $scopeIdsForLabels = $entityScopeIds
            ->filter(static fn ($id): bool => is_string($id) && $id !== '')
            ->unique()->values()->all();
        $scopeLabels = $scopeIdsForLabels === [] ? [] : DB::table('directory_entities')
            ->whereIn('id', $scopeIdsForLabels)->pluck('label', 'id')->all();
        $formatRoleAssignments = static fn ($rows): array => $rows->map(static fn (RoleAssignment $assignment): array => [
            'role' => (string) $assignment->role,
            'user' => $assignment->user?->email,
            'user_active' => $assignment->user?->is_active ?? null,
            'scope_type' => $assignment->scope_type === null ? null : (string) $assignment->scope_type,
            'scope_id' => $assignment->scope_id === null ? null : (string) $assignment->scope_id,
            'scope_label' => $assignment->scope_id === null ? null : ($scopeLabels[(string) $assignment->scope_id] ?? null),
            'state' => $assignment->revoked_at !== null ? 'revoked'
                : (($assignment->expires_at !== null && $assignment->expires_at->isPast()) ? 'expired' : 'active'),
            'expires_at' => $assignment->expires_at?->toDateTimeString(),
        ])->all();

        $actorId = 'user:'.$user->getKey();
        $submissions = array_map(
            static fn (array $submission): array => $submission + ['idempotency_key' => (string) Str::uuid()],
            $workspace->representativeSubmissions($representativeScopes, $actorId),
        );
        $reviewQueue = $workspace->reviewQueue($reviewerScopes, $actorId);

        return response()->view('workspace.index', [
            'locale' => $locale,
            'direction' => $locale === 'ur' ? 'rtl' : 'ltr',
            'representative' => $representativeScopes !== [],
            'reviewer' => $reviewerScopes !== [],
            'institutions' => $workspace->institutionsForScopes($representativeScopes),
            'submissions' => $submissions,
            'reviewQueue' => $reviewQueue,
            'staffingAdministrator' => $staffingAdministrator,
            'roleCapabilities' => $authorization->roleCapabilities(),
            'ownRoleAssignments' => $formatRoleAssignments($ownRoleAssignments),
            'staffRoleAssignments' => $formatRoleAssignments($staffRoleAssignments),
            'fieldDefinitionCatalog' => $staffingAdministrator ? $fieldDefinitions->workspaceSubmissions() : [],
        ])->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
