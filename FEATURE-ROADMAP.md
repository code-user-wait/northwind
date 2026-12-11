# Feature roadmap: media, visibility, preview, maps

Status: **A (media), B (visibility/password) and C (signed preview) are
implemented.** D (map blocks) remains a proposal.

This document turns the previous discussion into an implementation order. The
guiding rule is: **do not call a server-side password gate "encryption"**. A
password gate hides content from ordinary readers; it does not make the
database unreadable.

## Scope

| Phase | Feature | Priority |
|---|---|---|
| A | Media library and inline images | P0 — implemented |
| B | Visibility: public / unlisted / password / private | P0 — implemented |
| C | Signed preview links | P1 — implemented |
| D | Structured map blocks | P2 — planned |

Recommended order: **A → B → C → D**. Phase A establishes the private/public
media boundary that Phase B depends on. Phase C is useful without B, but fits
naturally after the access model exists.

## A. Media library and inline images

Implemented in `app/Services/MediaStorage.php`, `MediaLibrary.php`,
`MediaAccess.php`, `Admin\MediaController`, `MediaController`, and the editor
media dialog.

### A1. Data model

```text
media
  id, uuid, uploader_id
  original_path, public_path
  mime, width, height, bytes, checksum
  alt_text, status(private|public|deleted)
  created_at, deleted_at

media_usages
  media_id, owner_type(draft|version), owner_id, role(inline|featured)
  unique(media_id, owner_type, owner_id, role)
```

Add `featured_media_id` to `article_drafts` and `article_versions`. Keep the
existing `cover_image` string as a fallback for external URLs and existing demo
content.

### A2. Storage

- Originals: `storage/app/media/` — never inside `public/`.
- Public derivatives: `storage/app/public/media/` — exposed through
  `php artisan storage:link`.
- Draft, password and private articles only get private media URLs.
- Re-encode every upload through GD or Imagick:
  - max 10 MB, max 8000×8000;
  - strip EXIF;
  - reject SVG;
  - system-generated filename (UUID or content hash);
  - store width/height and checksum.
- Raise PHP upload limits and `client_max_body_size` in production.

Infrastructure changes:

- add `gd` or `imagick` to the PHP container;
- add `intervention/image`;
- run `php artisan storage:link`;
- add a queue only if processing becomes slow.

### A3. Upload and library

Routes:

```text
POST   /admin/media                 upload
GET    /admin/media                 library / JSON list
DELETE /admin/media/{media}         soft delete or block if referenced
GET    /media/{uuid}/{filename}     public derivative
```

Controller/service responsibilities:

- authorize uploads (author owns article, or admin);
- validate MIME and decode the image server-side;
- save original, generate derivative;
- return `{id, uuid, url, alt, width, height}`;
- write `media_usages` when the editor inserts media.

Editor UI:

- “插入图片” opens a library modal;
- upload, select, alt text, caption;
- inserts stable Markdown `![alt](media:uuid)`;
- cover picker uses `featured_media_id` with URL fallback.

### A4. Rendering

`MarkdownRenderer` must resolve `media:uuid` before CommonMark:

- public article → public derivative absolute URL;
- preview/password/private article → short-lived signed media URL.

Publish flow:

1. resolve all `media:uuid` references;
2. ensure a public derivative exists for every referenced media;
3. render `body_html`;
4. copy media IDs/URLs into the immutable version;
5. write `media_usages` for the version.

Deletion:

- block hard delete while any draft or version references the media;
- soft delete, then GC only unreferenced files;
- cover usage counts as a reference.

### A5. Tests

- wrong MIME, polyglot, SVG, oversized file, pixel bomb;
- re-encoded output has correct MIME and dimensions;
- private original returns 404;
- public derivative returns 200;
- draft image is not public;
- referenced media cannot be deleted;
- HTML contains the resolved URL, not `media:uuid`.

## B. Visibility and password access

Implemented with `articles.visibility`, `access_password_hash`, separate
`listedPublicly`/`accessiblePublished` scopes, `ArticleAccess`, the password
gate, and the editor visibility panel.

### B1. Four states

```text
articles.visibility = public | unlisted | password | private
articles.access_password_hash = nullable
```

- **public**: normal public listing and direct access.
- **unlisted**: direct link only; excluded from home, archives, search, RSS,
  sitemap, related posts and series catalogs.
- **password**: direct link shows a password gate; excluded from discovery.
- **private**: author/admin only; external readers need a signed preview link.

`is_public` remains the “has been published” flag; `visibility` is the access
level. Do not overload one column with both meanings.

### B2. Split the read scopes

Current code uses `Article::publiclyVisible()` for both listing and direct
article access. Split it before adding visibility:

