# M3-11-07 — Candidate Evidence Register

> **Current governance amendment (2026-11-28):** External or independent reviewer conclusions are not candidate-entry or project acceptance prerequisites. The Product Owner reviews actual candidate evidence and limitations. Candidate evidence, technical and authorization gates remain open until supported by evidence; this notice does not create or accept a release candidate.

**Date:** 2026-11-17  
**Status:** Blank control register; no candidate exists.  
**Rule:** Do not mark an item PASS based on planning documents, historical CI or a different commit/environment. Every future entry must identify its evidence source, exact candidate, date and Product Owner disposition where review applies.

| ID | Evidence item | Required source / accountable party | Candidate reference | Status | Evidence link / ID | Product Owner disposition / date |
|---|---|---|---|---|---|---|
| RC-01 | Entry-gate disposition: legal/privacy/safeguarding evidence and applicable facts | Product Owner review; underlying evidence and unresolved facts required | NOT CREATED | BLOCKED | — | — |
| RC-02 | Entry-gate disposition: security evidence and residual risks | Product Owner review of candidate-specific evidence; underlying security verification required | NOT CREATED | BLOCKED | — | — |
| RC-03 | Entry-gate disposition: accessibility evidence and limitations | Product Owner review; applicable manual accessibility evidence remains required | NOT CREATED | BLOCKED | — | — |
| RC-04 | Named human operational role acceptance and coverage | Product Owner + accepting role holders | NOT CREATED | BLOCKED | — | — |
| RC-05 | V2-only private environment and isolation evidence | Authorized provisioner; Product Owner reviews attributable isolation evidence | NOT CREATED | BLOCKED | — | — |
| RC-06 | Backup/restore/rollback rehearsal and approved RPO/RTO | Recovery owner; Product Owner reviews rehearsal evidence and approves measured objectives | NOT CREATED | BLOCKED | — | — |
| RC-07 | Scope and candidate creation authorization | Product Owner | NOT CREATED | BLOCKED | — | — |
| RC-08 | Candidate source commit SHA and branch provenance | Engineering / repository evidence | NOT CREATED | NOT RUN | — | — |
| RC-09 | Build workflow/run/attempt and toolchain record | Engineering / CI | NOT CREATED | NOT RUN | — | — |
| RC-10 | Immutable artifact identity and SHA-256 | Engineering / artifact store | NOT CREATED | NOT RUN | — | — |
| RC-11 | Applicable dependency-lockfile hashes | Engineering / repository evidence | NOT CREATED | NOT RUN | — | — |
| RC-12 | Exact-candidate required CI and job results | CI workflow owners | NOT CREATED | NOT RUN | — | — |
| RC-13 | Exact-candidate automated test results | Engineering / CI | NOT CREATED | NOT RUN | — | — |
| RC-14 | Candidate configuration and secret-handling review | Authorized environment/security owners | NOT CREATED | NOT RUN | — | — |
| RC-15 | Anonymous public-surface/privacy allowlist verification | Engineering evidence + Product Owner review | NOT CREATED | NOT RUN | — | — |
| RC-16 | Default-OFF / Deeni Madaris invariant verification | Engineering evidence + Product Owner review | NOT CREATED | NOT RUN | — | — |
| RC-17 | Private synthetic-only functional smoke evidence | Authorized test operator | NOT CREATED | NOT RUN | — | — |
| RC-18 | Candidate-specific security findings and retest | Applicable security test evidence + Product Owner review | NOT CREATED | BLOCKED | — | — |
| RC-19 | Candidate-specific accessibility findings and retest | Applicable manual accessibility evidence + Product Owner review | NOT CREATED | BLOCKED | — | — |
| RC-20 | Recovery/rollback reference tied to candidate | Recovery owner evidence + Product Owner review | NOT CREATED | BLOCKED | — | — |
| RC-21 | Operations, support, incident and monitoring readiness | Named human owners | NOT CREATED | BLOCKED | — | — |
| RC-22 | Complete evidence index and limitations | Candidate owner / Product Owner | NOT CREATED | NOT ASSEMBLED | — | — |
| RC-23 | Product Owner candidate acceptance for M3-11-08 submission | Product Owner | NOT CREATED | NOT DECIDED | — | — |

## Status vocabulary

