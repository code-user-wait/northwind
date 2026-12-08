# Security audit — Northwind Blog (local build)

Date: 2026-12-08

Scope: current working tree, local Apple-container deployment, public site, admin, comments, search, RSS/sitemap, article publishing, media upload, visibility/password access.
Method: code review, route inspection, HTTP smoke tests, Laravel feature tests, `composer audit`.

## Verdict

This is a **Laravel monolith with server-rendered Blade views**, not a separated frontend/backend:

```
Browser
  → Laravel router / middleware / session
  → Controller
  → Blade view (HTML)
  → same-origin fetch only for autosave (PATCH /admin/articles/{id}/draft)
```

There is no SPA, no separate API application, no token-based frontend, and no CORS/API boundary. The small amount of JavaScript is progressive enhancement. The browser and admin share the same session, CSRF token, routes and deployment.

## Findings

| # | Severity | Finding | Status |
|---|---|---|---|
| 1 | **High** | App and MariaDB were published on all host interfaces (`*:18080`, `*:13306`), so another device on the LAN could reach the dev server and database with development credentials. | **Fixed.** App is bound to `127.0.0.1:18080`; DB is bound to the Apple-container gateway `192.168.65.1:13306`; `bin/container-up.sh` now uses these bindings. |
| 2 | **Medium** | Open redirect through a protocol-relative path: `GET //evil.example/` returned `301 Location: http://evil.example/`. | **Fixed.** Trailing-slash middleware now rejects decoded paths starting with `//` or containing backslashes; regression test added. |
| 3 | **Medium** | Development defaults: `APP_DEBUG=true`, admin password `password123`, DB passwords in the local script, no HTTPS. | **Local-only.** These must never reach a public deployment. See “Deployment blockers” below. |
| 4 | **Medium** | No full Content-Security-Policy. Inline scripts/styles (autosave, preview, reading progress) make a strict CSP non-trivial. | **Partial.** Added `Content-Security-Policy: frame-ancestors 'self'`, plus `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`. A nonce-based CSP is still a gap. |
| 5 | **Medium** | The `author` role exists, but `EnsureUserIsAdmin` blocks authors from the admin area entirely. | **Functional gap, not a current privilege leak.** If authors are enabled, list queries must be scoped and every route must keep the ArticlePolicy checks. |
| 6 | **Low** | Search accepted arbitrarily long query strings and used `LIKE` over article HTML. | **Fixed.** Query is limited to 100 characters; SQL is parameterized and LIKE wildcards are escaped. |
| 7 | **Low** | `DOMDocument::loadHTML()` processed stored HTML without `LIBXML_NONET`. | **Fixed.** Added `LIBXML_NONET`. |
| 8 | **Low** | Cover image accepted protocol-relative URLs (`//host/...`) in addition to http(s) and site-local paths. | **Fixed.** Validation now allows `https://`, `http://`, or a single `/...` path, not `//...`. |
| 9 | **Low** | No `TrustHosts` / host-header hardening; absolute URLs depend on `APP_URL` and the incoming Host header. | **Open.** Low risk locally; configure trusted hosts/proxies before production. |
| 10 | **Low** | No self-service password reset, 2FA, security audit trail viewer, or tested backup/restore flow. | **Open.** Planned for M4; backup is a launch blocker. |
| 11 | **Info** | Media upload endpoint now exists. | **Implemented with controls:** MIME/image validation, 10 MB and 30 MP limits, server-side decode and WebP re-encode, no SVG, UUID filenames, private originals outside the docroot, reference-based deletion and access checks. No malware scanner yet. |
| 12 | **Info** | `/.env`, `/storage/logs/...`, `/vendor/...`, `/composer.json` are not web-accessible. | **Verified 404** through the current server. |
| 13 | **Info** | Password protection is access control, not encryption. | **Implemented:** Argon2id/bcrypt hash, per-article/IP rate limit, 30-minute session unlock, fingerprint invalidation on password change, noindex/no-store, excluded from discovery, private media access. Database administrators can still read content. |

## Positive controls

- CSRF on all POST/PATCH/DELETE forms and fetch requests.
- Session regeneration on login; logout invalidates the session.
- Login throttling with generic error messages; disabled users rejected.
- `ArticlePolicy` on article/draft/version/preview/restore actions; admin middleware on admin routes.
- Split read scopes: `listedPublicly()` for discovery and `accessiblePublished()` for direct URLs; unlisted/password/private articles stay out of archives, search, RSS and sitemap.
- Markdown rendered through CommonMark + HTMLPurifier; raw HTML stripped; links restricted to http/https/mailto; `media:uuid` references resolve through an access-checked media route.
- Previews are authenticated, `noindex`, `no-store`.
- Comments are plain text, escaped, moderated by default, rate-limited and honeypot-protected.
- Publish transaction with row lock, immutable snapshots and audit events.
- `composer audit`: no known dependency advisories at audit time.
- Media originals are private; public derivatives are served only while referenced by a public/unlisted version; password/private media requires author/admin or an unlocked session.
- Feature tests cover: publish isolation, stale draft 409, preview auth, XSS, login throttle, archive/search/feed leakage, comment moderation, version restore, media isolation, password gates and visibility boundaries.

## Deployment blockers (before any public URL)

1. `APP_ENV=production`, `APP_DEBUG=false`.
2. Replace the demo admin password; remove it from README/scripts.
3. HTTPS + `SESSION_SECURE_COOKIE=true` + secure cookies; HSTS (the middleware already adds HSTS only on HTTPS).
4. Firewall: never publish `18080` or `13306` beyond loopback/gateway; put a real web server in front.
5. Add `TrustHosts`, configure `APP_URL`, and set a real mail/password-reset policy.
6. Add a full CSP with nonces (or a documented, tested policy).
7. Implement and rehearse backup/restore; verify media + DB + `APP_KEY`.
8. Media: add a malware/image scanner if untrusted authors are invited; back up `storage/app/private/media` together with the database; keep originals non-executable.

## How to verify the fixes

```bash
# ports: app should be 127.0.0.1, db should be 192.168.65.1
lsof -nP -iTCP:18080 -sTCP:LISTEN
lsof -nP -iTCP:13306 -sTCP:LISTEN

# open redirect should be 404
curl -sS -o /dev/null -w '%{http_code} %{redirect_url}\n' 'http://127.0.0.1:18080//evil.example/'

# security headers
curl -sS -D - -o /dev/null http://127.0.0.1:18080/ | grep -iE 'content-security|x-frame|x-content|referrer'

# sensitive files should be 404
for p in /.env /storage/logs/laravel.log /vendor/autoload.php /composer.json; do
  curl -sS -o /dev/null -w "$p %{http_code}\n" "http://127.0.0.1:18080$p"
done
```
