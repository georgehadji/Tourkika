# Linchpin

Small, no-settings hardening plugin for tourkikanea.gr. One file: `linchpin.php`.

- Hides usernames (REST user routes, author archives, feeds, oEmbed, users sitemap).
- Rate-limits logins and password resets per IP: 5 failures lock for 15 minutes, the third lockout in a day locks for 24 hours. Lockouts are written to the PHP error log.
- The password-reset form answers the same for an account that exists and one that does not.
- Behind a local reverse proxy it reads the visitor IP from `X-Real-IP` / `X-Forwarded-For`.
- Behind a CDN, name its visitor-IP header in `wp-config.php`: `define( 'LINCHPIN_IP_HEADER', 'HTTP_CF_CONNECTING_IP' );` for Cloudflare. Only while the server is reachable through the CDN alone.
- MCP and abilities REST routes need the `edit_posts` capability.
- Sends `Referrer-Policy`, `X-Frame-Options`, `Permissions-Policy` and (on HTTPS) `Strict-Transport-Security`.
- Turns off XML-RPC logins (`system.multicall` brute force).
- Hides the WordPress version and disables the admin file editor. It is the only plugin here that does.

Test: `php tests/selftest.php`
