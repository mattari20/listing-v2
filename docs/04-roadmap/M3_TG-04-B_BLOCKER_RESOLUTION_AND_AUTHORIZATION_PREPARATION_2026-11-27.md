# M3 TG-04-B — Blocker Resolution & Authorization Preparation

**Date:** 2026-11-27
**Status:** PREPARATION ONLY — no target-dependent activity is authorized.
**Baseline:** Owner acceptance of the TG-04 charter and TG-04-R was stated in the instruction initiating this agenda. No separate acceptance artifact was supplied. This is not authorization for target access or action.

## 1. Scope and disposition

This package reuses the accepted TG-01, TG-02, TG-03, TG-P, TG-A, TG-04 charter, TG-04-R, and M3-11-05 records. It consolidates the unresolved ISO-01–ISO-18 evidence gaps and prepares a conditional verification plan and a separate draft authorization request. It does not repeat prior reviews or change accepted decisions.

No Hostinger, live, or hosted target was accessed. No provisioning, deployment, configuration change, database connection, credential access, live testing, scanning, or plan execution occurred.

**Current disposition:** Repository-only preparation is complete. Target-dependent TG-04 remains **BLOCKED**: 0/18 ISO items are fully verified, current exact-scope authorization is absent, target isolation is not established, and the activity-specific human roles and approvals are not yet evidenced.

## 2. Evidence and resolution key

The current statuses below preserve the M3-11-05 checklist's 2026-11-20 reconciliation; partial evidence is not a pass.

| Key | Responsible activity-specific role |
|---|---|
| PO | Product Owner: decides scope, authorizes exact actions, appoints required people, accepts or rejects final residual risk. |
| OP | Named human operator with written authority, competence, availability, and access expiry for the authorized checks. |
| IR | Qualified independent reviewer, where required; reviews the pre-access plan and later evidence. The assistant is not an operator or independent reviewer. |
| ST | Named stop/incident escalation authority; rollback actions are not in TG-04 scope. |
| HR | Additional human role only if the Owner's activity-specific matrix requires it. Recovery roles belong to a separate recovery scope. |

Resolution classifications: **Repository-only** means repository evidence can settle only the repository aspect; **Owner decision** means a written Owner decision/acceptance is required; **Target-dependent** means current effective target evidence is required. Several items require more than one class. No item is upgraded based on this preparation.

## 3. ISO-01–ISO-18 gap-to-evidence map

