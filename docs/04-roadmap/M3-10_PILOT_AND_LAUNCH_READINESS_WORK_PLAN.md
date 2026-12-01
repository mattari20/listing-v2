# M3-10 — Pilot and Launch Readiness Work Plan

**Project:** eStudent Institutes V2  
**Repository:** `mattari20/listing-v2`  
**Original planning baseline:** `60690f56ac1776a8320e5dffc70adf961b0219ca`  
**Latest reconciled main (2026-11-17):** `f7d83bda86430017885026c4069109d2ad6ce7fa`  
**Authorization:** Product Owner explicitly authorized moving into M3-10 on 2026-11-16  
**Current disposition:** M10-01 bounded synthetic readiness charter ACCEPTED and amended by the Product Owner on 2026-12-01; the exercise is limited to zero participants and one university profile review/correction workflow in local/synthetic CI. No human pilot is authorized; overall pilot readiness remains NOT ACCEPTED.
**Next step:** M10-06 — Pilot acceptance and launch recommendation. M10-05 has documented synthetic/local procedures and historical local regression evidence; fresh execution is unavailable in this environment, and operational recovery remains unverified and unauthorized.

## 1. Purpose and interpretation of authorization

M3-10 prepares a bounded pilot and a defensible go/no-go decision. The Product Owner's authorization to move into M3-10 authorizes readiness planning, project-document reconciliation and synthetic-only local/CI/tabletop work within existing controls. It does **not** approve a pilot cohort, participant recruitment, student research, personal or institutional data processing, external-source access, public UGC/reviews, moderation activation, hosted preview, production access, deployment, launch or spend.

The roadmap requires the pilot's scope, participants, data and operational safeguards to be separately approved before the pilot is prepared or conducted. No such approvals are inferred from the M3-10 agenda authorization.

## 2. Binding boundaries

- V2 only. Do not inspect, use, copy, adapt or connect to V1 code, schema, data, systems or operations.
- Synthetic and fictional fixtures only for current work. No real student, guardian, staff, provider, institution or source records.
- No student interviews, surveys, recruitment or outreach during construction. Existing research instruments remain inactive.
- No real participants, participant contact, consent collection or human usability/research sessions are authorized by this work plan.
- No minors or vulnerable-user participation is approved. No age/identity documents or student-status proof may be collected.
- No external-source access, scraping, bulk download, permission requests, source ingestion, connector activation or AI/model service use.
- Public UGC, reviews, ratings, reporting and public moderation remain disabled. Reviews remain post-launch only. M3-08's internal synthetic moderation workflow is not a live moderation operation.
- Deeni Madaris remains default-OFF and must have zero public exposure across all public surfaces and side channels.
- No production/Hostinger/hPanel/live database access, deployment, release, URL cutover, hosted pilot or launch.
- No new dependency, vendor, external service, procurement or spend.
- No unapproved legal interpretation, numeric SLO, RPO/RTO, retention period, pilot success threshold or budget is to be represented as settled.
- Existing tests and controls must not be weakened. Exact-head CI and documentation validation remain required for every PR.
- ChatGPT is not an independent security, legal, privacy, safeguarding or operations approver and cannot assume accountable human staffing.

## 3. M3-10 package breakdown

