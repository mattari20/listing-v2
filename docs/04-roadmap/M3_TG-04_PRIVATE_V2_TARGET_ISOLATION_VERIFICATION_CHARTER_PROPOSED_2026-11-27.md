# M3 TG-04 — Private V2 Target Isolation Verification Charter (Proposed)

**Status: APPROVED BY PRODUCT OWNER — 2026-11-28.** The Product Owner approved this exact charter draft. This approval covers the charter and documentary readiness only; it grants no target access, testing, provisioning, configuration, external engagement, or other operational authority.

**Historical status:** This charter was presented as NOT APPROVED before the Product Owner's decision recorded above. That draft status is preserved here as history and is superseded by the dated approval.

**Revision date:** 2026-11-28

**Execution status:** TG-04 target-dependent work is **NOT STARTED**. Target isolation remains unresolved; the exact-scope authorization has not been approved.

## 1. Purpose and objectives

TG-04 defines a bounded way to evaluate, using attributable evidence, whether one private V2 target and its identified resources are isolated from V1, production, and unrelated/shared resources for the M3-11-05 acceptance purpose.

The objectives are to:

- Reconcile the existing ISO-01–ISO-18 checklist against evidence for one specifically identified target.
- Establish evidence of target identity, resource boundaries, access restrictions, and safe handling of synthetic-only data.
- Record gaps, partial evidence, failed checks, risks, and limitations without inferring that unverified controls work.
- Present the evidence and findings to the Product Owner for review and an explicit accept/reject disposition.

TG-04 does not provide a security certification, legal opinion, privacy impact assessment, accessibility conformance result, or release approval. Product Owner review is the sole project acceptance review; no independent reviewer or external assurance is a TG-04 gate.

## 2. Exact proposed scope

The proposed target is **one private V2 acceptance target and only the resources named in a future, separately approved M3-11-05 authorization**. The exact provider/account/project, application/runtime, database, storage, state stores, network boundaries, and identities are currently unresolved. The historical Hostinger folder/database candidate is documentary context only and is not an approved or verified TG-04 target.

The proposed verification is limited to non-destructive evidence collection and pre-approved checks needed to assess ISO-01–ISO-18. A check is permitted only when its target, method, identity, expected result, evidence capture, and stop condition are named in the separate authorization and approved test plan.

This charter has two phases:

1. **Scope and readiness review:** Product Owner review of this charter, the existing ISO checklist/evidence register, exact target/resource inventory, pre-access isolation evidence, activity-specific role acceptances, authorization request, and proposed test/evidence plan. This phase does not access a target.
2. **Conditional target verification:** Only after every target-phase entry criterion is satisfied, perform only the authorized, non-destructive checks and record results in the existing ISO checklist/evidence register. This phase is not authorized by this draft.

TG-04 reuses TG-01, TG-02, TG-03, TG-P, TG-A, the M3-11-05 authorization/evidence register, and the ISO checklist. It does not repeat completed repository reviews or create a second evidence system.

## 3. In-scope and out-of-scope activities

### In scope

- Documentary review of existing, relevant M3 target and isolation evidence.
- Recording the exact proposed target and its complete resource boundary before access is considered.
- Mapping ISO-01–ISO-18 to current evidence, a planned authorized check, a blocker, or a justified not-applicable disposition.
- If separately authorized, collecting redacted evidence and running only approved non-destructive checks against the named V2 target and controlled synthetic resources.
- Recording findings, limitations, residual risks, and the Product Owner's dated disposition.

### Out of scope

- Any target access, request, test, provisioning, deployment, configuration/file change, code change, migration, schema/database write, backup access, restore, rollback, or remediation.
- Access to V1, production, live data, shared resources, secrets, personal data, or unapproved endpoints.
- Penetration testing, vulnerability scanning, broader security assessment, legal/privacy/safeguarding assessment, accessibility testing, or WCAG conformance assessment.
- External reviewer recruitment/contact, independent assurance, external evidence sharing, or engagement.
- Release-candidate approval, go/no-go, pilot, public launch, production activity, or recovery acceptance.
- New hosting spend, vendor/service activation, or scope expansion. Any such proposal requires separate Product Owner decision and authorization; the accepted Q4 PKR 0 reviewer-fee ceiling and priority order are unchanged.

## 4. Entry criteria

### Scope and readiness review

Before treating the draft as the active TG-04 charter:

1. The Product Owner reviews and approves the exact objectives, scope, deliverables, exclusions, exit criteria, and stop conditions in this document. **This criterion is not satisfied by this draft.**
2. The current ISO checklist and authorization register are the records of reference; historical evidence is accurately labelled partial, missing, or unverified.
3. A target/resource inventory is prepared from existing or separately authorized information, with unresolved identity and isolation facts clearly listed. No target is assumed from the historical candidate description.

### Conditional target verification

Before the first target request, login, file operation, or other access:

