# M3 TG-04-R — Repository-Only Readiness Preparation

> **Current status (2026-11-28):** The Product Owner has now approved the exact revised charter, as recorded in that document. This 2026-11-27 readiness report and its statuses below are preserved as a dated snapshot; the current documentary target identification and ISO mapping are in the 2026-11-28 addendum at the end. Charter approval does not authorize target access/testing. Target isolation and exact-scope authorization remain unresolved.

**Status:** **PARTIALLY READY** — repository-only readiness is complete; target-dependent work remains blocked.
**Date:** 2026-11-27
**Charter:** [TG-04 Private V2 Target Isolation Verification Charter](M3_TG-04_PRIVATE_V2_TARGET_ISOLATION_VERIFICATION_CHARTER_PROPOSED_2026-11-27.md)

## 1. Scope and approval

This record completes only the repository-only readiness phase in the approved TG-04 charter. It reuses the accepted TG-01, TG-02, TG-03, TG-P, and TG-A records and the existing M3-11-05 authorization register and ISO-01–ISO-18 checklist. It does not repeat their reviews.

The Owner's approval of the charter was stated in the instruction initiating TG-04-R on 2026-11-27. No separate approval artifact or reference was supplied. This approval is for the charter only; it is not authorization for Hostinger, production, V1, database, HTTP, filesystem, backup, provisioning, configuration, deployment, migration, or target testing.

The charter's existing filename is retained to preserve repository references; its status text and index entries now reflect the Owner approval.

No hosted or live target was accessed. No credentials or secret values were accessed or recorded. No provisioning, deployment, configuration change, database connection, target request, security test, or application change was performed.

## 2. Readiness outcome

- The accepted gate records and the relevant checklist, authorization register, source/configuration references, and CI workflow paths exist in the repository.
- The repository-only ISO evidence map below preserves the existing checklist's historical status. **0/18 items are fully verified**; eight have partial evidence, six are not verified, ISO-15 has not been run, ISO-16 and ISO-17 have not been received, and ISO-18 has not been accepted.
- Repository file presence and prior repository/CLI evidence do not establish hosted configuration, target identity, effective isolation, or acceptance.
- The target-dependent phase remains **BLOCKED** pending an exact-scope authorization, activity-specific owner decisions and role acceptances, sufficient pre-access isolation evidence, and an approved non-destructive test/evidence plan.

## 3. Repository-only readiness matrix

| Readiness item | Status | Evidence and limitation |
|---|---|---|
| Charter approval | **Verified with limitation** | Owner approval was stated in the instruction initiating this work. No separate approval artifact was supplied. Approval does not authorize target activity. |
| Accepted baseline and source records | **Verified** | TG-01, TG-02, TG-03, TG-P, TG-A, the M3-11-05 records, the role records, and the recovery register are present. Their accepted findings are reused, not reopened. |
| Repository source/configuration references | **Verified with limitation** | A focused existence check passed for 27 referenced documentation, configuration-template, Laravel entry-point, and CI workflow paths, including `.env.example`, relevant `config` files, `public/index.php`, `public/.htaccess`, and the FND-01 workflow. This verifies repository paths only; TG-02 remains the source/configuration assessment and no hosted settings were checked. |
| Historical owner evidence references | **Verified with limitation** | Existing records describe historical redacted owner-provided screenshots and their limits. The checked-in records do not embed or link the screenshot artifacts themselves; no new evidence was obtained or independently revalidated. |
| ISO-01–ISO-18 evidence map | **Verified with limitation** | Every checklist item is mapped below to the existing reconciliation and remaining evidence gap. No `VERIFIED` status was inferred. |
| Exact-scope authorization request | **Owner decision required** | The M3-11-05 register provides the fields to complete, but there is no current, completed authorization for further target activity. The historical 2026-11-19 CLI authorization is completed and not reusable. |
| Activity-specific role matrix | **Owner decision required** | The Owner must identify roles and acceptable combinations for the specific authorized activity and obtain applicable written acceptances. The historical nine-role template is not a blanket prerequisite. No target operator, independent reviewer, or stop/rollback owner is appointed by this record. |
| Evidence and redaction plan | **Verified with limitation** | The checklist and charter specify redacted evidence, traceability fields, and prohibited secret/data disclosure. The current record does not create target evidence or authorize its collection. |
| Target test plan and stop conditions | **Verified with limitation** | The charter sets the non-destructive boundary and stop triggers. A target-executable plan still needs exact permitted checks, test identity, expected results, capture method, rate limits, escalation contact, and Owner approval under the separate authorization. |
| Target identity, isolation, and access controls | **Blocked / target-dependent** | Historical evidence is partial and does not establish current target identity, V2-only boundaries, application mapping, or effective access controls. No target check was performed. |

