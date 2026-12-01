# M3-10 — Owner Decision and Qualified Review Pack

**Project:** eStudent Institutes V2  
**Repository:** `mattari20/listing-v2`  
**Prepared:** 2026-11-16  
**Baseline main:** `c26cd00c8caf0cc57c372a2ab1b5aaba86fe9b7a`  
**Status:** M10-01 bounded synthetic readiness charter ACCEPTED by the Product Owner on 2026-11-30; all other M3-10 decisions and gates retain their separate status

## 1. Purpose and authority boundary

This pack converts the outstanding M3-10 readiness blockers into explicit decisions and evidence requests. It is a decision aid, not an approval, legal opinion, privacy assessment, safeguarding assessment, security certification, staffing assignment or pilot authorization.

The existing M3-10 authorization remains limited to documentation, repository reconciliation and synthetic-only local/CI or non-human tabletop work. No participant recruitment/contact, human research, real or personal data, external-source access, public UGC/reviews/moderation, hosted pilot, production/V1/Hostinger access, deployment, release, launch, vendor, dependency or spend is authorized. Deeni Madaris remains default-OFF with zero public exposure. The pre-launch student research deferral remains binding.

## 2. Product Owner — choose the current M3-10 path

Record one decision. Silence is not approval.

| Option | Decision | Consequence |
|---|---|---|
| A | **Continue synthetic-only readiness; defer any human/data-bearing pilot** | Continue documentation, synthetic local/CI tests and non-human tabletop exercises. M3-10 remains in progress; no real-world pilot or launch-readiness claim. |
| B | **Request a separately reviewed, narrowly bounded pilot proposal** | This is permission to prepare a proposal only. It does not authorize recruitment, participants, data processing, source access, hosted activity, feature activation, deployment or spend. All applicable reviews and a separate explicit authorization are still required before activity. |

**Owner decision:** OPTION B SELECTED — prepare a narrowly bounded future pilot proposal for separate review only.  
**Decision date:** 2026-11-17.  
**Exact option and scope:** Adult-only, invitation-based future evaluation proposal for one V2 institution/university profile review-and-correction workflow, using fabricated synthetic records in an isolated non-production environment; proposal descriptors are Lahore, Punjab, Pakistan and category university.  
**Conditions / exclusions:** Proposal preparation only. No recruitment, contact, participants, consent, human sessions, real/personal/source data, external sources, hosted activity, feature activation, deployment, release, spend or M3-11. Existing pre-launch research deferral remains binding.  
**Owner identity and authority:** Product Owner decision communicated in the project conversation; this pack does not record personal identity details.

## 3. Charter decisions (only if Option B is selected)

The Product Owner must specify each field before a proposal can be assessed. Do not enter personal or participant information in this repository.

| Decision field | Required bounded answer | Current status |
|---|---|---|
| Problem and purpose | Assess whether an adult institutional representative can understand one V2 profile review/correction workflow; no accuracy, coverage, student-discovery or launch hypothesis | PROPOSAL ONLY; not approved for activity |
| Pilot type | Future adult-only invitation-based usability evaluation; synthetic records only; isolated non-production environment not provisioned | PROPOSAL ONLY; human activity not authorized |
| Geography | Lahore, Punjab, Pakistan | PROPOSAL DESCRIPTOR ONLY |
| Institution/provider scope | University category only | PROPOSAL DESCRIPTOR ONLY |
| Product surfaces | Authenticated university representative proposal/correction HTTP routes and independent editorial-review routes; no adjudication/publication route; no browser UI acceptance evidenced | API workflow implemented; pilot surface not approved |
| Population | Adults only; no students, minors, guardians or vulnerable participants | PROPOSAL ONLY; eligibility/research deferral and qualified review unresolved |
| Duration | Start/end window, review cadence and automatic expiry | OPEN |
| Success criteria | Owner-defined measurable outcomes and evidence method | OPEN |
| Stop criteria | Defect, safety, privacy, security, support and scope-change triggers | OPEN |
| Cost | Confirm zero-cost fit or submit a separate cost proposal | NO NEW SPEND AUTHORIZED |
| Exit | Closeout, access revocation, deletion and unresolved-issue handling | OPEN |