| Package | Work | Deliverable | Current status |
|---|---|---|---|
| M10-01 | Pilot charter and scope boundary | Pilot charter template, decision fields, in/out scope and stop conditions | Bounded synthetic readiness charter ACCEPTED by Product Owner 2026-11-30; no human pilot authorized |
| M10-02 | Participants, eligibility and safeguarding | Participant/data minimization matrix, consent and safeguarding review gates; no recruitment | CLOSED — PARTICIPANT ACTIVITY DEFERRED / SAFEGUARDS DOCUMENTED; human activity remains blocked |
| M10-03 | Data, sources and privacy | Data inventory template, source-rights checks, retention/deletion and synthetic default | PARTIALLY VERIFIED — synthetic-only controls and gate documentation exist; comprehensive retention/deletion and any real/source use remain unverified/not approved |
| M10-04 | Support, moderation and operational ownership | Role/coverage matrix, support escalation design and moderation boundary | Blocked: accountable operations/moderation owners and staffing not assigned |
| M10-05 | Incident, continuity, backup and rollback | Severity/stop matrix, tabletop scripts, recovery/rollback checklist | PARTIALLY VERIFIED — synthetic/local procedures and historical tests exist; no fresh test run, staffed incident response, hosted recovery or approved RPO/RTO |
| M10-06 | Pilot acceptance and launch recommendation | Defect/exception log, acceptance report and go/no-go template | Template can be prepared; acceptance and launch recommendation cannot yet be issued |

These are planning work packages, not permission to implement live-facing features or begin fieldwork.

## 4. Pilot charter — decisions required before a pilot can be approved

| Decision | Required owner input / evidence | Current disposition |
|---|---|---|
| Pilot purpose and hypotheses | Specific user problem, what the pilot must validate, and what it will not validate | OPEN — not selected |
| Pilot type | Synthetic-only rehearsal, non-production usability activity, or data-bearing pilot; describe exact boundary | OPEN — no type approved |
| Geography and institution scope | Province/district/city, provider categories and inclusion/exclusion rules | OPEN — no cohort selected |
| Product surfaces | Exact pages, workflows, roles and capabilities to be exposed | OPEN — no pilot surface approved |
| Participants | Participant categories, number, eligibility, recruitment method and withdrawal route | NOT APPROVED — no recruitment or contact |
| Minors / vulnerable users | Qualified safeguarding assessment, eligibility controls and owner decision | NOT APPROVED — no minor participation |
| Data | Exact fields, source, sensitivity, purpose, collection method, storage, access, retention and deletion | SYNTHETIC ONLY by default; real data not approved |
| Source rights | Source-specific authority, permitted access/reuse method and written permission where required | RESEARCH ONLY / NOT APPROVED |
| Duration and dates | Start/end, support hours, review cadence and expiry | OPEN — no schedule |
| Success and stop thresholds | Owner-approved measurable thresholds, defect severity and tolerable exceptions | OPEN — no numeric thresholds inferred |
| Budget | One-time and recurring costs, including any hosting/vendor implications | NO NEW SPEND AUTHORIZED |
| Accountable operations | Named pilot owner, support owner, incident lead, security contact and backups | OPEN — no operational roster approved |
| Qualified reviews | Legal/privacy, child safeguarding and independent security review as applicable | REQUIRED; reviewers not assigned / approvals not evidenced |
| Exit and deletion | Closeout, participant communications if applicable, data export/deletion and access revocation | OPEN — no retention schedule approved |

### M10-01 bounded readiness charter decision — 2026-11-30

The Product Owner accepted the following M10-01 charter for a **bounded readiness exercise only**. This decision supersedes the pending M10-01 decision fields above for this exact synthetic scope. It is not approval of a human pilot or a waiver of another M3-10 gate.

| Charter field | Accepted decision |
|---|---|
| Purpose | Validate one synthetic university profile review/correction workflow. |
| Activity and cohort | Synthetic-only; zero participants. |
| Duration | 14 calendar days for the bounded readiness exercise only. Start/end dates were not specified and are not inferred here. |
| Success criteria | Relevant workflow tests pass; authorization and validation controls work; correction workflow is verified; no unintended publication occurs; and no unresolved critical defects remain. |
| Stop criteria | Scope or access-control failure, non-synthetic data, unintended exposure/publication, control failure, unapproved cost, or safety/privacy/security concerns. |
| Exit terms | Terminate the exercise, remove temporary synthetic data/accounts where applicable, disposition defects and document limitations. |
| Environment | Local/synthetic CI only. |
| Explicit exclusions | No hosted activity, human participation, real data, external-source activity or production activity. |

