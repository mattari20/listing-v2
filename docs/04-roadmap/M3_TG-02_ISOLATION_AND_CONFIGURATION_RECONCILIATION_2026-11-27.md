# M3 Technical Gate TG-02 — Isolation and Configuration Reconciliation

**Date:** 2026-11-27

**Scope:** Repository configuration and existing M3 evidence only.

**Status:** Repository-level reconciliation complete; hosted isolation and environment acceptance remain blocked.

## Boundary

This is not deployment or target verification. No Hostinger/hPanel, V1, production, hosted endpoint, or database was accessed. No credentials or secret values were read or recorded. No production settings, infrastructure, dependencies, migrations, or application behavior were changed.

TG-01 identifies the owner-selected Hostinger subfolder candidate and partial runtime/database evidence. That baseline does not establish an accepted or isolated hosted environment. M3-11-05 remains **BLOCKED / NOT ACCEPTED**, with 0/18 isolation items fully verified.

## Isolation assessment

| Area | Implemented/documented evidence | TG-02 disposition |
|---|---|---|
| Application environment (`APP_ENV`) | `config/app.php` reads `APP_ENV` and defaults to `production`; `.env.example` uses `local`, while PHPUnit uses `testing`. Preview seeding refuses `production`. | **Implemented configuration; not an isolation boundary.** A mode name does not separate resources or prevent cross-environment access. The target value is not verified. |
| Database | SQLite remains the local/CI default (`:memory:` in templates/tests). `config/database.php` supports environment-driven MySQL. Focused tests verify synthetic config values only. Owner evidence records a dedicated V2 database/user and external connections disabled. | **Repository support implemented; target separation unverified.** No Laravel-to-MySQL connection, grants review, or negative isolation test was performed. All MySQL connection values must be explicitly supplied via protected configuration; generic code defaults are not deployment values. |
| Session | A V2-specific cookie name and configurable `SESSION_PATH`/secure flag exist. `.env.example` uses the `array` driver, `/` path, and insecure-cookie setting for local HTTP; `config/session.php` otherwise defaults to file storage under `storage/framework/sessions`. | **Controls implemented; hosted store isolation missing.** A cookie name/path does not isolate server-side session data. The local `array` driver is not a persistent hosted session store. The target driver, storage path, HTTPS setting, and path mapping remain unresolved. |
| Cache | `.env.example` selects the `array` store. File cache uses `storage/framework/cache`; `CACHE_PREFIX` is configurable and defaults from `APP_NAME`. | **Local configuration only.** No dedicated hosted cache/store or verified unique namespace exists. A prefix alone is not a resource boundary. |
| Queue | The configured/example connection is `sync`; no queue service or worker is configured. Batching and failed-job settings reference the selected database connection if those features are used. | **Sync is appropriate for the current private-preview design; external queue is not applicable while sync remains selected.** Any future persistent queue/worker requires a separately scoped V2 resource and verification. |
| Filesystem/storage | The default local disk points to `storage/app/private`; a public disk points to `storage/app/public`, and `storage:link` is configured but no link creation is evidenced. | **Repository paths are defined; hosted isolation is unverified.** Physical location, permissions, web-root mapping, logs, sessions, cache and backup boundaries are unknown. Do not store private data on the public disk or expose the Laravel root. |
| Secrets/configuration | `.env.example` contains blank placeholders; the CI workflow rejects a checked-out `.env` and tracked environment/database artifacts. `APP_KEY` and preview credentials must be unique and stored outside Git. | **Handling requirements documented; target custody not verified.** No secret values were examined. No hosted secret inventory, uniqueness, access, or rotation evidence exists. |
| Preview/non-production boundary | `PrivatePreviewAccess` is appended as global Laravel middleware. It is opt-in and disabled by default; when enabled, missing credentials return 503 and missing/incorrect credentials return 401. Tests cover health, directory, and session routes. | **Application gate implemented and tested, but not enabled by default.** The private hosted preview must explicitly enable it and provide unique credentials. It only covers requests handled by Laravel; static files require a separately verified web-server control. |
| Hosted/production assumptions | TG-01 records Hostinger as the owner-selected candidate, PHP 8.5.12/PDO MySQL evidence, a selected subfolder, and a dedicated database intent. FND-01 CI uses PHP 8.5 and SQLite; repository workflows do not deploy. | **Documented candidate, not an accepted environment.** Plan limits, document-root mapping to `public/`, effective access-control coverage, database connectivity, filesystem permissions, state-store separation, and V1/shared-resource isolation remain unverified. `APP_ENV=production` in the illustrative preview settings denotes Laravel runtime mode, not authorization for production operations. |

