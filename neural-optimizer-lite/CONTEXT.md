# neural-optimizer-lite — lighter pages

One job: keep Elementor and MetForm assets off the pages that do not use them, and remove head clutter. One file, `neural-optimizer-lite.php`. No settings, no cron, no database writes.

## Inputs
- Working: `neural-optimizer-lite.php`. The lists of what is stripped are the constants at its top.
- Reference: `tests/selftest.php`.

Do NOT load: `neural-optimizer-pro/` at the repo root. It is the third-party original, kept only for reference.

## Process
1. Change a list or a condition.
2. Add the case to `tests/selftest.php`. The decision is cached per request, so the logged-in case runs in a second process that the test starts itself.

## Outputs
- The changed file, a version raise in its header.
- `neural-optimizer-lite.zip` at the repo root.

## Human check
The owner opens a page built with Elementor and one without, and confirms both render fully.