**Owner decision traceability:** Product Owner decision supplied in the project conversation on 2026-11-30. The decision accepts only the bounded readiness charter. No individual identity details are recorded. No participant, hosted, data-bearing, source, production, publication or spend authorization is inferred.

A pilot charter is not complete until every applicable row has an evidence-backed disposition and the Product Owner approves the exact bounded scope in writing.

## 5. Participants, privacy and safeguarding gates (M10-02)

**Current disposition:** participant activity is **DEFERRED**; the accepted M10-01 charter authorizes **zero participants** and synthetic local/CI work only. Recruitment, participant contact, participant testing, consent collection, observation, interviews, surveys and all other human activity are explicitly prohibited under the current charter. This section documents future prerequisites only; it does not approve a participant protocol, consent process, safeguarding plan, human role or activity.

| M10-02 topic | Current synthetic-only scope | Requirements if future human activity is proposed | Status |
|---|---|---|---|
| Eligibility and exclusion | No eligible participants because the cohort is zero. | Define a justified population, inclusion/exclusion criteria, eligibility verification that avoids unnecessary identity data, and a safe withdrawal route. Do not treat the prior adult-only Option B proposal as an approved protocol. | DEFERRED; future decision required. |
| Consent and informed participation | No consent is collected or requested. | Provide clear, accessible information on purpose, tasks, risks, data, recording (if any), voluntariness, contact/complaints and withdrawal; obtain informed consent before activity. Any consent form and process require applicable review and explicit Owner approval. | DEFERRED; no consent evidence exists or is claimed. |
| Withdrawal | No participants or withdrawal process are active. | Explain how a person can stop or withdraw without penalty, what happens to collected information, limits of withdrawal after aggregation/deletion, and how access and records are handled. | DEFERRED; future protocol required. |
| Support and complaints | No participant support channel or complaint handling is required or represented as staffed for the zero-participant exercise. | Name and obtain acceptance from a capable support contact and an escalation/complaint route before contact; state coverage and response expectations in the approved protocol. | BLOCKED for any participant activity; no assignment fabricated. |
| Safeguarding and escalation | Zero participants; no safeguarding event or response capacity is claimed. | Assess foreseeable harms and safe participation; define escalation, stop authority, response and referral route with qualified advice where needed; record Owner disposition. | DEFERRED for current scope; required before relevant future activity. |
| Privacy and data minimization | Synthetic fixtures only; no participant or personal data. | Specify purpose, necessity, exact fields, collection method, access, storage, retention/deletion and incident handling; collect only the minimum approved data. | DOCUMENTED as a future gate; no data-bearing activity authorized. |
| Minors and vulnerable participants | No participants; none are approved. | Exclude minors and vulnerable participants unless a future exact-scope proposal receives applicable qualified safeguarding/privacy advice, appropriate safeguards and explicit Owner approval. No age or identity evidence is collected under this charter. | NOT AUTHORIZED; no assessment or approval is claimed. |
| Roles and approvals | No human participant-facing roles are active or assigned by this decision. | Product Owner defines scope and records approval; each operational/support/safeguarding role must be named and accept duties; qualified legal/privacy or safeguarding advice is obtained where needed; applicable gates and separate activity authorization must pass before contact. | BLOCKED for any human activity; assignments/reviews absent. |

The accepted zero-participant decision is recorded in the M10-01 charter and Owner Decision Pack. It supports deferring participant-specific protocol execution; it does not resolve the pre-launch student-research deferral for future human research or approve M10-G02, M10-G05 or M10-G06 for human activity.