## 4. ISO-01–ISO-18 status map

Statuses below follow the 2026-11-20 historical resource-readiness reconciliation in the M3-11-05 checklist. “Partial” is not a pass. Evidence references are documentation records, not independently revalidated target artifacts.

| ID | Status | Existing evidence and remaining gap |
|---|---|---|
| ISO-01 | **Verified with limitation — PARTIAL** | Historical owner records identify candidate V2 resources; complete provider/account ownership, resource inventory, and accepted target identity remain unverified. |
| ISO-02 | **Not verified** | No complete evidence that V1/production resources are not shared; no safe negative isolation result. |
| ISO-03 | **Verified with limitation — PARTIAL** | Historical PHP/Composer and synthetic CLI evidence exists. Hosted HTTP/web runtime, application mapping, and full isolation remain untested. |
| ISO-04 | **Verified with limitation — PARTIAL** | A dedicated database resource was historically recorded. No Laravel connection, query, schema operation, credential-isolation proof, or negative V1 connectivity test exists. |
| ISO-05 | **Not verified** | V2 storage namespace, path exposure, ownership, permissions, and storage isolation are not evidenced. |
| ISO-06 | **Verified with limitation — PARTIAL** | Repository session/cache/queue defaults are documented. Effective hosted stores, credentials, prefixes, and non-sharing remain unknown. |
| ISO-07 | **Not verified** | Complete V2 secret inventory, uniqueness, protected storage, and absence of legacy-secret reuse are not evidenced. No secret inspection is authorized or performed. |
| ISO-08 | **Verified with limitation — PARTIAL** | Historical evidence records Basic Auth directives. Effective enforcement, nested/static coverage, and direct private-file denial are untested. |
| ISO-09 | **Not verified** | No target egress policy or controlled negative egress evidence. |
| ISO-10 | **Not verified** | Complete target access roster, MFA, least-privilege review, expiry, and revocation evidence are absent. Activity-specific role decisions remain with the Owner. |
| ISO-11 | **Verified with limitation — PARTIAL** | A synthetic CLI smoke condition was recorded. No complete hosted data inventory or fixture-state inspection exists. |
| ISO-12 | **Not verified** | Target-level proof of disabled/sinkholed email, notifications, and outbound integrations is absent. |
| ISO-13 | **Verified with limitation — PARTIAL** | Repository/local-CI logging controls are documented. Hosted log paths, access, redaction, forwarding, and backup copies remain unverified. |
| ISO-14 | **Verified with limitation — PARTIAL** | Weekly backups are an existing owner policy for this development stage. V2-only backup destination, encryption, retention, restore, and recovery boundaries are unverified. |
| ISO-15 | **Blocked / target-dependent — NOT RUN** | No controlled negative isolation test has been performed. V1/production must not be probed; any later safe check requires separate exact-scope authorization. |
| ISO-16 | **Owner decision required — NOT RECEIVED** | No independent review of the target isolation evidence exists. A qualified reviewer and limited review scope must be established before applicable target checks. |
| ISO-17 | **Owner decision required — NOT RECEIVED** | Activity-specific human role decisions and acceptances are not evidenced. The historical nine-role list is not imposed as a blanket requirement. |
| ISO-18 | **Owner decision required — NOT ACCEPTED** | No dated Owner acceptance of a fully evidenced exact environment and residual risks exists. This is a later acceptance, not charter approval. |

**Status count:** 8 partial; 6 not verified; 1 not run; 2 not received; 1 not accepted; **0/18 fully verified**. No item was classified as not applicable.

## 5. Remaining authorization and role package

The existing M3-11-05 authorization register is the authoritative request form. Before any target-dependent action, the Owner must complete and approve its exact target/resource identity, permitted actions, named identities and access expiry, synthetic-data scope, cost, start/end window, evidence/redaction method, and stop/rollback owner. No values are completed or authorization granted by this readiness record.

The Owner must approve a role matrix specific to the authorized activity. At minimum, the package must resolve who is the authorized operator, whether an independent reviewer is required for the proposed evidence/test plan, who can stop the activity, and who receives/escalates an incident. Record only the roles actually needed and safe references to their written acceptances; do not add private contact details or infer acceptance. Recovery roles and recovery objectives remain outside TG-04 and require a separate scope.

