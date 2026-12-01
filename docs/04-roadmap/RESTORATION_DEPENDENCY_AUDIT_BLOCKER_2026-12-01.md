# Restoration Baseline Dependency-Audit Blocker (2026-12-01)

## Status
The restored baseline is not integration-ready until Composer security audit and the full foundation CI pass.

## Verified failure
The Foundation CI audit on commit `3109e91ecfe42ccc679ea25b84c910c454bdd446` reported five Symfony advisories affecting:
- `symfony/http-kernel` (CVE-2026-133743)
- `symfony/mailer` (CVE-2026-133751 and CVE-2026-133755)
- `symfony/routing` (CVE-2026-133746 and CVE-2026-133754)

The CI log confirms Composer manifest validation, documentation validation and dependency installation passed. The audit failed, so subsequent application checks in that job were not reached. Do not treat the application suite as passed.

## Controlled remediation
- Update the affected dependencies and lockfile using Composer in a controlled remediation branch.
- Keep the remediation narrow and compatible with the Laravel/PHP constraints.
- Run `composer validate --strict`, `composer audit --locked`, and `composer test`, followed by the full Foundation CI.
- Review all changes and CI evidence before integrating.
- Do not allow a workflow to automatically commit/push lockfile changes to the restoration branch.

## Branch safety
An automatically self-writing dependency-repair workflow was removed from the restoration branch. Dependency remediation remains a reviewed, agenda-based change. This removal does not itself fix the vulnerabilities.

## Integration guard
PR #472 remains a restoration/synchronization baseline, not a feature agenda. It must not be merged until the audit blocker is remediated, complete checks run, the restoration package is reviewed for scope and regression risks, and the Product Owner accepts it.