## Focused evidence

- Repository configuration: [`config/app.php`](../../config/app.php), [`config/database.php`](../../config/database.php), [`config/session.php`](../../config/session.php), [`config/cache.php`](../../config/cache.php), [`config/queue.php`](../../config/queue.php), [`config/filesystems.php`](../../config/filesystems.php), and [`config/private_preview.php`](../../config/private_preview.php).
- Preview gate: [`PrivatePreviewAccess`](../../app/Http/Middleware/PrivatePreviewAccess.php) is registered in [`bootstrap/app.php`](../../bootstrap/app.php).
- Focused tests: [`PrivatePreviewAccessTest`](../../tests/Feature/PrivatePreviewAccessTest.php), [`SubfolderDatabaseConfigurationTest`](../../tests/Feature/SubfolderDatabaseConfigurationTest.php), and [`PrivatePreviewDirectorySeederTest`](../../tests/Feature/PrivatePreviewDirectorySeederTest.php). They use synthetic configuration and SQLite; they do not prove hosted behavior or connect to MySQL.
- CI and artifact checks: [`FND-01 workflow`](../../.github/workflows/fnd-01-ci.yml) runs PHP 8.5/SQLite tests and checks repository hygiene; it is not a deployment workflow.
- Existing records: [TG-01 target/environment baseline](M3_FINAL_STAGE_1_TARGET_AND_ENVIRONMENT_DEFINITION_2026-11-25.md), [M3-11-05C implementation record](M3-11-05C_SUBFOLDER_DATABASE_AND_PRIVATE_PREVIEW_CONTROLS_2026-11-18.md), [isolation checklist](M3-11-05_ISOLATION_EVIDENCE_CHECKLIST_2026-11-17.md), [environment authorization register](M3-11-05_ENVIRONMENT_AUTHORIZATION_AND_EVIDENCE_REGISTER_2026-11-17.md), and [A7 target-boundary reconciliation](M3_A7_HOSTED_ISOLATION_AND_TARGET_BOUNDARY_RECONCILIATION_2026-11-25.md).

## Gaps and disposition

No code correction is made in this assessment. The repository has opt-in private-preview controls and configurable resource boundaries; remaining requirements depend on exact hosted configuration and evidence, which cannot be inferred or safely selected from this workspace. The configuration must remain explicit rather than claiming that defaults, a subfolder, or a passing CI test provide isolation.

Still blocked:

1. Exact hosting plan/resource inventory and V2-only application/document-root mapping.
2. Explicit protected target configuration, including database credentials, unique `APP_KEY`, preview credentials, HTTPS cookie settings, session/cache drivers, and any persistent state stores.
3. V2-only filesystem, cache, session, database, logs, and backup paths/permissions.
4. Effective HTTP Basic enforcement for all dynamic routes and static files, including denial of direct access to private files.
5. Evidence for account/resource, identity, network, egress, and V1/shared-resource boundaries.
6. Exact-scope authorization and accepted accountable operators before any target-specific inspection.

**TG-02 status:** repository/documentation reconciliation complete; hosted isolation and environment acceptance remain blocked.

**Deployment or target inspection:** not performed or authorized.

**Next gate:** TG-03 — Security and Access Control, beginning with repository/evidence reconciliation only. Keep target-specific checks separately authorized.
