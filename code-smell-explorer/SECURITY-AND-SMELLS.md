# KABITA code quality and security scan

Scan date: 2026-12-16

Repository: `KELOMPOK-C-PPL/KABITA`

Trivy: `0.77.0`

## Code smell analysis

The local Code Smell Explorer analyzed 34 PHP classes across `app/`, `routes/`, and `database/seeders/` (2,113 SLOC). It reported 72 heuristic findings after consolidating the two comment handlers and removing an empty provider method:

- 1 P1, 4 P2, 20 P3, 27 P4, and 20 P5.
- Most frequent categories: duplicated code (14), long methods (13), and shotgun-surgery proxy findings (11).
- Highest-ranked files include `database/seeders/DatabaseSeeder.php`, `app/Http/Controllers/Admin/LokasiController.php`, and `app/Models/Laporan.php`.

These are static-analysis indicators, not confirmed defects. In particular, generated seed data can trigger duplicate-code findings. Review each item in the Explorer before refactoring. The analyzer does not inspect Blade templates or JavaScript.

## Trivy filesystem scan

Command: `trivy fs --include-dev-deps .`

Dependency manifest found: `composer.lock`

Vulnerabilities: 38 total — 4 HIGH, 20 MEDIUM, 3 LOW, 11 UNKNOWN; no CRITICAL findings.

Secrets: 0 findings.

HIGH findings include Laravel Framework, League CommonMark, and Symfony HttpFoundation. Trivy reports available patched versions for these dependencies. Update `composer.lock` through Composer with compatible dependency updates, then rerun Trivy and the project checks before considering the dependency risk resolved. Development dependencies were included in the reported count.

This report is a snapshot; vulnerability databases and dependency versions change over time.
