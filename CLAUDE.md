# tourkikanea.gr

WordPress code for tourkikanea.gr: one child theme and four plugins. What leaves this repo is one zip per unit, which the site owner uploads to WordPress.

Built on ICM: each folder does one job and says so in its own `CONTEXT.md`. If something needs explaining, the explanation goes in that folder's `CONTEXT.md`, not here.

## Where things live

| Folder | What it holds |
|---|---|
| `tourkikanea-child/` | the theme: templates, styles, `tn_` helpers |
| `tourkikanea-feed/` | plugin: automatic stories from Turkish news feeds |
| `tourkikanea-social/` | plugin: shares new posts on Facebook, Telegram and Threads |
| `neural-optimizer-lite/` | plugin: unloads Elementor and MetForm assets where unused |
| `Linchpin-next/Linchpin-next/` | plugin: hardening (logins, REST, headers) |
| `docs/` | ideas and decisions, not code |
| `.github/workflows/` | CI: lint and every unit's self-test on PHP 7.4 and 8.3 |

Everything else at the root is local and untracked. `CONTEXT.md` lists it.

## Route by the task

| If | Go to | Then stop at |
|---|---|---|
| changing how the site looks or what a template shows | `tourkikanea-child/CONTEXT.md` | tests pass, owner sees the change |
| changing the automatic stories | `tourkikanea-feed/CONTEXT.md` | tests pass, owner reviews drafts |
| changing what is shared on social networks | `tourkikanea-social/CONTEXT.md` | tests pass, owner sees one post on each network |
| changing asset loading | `neural-optimizer-lite/CONTEXT.md` | tests pass |
| changing security behaviour | `Linchpin-next/Linchpin-next/CONTEXT.md` | tests pass |
| releasing a unit | `CONTEXT.md`, section Release | owner uploads the zip |
| a new idea, not yet code | `docs/CONTEXT.md` | owner confirms the direction |
| asked for status | version header of each unit, then `git log` | report what exists |

## The one rule

Nothing reaches the live site from here. A release ends at a tested zip; the owner uploads it.