1. A separate exact-scope authorization is explicitly approved by the Product Owner in the existing M3-11-05 authorization register. It identifies the provider/account/project, each resource and boundary, named identities and access expiry, synthetic data scope, permitted and prohibited actions, cost, date/window, evidence/redaction method, accountable human owners, and stop/rollback authority.
2. The exact target and resource inventory are known. Sufficient pre-access evidence must show that authorized checks can avoid V1, production, and unrelated/shared resources. If this cannot be established, no target access occurs.
3. The Product Owner approves the activity-specific role/owner matrix. Only roles necessary for this bounded activity are included; their authority, competence where relevant, availability, and written acceptance are recorded. No blanket nine-role roster or reviewer role is inferred.
4. A written test plan enumerates every permitted request/check, identity, expected result, evidence method, rate/impact boundary, and stop/escalation condition.
5. The evidence/redaction plan excludes secrets, credentials, tokens, private keys, connection strings, personal data, and real/source/production records. Synthetic fixtures or controlled synthetic endpoints are used where data or negative checks are needed.
6. Any requested configuration change, provisioning, new spend, or external service is excluded from this charter and requires its own separate decision and authorization.

None of these criteria authorizes work by itself. **At present, the exact target, full isolation evidence, and target-specific authorization are unresolved; target-dependent work remains unauthorized.**

## 5. Exit and acceptance criteria

### Scope and readiness review exit

This phase is complete only when:

- The Product Owner has recorded approval of the charter scope, or has returned it for revision/rejected it.
- The proposed target/resources, evidence sources, missing facts, role/owner needs, authorization fields, and test plan are explicitly mapped; unresolved information is labelled unresolved.
- No target access or testing is represented as performed or authorized.

### TG-04 target-isolation exit

TG-04 may be presented for Product Owner acceptance only when:

- A valid, exact-scope authorization and approved test plan cover all target actions actually performed; activity logs confirm the named identity and approved window.
- Each ISO-01–ISO-18 item has a dated record, target/resource identifier, source or method, result, responsible human, evidence reference, limitation/risk, and Product Owner disposition.
- Every applicable isolation item is supported by current attributable evidence and marked **VERIFIED**. An item may be **NOT APPLICABLE** only with a written rationale and explicit Product Owner acceptance. Any **PARTIAL**, **NOT VERIFIED**, **NOT RUN**, **NOT RECEIVED**, or otherwise unsupported applicable item blocks TG-04 acceptance.
- ISO-16 records the Product Owner's evaluation and disposition of relevant security/isolation evidence; it is not an independent assurance claim.
- ISO-17 contains only the activity-specific human role acceptances approved for the scope. ISO-18 records the Product Owner's explicit decision on the exact environment and residual risks.
- No prohibited access, real-data use, secret exposure, unapproved change, scope expansion, or unapproved spend occurred.

If a target is unavailable, authorization is incomplete, evidence is insufficient, or a check is unsafe, the result is **BLOCKED / NOT ACCEPTED** with the gap recorded. No partial result is presented as environment acceptance. Product Owner approval of TG-04 would close only the defined isolation evidence gate; it would not accept separate security, privacy/legal, safeguarding, accessibility, recovery, release, or production gates.

## 6. Required evidence and recording method

Use the existing [M3-11-05 authorization and evidence register](M3-11-05_ENVIRONMENT_AUTHORIZATION_AND_EVIDENCE_REGISTER_2026-11-17.md) and [ISO-01–ISO-18 isolation checklist](M3-11-05_ISOLATION_EVIDENCE_CHECKLIST_2026-11-17.md). Do not create a parallel log or checklist.

For each checklist item, record the evidence reference, date/time, exact target/resource identifier, responsible human, method/check, expected and observed result, status, limitation/risk, and Product Owner disposition where review applies. Store evidence in the already designated owner-controlled confidential location where needed; commit only safe redacted references and synthetic-safe facts. Never place credentials, secret values, hashes/tokens, personal or real/source data in the repository.

Acceptable methods may include review of provider/resource records and configuration evidence, and—only with separate authorization—specific non-destructive checks against the named target or controlled synthetic endpoint. A repository setting, historical CLI check, screenshot without traceable resource/method, or CI result alone does not prove hosted isolation. No evidence has been collected for TG-04 target verification by this draft.

## 7. Technical, security, privacy, legal, safeguarding, and accessibility boundaries

- **Technical/security:** Evaluate only the isolation boundaries in ISO-01–ISO-18: target, runtime, database, storage/state stores, secrets, ingress/egress, identities, integrations, logs, backups, and safe negative checks. Use least privilege and non-destructive methods. No vulnerability/penetration testing is included.
- **Privacy:** Use synthetic-only data. Minimize and redact captured configuration and identity information; do not expose secret values or personal data. Record data-flow and retention uncertainties as open findings.
- **Legal/compliance:** This gate does not determine applicable law, provide legal advice, or claim compliance. Any unresolved legal or contractual question is recorded for the Product Owner and remains open as appropriate.
- **Safeguarding:** No child-directed activity, child participation, or child data is in scope. Preserve existing safeguarding decisions and exclusions; do not infer that this gate is a safeguarding assessment.
- **Accessibility:** Accessibility testing and WCAG conformance are outside TG-04. Existing accessibility evidence and gaps remain under their own scope and Product Owner review.
- **Q3/Q4:** Preserve Q3's technically enforced and verified 18+ launch prerequisite without treating it as completed by TG-04. Preserve Q4's PKR 0 reviewer-fee ceiling and priority order; TG-04 authorizes no fee or engagement.