No numeric target, sample size, retention period, SLO, RPO/RTO or budget is inferred. If the proposal cannot remain within the existing no-spend and no-hosted-activity boundaries, it must stop for separate authorization.

### M10-01 charter closure decisions — Product Owner record

The following recommendations were prepared for the exact M10-01 charter decision. The pending labels in that preparatory table are superseded for M10-01 by the accepted Owner record below. They remain pending only where a separate future human/data-bearing/hosted pilot decision would be needed. The accepted charter does not authorize that broader activity.

| Decision required | Why it matters | Practical recommendation for owner decision | Consequence / status |
|---|---|---|---|
| Charter purpose and measurable objective | Defines what the bounded exercise can establish and prevents a usability exercise from being presented as accuracy, coverage or launch evidence. | Retain the proposal objective: assess whether an authorized university representative can complete one synthetic profile review/correction task and understand the evidence and editorial status. | Proposal objective exists; Owner acceptance **PENDING**. |
| Exact workflow and surfaces | Keeps the activity within the technical boundary. | Limit any future evaluation to one V2 university institution profile: representative submits a field proposal, a reviewer reviews it, and the representative may correct it only after `changes_requested`. Exclude campus, delivery-site and programme administration, adjudication, publication and public directory changes. The current workspace/routes include some excluded institution workflows, so any future human activity must first demonstrate exact route/surface restriction in its approved environment. | API and workspace paths for the candidate are present; the application does not currently enforce a pilot-only surface. Activity and surface approval **PENDING**. No restriction/authorization is inferred. |
| Activity/participant scope | Human activity requires the applicable participant, privacy and safeguarding decisions and cannot be inferred from Option B. | Keep the current boundary at zero participants and synthetic-only work. Any human evaluation requires a separate explicit decision and completion of applicable M10-02 gates first. | No human activity authorized. **PENDING** if any broader scope is proposed. |
| Cohort and eligibility | Determines workload, exposure and whether the evaluation is human research or another controlled activity. | Current charter: zero participants. If the Owner later proposes a human evaluation, consider a cap of five adult professional representatives, with eligibility/recruitment protocol determined through M10-02 before contact. | Current cohort is zero; any future count/eligibility approval **PENDING**. No recruitment authority. |
| Duration and expiry | Bounds access, support and exposure and ensures the activity cannot continue indefinitely. | If separately authorized later, use a maximum two-week window from an Owner-approved start date, with automatic stop at expiry; no start date is set now. | **PENDING**; no dates or activity authorized. |
| Success criteria | Provides a decision rule without treating test-suite results as pilot outcomes. | For a future, separately approved five-person exercise, consider at least four of five completing the bounded task without assistance, all participants correctly identifying that proposals are not published, and zero unresolved critical authorization, privacy, provenance or scope defects. Reconfirm measure and evidence method after applicable review. | **PENDING** Owner decision; recommendation is not an accepted threshold. |
| Stop criteria | Makes safety and scope boundaries actionable during any authorized activity. | Stop immediately for any unauthorized participant/contact, non-synthetic data, external/live access, access-control or provenance failure, unintended publication/exposure, missing accountable coverage, unapproved cost, or material safety/privacy/security concern. | Existing risk/stop triggers are documented; Owner confirmation and activity-specific response/contacts **PENDING**. No activity authorized. |
| Exit terms | Defines closure, access removal, data handling and unresolved defect disposition. | Close at the approved expiry or an earlier stop; revoke temporary access, remove temporary synthetic accounts/data, retain only approved non-sensitive evidence, disposition defects and record limitations before any new decision. | Proposal-level exit is described; accountable owner, retention details and Owner acceptance **PENDING**. |
| Activity authorization and environment | Separates a charter decision from permission to conduct or provision a pilot. | Record no human, hosted, real-data, source, production or spend authorization in this charter. Keep current synthetic local/CI work only; any future activity needs its own exact-scope written authorization after applicable gates. | Bounded local/synthetic readiness charter accepted; no broader activity authorized. M10-G01 remains open for any human, hosted or data-bearing pilot. |
| Geography, category and cost | Prevents proposal descriptors from being mistaken for access or spend approval. | Retain Lahore and `university` only as proposal descriptors; require zero additional spend, vendor or dependency. | Descriptors are proposal-only; any activity scope and cost confirmation **PENDING**. No spend authorized. |