| ID / current status | Existing evidence and exact remaining evidence needed | Resolution path and responsible role | Proposed verification and stop/dependency |
|---|---|---|---|
| **ISO-01 — PARTIAL** | Historical Owner records identify candidate V2 resources. Still needed: current, redacted provider/account/project and resource inventory; exact app/root/resource identifiers; named resource owner; and an Owner-confirmed target identity. [C] [E] | **Owner decision + target-dependent.** PO, OP. | Reconcile the Owner-approved inventory to redacted read-only resource metadata before any request. Stop if identifiers conflict, are incomplete, or imply shared/production resources. |
| **ISO-02 — NOT VERIFIED** | A dedicated database resource was historically recorded; this does not prove account/provider separation. Still needed: resource-boundary map showing whether provider accounts, runtime, databases, storage, state stores, and relevant control planes are shared with V1/production. [C] [E] | **Target-dependent.** OP; IR reviews evidence; PO accepts scope. | Review redacted ownership/resource mappings and effective boundary evidence before target access. Stop if V2-only separation cannot be established without probing V1/production. |
| **ISO-03 — PARTIAL** | Historical PHP/Composer and synthetic CLI evidence exists, but not the hosted web runtime or app mapping. Still needed: effective web PHP/runtime and required extensions, app location, document-root mapping to Laravel `public/`, and V2-specific runtime configuration references. [C] [D] [T1] | Repository compatibility evidence is already documented; hosted result is **Target-dependent**. OP, IR. | Read-only runtime metadata and, only if an authorized app exists, one approved harmless app/health request. Stop if no application entry point exists, mapping is uncertain, or deployment/configuration would be needed. |
| **ISO-04 — PARTIAL** | A dedicated database resource was historically recorded; no Laravel connection or isolation proof exists. Still needed: redacted resource/user mapping, effective app-to-V2 database selection, least-privilege evidence, and a safe read-only connectivity result. [C] [D] | **Target-dependent**; exact database action requires PO authorization. OP, IR. | Prefer an approved app-level read-only readiness check; an explicit read-only `SELECT 1` is optional only if named in authorization. No direct admin-console access, data reads, writes, schema changes, or migrations. Stop on wrong resource, unexpected data, or privilege uncertainty. |
| **ISO-05 — NOT VERIFIED** | No complete V2 storage namespace/path, ownership, permissions, object/file isolation, or public exposure evidence. Still needed: redacted effective storage resource/path mapping, ownership/permission metadata, private/public boundary, and any relevant exposure rule. [C] [T2] | **Target-dependent.** OP, IR. | Review read-only metadata/configuration and one exact approved harmless path if necessary. No file creation, upload, deletion, or content inspection. Stop if path ownership or public exposure is uncertain. |
| **ISO-06 — PARTIAL** | Repository session/cache/queue defaults are reconciled; effective hosted stores and namespaces remain unknown. Still needed: effective driver/resource and V2 prefixes/namespaces, session-cookie path/security attributes, queue worker/connection boundary, and confirmation no shared state. [C] [T2] | Repository aspect is **Repository-only** and accepted; effective state is **Target-dependent**. OP, IR. | Review redacted effective settings; inspect only cookie attributes with cookie values redacted. Do not enqueue jobs, mutate cache/session data, or inspect other users' state. Stop if shared namespace or a write is required. |
| **ISO-07 — NOT VERIFIED** | A dedicated database user was recorded, but no complete secret inventory, uniqueness, protected storage, or non-reuse evidence exists. Still needed: secret-reference inventory and redacted metadata sufficient to show V2 separation without revealing values or hashes. [C] [D] | **Target-dependent.** PO approves method; OP supplies redacted evidence; IR reviews. | Review secret names/IDs, storage scope, and rotation/ownership metadata only. Never display, copy, test, or record secret values, hashes, tokens, or connection strings. Stop if proof requires revealing a secret. |
| **ISO-08 — PARTIAL** | Historical evidence records Basic Auth directives, not effective protection. Still needed: bounded response evidence for the approved base path, one harmless static path, one approved application path if deployed, and denial of direct private-file access. [C] [E] | **Target-dependent.** OP; PO approves exact paths; IR reviews plan/evidence. | At most the HTTP checks in §5, no discovery or retries. For a private-file denial check, use a reviewer-approved method that records status/headers only and does not retain or display a response body; if safe handling cannot be assured, do not run it and leave the item unresolved. |
| **ISO-09 — NOT VERIFIED** | No target egress policy or controlled negative egress evidence. Still needed: redacted outbound allow/deny policy and service/host inventory; if necessary, a controlled synthetic sink result. [C] [T2] | **Target-dependent**; any sink destination must be explicitly approved by PO. OP, IR. | Inspect policy/configuration first. No arbitrary external requests, DNS probing, or delivery. A live sink check is out of scope unless its exact endpoint and action are separately authorized. Stop if policy or destination cannot be bounded. |
| **ISO-10 — NOT VERIFIED** | No complete target identity/access roster, MFA, least-privilege, expiry, or revocation evidence. Still needed: Owner-approved role roster and redacted access-control evidence for only the named identities, roles, MFA state, expiry, and revocation path. [C] [A] | **Owner decision + target-dependent.** PO, OP; IR where required. | Compare the approved roster to read-only access metadata; keep personal details out of the repository. No login as another person, role changes, or access revocation during TG-04. Stop on an unapproved identity or excessive access. |
| **ISO-11 — PARTIAL** | Synthetic CLI smoke conditions were recorded; hosted data/fixture inventory is absent. Still needed: approved synthetic-only deployment/seed manifest and redacted evidence that the scoped target contains only approved synthetic fixtures. [C] [D] | Repository fixture conventions are **Repository-only**; actual target contents are **Target-dependent**. PO, OP, IR. | Use a bounded, pre-agreed synthetic inventory or owner/operator attestation with traceable evidence; do not dump tables or inspect unrelated records. Stop if real, personal, source, or unclassified data is encountered. |
| **ISO-12 — NOT VERIFIED** | No target-level proof for email, notifications, or outbound integrations. Still needed: complete integration inventory and redacted effective disabled/sink-only settings; any test sink must be owner-controlled and explicitly approved. [C] [T2] | Repository wiring is **Repository-only**; effective target state is **Target-dependent**. PO, OP, IR. | Read-only settings review; no message, webhook, or external delivery. If config cannot prove safe suppression, leave blocked rather than send a test message. |
| **ISO-13 — PARTIAL** | Repository/local-CI logging controls are documented; hosted paths, access, retention, forwarding, and backup copies are unknown. Still needed: redacted log destination/access/retention/forwarding policy and proof of redaction on synthetic-only evidence. [C] [T2] | Repository controls are **Repository-only**; hosted logging is **Target-dependent**. OP, IR. | Review policy/metadata and, only if approved, a synthetic marker with no sensitive payload. No broad log exports or real-user log inspection. Stop if logs expose secrets/personal data or access scope is unclear. |
| **ISO-14 — PARTIAL** | Weekly backups are an accepted current-stage policy, not proof of V2 backup separation. Still needed: read-only evidence of V2-only backup source/destination, access boundary, encryption, and retention metadata. [C] [A] | Existing frequency decision is accepted; technical boundary is **Target-dependent**. PO, OP, IR. | Inspect redacted backup policy/metadata only. No backup creation, download, restore, rollback, or recovery rehearsal; those require a separate Owner-approved recovery scope. Stop if evidence requires handling backup contents or secrets. |
| **ISO-15 — NOT RUN** | No controlled negative isolation check has been performed. Still needed: effective boundary/resource mappings and, if safe, an Owner-controlled synthetic deny-canary outside V2's allowed boundary. The canary must not be V1, production, or shared infrastructure. [C] | **Target-dependent** and separately authorized. PO, OP, IR. | Attempt only the exact denied action against the named synthetic canary. Never probe V1, production, shared, or unapproved resources. No general network/port/DNS scan. If no safe isolated canary and expected denial are defined, do not test; remain blocked. |
| **ISO-16 — NOT RECEIVED** | No independent review of target-isolation evidence exists. Still needed: written review of the proposed isolation design/evidence plan before target checks, then findings/disposition against collected evidence. [C] [A] | **Owner decision** to appoint; reviewer work is target-evidence-dependent. PO, IR. | Verify reviewer qualification/independence and written acceptance of the limited scope; reviewer records findings and unresolved issues. Stop before target checks if the required review is absent. This does not close M3-11-03. |
| **ISO-17 — NOT RECEIVED** | No activity-specific human role acceptances are recorded. Still needed: Owner-approved role matrix and safe written acceptance references for each required person, with authority, competence, availability, and any role-combination decision. [C] [A] | **Owner decision-only** for role selection/acceptance. PO; named OP, IR, and ST as applicable. | Check the activity matrix and acceptance references before authorization. Do not infer appointments or require the historical nine-role template wholesale. Stop if a required person/authority is absent. |
| **ISO-18 — NOT ACCEPTED** | No dated acceptance of a fully evidenced exact environment and residual risks exists. Still needed: final Owner decision tied to the complete ISO evidence set, reviewer findings, unresolved limitations, and exact target identity. [C] [A] | **Owner decision-only after evidence.** PO; IR provides reviewed evidence. | PO records accept/reject and residual risk only after every applicable criterion is verified. Any unresolved/partial item or unsafe result blocks acceptance; this is not charter approval. |