## 6. Evidence, test, and stop plan

- Use only redacted evidence and synthetic-safe data. Each later evidence item must carry the date, environment identifier, responsible human, method, result, reviewer, and residual risk. Do not record credentials, hashes, tokens, connection strings, private keys, personal data, or secret-bearing screenshots.
- Historical screenshot descriptions in the M3-11-05 records are not current target verification. Their source artifacts are not linked in the checked-in records.
- Before target work, the Owner-approved plan must enumerate each permitted, non-destructive check, test identity, expected result, evidence capture, rate limits, escalation contact, and stop trigger. No V1/production access or uncontrolled endpoint probing is allowed.
- Stop before any action if target identity or isolation is uncertain; a check could affect V1/shared/production resources; required authorization, role acceptance, or review is absent; evidence could expose a secret; or the approved plan cannot be followed.
- Provisioning, deployment, configuration changes, migrations, backup/restore work, additional spend, or new external services are excluded and require separate Owner decisions and authorization.

## 7. Exact prerequisites for the next TG-04 phase

The target-dependent phase cannot begin until all applicable items are complete:

1. A completed and approved exact-scope M3-11-05 authorization, including the named target/resources, permitted actions, identities/expiry, synthetic-data scope, cost, activity window, evidence method, and stop/rollback authority.
2. Owner-approved activity-specific role assignments and recorded written acceptances for the required operator, reviewer, and other roles; no blanket nine-role roster is assumed.
3. Sufficient pre-access evidence that the authorized target is V2-only and that checking it will not risk V1/shared/production resources. Existing historical evidence does not meet this criterion.
4. A qualified review of the proposed isolation evidence and plan where required, completed before target checks.
5. A written, Owner-approved non-destructive test plan with exact checks, test identity, expected outcomes, evidence capture, rate limits, stop triggers, and escalation contact.
6. Separate decisions and authorizations for any excluded provisioning, configuration, deployment, migration, backup/restore, spend, or external service; none is implied by charter approval.

Only after these prerequisites are satisfied may the specifically authorized target-dependent TG-04 work be considered. ISO-18 Owner acceptance and later recovery, independent security/accessibility, release, go/no-go, and deployment gates remain separate.

## 8. Verification and disposition

- Focused repository path check: **PASS** — all 27 selected documentation, configuration, source-entry, and workflow paths exist.
- ISO status reconciliation: **COMPLETE** — all 18 items mapped to existing documented evidence or an explicit blocker, preserving the existing statuses.
- Tests: **NOT RUN** — no application behavior changed; tests are not necessary for this documentation-only readiness record.
- Documentation validator: **NOT RUN** — this bounded phase used targeted path and reference checks; previously recorded vendor-Markdown failures were not revisited.
- Target/live checks: **NOT PERFORMED** — expressly outside this repository-only phase.
- `git diff --check`: **PASS** after the documentation edits.

### Evidence references checked

- Accepted gate records: [TG-01](M3_FINAL_STAGE_1_TARGET_AND_ENVIRONMENT_DEFINITION_2026-11-25.md), [TG-02](M3_TG-02_ISOLATION_AND_CONFIGURATION_RECONCILIATION_2026-11-27.md), [TG-03](M3_TG-03_SECURITY_AND_ACCESS_CONTROL_RECONCILIATION_2026-11-27.md), [TG-P](M3_TG-P_REMAINING_TECHNICAL_PREREQUISITE_CONSOLIDATION_2026-11-27.md), and [TG-A](M3_TG-A_AUTHORIZATION_AND_OWNER_ACCEPTANCE_RECONCILIATION_2026-11-27.md).
- Target evidence and authorization: [M3-11-05 authorization/evidence register](M3-11-05_ENVIRONMENT_AUTHORIZATION_AND_EVIDENCE_REGISTER_2026-11-17.md), [ISO-01–ISO-18 checklist](M3-11-05_ISOLATION_EVIDENCE_CHECKLIST_2026-11-17.md), [historical status and handoff](M3-11-05_STATUS_AND_HANDOFF_2026-11-17.md), and [historical PHP/database evidence record](M3-11-05D_HOSTINGER_PHP_AND_DEDICATED_DATABASE_EVIDENCE_2026-11-18.md).
- Role, independent review, and recovery boundaries: [role acceptance register](M3-11-04_ROLE_ACCEPTANCE_AND_COVERAGE_REGISTER_2026-11-17.md), [Owner-led operations disposition](M3-11-04_OWNER_LED_PRIVATE_DEVELOPMENT_OPERATIONS_DISPOSITION_2026-11-18.md), [M3-11-03 independent review pack](M3-11-03_INDEPENDENT_SECURITY_ACCESSIBILITY_REVIEW_PACK_2026-11-17.md), [SEC-06 local/CI evidence](M3-11-03_SEC06_LOCAL_CI_IMPLEMENTATION_EVIDENCE_2026-11-19.md), and [recovery rehearsal register](M3-11-06_RECOVERY_REHEARSAL_EVIDENCE_REGISTER_2026-11-17.md).
- Repository paths checked for existence: `.env.example`; `config/app.php`, `config/database.php`, `config/session.php`, `config/cache.php`, `config/queue.php`, `config/filesystems.php`, and `config/private_preview.php`; `public/index.php`, `public/.htaccess`; and `.github/workflows/fnd-01-ci.yml`. Their presence is not evidence of effective hosted settings.