### Accepted Product Owner decision — M10-01 bounded readiness charter

| Decision field | Accepted value | Status / boundary |
|---|---|---|
| Purpose | Validate one synthetic university profile review/correction workflow. | ACCEPTED for M10-01 readiness only. |
| Activity and cohort | Synthetic-only; zero participants. | ACCEPTED; no human participation or contact. |
| Duration | 14 calendar days for the bounded readiness exercise only. | ACCEPTED; no start/end dates were supplied or inferred. |
| Success criteria | Relevant workflow tests pass; authorization and validation controls work; correction workflow is verified; no unintended publication occurs; no unresolved critical defects remain. | ACCEPTED as criteria; fulfillment remains to be evidenced. |
| Stop criteria | Scope/access-control failure, non-synthetic data, unintended exposure/publication, control failure, unapproved cost, or safety/privacy/security concerns. | ACCEPTED. |
| Exit terms | Terminate the exercise; remove temporary synthetic data/accounts where applicable; disposition defects and document limitations. | ACCEPTED; completion is not claimed. |
| Environment | Local/synthetic CI only. | ACCEPTED; no hosted or production activity. |
| Excluded activity | Human participation, real data, external-source activity, hosted activity and production activity. | NOT AUTHORIZED. |
| Application surface limitation | Only the specified workflow is the readiness exercise target; existing campus, delivery-site and programme workflows remain present and are not disabled by a pilot-specific gate. | LIMITATION ACKNOWLEDGED; no application restriction is claimed. |

**Decision traceability:** Product Owner decision supplied in the project conversation on 2026-11-30. This records acceptance of the bounded M10-01 readiness charter only. It does not waive another M3-10 gate or approve a human pilot, hosted environment, real data, external source, production, publication or spend.

## 4. Required human accountability assignments

Assignments must be named, accepted by the individuals, and include authority, availability, backup and escalation route. ChatGPT is not an accountable human operator or independent approver.

| Role | Minimum evidence | Status |
|---|---|---|
| Product Owner / pilot sponsor | Option B proposal-only decision recorded; no pilot sponsor authorization or operational duty accepted | PROPOSAL DECISION RECORDED; PILOT ROLE NOT ASSIGNED |
| Pilot accountable lead | Named human, authority, availability and backup | NOT ASSIGNED |
| Technical operations | Named V2-only operator, access boundary and coverage | NOT ASSIGNED |
| Security incident lead | Named responder and independent escalation | NOT ASSIGNED |
| Privacy/data owner | Purpose, access, correction, deletion and retention authority | NOT ASSIGNED |
| Safeguarding lead (if relevant) | Qualified human, safe escalation/referral process | NOT ASSIGNED |
| Support owner (if relevant) | Channel, hours, response/closure process and backup | NOT ASSIGNED |
| Moderation/appeals (only if separately approved) | Trained independent roles and coverage | NOT STAFFED; PUBLIC UGC DISABLED |

## 5. Qualified review requests

Reviewers must be appropriately qualified and independent where required. Their written outputs, scope, date, limitations and conditions must be retained in the approved project record. This pack does not substitute for those reviews.

**Current review-model clarification (2026-11-30):** The 2026-11-28 Product Owner-only review decision supersedes any implication above that independent, second-party or external reviewer appointment is an M3 acceptance requirement. The Product Owner records the project disposition. Qualified advice/evidence may be an input where needed for substantive legal, privacy, safeguarding, security or accessibility questions; no reviewer is appointed or contacted by this pack.