1. Do not revive or distribute the deferred student research instruments.
2. Do not recruit, contact, test, interview, survey or observe students or other participants under this agenda authorization.
3. If a future proposal includes people, first define the participant population, purpose, minimum sample, eligibility, recruitment channel, compensation (if any), consent/withdrawal process, support contact and complaint route.
4. Obtain qualified legal/privacy or safeguarding advice/evidence as applicable to the proposed population, jurisdiction, notices, lawful basis, age-related risk, consent and data lifecycle. Under the current Product Owner-only review model, the Product Owner considers the evidence and records the project disposition; no independent reviewer appointment is implied. The Owner must explicitly approve any applicable participant protocol before activity.
5. No minor participation is authorized by this plan. Do not infer an age threshold or substitute login for age, student status, attendance or affiliation proof.
6. Collect no identity documents, birth dates, student records, guardian records, phone numbers or other sensitive data merely to make a pilot convenient.
7. If no participant protocol is approved, the only permissible exercise remains synthetic-only local/CI or a non-human tabletop.

## 6. Data and source gates (M10-03)

The default dataset for any immediately permissible exercise is fabricated, deterministic synthetic data. A future data-bearing pilot requires a field-level inventory containing purpose, necessity, source/authority, access method, sensitivity, visibility, processor/location, access roles, retention, deletion, correction and export rules.

**Current M10-03 disposition:** synthetic-only local/synthetic CI. The fixed synthetic evidence path accepts metadata-only fixture references and rechecks the exact source authorization at processing and proposal submission. This does not establish source rights for any external source or a universal retention/deletion policy. The repository's current field-level inventory requirement applies before any future data-bearing activity; no real/personal/source data is approved by this work plan. See the M10-03 criterion assessment in the [Final Readiness Gate Reconciliation](M3-10_FINAL_READINESS_GATE_RECONCILIATION.md) for implemented, documented and unverified lifecycle controls.

For every external source, the source-specific M3-00 T07 G02–G04 gates must be approved for the exact fields, purpose, access method, period and environment. Public availability is not reuse permission. All candidate source families remain research-only unless a separate approval record says otherwise.

Before any real or personal data is used, require qualified privacy/legal review, safeguarding review where relevant, security review, an accountable data owner and explicit owner approval. No data-bearing pilot may start while these are missing.

## 7. Support, moderation and operational ownership (M10-04)

| Function | Minimum readiness evidence | Current status |
|---|---|---|
| Pilot accountability and stop authority | Named human accountable lead with accepted authority to suspend or terminate activity, availability and backup | NOT ESTABLISHED — no pilot operations role is assigned or accepted |
| User support and complaints | Named support owner; approved request/complaint channel; hours, response expectations, triage, escalation, closure and backup | NOT ESTABLISHED — no live support or complaint channel, service hours or response commitment |
| Technical operations | Named V2-only operator; access boundary, change authority, monitoring/escalation route and coverage | NOT ESTABLISHED — no operator or coverage accepted |
| Incident responsibility and escalation | Named incident lead and deputy; severity triage, notification route, response ownership and stop/suspension authority | DOCUMENTED as a future readiness requirement in §8; NOT ESTABLISHED operationally — no responder, deputy or approved notification route |
| Privacy/security escalation | Named accountable privacy/data and security contacts; intake, containment/escalation and decision authority | NOT ESTABLISHED — no owners or operational routes; qualified review is not evidenced |
| Safeguarding escalation | If relevant to a future scope, qualified owner, response protocol and safe referral route | NOT ESTABLISHED — no owner or route; no participant activity is authorized |
| Data/evidence issue handling | Named data owner with correction, withdrawal, retention/deletion authority; evidence issue triage and provenance-preserving disposition | NOT ESTABLISHED — no data owner or operational disposition route |
| Moderation and appeals | Only if separately authorized: trained independent moderators, conflict controls, abuse triage, escalation, appeal reviewer and coverage | NOT STAFFED / NOT ACTIVATED — public UGC, reviews, ratings, reports and public moderation remain outside scope |
| Operational coverage and accountability | Written role acceptance, availability, coverage/deputy, escalation and handoff evidence for each applicable duty | NOT ESTABLISHED — no accepted roster or coverage evidence |