## 4. Activity-specific role and acceptance package

Before any target action, the Owner must approve a role matrix for the exact proposed activity. It must name the human OP, identify whether IR is required, designate ST and escalation coverage, and document any permitted role combination. Each assigned person must accept in writing with relevant authority, competence, and availability. Keep private contact details outside repository records; link only to safe acceptance references.

The Owner is the decision-maker, not automatically the operator. The assistant is neither an operator nor an independent reviewer. The 2025-11-25 amendment remains controlling: the nine-role template is not a blanket prerequisite. Recovery owner/RPO/RTO decisions are excluded unless separately scoped and authorized.

## 5. Proposed bounded non-destructive verification plan

**Plan state:** DRAFT FOR OWNER/REVIEWER APPROVAL — NOT EXECUTED. Every step requires a completed exact-scope authorization and the charter's pre-access boundary evidence. If an app-level target is absent, its app checks remain blocked; do not create or deploy one.

### Preflight and evidence handling

1. Confirm signed authorization, exact V2 target/resource identifiers, owner-approved role matrix, access expiry, test window, zero/approved cost, reviewer preflight, and stop/escalation contact. Reconcile the approved targets and paths before the first request.
2. Confirm enough redacted, current boundary evidence exists to avoid risk to V1/shared/production. If not, stop before target access.
3. Use a human OP and an approved secure method. Record only date/time, environment ID, operator role, exact method/path, status/result, reviewer, and residual risk. Do not save credentials, response bodies containing secrets/data, hashes, tokens, connection strings, or personal data.

