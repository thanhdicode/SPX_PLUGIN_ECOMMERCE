# Test evidence — 2026-07-15

| Check | Result |
|---|---|
| PHP 7.2 syntax lint, all PHP source/tests | Pass |
| PHPUnit 8.5.53 on PHP 7.2 | Pass — 7 tests, 14 assertions |
| PHPCompatibilityWP `testVersion=7.2-` | Pass — 0 violations |
| Core fail-closed smoke on PHP 7.2 | Pass |
| WordPress 5.6 + WooCommerce 5.6.0 + PHP 7.2 ZIP install/activation | Pass |
| WordPress 7.0.1 + WooCommerce 10.9.4 + PHP 8.3 ZIP install/activation | Pass |
| Latest stack with HPOS enabled | Pass |
| Activation while WooCommerce inactive | Pass — no fatal |
| Schema verification | Pass — 7 SPX tables |
| Frontend request after activation | Pass — HTTP 200, no PHP fatal/warning |
| ZIP exclusion audit | Pass — 146 entries, no vendor/tests/dev/cache/logs/credentials |
| PHPStan level 5 | Not clean — 103 findings, mainly legacy source and incomplete Blocks/Action Scheduler stubs |
| Signed account verification | Partial pass — Production accepts the signed envelope (`ret_code=0`) but `match_result=false`; Sandbox rejects the App ID |
| Contract/UAT/Playwright network flows | Blocked — authorized operation fixtures and staging are not supplied |

Minimum-matrix testing found and fixed an Action Scheduler initialization-order SQL error; the rebuilt ZIP was reinstalled and the subsequent WooCommerce 5.6 smoke/log check passed.

This evidence supports an offline RC, not a claim of production readiness. Contract tests, webhook verification, staging UAT and controlled production smoke remain mandatory.