- **PASS:** evidence exists, is current, is attributable to the exact candidate and has been accepted by the required accountable reviewer.
- **FAIL:** the check was performed and did not meet its acceptance criteria.
- **BLOCKED:** prerequisite, authorization, reviewer or environment evidence is absent.
- **NOT RUN:** candidate-specific check has not been performed.
- **NOT APPLICABLE:** only with a written, justified disposition by the accountable reviewer; never use to bypass a mandatory gate.

## Current register summary

No candidate ID, source SHA, artifact, digest, lock hash, build run or candidate-specific result exists in this package. All rows remain blocked, not run, not assembled or not decided as shown. This register is a template, not test evidence or release approval.


## Owner decisions and gate reconciliation — 2026-11-18

- **RC-05 — V2-only private environment and isolation:** remains BLOCKED. The Product Owner selected /public_html/institutes-v2 and existing directory password protection, but actual enforcement/static-file coverage, Laravel public-root mapping, private storage separation and hosted synthetic smoke evidence are not established.
- **RC-06 — Backup/restore/rollback rehearsal and approved RPO/RTO:** weekly automated backup cadence is ACCEPTED by the Product Owner for the current development stage; no paid upgrade or increased frequency is required. RC-06 remains BLOCKED because V2-only restore boundary, retention, measured RPO/RTO and candidate-linked rollback/recovery evidence are not demonstrated. No restore or download is authorized or performed.
- **RC-07 — Candidate creation authorization:** NOT GRANTED. No candidate may be created on the basis of these policy decisions alone.

The Product Owner also decided not to add IP Manager as a second preview-protection layer and to retain the existing hosting plan without additional spend. These decisions are recorded as policy/cost choices, not as substitutes for technical evidence.


## Current-main prerequisite reconciliation — 2026-11-20

This addendum records the latest evidence state without treating pre-candidate evidence as candidate evidence. Candidate ID, candidate SHA and artifact remain NOT CREATED / NOT PINNED.

| ID | Updated status | Current evidence / limitation |
|---|---|---|
| RC-01 | BLOCKED | Owner internal review and DP-01–DP-06 dispositions recorded; substantive evidence and unresolved target-specific facts still require Product Owner disposition. |
| RC-02 | BLOCKED | Product Owner-led repository review closed for current development; independent candidate-specific security assessment absent. |
| RC-03 | BLOCKED | Skip links, visible focus and selected automated checks exist; manual keyboard/screen-reader/assistive-technology and candidate-specific accessibility assessment absent. |
| RC-04 | BLOCKED | M3-11-04 register records 0/9 written role acceptances; coverage/deputies not evidenced. |
| RC-05 | BLOCKED | M3-11-05 has partial historical resource/runtime evidence; 0/18 isolation items fully verified; no accepted private environment. |
| RC-06 | BLOCKED | Weekly backup cadence accepted for current development only; no V2-only backup/restore/rollback evidence; RPO/RTO unset. |
| RC-07 | BLOCKED | No separate candidate-creation authorization recorded. |
| RC-08–RC-14 | NOT RUN / NOT VERIFIED | No candidate source SHA, build, artifact, lock digest or candidate configuration review. Historical main/CI evidence is not candidate evidence. |
| RC-15 | BLOCKED | DP-05 is partial; saved-items and shortlist/comparison routes/UI exist despite exclusion from the accepted acceptance scope. Candidate-specific exclusion verification is absent. |
| RC-16 | NOT RUN | Existing repository tests and default-OFF controls are pre-candidate evidence; candidate-specific invariant verification has not run. |
| RC-17 | NOT RUN | Historical CLI boot was not a private-environment functional smoke test. No hosted HTTP or database test is evidenced. |
| RC-18–RC-19 | BLOCKED | Independent security and accessibility assessments absent. |
| RC-20 | BLOCKED | No candidate-linked, independently verified V2 recovery/rollback evidence. |
| RC-21 | BLOCKED | Human operations/support/incident role acceptances and coverage absent. |
| RC-22 | NOT ASSEMBLED | No candidate evidence bundle exists. |
| RC-23 | NOT DECIDED | No candidate exists for Product Owner acceptance or M3-11-08 submission. This is a future candidate disposition, not a request to reopen any previously accepted owner decision. |

**Summary:** 0 candidate items accepted; no candidate created. Pre-candidate source, CI and owner policy evidence is retained only for the limited purpose stated. M3-11-07 remains NOT STARTED / BLOCKED.
