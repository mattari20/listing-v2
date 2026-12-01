# M4-S05 to M4-S08 Joint Execution Roadmap

**Status:** Planning-only agenda roadmap; not implementation authorization.
**Baseline:** Restoration branch `sync/onedrive-restoration-2026-12-01`.
**Delivery model:** Agenda-based, stepwise, synthetic/local/CI-only, owner-reviewed. Implement each agenda only after its predecessor and integration gates are cleared.

## Dependency and order
S05-S08 are planned together as a coherent student-decision-support stream, but executed step-by-step after S01-S04 and restoration integration gates. No skipping prerequisite verification.

## M4-S05 — Shortlist and Like-for-Like Comparison Foundation
**Goal:** Define a bounded, non-personal-data shortlist and comparison experience that uses verified/explicit admissions and programme facts.
**Preflight:** Inventory existing public catalogue/query and programme-offer facts surfaces; avoid duplicating M3. Define shortlist identity, selection limits, removal, empty/error states and persistence (prefer session/local-only semantics; no account or personal profile unless separately approved). Define comparison dimensions, normalization, units, cycle/location context and unavailable/conflicting/unknown rendering. Comparison must not imply recommendations, rankings, admission probability or eligibility conclusions. Identify accessibility, responsive UI, privacy, security and regression impact.
**Implementation gate:** S01-S04 accepted and scope explicitly approved.
**Acceptance:** Synthetic fixture coverage for selection/removal, duplicate handling, limits, compare consistency, mismatched cycles, unknown/conflicting values, empty states, accessibility and no personal data. No public launch.

## M4-S06 — Comparison Reliability and Regression
**Goal:** Verify comparison and shortlist behavior end-to-end in bounded synthetic/local environment.
**Work:** Unit/service and feature tests; browser checks if existing infrastructure supports them. Data completeness, provenance, stale and conflict-state checks. Responsive/accessibility checks, security and privacy boundaries. Regression tests against existing public catalogue, programme offers and administration surfaces. Document exact executed checks, results and limitations.
**Acceptance:** All critical synthetic checks pass; failures are resolved or explicitly recorded as blockers; no unsupported recommendation/ranking logic.

## M4-S07 — Discovery, Accessibility, SEO and Information Quality Readiness
**Goal:** Assess readiness and implement bounded, testable improvements without production activation.
**Preflight:** Audit current search/query, public profiles, programme facts and structured information. Separate indexable public content from private/admin and synthetic fixtures. Check sitemap/robots/canonical/schema metadata only where existing implementation supports them; no claims of Google/AI indexing or external discovery without evidence. Accessibility review: keyboard/focus, semantic headings, labels, contrast, responsive presentation and language/RTL considerations. Performance review with repeatable local/CI checks; avoid production measurements unless authorized. Define changes and tests before implementation.
**Acceptance:** Evidence-based audit; bounded changes and regression checks; no deployment, indexing requests, live AI retrieval or external crawling.

## M4-S08 — Final Reconciliation and Owner Acceptance
**Goal:** Reconcile M4 delivery against approved agenda and baseline.
**Work:** Trace requirements to implementation and tests. Record accepted, partial, blocked, deferred and excluded work. Verify security/privacy, provenance, unknown/conflicting states and regression evidence. Update master roadmap and M4 final report. Preserve restrictions and no-production boundary.
**Acceptance:** Owner-only review and acceptance; clear residual backlog; no unsupported production-readiness claim.

## Cross-agenda constraints
- No production/Hostinger/V1/live database or real student/personal data.
- No deployment, pilot, release, spend, live external source/API/model, scraping or schema migration without separate authorization.
- Deeni Madaris stays default-OFF.
- Reuse existing M3 governance/catalogue/programme/claim foundations rather than duplicate.
- Agenda work may generate related PRs; testing must be against exact PR commits and evidence recorded.
- PR #472 is an integration dependency; restoration package must be reviewed and verified before this plan becomes implementation-active.
- Owner involvement is limited to explicit scope/acceptance decisions and owner review; no second-party review requirement.

## Execution checklist
- [ ] Restoration baseline dependency-audit remediation and full CI.
- [ ] Restoration package review and Owner acceptance.
- [ ] M4-S01 scope acceptance.
- [ ] M4-S02 implementation.
- [ ] M4-S03 focused and regression verification.
- [ ] M4-S04 documentation and acceptance reconciliation.
- [ ] M4-S05 preflight, approval, implementation, tests and acceptance.
- [ ] M4-S06 preflight, approval, implementation, tests and acceptance.
- [ ] M4-S07 audit/preflight, approval, bounded implementation, tests and acceptance.
- [ ] M4-S08 final reconciliation and Owner acceptance.