## 8. Target/environment isolation requirements

Before access, identify the exact V2-only environment and all in-scope resources and show sufficient boundaries to avoid V1/production/shared-resource impact. Review evidence for account/project ownership; runtime and web-root; database and credentials; storage; cache/session/queue; secrets; ingress and egress; identity, privilege, and expiry; synthetic-only data; email/integrations; logs/telemetry; and backup destinations.

Any approved negative check must use a controlled synthetic endpoint/resource and must not probe V1 or production. If the boundary, target identity, access path, or impact of a check is uncertain, do not perform it. Historical owner-provided observations remain historical/partial unless current evidence verifies the exact target and configuration.

## 9. Authorization boundaries and prerequisites

This draft and any later charter approval authorize **no** Hostinger/hPanel, production, V1, database, HTTP, filesystem, backup, account, or target access; no test; and no change. Any target-dependent activity requires a new, complete, exact-scope Product Owner authorization before it begins. The narrow historical CLI authorization is not reusable. Charter approval and target-action authorization are separate decisions. External contact, evidence sharing, reviewer engagement, deployment, provisioning, configuration changes, and spending remain outside this scope.

## 10. Risk and limitation recording

Record each issue in the existing evidence register or linked owner-controlled risk/evidence record with: identifier; affected ISO item/resource; observed fact and source; confidence/status; potential impact; known limitation; required next evidence or remediation; accountable owner (if assigned); and Product Owner disposition/date. Do not invent a cause, risk acceptance, role owner, or remediation. Unresolved or accepted risks remain visible and do not change an evidence status to **VERIFIED**.

## 11. Product Owner review and disposition process

The Product Owner is the sole review and acceptance authority. The review packet will present the approved scope and authorization, checklist status, evidence references, test log, findings, limitations, risks, and any unperformed/unsafe checks. For each finding or applicable ISO item, the Product Owner records **ACCEPT**, **REJECT**, **REMEDIATE/REASSESS**, or **UNRESOLVED/BLOCKED**, with rationale and date. The Product Owner determines whether evidence supports acceptance; this disposition is not described as independent verification or professional certification. No gate closes by silence, a draft, or automated results alone.

## 12. Stop conditions

Do not start target activity, or stop it immediately, if:

- Exact authorization, target identity, resource boundary, scope, expiry/window, or required role acceptance is absent or ambiguous.
- Evidence is insufficient to prevent V1, production, or shared-resource impact.
- A request could expose real data or secrets, write/change state, incur unapproved cost, or reach an unapproved external endpoint.
- A check differs from the approved plan, the target behaves unexpectedly, a security/privacy incident is suspected, or the evidence cannot be safely captured/redacted.
- Any person asks to expand scope, perform remediation/configuration, or use an unapproved identity or resource.

Stop without attempting recovery or remediation unless a separate authorization explicitly covers it. Preserve safe evidence of the stop, notify the named accountable owner and Product Owner through the approved channel, and record the blocker.

## 13. Proposed TG-04 acceptance checklist

### Charter/scope decision

- [ ] Product Owner reviewed and explicitly approved, rejected, or returned this exact charter draft; decision reference/date recorded.
- [ ] One exact proposed target/resource boundary is named, or target identity remains clearly marked unresolved.
- [ ] In-scope/out-of-scope activities, objective entry/exit criteria, evidence method, risks, and stop conditions are clear.
- [ ] Q3/Q4 and the owner-only review model are preserved; no independent-review dependency is included.
- [ ] Target access/testing remains unauthorized until separate exact-scope authorization is approved.

### Before any target action (all required)

- [ ] Exact-scope authorization complete and explicitly approved in the existing M3-11-05 register.
- [ ] Pre-access evidence is sufficient to avoid V1/production/shared-resource impact.
- [ ] Activity-specific accountable role/owner acceptances recorded; no reviewer requirement inferred.
- [ ] Non-destructive test plan and redaction/evidence plan approved; synthetic-only data specified.
- [ ] Named time window, identities/expiry, cost decision, stop/escalation path, and prohibited actions recorded.

### Before TG-04 gate acceptance

- [ ] ISO-01–ISO-18 statuses and evidence references complete; all applicable items VERIFIED, with each NOT APPLICABLE rationale expressly accepted by the Product Owner.
- [ ] Every executed action matches the authorization and test log; no prohibited access or change occurred.
- [ ] Findings, unresolved facts, limitations, residual risks, and unperformed checks are recorded without false completion.
- [ ] Product Owner disposition is explicit and dated for the exact target and residual risks.
- [ ] Separate M3-11 gates remain separate; no release, launch, recovery, legal, privacy, safeguarding, security, or accessibility acceptance is inferred.

**Current disposition:** Proposed charter only; **NOT APPROVED**. TG-04 target verification remains **NOT STARTED / NOT AUTHORIZED**. Target identity/isolation evidence and exact-scope authorization remain unresolved.
