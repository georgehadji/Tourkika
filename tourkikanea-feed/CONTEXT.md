# tourkikanea-feed — automatic stories

One job: turn Turkish news that concerns Greece into Greek posts. One file, `tourkikanea-feed.php`.

## Inputs
- Working: `tourkikanea-feed.php`. Its header comment is the one home of the `wp-config.php` constants.
- Reference: `../docs/ideas/aftomati-roi-eidiseon.md`, for why it works this way and what it must not do.
- Reference: `tests/selftest.php`.

Do NOT load: the theme, except to confirm the names it reads (`tn_source` taxonomy, `tn_original_title` meta).

## Process
Every 3 hours `tick()` runs step 1 only. Steps 2 to 4 run in `work()`, one story per request, scheduled 30 seconds apart (up to `TN_FEED_PER_RUN`): a host that cuts a long request then costs one story. Each step writes a `[tn-feed] … after N s` line to the PHP error log (on this host `public_html/error_log`; `WP_DEBUG` is false, so there is no `debug.log`).
1. `scan()` reads `SOURCES`, and a cheap model keeps the titles that concern Greece or Cyprus, or that expose the Turkish state: scandals, corruption, trafficking networks, persecution. Those go to the front of the queue. Behind them it keeps other lasting Turkish news: foreign policy, defence, domestic politics, the Kurdish issue, the economy, society and minorities. The queue holds 50; the newest of those others are dropped first. The writer picks a category from `CATEGORIES`.
2. `process_one()` fetches one article; a strong model rates its importance (1 to 3) and writes the title, a summary whose length follows the importance, the context and the category. Nothing is translated. A second call checks title, summary and context against the original.
3. The post is saved. Its picture is the one the source article names (`og:image`, a JPEG, PNG or WebP at least 600 px wide and at most 25 megapixels, fetched before the post is saved and only on the story's first attempt; an address a previous story used is refused as the outlet's default card; every refusal writes a `[tn-feed] picture …` line), else the category's, else `TN_FEED_IMAGE`; with the article's picture the footer reads «Πηγή και φωτογραφία». `TN_FEED_PHOTO` false turns the article's picture off. It is published only if the source is a state body, the check passed and dry run is off. Otherwise it is a draft.
4. `notify()` sends a Telegram message with signed approve and reject links, handled by `decide()`. Only stories of importance 2 or 3: those of 1 stay as drafts (or published, for state sources) without a message.

Cron runs from the command line (`php -q …/wp-cron.php` every 15 minutes, `DISABLE_WP_CRON` in wp-config), never over HTTP: a web server cuts the request before a story is done.

Rules that hold for every change:
- Model output and feed text are untrusted. `content()` escapes all of it.
- Keys are constants in `wp-config.php`, never in this file.
- A new source is a row in `SOURCES`; a new fixed rendering is a row in `GLOSSARY`.
- State while running lives in WordPress options (`tn_feed_seen`, `tn_feed_queue`, `tn_feed_recent`, `tn_feed_day`, `tn_feed_primed`, `tn_feed_lock`, `tn_feed_fail`), not in files. `uninstall.php` removes them, and must list any new one; the self-test fails otherwise.
- A story leaves the queue only once its post exists or it cannot be written; a failed attempt goes to the back, and `MAX_TRIES` ends it.
- Pages are read only through `fetch()`: the safe request, capped at `MAX_PAGE_BYTES`.
- Three LLM failures in a row, or a source silent for a day, send one Telegram alert (`health()`).
- Decision links expire after `LINK_TTL` and die once the post status changes; `link_valid()` decides. Approve only publishes; it never rewrites the post.

## Outputs
- The changed file, a version raise in its header, a case in `tests/selftest.php` for new logic.
- `tourkikanea-feed.zip` at the repo root.

## Human check
With dry run on, the owner reads the drafts in WordPress against the originals before turning it off.
