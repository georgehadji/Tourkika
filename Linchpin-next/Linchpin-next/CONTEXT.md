# Linchpin — hardening

One job: close what an attacker probes first. One file, `linchpin.php`. No settings.

## Inputs
- Working: `linchpin.php`.
- Reference: `README.md` in this folder. It is the one home of what the plugin does.
- Reference: `tests/selftest.php`.

Do NOT load: the theme or the other plugins.

## Process
1. Change the behaviour.
2. Add the case to `tests/selftest.php`.
3. Update `README.md` if what the plugin does has changed.

## Outputs
- The changed files, a version raise in the `linchpin.php` header.
- A zip of this folder for the owner.

## Human check
After the upload the owner signs in once, so a mistake in the login limits shows before the session ends.