**Recommendation:** **PARTIALLY READY.** TG-04-R repository-only readiness is complete. Target-dependent TG-04 execution remains **BLOCKED** until the prerequisites above are explicitly met and separately authorized. Recommended next agenda: Owner review and completion of the exact-scope authorization, activity-specific role matrix, pre-access evidence sufficiency, and test/evidence plan; do not begin target activity automatically.

## Current documentary readiness update — Product Owner approval and ISO map — 2026-11-28

### Charter decision and boundary

The Product Owner approved the exact TG-04 charter draft on 2026-11-28. The [charter](M3_TG-04_PRIVATE_V2_TARGET_ISOLATION_VERIFICATION_CHARTER_PROPOSED_2026-11-27.md) records that decision. Approval is limited to the charter and documentary readiness; it is not authorization to access or test any target. This section updates the documentary position without replacing the dated 2026-11-27 readiness snapshot above.

### Candidate target and resource boundary from existing records

Existing owner-provided and repository documentation identifies the intended environment category as a private, isolated V2 acceptance environment using synthetic data, not V1, production, a pilot, or public launch. The recorded candidate is the Product Owner's Hostinger hosting context, with `/public_html/institutes-v2` as the intended folder and `/institutes-v2` as the intended URL prefix. These are intended paths only; no checked evidence establishes current target identity, that an application is deployed there, or how the web root maps to Laravel's `public/`.

Existing records also describe a dedicated V2 MySQL database and application user, external database connections shown as disabled in historical owner-provided evidence, PHP 8.5.12/PDO MySQL availability, and a directory Basic Auth configuration block. No credentials are repeated here. The records do not establish the hosting plan and account/resource ownership, effective database grants or Laravel connectivity, effective Basic Auth coverage, document-root mapping, full runtime/storage/state-store inventory, or V2/V1/shared-resource separation. Repository configuration and the historical CLI boot are not hosted target evidence.

**Identification result:** a candidate hosting context, folder/URL path, dedicated database intent, and partial runtime/access-control observations are documented. **No exact TG-04 target is identified or accepted.** The exact provider plan/account/project and the current application/runtime/resource mapping remain unresolved. No target was accessed, and no new evidence was collected.

### Current ISO-01–ISO-18 mapping

The existing M3-11-05 checklist remains the authoritative item register. This summary maps the current documentary evidence; it does not create another checklist. Statuses reflect the existing checklist/reconciliation, with ISO-16 expressed under the owner-only review model.

