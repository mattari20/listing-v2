# M4 Re-baseline and First Product Slice — 2026-12-01

**Status:** Re-baseline/preflight started under Product Owner direction; no application implementation authorized by this record.
**Baseline:** Restoration branch `sync/onedrive-restoration-2026-12-01`; M3 bounded acceptance records and RCV-01 residual backlog.
**Boundary:** Repository-only planning. Synthetic fixtures only if a later implementation is authorized. No production, hosting, live source, real student/person data, external API/model, deployment or spend.

## 1. Re-baseline decision basis

The historical M4 label, Institution/Campus/Programme Management, substantially overlaps M3-04 and ADM-A–ADM-G delivered in the bounded synthetic repository scope. M4 must not duplicate existing institution, campus, programme catalogue, claims, editorial review, governance or administration work.

The post-M3 scope reconciliation and RCV-01 Requirements-to-Capability Reconciliation are retained as the current evidence inputs. They identify residual product gaps including:
- admissions/application-cycle facts, eligibility, fees and scholarships (partial foundations; not a complete student-facing capability);
- shortlist and like-for-like comparison (not demonstrated);
- broader search/discovery and accessibility/SEO/performance work (partial/deferred);
- public ratings/reviews and live AI/source retrieval remain gated and are not candidates for automatic activation.

## 2. Proposed post-M3 milestone interpretation

M4 is re-baselined as **Student Decision Support — Admissions Facts and Comparison Readiness**, subject to the Product Owner's ongoing scope control.

This proposal does not mark historical M4 institution management as uncompleted. It records its overlap as delivered foundation and moves only residual, non-duplicative capability into the new scope.

## 3. Proposed first slice: M4-S01 — Admissions Facts Requirements and Data Contract

### Objective
Define a narrow, evidence-aware student-facing admissions facts slice, without implementing live source acquisition or application submission.

### In scope for this preflight
- Identify accepted SR-06 and relevant AR requirements.
- Inventory existing programme, offer, qualification, catalogue and field-definition services, migrations, routes and tests.
- Define a synthetic-only fact model for application cycle, eligibility/requirements, fee components and scholarship availability, including explicit unknown/not-published states.
- Specify field provenance, source attribution, freshness, conflict, correction and suppression rules.
- Map exact affected code/test/documentation surfaces and migration implications.
- Define an acceptance matrix and fail-closed behavior for incomplete or conflicting data.

### Explicit exclusions
- No application submission or admission decision engine.
- No scraping, external source, real institution/student data or live AI/model/API.
- No production/hosting/deployment, schema migration or spend in this planning record.
- No public UGC, ratings, reviews, reporting or moderation activation.
- No duplicate institution/campus/programme administration implementation.

## 4. Preflight acceptance criteria

M4-S01 preflight is complete when:
1. Existing implementation and tests are inventoried against the exact requirements.
2. Proposed field/data contract and unknown-state presentation are documented.
3. Provenance, freshness, conflict, correction and publication safeguards are defined.
4. Synthetic test scenarios and edge cases are specified.
5. Migration, security/privacy and regression impact are assessed.
6. The exact bounded implementation scope is presented for Product Owner approval.

## 5. Sequence after M4-S01

- M4-S01: Requirements/data-contract preflight (this proposed first slice).
- M4-S02: Synthetic/local/CI implementation only after explicit scope acceptance.
- M4-S03: Focused tests and regression validation.
- M4-S04: Documentation and acceptance reconciliation.

These are proposed sequencing labels only; no implementation status or milestone weight is assigned.

## 6. Carried-forward restrictions

M3-11 production gates are not bypassed. No V1/production/Hostinger access, live DB, real/source/personal data, external AI/API, deployment, pilot, release or new spend is authorized. Deeni Madaris remains default-OFF. Product Owner-only review remains the project review model; this does not waive substantive evidence or verification requirements.

## 7. Sources

- `POST_M3_SCOPE_AND_GAP_RECONCILIATION_2026-11-17.md`
- `RCV-01_REQUIREMENTS_CAPABILITY_RECONCILIATION_2026-11-17.md`
- `PROJECT_MASTER_ROADMAP.md`
- `M3_FINAL_ACCEPTANCE_RECONCILIATION_2026-11-21.md`