| Review | Reviewer required | Questions to resolve | Current status |
|---|---|---|---|
| Legal/privacy | Qualified reviewer for applicable Pakistan and other relevant jurisdictions | Purpose, lawful basis, notices, roles, processor/location, data subject rights, retention/deletion, cross-border issues | REQUIRED — NOT EVIDENCED |
| Child safeguarding | Qualified safeguarding reviewer if any minor/vulnerable population is proposed | Population risk, eligibility, guardian/consent requirements, safe contact, escalation and referral | REQUIRED IF RELEVANT — NOT EVIDENCED; no minors approved |
| Independent security | Reviewer independent of implementation | Threat model, access boundaries, secrets, isolation, public/private exposure, incident and recovery controls | REQUIRED — NOT EVIDENCED |
| Accessibility | Qualified human review | Applicable accessibility standard, assistive-technology findings and remediation | PARTIAL AUTOMATED EVIDENCE ONLY |
| Recovery/operations | Accountable V2 operator and reviewer | V2 environment-specific backup/restore, rollback, access revocation, continuity and measured recovery | NOT EVIDENCED; local SQLite test is not hosted recovery |

## 6. Evidence register required before any future pilot decision

For every applicable item, record the artifact link, version/hash, reviewer/owner, date, outcome, limitations and expiry/conditions.

- Approved bounded charter and explicit owner authorization.
- Approved participant protocol and consent/withdrawal process, if people are ever proposed; existing research deferral must first be formally resolved.
- Field-level data inventory, purpose/necessity, source authority and lifecycle, if data-bearing scope is ever proposed.
- Written qualified legal/privacy and safeguarding outcomes as applicable.
- Written independent security review and closed/high-risk exception disposition.
- Named and accepted human operational roles and coverage.
- Environment-specific recovery/rollback evidence for the exact proposed environment.
- Accessibility review and owner-approved success/stop thresholds.
- Cost/vendor assessment and separate approval if any cost or third party is proposed.
- Final acceptance report and explicit go/no-go by the accountable owner.

## 7. Decision and approval record

| Item | Decision / evidence | Owner or reviewer | Date | Status |
|---|---|---|---|---|
| Product Owner path (A or B) | Option B selected for proposal preparation only; no pilot activity authorized | Product Owner | 2026-11-17 | RECORDED — PROPOSAL ONLY |
| Bounded charter | Not supplied | Product Owner | — | OPEN |
| Legal/privacy review | Not supplied | Qualified reviewer | — | NOT EVIDENCED |
| Child-safeguarding review | Not supplied | Qualified reviewer, if applicable | — | NOT EVIDENCED |
| Independent security review | Not supplied | Independent reviewer | — | NOT EVIDENCED |
| Human operations roster | Not supplied | Accountable human owners | — | NOT ASSIGNED |
| Pilot acceptance / go-no-go | Not applicable | Product Owner and accountable reviewers | — | NOT STARTED |
| M3-11 launch authorization | Separate written authorization absent | Product Owner | — | NOT AUTHORIZED |

## 8. Current decision

**Option B is recorded as selected for bounded proposal preparation only. The proposal is not an approved pilot charter. No pilot activity is approved. No specialist review is evidenced. No human operations roster is assigned. M3-10 remains IN PROGRESS; pilot readiness remains NOT ACCEPTED; M3-11 remains NOT AUTHORIZED.**

The remaining owner decisions are the exact pilot charter, scope, thresholds and any later activity authorization. Accountable human owners must explicitly accept assigned duties; the Product Owner records the applicable project disposition under the current owner-only review model. Until applicable gates pass and separate activity authorization is issued, continue only documentation and synthetic-only local/CI work.


## 9. Consolidated M10-02 and M10-04 owner-dependent blockers — 2026-11-30

This matrix consolidates the participant/safeguarding and operational ownership blockers already represented by the M10-02/M10-04 work-plan sections and M10-G02, G05, G06, G08 and G09. It creates no new role, review model, participant scope or approval requirement and records no decision on the Product Owner's behalf.

