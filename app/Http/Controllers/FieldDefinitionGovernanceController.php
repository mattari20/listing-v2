<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Authorization\ScopedAuthorization;
use App\Models\User;
use App\Services\Directory\SyntheticInstitutionFieldDefinitionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class FieldDefinitionGovernanceController extends Controller
{
    public function storeSyntheticCatalogDefinition(
        Request $request,
        ScopedAuthorization $authorization,
        SyntheticInstitutionFieldDefinitionCatalog $catalog,
    ): JsonResponse|RedirectResponse {
        $locale = $request->expectsJson() ? null : $this->applyLocale($request);
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active && $user->email_verified_at !== null, 403);
        abort_unless($authorization->allows($user, 'field_definition.propose', 'field_definition'), 403);

        $validated = $request->validate([
            'field_key' => ['required', 'string', \Illuminate\Validation\Rule::in($catalog->fieldKeys())],
            'rationale' => ['required', 'string', 'min:10', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:100'],
        ]);
        $actor = [
            'actor_id' => 'user:'.$user->getKey(),
            'actor_class' => 'human',
            'capabilities' => ['propose_field_definition'],
        ];
        $versionId = $catalog->propose(
            $actor,
            $validated['field_key'],
            'synthetic_catalog_submission',
            $validated['rationale'],
            hash('sha256', 'field-definition:'.$user->getKey().':'.$validated['idempotency_key']),
        );
        $case = DB::table('field_definition_review_cases')
            ->where('field_definition_version_id', $versionId)
            ->first(['id', 'status']);

        if ($locale !== null) {
            return redirect()->route('workspace.index', ['lang' => $locale])->with(
                'status', __('workspace.field_definition_submitted', [
                    'field' => $validated['field_key'], 'case' => (string) $case->id,
                ]),
            );
        }

        return response()->json([
            'status' => 'submitted',
            'field_definition_version_id' => $versionId,
            'review_case_id' => (string) $case->id,
            'review_status' => (string) $case->status,
        ], 201);
    }

    private function applyLocale(Request $request): string
    {
        $requested = $request->input('lang', $request->session()->get('directory_locale', 'en'));
        $locale = is_string($requested) && in_array($requested, ['en', 'ur'], true) ? $requested : 'en';
        $request->session()->put('directory_locale', $locale);
        App::setLocale($locale);

        return $locale;
    }
}