No public review, rating, report intake, UGC or moderation activation is part of M3-10 readiness planning. If a later pilot requires any of these, it needs a separately authorized feature and operations scope, qualified review, staffing and acceptance tests before exposure.

The current project is owner-led and ChatGPT-assisted. This does not establish a staffed support desk, security on-call rotation, moderation team or accountable independent reviewer. No current support/incident route may be represented as staffed or available. Any future activity must identify a monitored intake route, triage owner, severity/response expectation, escalation/deputy and closure/recordkeeping process before activity; absent that evidence, the activity remains blocked. A critical safety, privacy, security, scope or exposure concern requires suspending the affected exercise and escalation through a pre-approved human route; no such operational route is currently established.

## 8. Incident, recovery and rollback readiness (M10-05)

### Severity and stop rules

- **Critical / immediate stop:** V1 access or interference; real personal data unexpectedly present; secret exposure; private or suppressed data publicly exposed; Deeni Madaris leakage; unauthorized source access; unexpected external network/API activity; unauthorized spend; production write/deployment; safety or safeguarding concern.
- **High / do not proceed:** unresolved high security/privacy defect; missing required reviewer; no accountable operator; failed restore evidence where data-bearing operation is proposed; unapproved scope or participant/data change.
- **Medium / disposition required:** material accessibility, usability, reliability, support or documentation defect. No severity may be waived silently.

On a critical trigger, stop the exercise, disable the affected synthetic workflow where possible, preserve minimal diagnostic evidence without secrets/personal data, notify the designated human owner through an already approved channel, and do not retry with broader permissions. No real incident notification or production containment is simulated by a tabletop.

### Current recovery evidence and limits

M3-09 Q05 proves a disposable local SQLite file-copy/restore exercise only. It does not prove Hostinger/MySQL/production backup, encryption, off-site retention, point-in-time recovery or disaster recovery. No RPO/RTO is approved. A future data-bearing pilot requires a V2-specific backup owner, access/encryption/retention/deletion decisions, isolated restore rehearsal, measured recovery evidence and proof that V1/shared resources cannot be affected. Those activities require separate environment and data authorization.

**M10-05 evidence status:** the repository contains this severity/stop matrix and a recovery/rollback checklist, plus the M3-09 Q06 synthetic CI triage, disposable SQLite recovery exercise and privacy-incident tabletop script. The feature tests exercise a temporary SQLite backup/restore with schema, synthetic-row, integrity and foreign-key checks; persisted conflict/publication rollback tests check human authorization, audit/outbox lineage and projection behavior; logging tests cover local logging configuration and bounded rotated-log cleanup. Recorded outcomes are historical and do not establish current-head execution in this worktree. No synthetic tabletop has been newly executed here, and no production or hosted recovery is authorized or evidenced.

### Rollback checklist for a future separately approved pilot

1. Confirm exact pilot build, configuration, data stores and affected surfaces.
2. Stop new pilot activity and revoke pilot-only access.
3. Preserve required audit/evidence records without retaining unnecessary personal data.
4. Restore only from a verified V2-specific recovery point into the approved V2 target.
5. Revert only the approved V2 artifact/configuration; never touch V1 or shared settings.
6. Verify public/private boundaries, Deeni Madaris default-OFF and core directory behavior.
7. Reconcile data changes, corrections, deletion obligations and unresolved incidents.
8. Obtain human owner sign-off before any resumption.

This is a design checklist, not a tested production rollback.

## 9. Pilot acceptance and launch recommendation (M10-06)

A future pilot acceptance report must record:
- Approved charter version and owner authorization.
- Exact participant/data/product-surface scope and exclusions.
- Required qualified review outcomes and expiry/conditions.
- Build SHA, environment identity, test/CI evidence and known limitations.
- Participant/support/incident/moderation ownership and coverage.
- Defects by severity, reproducibility, disposition and any owner-approved exception.
- Privacy, safeguarding, security, accessibility and data-quality outcomes.
- Backup/restore and rollback evidence appropriate to the approved environment.
- Success/stop threshold results against owner-approved targets.
- Data deletion/retention and access revocation evidence at closeout.
- Explicit go/no-go decision, decision owner and date.