### Finite checks, only if individually included in the authorization

| Check | Proposed action and expected evidence | Limit / stop rule |
|---|---|---|
| A. Resource/runtime metadata | Read-only review of the named V2 resource inventory, effective runtime, document-root/app mapping, and redacted state-store/network/backup settings. | One pre-agreed metadata review per named resource; no edits. Stop if identity differs, secrets are exposed, or mapping is uncertain. |
| B. Private ingress | Up to five single-attempt HTTP `GET` requests to exact Owner-approved paths only: unauthenticated base path, one harmless static path, direct private-file denial path, one authenticated harmless path, and one existing read-only health/app path if deployed. Expected outcomes are challenge/denial for unauthenticated/private paths and only the approved harmless response for authenticated/app checks. | No discovery, crawling, parallelism, retries, or arbitrary query strings. Do not retain response bodies. For the private-file check, proceed only if IR approves a status/headers-only method that cannot display or persist a body; otherwise skip and leave ISO-08 partial. Stop on unexpected content, redirect, status, or possible exposure. |
| C. Application/database readiness | If separately authorized, make one application-level read-only readiness check against the named V2 database. A read-only `SELECT 1` may be named as an alternative only with explicit database-action authorization. | No database console, credential display, data query, writes, schema operations, or migrations. Stop on wrong database identity, unexpected data, or any request to expand permissions. |
| D. Storage and state stores | Review named resource/path/namespace metadata and redacted effective configuration; inspect only approved session-cookie attributes with values redacted. | No uploads, file writes/deletes, cache/session mutations, queue jobs, or inspection of other users' state. Stop if a write or access to unrelated state is required. |
| E. Data, integrations, logs, backup | Review the approved synthetic fixture manifest, redacted effective integration/logging/backup metadata, and ownership/access/retention boundaries. | No table dumps, message/webhook sends, arbitrary log exports, backup creation/download, restore, or real-data access. Stop if synthetic-only scope or secret/data redaction cannot be established. |
| F. Negative isolation | If a safe, Owner-controlled synthetic deny-canary outside V2's allowed boundary and its expected denial are explicitly identified, perform only that one bounded check and capture status/result metadata. The canary must not be V1, production, or shared infrastructure. | Never address V1, production, shared, or unapproved resources. No general network/port/DNS scan. If no isolated canary or safe expected result exists, do not run and keep ISO-15 NOT RUN. |
| G. Review and disposition | IR reviews the evidence map, test log, failures, and residual risks; PO records dated accept/reject for the exact environment. | No gate pass from partial results. Any unresolved applicable item, unsafe result, or missing acceptance leaves TG-04 BLOCKED. |

### Exclusions