```php
Article::listedPublicly();      // public only: home, archives, search, feed, sitemap, related
Article::accessiblePublished(); // public + unlisted + password; private only for owner/admin
```

Update:

- `HomeController`
- `ArchiveController`
- `SearchController`
- `FeedController`
- `SitemapController`
- `PublicArticleResolver`
- series catalog and related-post queries

If this split is skipped, unlisted/password articles either 404 or leak into
listings.

### B3. Password gate

Routes:

```text
GET  /posts/{slug}              existing article page
POST /posts/{article}/unlock    validate password, set session unlock
```

Rules:

- hash with Argon2id/bcrypt; never store plaintext;
- rate limit per IP + article;
- generic error messages;
- session key `article_unlocked:{id}` with a TTL;
- changing the password invalidates old unlock sessions;
- password gate pages send `noindex`, `no-store`;
- comments, related posts and series navigation are disabled for locked
  articles;
- password media uses signed URLs, never public derivatives;
- do not put the password in the URL.

### B4. Editor UI

Add a “可见性” panel:

- public / unlisted / password / private;
- new password + confirm; blank means “keep existing”;
- “清除密码” action;
- explicit warning that password protection is not encryption;
- write an audit event on visibility/password changes.

Autosave must not re-hash an empty password field on every request.

### B5. Tests

- unlisted/password/private absent from home, category, tag, series, search,
  feed, sitemap and related posts;
- direct unlisted link works;
- locked password article does not contain body text;
- wrong password is rate-limited;
- correct password unlocks for the session, expires, and is invalidated by a
  password change;
- private article returns 404 to anonymous users;
- password article images are not publicly accessible;
- comments are closed for non-public articles.

## C. Signed preview links

Implemented in `app/Services/PreviewTokens.php`, `PreviewController`,
`Admin\PreviewTokenController`, the `preview_tokens` table, and the
"分享预览" panel on the article editor. A token is bound to either the working
draft or one immutable version at issue time, so there is no `/v/{version}`
sub-route: the link always shows exactly what was shared. Media access is
granted through a session grant written by the preview page, not by signing
every image URL.

Table:

```text
preview_tokens
  id, article_id, version_id nullable
  token_hash, expires_at, revoked_at, created_by, created_at
```

Routes:

```text
GET /preview/{token}
GET /preview/{token}/v/{version}
```

Rules:

- store only the token hash;
- default 7-day expiry, revocable, regenerable;
- token can show the latest draft or one immutable version;
- `noindex`, `no-store`, `Referrer-Policy: no-referrer`;
- signed media URLs for private images;
- no admin navigation, no comments, no publish actions;
- audit token creation and revocation.

## D. Structured map blocks

Do **not** allow raw `<iframe>` in Markdown. Add a validated block:

```text
{{map lat="31.2304" lng="121.4737" zoom="13" label="上海"}}
```

Pipeline:

1. parse and validate latitude/longitude/zoom/label;
2. replace with an internal placeholder before Markdown rendering;
3. run HTMLPurifier;
4. replace the placeholder with a server-generated map component.

Presentation:

- first choice: location card with coordinates and links to OpenStreetMap,
  Apple Maps or Google Maps;
- optional embedded OpenStreetMap iframe with click-to-load, `loading="lazy"`,
  `sandbox`, `referrerpolicy`, and CSP `frame-src`;
- Google Maps iframe requires an API key and billing; defer.

## Cross-cutting security

- Password protection ≠ encryption. True encryption needs client-side key
  derivation, ciphertext at rest, no password recovery, and a separate search
  strategy; do not mix it into the normal publishing model without a separate
  “vault” design.
- Add `frame-src` to CSP if maps are embedded.
- Never render unsanitized author HTML or arbitrary iframes.
- Re-check that `private`/`password` media cannot be fetched by URL guessing.
- Keep audit logs for visibility, password, preview-token and media deletion.
- Add regression tests for every new public boundary before launch.

## Suggested commits

```text
feat(media): add media schema, private storage, and upload endpoint
feat(media): add library, markdown resolution, and publish derivatives
feat(visibility): add public/unlisted/password/private states and scopes
feat(visibility): add password gate and private media access
feat(preview): add signed preview tokens
feat(map): add validated location blocks
test/docs: cover media isolation, password gates, preview, and maps
```

## Open questions

1. Should an unlisted article appear in its series catalog? Default: no.
2. Should a password article show its title before unlock? Default: yes, body
   and cover locked; hide the title too for sensitive content.
3. Should password articles be indexable? Default: no.
4. Should media library be available to authors or admin-only? Default: authors
   can upload to their own articles.
5. Do we need true encryption, or is a password gate enough? Default: password
   gate only.
