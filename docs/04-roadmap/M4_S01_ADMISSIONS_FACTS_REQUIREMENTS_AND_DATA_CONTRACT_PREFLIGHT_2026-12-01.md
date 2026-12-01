# M4-S01 — Admissions Facts Requirements and Data Contract Preflight

**Date:** 2026-12-01  
**Repository:** `mattari20/listing-v2`  
**Preflight branch:** `agenda/m4-s01-preflight`  
**Baseline:** `sync/onedrive-restoration-2026-12-01`  
**Status:** DOCUMENTARY PREFLIGHT — implementation not authorized by this record.

## 1. Objective and boundary

Define a narrow, evidence-aware student-facing admissions-facts slice without duplicating institution, campus, programme catalogue, admission-offer identity or existing programme-offer-fact governance.

This preflight is repository-only and uses source inspection plus synthetic acceptance scenarios. No application code, schema, migration, route, UI, real/source data, external source/API/model, hosted environment, deployment or spend is authorized.

## 2. Existing capability and reuse inventory

| Existing surface | Evidence inspected | Reuse / gap |
|---|---|---|
| Programme, qualification and offer catalogue | `ProgrammeAdministrationQueryService`; catalogue integration record | Reuse stable catalogue identities, exact accepted claim versions and parent/location constraints. Do not recreate catalogue CRUD. |
| Programme-offer fact lifecycle | `PublicProgrammeOfferFactsQueryService`; `ProgrammeOfferFactWorkflowService`; `ProgrammeOfferFactWorkflowTest` | Reuse existing offer-fact governance, evidence, freshness, suppression, expiry, correction, withdrawal and publication safeguards. |
| Public programme profile | `PublicDirectoryQueryService`; `PublicDirectoryTest` | Profile already presents governed information sections and approved public facts; empty section wording must not imply the feature does not exist. |
| Registry-managed field definitions | `FieldDefinitionRegistryReader` | Reuse immutable field-definition versions, scope, privacy/visibility, validation, evidence and freshness metadata where applicable. |
| Offer-specific lifecycle | Product-wide integration verification and offer-fact tests | Preserve stable offer identity and bind facts to exact programme, cycle and delivery location. |

**Avoid duplicate implementation:** cycle-scoped offer records, catalogue rows, field-definition registry, claim/evidence/adjudication/publication services and public projections are existing foundations.

## 3. Proposed bounded contract (design only)

Every fact is scoped to an exact programme-offer identity (programme + admission cycle + delivery location) and a category. The exact model representation remains subject to implementation preflight approval.

| Fact group | Synthetic example fields | Required semantics |
|---|---|---|
| Application cycle | cycle label, start/end or cycle status | Explicit cycle identity; no implicit current-cycle assumption |
| Eligibility / entry requirements | requirement text, category, applicability | Unknown is not equivalent to eligible or ineligible |
| Deadlines | date, deadline kind, applicable cycle | Expired is historical, not current; dates and timezone assumptions must be documented |
| Fees | component, amount, currency, frequency/period | Zero is a valid value; unknown, not stated and not applicable are distinct |
| Scholarships / aid | availability state, award description, eligibility/conditions | Availability is not a promise or guarantee; no inferred award amounts |
| Official next action | approved official URL or not available | Link must be attributable and explicitly approved; no application submission |

## 4. Value-state contract

Allowed conceptual states for a fact value:

- **known** — a value exists and is approved for the applicable scope.
- **unknown** — the value is not currently established.
- **not_stated** — the reviewed evidence does not state the value.
- **not_applicable** — the fact does not apply to this offer.
- **conflicting** — material conflicting candidate values remain unresolved.

These states must never be silently collapsed into empty strings, zero, false, “free”, “no scholarship”, “not eligible” or a positive eligibility conclusion.

## 5. Provenance, freshness and display rules

Each displayed fact must be traceable to its exact approved version and offer identity. The contract should preserve:
- evidence-reference IDs and evidence/source family metadata;
- the exact offer/programme/cycle/delivery-location scope;
- observation and validity dates where present;
- approved freshness policy and resulting current/stale/expired state;
- adjudication and publication status;
- correction/supersession history and suppression state.