**No launch recommendation can be issued now.** The required pilot scope, participants, data, operational owners and qualified sign-offs are not approved/evidenced. M3-11 production launch remains a separate conditional step requiring separate explicit written authorization.

## 10. Current gate matrix

| Gate | Required state before relevant pilot activity | Current state | Blocks |
|---|---|---|---|
| M10-G01 Owner-approved pilot charter | APPROVED — LIMITED SCOPE | OPEN | Any pilot |
| M10-G02 Participant protocol / no-research deferral resolution | APPROVED — LIMITED SCOPE | NOT APPROVED FOR HUMAN ACTIVITY; participant activity deferred | Human participants |
| M10-G03 Data inventory and lawful/authorized purpose | APPROVED — LIMITED SCOPE | SYNTHETIC ONLY | Real/personal data |
| M10-G04 Source rights and access method | APPROVED — LIMITED SCOPE | RESEARCH ONLY / NOT APPROVED | External-source data |
| M10-G05 Legal/privacy review | Qualified written review | REVIEW REQUIRED; reviewer not assigned | Personal/data-bearing pilot |
| M10-G06 Child safeguarding | Qualified written review and owner decision | REVIEW REQUIRED; reviewer not assigned | Any minor/vulnerable-user scope |
| M10-G07 Independent security review | Written review and disposition | REVIEW REQUIRED; reviewer not assigned | Hosted/data-bearing pilot and release |
| M10-G08 Operational ownership/support | Named, capable human owners and coverage | NOT ASSIGNED | Any operational pilot |
| M10-G09 Moderation/appeals staffing | Approved policy, trained independent roles and coverage if UGC exists | NOT STAFFED; UGC disabled | Any UGC/review scope |
| M10-G10 Recovery/rollback | Environment-specific tested evidence and owner-approved targets | LOCAL SQLITE TEST ONLY | Data-bearing/hosted pilot |
| M10-G11 Accessibility/capacity | Human accessibility review and representative evidence/approved targets | PARTIAL AUTOMATED CHECKS ONLY | Broad pilot / launch recommendation |
| M10-G12 Budget and third parties | Explicit no-cost fit or approved cost/vendor scope | NO NEW SPEND; NO VENDOR | Any spend/vendor |
| M10-G13 Pilot acceptance | Complete evidence and owner acceptance | NOT STARTED | M3-10 exit |
| M10-G14 Production launch | Separate M3-11 written authorization | NOT AUTHORIZED | Production release |

## 11. Work execution and stop point

The following can proceed under the current M3-10 agenda authorization:
- Prepare and maintain this readiness plan, charter template, decision matrix and acceptance template.
- Reconcile project documentation and traceability.
- Run synthetic-only local/CI tests and non-human tabletop exercises that do not touch production, external services or real participants.
- Identify defects and blockers from existing repository evidence without weakening tests or changing unrelated scope.

Stop before:
- Recruiting/contacting participants or distributing research instruments.
- Using real student, staff, provider or institution data, or external source data.
- Enabling public UGC, reviews, ratings, report intake or moderation.
- Creating a hosted pilot/preview, changing hosting, adding vendors or spending money.
- Production access, deployment, release, launch or URL cutover.

## 12. M3-10 exit decision

**M3-10 status:** IN PROGRESS — readiness framework delivered; the bounded M10-01 synthetic readiness charter is accepted, but no human/data-bearing pilot has been conducted and no launch recommendation is issued.

M3-10 can only be accepted after the owner has separately approved a bounded pilot charter, all applicable participant/data/source/operational gates are satisfied, the approved pilot is conducted within scope, defects are closed or explicitly accepted, accountable human operations and qualified sign-offs are evidenced, and a complete pilot acceptance report supports a go/no-go recommendation.