| ID | Current status | Existing documentary evidence and unresolved gap |
|---|---|---|
| ISO-01 | **PARTIAL** | Intended V2 folder/path and dedicated database candidate are recorded. Exact target identity, plan/account ownership, complete resource inventory, and accepted target remain unresolved. |
| ISO-02 | **NOT VERIFIED** | No complete evidence that V1/production resources are not shared; no controlled negative isolation result. |
| ISO-03 | **PARTIAL** | PHP 8.5.12/PDO MySQL, Composer, and synthetic in-memory CLI evidence are recorded. Effective hosted runtime, HTTP/LiteSpeed entry point, and mapping to `public/` are unverified. |
| ISO-04 | **PARTIAL** | Dedicated database and user are recorded historically. Grants, Laravel connection, credential isolation, and negative V1 connectivity evidence are absent. |
| ISO-05 | **NOT VERIFIED** | V2 storage namespace, path exposure, ownership, permissions, and isolation are not evidenced. |
| ISO-06 | **PARTIAL** | Repository defaults are documented. Effective hosted session/cache/queue stores, credentials, prefixes, and non-sharing are unknown. |
| ISO-07 | **NOT VERIFIED** | Complete V2 secret inventory, uniqueness, protected storage, and absence of legacy-secret reuse are not evidenced. No secret inspection occurred or is authorized. |
| ISO-08 | **PARTIAL** | Historical evidence records Basic Auth directives. Effective enforcement for routes/static files, nested paths, and direct private-file denial is untested. |
| ISO-09 | **NOT VERIFIED** | No target egress policy or controlled negative egress evidence. |
| ISO-10 | **NOT VERIFIED** | No complete target identity/access roster, MFA, least-privilege, expiry, or revocation evidence. Activity-specific owner/role decisions remain outstanding. |
| ISO-11 | **PARTIAL** | Synthetic CLI conditions were recorded. No complete hosted data inventory or fixture-state evidence. |
| ISO-12 | **NOT VERIFIED** | No target-level evidence that email, notifications, and outbound integrations are disabled or safely synthetic-only. |
| ISO-13 | **PARTIAL** | Repository/local-CI logging controls are documented. Hosted paths, access, redaction, forwarding, retention, and backup copies remain unverified. |
| ISO-14 | **PARTIAL** | Weekly backup policy is recorded for the current development stage. V2-only backup destination, credentials, encryption, retention, and recovery boundary remain unverified. |
| ISO-15 | **NOT RUN** | No controlled negative isolation check has been performed. V1/production must not be probed. |
| ISO-16 | **NOT REVIEWED** | The checklist now requires Product Owner review/disposition of security/isolation evidence. That evidence and disposition do not yet exist; no independent review is required. |
| ISO-17 | **NOT RECEIVED** | Activity-specific human role acceptances are not evidenced. No blanket nine-role roster or reviewer role is inferred. |
| ISO-18 | **NOT ACCEPTED** | No dated Product Owner acceptance of a fully evidenced exact environment and residual risks. Charter approval is not environment acceptance. |

**Count:** 8 PARTIAL; 6 NOT VERIFIED; 1 NOT RUN; 1 NOT REVIEWED; 1 NOT RECEIVED; 1 NOT ACCEPTED; **0/18 fully verified**. No item is classified NOT APPLICABLE.

### Exact documentary blockers and minimum remaining work

The existing records do not provide enough information to identify/accept the exact target or establish sufficient pre-access safety. The minimum documentary work is:

1. Assemble the existing owner-provided, safely redacted hosting/account/project records to identify the hosting plan and account/resource ownership, exact application/runtime resource, selected folder and URL mapping, and full in-scope database/storage/state-store/network/logging/backup resource inventory. If a fact is absent from existing records, leave it explicitly unresolved; do not infer it.
2. Index the source/date and limitation for the historical database, PHP/PDO, and Basic Auth observations in the existing M3-11-05 register. Record that they are historical and partial; do not treat them as current effective configuration evidence.
3. From existing documentation, record any available pre-access evidence of V2-only boundaries and no V1/production/shared-resource impact. The current records do not establish this. If documentary evidence cannot establish a safe boundary, record the item blocked; do not access a target to resolve it under this activity.
4. Complete the existing authorization register only after target/resource facts are sufficient, including exact permitted/prohibited actions, identities/expiry, synthetic-data scope, cost, window, evidence/redaction method, accountable role owners, and stop/rollback authority. It must then receive separate explicit Product Owner approval before target activity.
5. Record the activity-specific role/owner matrix and written acceptances, and the proposed non-destructive test/evidence plan, only to the extent supported by existing facts. No reviewer appointment or external engagement is required.

Effective web-root and access-control behavior, database connectivity/grants, secret custody, state-store and storage permissions, ingress/egress behavior, negative isolation results, and other hosted controls cannot be verified from the current documentation alone. Any such verification remains outside this documentary activity and requires the approved exact-scope authorization and all charter entry criteria.

**Disposition:** Documentary target identification and ISO mapping are complete to the extent supported by existing records. **Pre-access readiness is not established; target verification remains NOT STARTED / NOT AUTHORIZED.** No checklist item was promoted to VERIFIED and no risk or gate is accepted by this report.

**Next single actionable step:** Complete the existing owner-controlled documentary target/resource inventory from already available redacted records and update the M3-11-05 register with provenance and unresolved facts. Then the Product Owner can determine whether pre-access evidence is sufficient to consider a separate exact-scope authorization. Do not access or test a target.