Display rules:
1. Only currently approved, public-eligible, non-suppressed facts may be shown.
2. A stale or expired fact must not be labelled current; policy must define whether historical display is permitted.
3. Conflicts must not be resolved by arbitrary precedence or AI-generated inference.
4. No evidence content, private identifiers, raw audit payloads or unapproved source URLs are exposed.
5. Facts are separated from sponsored placement and opinion; neither is part of this slice.
6. No source attribution, verification or freshness claim may be fabricated where evidence is missing.

## 6. Fail-closed acceptance scenarios (synthetic-only)

| ID | Scenario | Expected behavior |
|---|---|---|
| M4-S01-01 | Valid known fee, including zero | Preserve amount/currency and exact offer scope |
| M4-S01-02 | Unknown fee | Display an explicit unknown state; do not imply free |
| M4-S01-03 | Not stated / not applicable | Distinguish the states in presentation |
| M4-S01-04 | Conflicting fee candidates | Suppress as a settled value or display explicit unresolved state per policy; never select silently |
| M4-S01-05 | Eligibility is unknown | Do not infer eligible/ineligible |
| M4-S01-06 | Deadline expired | Do not label as current deadline; preserve historical state only if allowed |
| M4-S01-07 | Fact belongs to another cycle or location | Exclude it from the selected offer |
| M4-S01-08 | Evidence revoked, freshness expired or fact withdrawn | Fail closed; no public-current display |
| M4-S01-09 | Pending correction/successor | Keep predecessor behavior consistent with existing publication rules until approved successor materializes |
| M4-S01-10 | Official next-action link absent | Present a neutral unavailable state; no invented URL |
| M4-S01-11 | Deeni Madaris entity | Remain excluded/default-OFF under existing invariant |
| M4-S01-12 | Private, suppressed or unpublished candidate | No anonymous public output |

## 7. Regression, security and migration impact

- **Reuse:** existing catalogue offer identity and offer-fact governance workflows.
- **Potential affected surfaces:** programme public profile sections; offer-specific query/presentation; synthetic fixture factories; feature tests; documentation/traceability.
- **No migration decision yet:** a preflight implementation may need to determine whether the existing fact taxonomy/schema can express all required categories and unknown states without schema changes. Any schema change requires a separately explicit authorization.
- **Security/privacy:** anonymous output remains allowlisted and projection-only; no application-submission or personal/student data is introduced.
- **Regression:** preserve existing exact offer binding, zero-value handling, correction/supersession, expiry, freshness, withdrawal, suppression, source-authorization and publication invariants.
- **Accessibility:** unknown/conflict/stale states require semantic text, not color-only indicators; RTL/English behavior must remain consistent with project language policy.
- **Scope exclusions:** application submission, admission decision engine, scraping, external-source collection, live AI/API, public reviews/UGC, production/hosting/deployment, new dependency/vendor/spend.

## 8. Preflight completion checklist

- [x] Existing programme/offers and fact-governance surfaces inventoried at source/document level.
- [x] Non-duplicative scope defined.
- [x] Proposed fact contract and explicit unknown-state semantics recorded.
- [x] Provenance, freshness, conflict, correction and suppression rules defined.
- [x] Synthetic acceptance scenarios specified.
- [x] Regression, security/privacy and potential migration impact assessed.
- [ ] Product Owner approves exact implementation scope (separate decision).
- [ ] Implementation, focused tests, regression validation and agenda closeout (future authorized steps only).

## 9. Proposed next sequence

1. Product Owner review and acceptance/rejection of this contract and exact implementation scope.
2. If approved, M4-S02 synthetic/local implementation limited to the accepted surfaces.
3. M4-S03 focused and regression tests on exact implementation head.
4. M4-S04 documentation, limitation and agenda closeout.

**Disposition:** M4-S01 documentary preflight is prepared. This record does not authorize implementation or change any M3-11 gate.
