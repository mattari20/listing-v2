# M3 TG-A — Authorization and Owner Acceptance Reconciliation

> **Governance update (2026-11-28):** The Product Owner is the sole review and acceptance authority. External/independent reviewer appointment and reports are not acceptance requirements. Preserve all target, technical and role-specific evidence requirements; this amendment neither authorizes target activity nor accepts unverified target evidence.

**Date:** 2026-11-27

**Status:** Existing owner decisions reconciled; remaining approvals and target evidence are not inferred.

**Boundary:** No Hostinger, production, V1, live target, secrets, or real data accessed. No TG-04 work started.

## Accepted decisions and scope boundaries

| Decision / acceptance | Evidence and current limit |
|---|---|
| M3-11-01 Option A / Option 1: limited private V2 acceptance scope, synthetic-only, no pilot/public launch | Owner decision recorded and closed for scope definition. It does not authorize an environment, target access, or deployment. |
| Owner-led internal development and acceptance | The Product Owner is the sole accountable human for the current private repository-only development boundary. The assistant is not an operator or independent reviewer. |
| Current product administrator model | Owner plus up to two Superadmins; other accounts are end users. This is a recorded product decision, not evidence that accounts are appointed or enforcement is implemented/verified. |
| Private-preview control and current hosting cost | Owner selected existing directory password protection and no additional IP restriction for this stage; no additional hosting spend is approved. Directives were observed in supplied historical evidence, but live enforcement and full-path/static-file coverage are unverified. |
| Backup frequency | Weekly automated backups are accepted for the current development stage; no paid upgrade or increased frequency is approved. This does not establish a V2-only backup, restore capability, or production recovery objective. |
| Historical Hostinger CLI authorization | The 2026-11-19 CLI readiness/boot check was narrowly authorized and completed. It did not authorize database access, HTTP/LiteSpeed checks, deployment, migrations, backup actions, or complete isolation testing; it is not reusable authorization. |

These decisions remain unchanged. Candidate PHP/PDO/database/folder observations are recorded evidence, not owner acceptance of an isolated environment.

## Owner actions and acceptance requirements

| Action | Classification | Requirement / current state |
|---|---|---|
| Define TG-04 | **Requires new explicit owner approval** | No standalone TG-04 charter or entry/exit criteria were found. The Product Owner must approve the objective, scope, deliverables, exclusions, evidence threshold, and whether work is repository-only or target-dependent before TG-04 starts. |
| Select accountable people for a future activity | **Conditional; role-specific acceptance required if applicable** | The original nine-role roster is not an active requirement for current product completion; its 0/9 count is historical. Before hosted, recovery or release activity, the Product Owner identifies only roles actually needed and obtains applicable authority, competence, availability, coverage and acceptance evidence. Reviewer appointment is not required. |
| Authorize any further target action | **Requires a new explicit authorization** | The current M3-11-05 register has no authorization for further provisioning, access, testing, or configuration. The owner must complete and approve the exact resources, actions, identities, data scope, cost, time window, evidence/redaction method, and stop/rollback owner. |
| Accept an exact environment and residual risks | **Requires target evidence, then dated owner acceptance** | ISO-18 is not accepted. The owner cannot accept target isolation from the candidate description or repository defaults; evidence must first satisfy the applicable M3-11-05 requirements. |
| Review security/accessibility evidence | **Product Owner review; target evidence still absent** | The Product Owner reviews available repository, synthetic/local test and risk evidence and records unresolved items. Hosted controls remain unverified and manual accessibility findings remain unperformed. No reviewer appointment or external report is required. Any target testing still requires separate exact-scope authorization. |
| Set recovery objectives | **Requires owner decision before recovery work** | RPO, RTO, retention/deletion, restore-verification cadence, integrity method, and recovery-evidence retention remain unset. Weekly backup cadence is accepted only for the current development stage. A recovery rehearsal also requires its own exact authorization, isolated synthetic target, and accepted human responsibilities. |
| Approve new cost or scope | **Already decided for current scope; new approval if changed** | No additional hosting spend is approved. Any future paid feature, vendor, increased backup frequency, scope expansion, or production activity requires a separate owner decision and applicable authorization. |
| Record release/go-no-go | **Not yet applicable** | No release candidate or go/no-go exists. These decisions come only after their prerequisite gates and require dated accountable approvals; this record makes none. |

## Documentary reconciliation closed without target access