No V1/production access; no real/source/personal data; no credentials or secret values; no deployment/upload/provisioning/configuration change; no migrations or database writes; no broad scans or penetration testing; no email/webhook delivery; no queue dispatch; no backup/restore/rollback; no additional spend; no release, pilot, or production decision. Any excluded action requires its own Owner decision and authorization.

## 6. Draft exact-scope authorization request — NOT AUTHORIZATION

This is a preparation template only. It must be completed and approved in the authoritative M3-11-05 register before any target access. Blank fields mean **not authorized**. No permission is implied by charter or TG-04-R acceptance.

**Request title:** TG-04 target-isolation evidence checks
**Request status:** DRAFT — NOT SUBMITTED / NOT APPROVED
**Owner / accountable approver:** `[name or safe role reference; approval reference/date]`
**Purpose and ISO items:** `[specific ISO IDs and evidence questions; exclude unrelated review]`
**Provider / account / project:** `[exact identifiers, redacted safely but sufficient to distinguish resources]`
**Exact target and resources:** `[V2 base URL/path, app/runtime, database resource identifier if applicable, storage/state/log/backup resources]`
**Boundary statement:** `[evidence that target/resources are V2-only and do not touch V1/shared/production; otherwise stop before access]`
**Permitted actions:** `[select and enumerate only checks A–G from §5; exact paths, resources, methods, expected results, and one-attempt limits]`
**Prohibited actions:** `[all exclusions in §5; no implicit privilege to add actions]`
**Named human operator / identity:** `[person, role, authority, access method, access expiry]`
**Independent reviewer:** `[name/safe reference, qualification/independence evidence, preflight and final review responsibility]`
**Activity role matrix / stop authority:** `[PO, OP, IR if required, ST, escalation contact; acceptances and role combinations]`
**Data scope:** `Synthetic-only; no real, source, production, or personal data.`
**Network destinations / canary:** `[exact controlled synthetic endpoint, if any; otherwise none]`
**Window and rate limits:** `[start/end with timezone; maximum five HTTP GETs as applicable; no retries; other exact check limits]`
**Cost ceiling:** `[zero unless separately Owner-approved; current no-additional-spend decision remains in force]`
**Evidence/redaction and retention:** `[fields, secure collection/storage, reviewer access, retention/deletion; never retain secrets or response bodies]`
**Stop/incident procedure:** `[triggers, who stops, escalation route, safe evidence handling; no rollback/change authority]`
**Pre-access evidence attached:** `[current resource inventory, isolation proof, approved plan, reviewer preflight]`
**Approvals:** `[Owner approval/date] [required role acceptances] [reviewer preflight/date]`

The completed request must be tied to the exact target and activity. Any change to target, path, identity, method, cost, data, or time window requires amendment and re-approval before action.

## 7. Final readiness decision checklist

The Owner and reviewer use this checklist immediately before deciding whether a later target-dependent phase may begin. A `NO`, `UNKNOWN`, or missing artifact means **DO NOT START**.

| Gate question | Required result |
|---|---|
| Is the approved charter and TG-04-R acceptance reference recorded? | YES; charter approval only is distinguished from target authorization. |
| Is the exact V2-only target/resource inventory current and sufficiently evidenced before access? | YES; no ambiguity or V1/shared/production risk. |
| Is the exact M3-11-05 request complete, signed, time-bounded, and limited to named actions/resources? | YES; not expired; no implied actions. |
| Has the Owner approved the activity-specific role matrix and received required written acceptances? | YES; named OP and ST, IR where required, no assumed nine-role roster. |
| Has the qualified reviewer completed the required pre-access review of isolation evidence and plan? | YES, where required by ISO-16/charter. |
| Are all exact paths, checks, expected outcomes, one-attempt limits, and allowed evidence capture listed? | YES; no discovery, retries, or unrestricted testing. |
| Are synthetic-only scope, secret redaction, evidence handling, retention, and escalation defined? | YES; no credentials, secrets, or personal data recorded. |
| Are excluded changes, database writes, deployment, backups, and V1/production access expressly prohibited? | YES; no separate activity is inferred. |
| Can each check stop safely on unexpected output or uncertain isolation? | YES; stop authority and escalation are available for the full window. |
| Has the Owner separately approved any cost, external service, or action outside the current no-spend boundary? | YES if applicable; otherwise none is used. |

