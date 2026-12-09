# tourkikanea-feed — automatic stories

One job: turn Turkish news that concerns Greece into Greek posts. One file, `tourkikanea-feed.php`.

## Inputs
- Working: `tourkikanea-feed.php`. Its header comment is the one home of the `wp-config.php` constants.
- Reference: `../docs/ideas/aftomati-roi-eidiseon.md`, for why it works this way and what it must not do.
- Reference: `tests/selftest.php`.

Do NOT load: the theme, except to confirm the names it reads (`tn_source` taxonomy, `tn_original_title` meta).

## Process
The file runs these in order, every 6 hours:
1. `scan()` reads `SOURCES`, and a cheap model keeps the titles that concern Greece.
2. `process_one()` fetches one article; a strong model writes the title, summary, context, category and translation; a second call checks the summary against the original.
3. The post is saved. It is published only if the source is a state body, the check passed and dry run is off. Otherwise it is a draft.
4. `notify()` sends a Telegram message with signed approve and reject links, handled by `decide()`.

Rules that hold for every change:
- Model output and feed text are untrusted. `content()` escapes all of it.
- Keys are constants in `wp-config.php`, never in this file.
- A new source is a row in `SOURCES`; a new fixed rendering is a row in `GLOSSARY`.
- State while running lives in WordPress options (`tn_feed_seen`, `tn_feed_queue`, `tn_feed_recent`, `tn_feed_day`, `tn_feed_primed`), not in files. `uninstall.php` removes them, and must list any new one.
- Decision links expire after `LINK_TTL` and die once the post status changes; `link_valid()` decides. Approving swaps `NOTE` for the translation and keeps edits. The posts list offers a fresh link as a row action.

## Outputs
- The changed file, a version raise in its header, a case in `tests/selftest.php` for new logic.
- `tourkikanea-feed.zip` at the repo root.

## Human check
With dry run on, the owner reads the drafts in WordPress against the originals before turning it off.