| Package / gate | Decision still required | Evidence required before the affected activity | Responsible decision/owner role | Blocking effect |
|---|---|---|---|---|
| M10-02 / M10-G02 — participants and research deferral | Current zero-participant/no-human boundary is accepted in the M10-01 charter; participant activity is DEFERRED. The existing pre-launch student-research deferral remains binding for any future human research. | If future human activity is proposed: exact purpose/population, eligibility/exclusion, contact/recruitment method, consent/withdrawal, support/complaint route, data minimization and exit plan; recorded Owner disposition before any approach. | Product Owner records scope and decision; qualified legal/privacy or safeguarding advice/evidence is obtained where applicable. The current owner-only review model does not require an independent reviewer appointment. | M10-02 documentation deliverable is CLOSED for deferred activity. No recruitment, contact, consent, test, interview, usability session or human pilot is authorized. M10-G02 remains NOT APPROVED for human activity. |
| M10-02 / M10-G05 and G06 — privacy and safeguarding applicability | With zero participants and synthetic-only local/CI activity, no participant-specific privacy/safeguarding review or approval is claimed. | Before relevant future activity: purpose/data minimization and participant-risk assessment; consent/withdrawal, age, safe contact/referral, escalation, retention/deletion; Owner disposition and qualified advice where needed. No personal or participant data should be added to this repository. | Product Owner; qualified human advice where needed to resolve substantive questions. | Future human/data-bearing activity remains BLOCKED until applicable matters are resolved. No minors or vulnerable participants are authorized. |
| M10-04 / M10-G08 — operational ownership and support | Product Owner must decide whether/when a pilot is proposed and assign named accountable human pilot, operations, support, incident and data/privacy owners who accept their duties. | Written role acceptance with authority, availability, coverage/deputy, support channel/hours, escalation and stop authority; data correction/withdrawal/deletion authority where applicable. | Product Owner appoints; each named human accepts their own role. | No operational or human/data-bearing pilot without accepted accountable owners and coverage; G08 remains NOT ASSIGNED. |
| M10-04 / M10-G09 — moderation and appeals | No activation decision exists. Public UGC, reviews, ratings, reporting and public moderation remain disabled. Product Owner decision is required before any future scope includes these functions. | Separate feature/activity authorization, policy and privacy/safeguarding disposition, trained role/appeal coverage and tested boundaries if such a scope is ever proposed. | Product Owner; named moderation/appeal owners only after explicit authorization and role acceptance. | No UGC, public moderation or appeals activation; G09 remains NOT STAFFED / DISABLED. This is not required to operate the currently authorized synthetic workflow while those surfaces remain disabled. |

**Current disposition:** M10-02 is **CLOSED — PARTICIPANT ACTIVITY DEFERRED / SAFEGUARDS DOCUMENTED** for the accepted zero-participant synthetic scope. Human activity remains **NOT AUTHORIZED**; M10-G02 and any applicable privacy/safeguarding gates remain unresolved for a future human activity. M10-04 remains BLOCKED for pilot operations; public moderation remains DISABLED. The local closure does not satisfy or waive those gates.

## 10. M10-01 duration amendment — 2026-12-01

The Product Owner amends the previously accepted 14-calendar-day synthetic readiness exercise: the elapsed-duration requirement is removed. The exercise will be completed through bounded synthetic/local verification and evidence-based acceptance. This amendment reflects the current development stage: real data and validated data sources are not yet available; data validation, real-data workflows, source integration and related data-dependent work are deferred to future milestones. No artificial waiting period or duration-based development requirement applies during current development unless explicitly required and approved by a future milestone.

This decision changes only the duration term. It does not waive substantive acceptance criteria, authorization, validation, correction workflow, publication safeguards, defect disposition or Owner acceptance. It does not authorize production, human participants, real data, live sources or hosted operations. The accepted scope remains zero participants, one synthetic university profile review/correction workflow, and local/synthetic CI only. Other institution workflows are not represented as disabled.