Only if every applicable answer is YES may the Owner issue/confirm the separate exact-scope authorization and decide whether the next phase may begin. This checklist does not itself authorize or start that phase.

## 8. Stop conditions and next agenda

Stop before any request or action if target identity or V2-only isolation is uncertain; a resource may be shared with V1/production; exact authorization or a required acceptance/review is absent or expired; a result could expose private files, credentials, secrets, or real data; a check exceeds the named scope/limit; a write/configuration/deployment is needed; or no safe expected result and escalation route exist. Record only the fact of the stop and a redacted explanation; do not investigate beyond scope.

**Recommended next agenda:** Owner review this preparation package; resolve exact target identity and pre-access isolation evidence; appoint/accept only required activity-specific roles; obtain reviewer preflight; then complete the M3-11-05 authorization request. Reassess readiness from the checklist. Do not access or test the target unless the Owner separately approves the completed exact-scope request.

## 9. Evidence references reused

- [TG-04 charter](M3_TG-04_PRIVATE_V2_TARGET_ISOLATION_VERIFICATION_CHARTER_PROPOSED_2026-11-27.md) and [TG-04-R readiness record](M3_TG-04-R_REPOSITORY_ONLY_READINESS_2026-11-27.md).
- [TG-01](M3_FINAL_STAGE_1_TARGET_AND_ENVIRONMENT_DEFINITION_2026-11-25.md), [TG-02](M3_TG-02_ISOLATION_AND_CONFIGURATION_RECONCILIATION_2026-11-27.md), [TG-03](M3_TG-03_SECURITY_AND_ACCESS_CONTROL_RECONCILIATION_2026-11-27.md), [TG-P](M3_TG-P_REMAINING_TECHNICAL_PREREQUISITE_CONSOLIDATION_2026-11-27.md), and [TG-A](M3_TG-A_AUTHORIZATION_AND_OWNER_ACCEPTANCE_RECONCILIATION_2026-11-27.md).
- [M3-11-05 ISO checklist](M3-11-05_ISOLATION_EVIDENCE_CHECKLIST_2026-11-17.md), [authorization/evidence register](M3-11-05_ENVIRONMENT_AUTHORIZATION_AND_EVIDENCE_REGISTER_2026-11-17.md), [historical status/handoff](M3-11-05_STATUS_AND_HANDOFF_2026-11-17.md), [historical PHP/database evidence](M3-11-05D_HOSTINGER_PHP_AND_DEDICATED_DATABASE_EVIDENCE_2026-11-18.md), [role acceptance register](M3-11-04_ROLE_ACCEPTANCE_AND_COVERAGE_REGISTER_2026-11-17.md), [Owner-led operations disposition](M3-11-04_OWNER_LED_PRIVATE_DEVELOPMENT_OPERATIONS_DISPOSITION_2026-11-18.md), and [recovery evidence register](M3-11-06_RECOVERY_REHEARSAL_EVIDENCE_REGISTER_2026-11-17.md).

[C]: M3-11-05_ISOLATION_EVIDENCE_CHECKLIST_2026-11-17.md
[E]: M3-11-05_STATUS_AND_HANDOFF_2026-11-17.md
[D]: M3-11-05D_HOSTINGER_PHP_AND_DEDICATED_DATABASE_EVIDENCE_2026-11-18.md
[T1]: M3_FINAL_STAGE_1_TARGET_AND_ENVIRONMENT_DEFINITION_2026-11-25.md
[T2]: M3_TG-02_ISOLATION_AND_CONFIGURATION_RECONCILIATION_2026-11-27.md
[A]: M3_TG-A_AUTHORIZATION_AND_OWNER_ACCEPTANCE_RECONCILIATION_2026-11-27.md
