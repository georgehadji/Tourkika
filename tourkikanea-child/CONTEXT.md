# tourkikanea-child — the site's front end

One job: everything a visitor sees. A child theme of DNews that replaces the parent's templates and styles.

## Inputs
- Working: the template named by the task (`front-page.php`, `single.php`, `archive.php`, `page.php`, `search.php`, `404.php`, `header.php`, `footer.php`, `sidebar.php`, `comments.php`).
- Reference: `functions.php`. All helpers start with `tn_`; find one with `grep -n "^function tn_" functions.php` and read only that function.
- Reference: `style.css`. Its first lines record the design decisions; the tokens are at `:root`.
- Reference: `tests/selftest.php`, for how a helper is expected to behave.

Do NOT load: all of `functions.php` or `style.css` at once, the parent theme, the plugins, the `uploads/` copies.

## Process
1. Change the template or the helper.
2. A helper with logic gets a case in `tests/selftest.php`.
3. Text shown to visitors is Greek. Colours and fonts go through the `:root` tokens.
4. Posts carry their source in the `tn_source` taxonomy and the Turkish headline in the `tn_original_title` post meta. Templates read both through helpers, never directly.

## Outputs
- The changed files, and a version raise in the `style.css` header.
- `tourkikanea-child.zip` at the repo root, built as the root `CONTEXT.md` says.

## Human check
The owner uploads the zip and looks at the home page, one article and one category, on a phone and on a desktop.