If the owner chooses not to authorize human participants or real data, the agenda remains limited to synthetic readiness evidence and cannot be described as a real-world pilot or as launch-ready.

## 13. References

- [M3 Master Step Plan](M3_MASTER_STEP_PLAN.md)
- [M3-00 T07 Legal, Privacy, Source-Rights and Security Gates](M3-00_T07_LEGAL_PRIVACY_SOURCE_RIGHTS_SECURITY_GATES.md)
- [M3-01 P06 Environment, Test, CI, Release and Rollback Plan](M3-01_P06_ENVIRONMENT_TEST_CI_RELEASE_ROLLBACK_PLAN_2026-11-13.md)
- [M3-07 D4 Synthetic Extensible-Institution Pilot Specification](M3-07_D4_SYNTHETIC_EXTENSIBLE_INSTITUTION_PILOT_SPECIFICATION.md)
- [M3-08C/D Synthetic Moderation, Appeals and Privacy/Security Record](M3-08C_D_IMPLEMENTATION_RECORD.md)
- [M3-09 Quality and Operational Hardening Record](M3-09_QUALITY_OPERATIONAL_HARDENING_RECORD.md)


## 14. Initial readiness framework delivery evidence

Readiness framework PR [#240](https://github.com/mattari20/listing-v2/pull/240) merged as `d733bca59e5cb519f0a3d74231145ee24d298ed4` from exact validated head `9248721ef7e50c0d68693c64a822866acc86d592`. FND-01 PHP 8.5 CI [#43893286963](https://github.com/mattari20/listing-v2/actions/runs/43893286963) and Project documentation validation [#43893048895](https://github.com/mattari20/listing-v2/actions/runs/43893048895) passed on that head. The full synthetic suite remained 15 passed / 953 assertions / 205 existing non-fatal missing-local-`.env` diagnostics; no `.env` was created. Post-merge documentation validation [#43893419189](https://github.com/mattari20/listing-v2/actions/runs/43893419189) passed on the merge commit.

This merge records delivery of the M3-10 readiness plan only. It does not record approval or execution of a pilot, participant protocol, real-data scope, hosted preview, production deployment, public UGC/reviews/moderation or launch. The M3-10 status remains IN PROGRESS and M3-11 remains separately gated.


## 15. Final readiness reconciliation update — 2026-11-17

This section is the current status addendum and supersedes earlier route-gap and owner-decision statements where they conflict with later merged evidence.

### Owner decision
The Product Owner selected **Option B** on 2026-11-17: prepare a narrowly bounded future pilot proposal for separate review only. The proposal describes an adult-only, invitation-based evaluation of one V2 university institution profile review/correction workflow, fabricated synthetic records, and a not-yet-provisioned isolated non-production environment. Lahore, Punjab, Pakistan and category university are proposal descriptors only. This decision is not pilot approval or permission for participant contact, consent, sessions, data processing, source access, hosted activity, deployment, spend or launch. The existing pre-launch research deferral remains binding.

### Technical evidence now available
- PR #248 merged university representative submission/correction and independent editorial-review HTTP routes, scoped to the exact university institution.
- PR #249 merged implementation evidence closeout.
- PR #250 merged six additional synthetic adversarial feature cases: revoked/expired roles, forged request fields, unknown/revoked-authority evidence, changed-payload idempotency replay, SQLite audit-failure rollback and audit integrity.
- PR #251 merged the final adversarial documentation closeout.
- Current main at reconciliation: `f7d83bda86430017885026c4069109d2ad6ce7fa`.

The HTTP workflow exists at the API/controller level. No adjudication or publication endpoint was added. This record does not claim a browser-facing UI, human usability acceptance, provisioned pilot environment or end-to-end human session.

### Updated package disposition
| Package | Current disposition |
|---|---|
| M10-01 — Pilot charter and scope | Proposal prepared; exact activity charter, thresholds, cohort, duration, cost and final owner approval remain OPEN |
| M10-02 — Participants, consent and safeguarding | Participant-activity protocol BLOCKED for human use; the documentation deliverable was later CLOSED for deferred, zero-participant scope in the 2026-11-30 update |
| M10-03 — Data, sources and privacy | SYNTHETIC ONLY; no real/personal/institution/source data or source access authorized |
| M10-04 — Support, moderation and ownership | BLOCKED; accountable pilot, support, technical, incident, privacy/data and safeguarding owners not assigned; public UGC/moderation disabled |
| M10-05 — Incident, continuity and rollback | DESIGN / LIMITED SYNTHETIC EVIDENCE; disposable SQLite restore only; no hosted or production recovery evidence |
| M10-06 — Pilot acceptance and go/no-go | NOT ACCEPTED / NOT STARTED; no pilot activity, results, thresholds or qualified sign-offs |

### Gate disposition
M10-G01 remains OPEN for an owner-approved exact pilot charter. M10-G02 NOT APPROVED; G03 SYNTHETIC ONLY; G04 NOT APPROVED; G05 legal/privacy REQUIRED / NOT EVIDENCED; G06 safeguarding REQUIRED IF RELEVANT / NOT EVIDENCED; G07 independent security REQUIRED / NOT EVIDENCED; G08 operations/support NOT ASSIGNED; G09 moderation NOT STAFFED / PUBLIC UGC DISABLED; G10 recovery NOT SATISFIED FOR PILOT; G11 accessibility PARTIAL / NOT ACCEPTED; G12 NO NEW SPEND / NO VENDOR; G13 pilot acceptance NOT STARTED; G14 M3-11 NOT AUTHORIZED.

**Current decision:** readiness framework and authorized technical/documentation work are delivered; M3-10 pilot readiness remains **NOT ACCEPTED**; no pilot go/no-go is issued; human/participant activity and real-data processing remain **NOT AUTHORIZED**; M3-11 remains **NOT AUTHORIZED**.

## 16. M10-01 Product Owner charter acceptance — 2026-11-30

The Product Owner accepted the M10-01 bounded readiness charter recorded in section 4 and in the [Owner Decision and Qualified Review Pack](M3-10_OWNER_DECISION_AND_QUALIFIED_REVIEW_PACK.md): one synthetic university profile review/correction workflow, zero participants, 14 calendar days for this readiness exercise, local/synthetic CI only, the specified success/stop/exit criteria, and no hosted, human, real-data, external-source or production activity. The duration is accepted; no start/end dates were supplied, and none are inferred.

The decision does not enable a pilot-specific application surface gate. Other institution workflows remain present and are not represented as disabled. The accepted exercise is limited by its approved test activity and environment. Any future human or hosted pilot needs separate exact-scope authorization and applicable M3-10 gates. M10-01 charter status is ACCEPTED; exercise outcomes are not claimed until its success evidence is verified.

## 17. M10-01 Owner amendment — 2026-12-01

The Product Owner explicitly amends the 2026-11-30 M10-01 charter: the **14-calendar-day elapsed-duration requirement is removed**. The bounded synthetic readiness exercise is to be completed through synthetic/local verification and evidence-based acceptance. No artificial waiting period or duration-based development requirement applies during current development unless a future milestone explicitly requires and approves one.

The reason recorded by the Owner is that real data and validated data sources are not yet available; data validation, real-data workflows, source integration and related data-dependent work belong to future milestones. This amendment does not waive any substantive acceptance criterion, authorization, validation, correction workflow, publication safeguard, defect disposition or Owner acceptance. It does not authorize human participants, real data, live sources, hosted activity or production activity. Zero participants, one synthetic university profile review/correction workflow and local/synthetic CI remain the bounded scope. Other institution workflows remain present and are not represented as disabled.

This amendment supersedes only the duration term in section 4 and the 2026-11-30 acceptance record in section 16. Exercise results remain unverified until the required checks are actually executed and recorded.
