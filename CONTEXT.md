# Workspace contract

Five units, each released on its own. They are parallel, not a sequence, so the folders carry no numbers. Do not rename a unit folder: its name is the theme or plugin slug that the live site has active.

## Units

| Unit | Kind | Version lives in | Self-test |
|---|---|---|---|
| `tourkikanea-child/` | child theme of DNews | `style.css` header | `php tourkikanea-child/tests/selftest.php` |
| `tourkikanea-feed/` | plugin | `tourkikanea-feed.php` header | `php tourkikanea-feed/tests/selftest.php` |
| `tourkikanea-social/` | plugin | `tourkikanea-social.php` header | `php tourkikanea-social/tests/selftest.php` |
| `neural-optimizer-lite/` | plugin | `neural-optimizer-lite.php` header | `php neural-optimizer-lite/tests/selftest.php` |
| `Linchpin-next/Linchpin-next/` | plugin | `linchpin.php` header | `php Linchpin-next/Linchpin-next/tests/selftest.php` |

The version number has one home, the header named above. Do not copy it into any other file.

## Release

1. Run the unit's self-test and `php -l` on PHP 7.4 and on PHP 8.3. No local PHP: `docker run --rm -v "<repo>:/r" -w /r php:7.4-cli php <test>`.
2. Raise the version in the unit's header.
3. Commit the unit folder by name. Never `git add -A`: the root holds large local files.
4. Push to `main`. CI repeats step 1.
5. Build the zip from the commit: `git archive --format=zip -o <unit>.zip HEAD <unit>`. `.gitattributes` keeps `CONTEXT.md` and `tests/` out of it.
6. Tag the commit `<unit>-v<version>` (for example `tourkikanea-feed-v0.2.1`) and push the tag: `git push origin <tag>`.

## Factory and product

- Factory (tracked, stable): the unit folders, `docs/`, `.github/`, the contracts.
- Product (never tracked): the zips at the root. Each is rebuilt from a commit, so it is never edited by hand.

## Human check

The owner uploads the zip and looks at the live site. An agent does not upload, does not log in to WordPress and does not hold its secrets. Values from `wp-config.php` (database password, keys) are never written to a file in this repo.

## Local files, outside the map

Untracked by `.gitignore` (`/*` with exceptions). Leave them where they are: the local preview server serves the root, and other work refers to these paths.

| Path | What it is |
|---|---|
| `*.zip` | built units, plus third-party originals (`dnews.zip`, `stattery.*.zip`, `neural-optimizer-pro.zip`, `uploads.zip`) |
| `neural-optimizer-pro/`, `_review/` | third-party plugin source kept for reference |
| `uploads/`, `uploads-small/`, `png-to-jpg-map.csv` | media library copies and the image conversion map |
| `_preview/`, `preview/`, `.taste-skill/` | static design previews and their review reports |
| `*.html`, `llms.txt`, `robots.txt`, `site-*.png` | page texts and files the owner pastes or uploads to the site |
| `wp-config-optimized.txt`, `stattery-audit.md` | one-off deliverables for the owner |