- The M3-11-04 role register's **0/9** status is retained, with the 2025-11-25 owner amendment controlling its applicability: the nine-role template is not a blanket prerequisite for current product development. Future roles are determined by the specific authorized activity.
- This qualifies TG-P's general reference to future operations/security/recovery role acceptance. It does not waive role-specific acceptance needed for an activity that actually requires those responsibilities.
- The historical CLI authorization is distinct from the current authorization register. Its narrow completion is preserved; no standing authorization is inferred.
- Owner-approved password protection, no additional IP restriction, weekly backup cadence, and no additional spend are policy decisions. Their technical effectiveness and recovery capability remain evidence questions.
- TG-01/02/03 documentary dispositions and the 0/18 isolation result remain unchanged. No historical owner decision or acceptance was fabricated or reopened.

## Actions requiring target evidence

The current isolation checklist remains **0/18 fully verified**, with some items supported only by partial historical evidence. Before target acceptance, the applicable register must establish exact target/account/resource identity; V2-only runtime and V1/shared-resource separation; public-root and static-file boundaries; database access and isolation; storage, cache, session, queue, secrets, logs, network/egress, email/integration, and backup boundaries; controlled negative checks; applicable human role acceptances; and dated Product Owner review/acceptance. Independent review evidence is not required.

No evidence-gathering action is authorized by this report. Any target inspection or test must first be included in a new exact-scope authorization. Testing must follow the approved scope and safety boundaries; no independent testing prerequisite applies.

## TG-04 entry prerequisites

Before TG-04 is defined or started:

1. The Product Owner approves a written TG-04 charter with exact scope, entry/exit criteria, and a clear repository-only versus target-dependent boundary.
2. The charter lists only the owner decisions and role acceptances required by that scope; it must apply the 2025-11-25 role amendment rather than assume nine operational acceptances.
3. If target-dependent, a new exact-scope authorization is approved before any access or action; required isolation prerequisites and safe evidence handling are defined.
4. If recovery or other target-dependent work is included, the applicable accountable human owners, candidate/target, objectives, written acceptances, test/rehearsal plan, and stop conditions are approved first. Independent review is not a prerequisite.
5. No production, V1, real-data, deployment, or unapproved-cost activity is included.

**TG-04 disposition:** Not ready to start until its charter and applicable owner approvals exist. Target-dependent work additionally remains blocked by missing isolation evidence and current authorization. No TG-04 activity was initiated.

## Evidence reused

- [TG-P prerequisite consolidation](M3_TG-P_REMAINING_TECHNICAL_PREREQUISITE_CONSOLIDATION_2026-11-27.md) and accepted [TG-01](M3_FINAL_STAGE_1_TARGET_AND_ENVIRONMENT_DEFINITION_2026-11-25.md), [TG-02](M3_TG-02_ISOLATION_AND_CONFIGURATION_RECONCILIATION_2026-11-27.md), and [TG-03](M3_TG-03_SECURITY_AND_ACCESS_CONTROL_RECONCILIATION_2026-11-27.md) records.
- [M3-11-05 authorization/evidence register](M3-11-05_ENVIRONMENT_AUTHORIZATION_AND_EVIDENCE_REGISTER_2026-11-17.md), [isolation evidence checklist](M3-11-05_ISOLATION_EVIDENCE_CHECKLIST_2026-11-17.md), [M3-11-05 status/handoff](M3-11-05_STATUS_AND_HANDOFF_2026-11-17.md), and [M3-11-05D owner-provided target evidence](M3-11-05D_HOSTINGER_PHP_AND_DEDICATED_DATABASE_EVIDENCE_2026-11-18.md).
- [M3-11-01 scope/authority closeout](M3-11-01_SCOPE_AND_AUTHORITY_CLOSEOUT_2026-11-17.md), [M3-11-04 role acceptance register](M3-11-04_ROLE_ACCEPTANCE_AND_COVERAGE_REGISTER_2026-11-17.md), [owner-led operations disposition](M3-11-04_OWNER_LED_PRIVATE_DEVELOPMENT_OPERATIONS_DISPOSITION_2026-11-18.md), and [M3-11-04 status/handoff](M3-11-04_STATUS_AND_HANDOFF_2026-11-17.md).
- [M3-11-06 recovery readiness](M3-11-06_BACKUP_RESTORE_ROLLBACK_READINESS_2026-11-17.md), [recovery evidence register](M3-11-06_RECOVERY_REHEARSAL_EVIDENCE_REGISTER_2026-11-17.md), [M3-11-06 status/handoff](M3-11-06_STATUS_AND_HANDOFF_2026-11-17.md), and the [residual gate plan](M3-11_RESIDUAL_GATE_RESOLUTION_PLAN_2026-11-17.md).
