# tourkikanea-social — sharing to social networks

One job: when a post is published, share it once on the Facebook Page, the Telegram channel and Threads. One file, `tourkikanea-social.php`.

## Inputs
- Working: `tourkikanea-social.php`. Its header comment is the one home of the `wp-config.php` constants.
- Reference: `tests/selftest.php`.

Do NOT load: the feed plugin, except to confirm the one name this unit reads from it (`tn_feed_importance` post meta).

## Process
1. `queue()` runs on `transition_post_status`: a post that becomes published gets a WP-Cron event. Nothing is sent during the request that publishes.
2. `share()` runs from cron. It checks `wanted()` (published post, no password, feed stories only from `TN_SOCIAL_MIN_IMPORTANCE`, default 2), builds a lead of about 40 words, and calls `facebook()`, `telegram()` and `threads()`.
3. Facebook and Threads each take at most `TN_SOCIAL_DAILY_MAX` posts a day (default 5, counted in the options `tn_social_day_facebook` and `tn_social_day_threads`); past it a post skips that network only, with no retry and no alert. The last `TN_SOCIAL_RESERVE` places (default 2) are kept for importance 3 and posts written by hand; from `TN_SOCIAL_EVENING` (default 20:00) the hourly `evening()` gives places still empty to today's skipped importance 2 stories, newest first, and later importance 2 stories may use them too.
4. Each success is added to the post meta `tn_social_done`, so nothing is ever posted twice. A failed network is retried an hour later, three tries in all. After the last one, `alert()` tells the owner on Telegram (`TN_SOCIAL_TG_ALERT`) which network failed and why, once a day at most per network.
5. `renew_threads()` runs weekly and keeps the renewed Threads token in the option `tn_social_threads`; a new token set in wp-config wins over it. A failed renewal is alerted the same way.

## Rules
- Tokens are constants in `wp-config.php`, never in this file, and never in a log line.
- A network without its constants is skipped, so the plugin can go live one network at a time.
- `uninstall.php` removes every option and meta this unit writes; the self-test fails if one is missing.
- The Graph API version lives in `FACEBOOK`. Meta supports a version for about two years; v27.0 came out in November 2026.

## Outputs
A post on each set-up network, and `tn_social_done` on the WordPress post.

## Human check
The owner publishes one post and sees it on the Page, the channel and Threads, each once.
