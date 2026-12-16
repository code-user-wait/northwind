# Publishing and architecture

## Features

### Reading

- Browse featured posts, recent updates, series, and topics on the home page. Visit `/category/{slug}`, `/tag/{slug}`, or `/series/{slug}` for an archive.
- Follow a table of contents, track reading progress, and see an estimated reading time. Each article can include an author card, related posts, tags, and links to the previous and next installments.
- Expand the update history to see publication dates and the author's notes for each version.
- Read code with syntax highlighting generated on the server at publication time. Unknown or omitted languages fall back to monospaced plain text.
- Search current public versions at `/search?q=`. The RSS feed at `/feed` and the sitemap at `/sitemap.xml` also include only publicly listed articles.
- Use keyboard navigation and reduced motion on responsive layouts.

[View the mobile layout](screenshots/mobile-home.png)

### Writing and moderation

- The dashboard shows published posts, drafts, pending comments, and series, along with recent edits and comments.
- The Markdown editor includes a toolbar, autosave, conflict warnings, and a server-rendered preview.
- Assign multiple categories, choose one primary category, add tags, and set an article's position in a series.
- Upload images to the media library, add alternative text, and reuse images in article bodies or covers. The server converts uploads to WebP. Covers also accept a URL or site path and default to a CSS gradient.
- Publish immediately, schedule a version, or take an article offline. Add a short note to each published version for readers.
- Compare the draft with the live version or compare two historical versions. The viewer highlights changed lines and individual Chinese characters. Restoring a version updates the draft and leaves the live page intact.
- Share a read-only preview of the latest draft or a specific version. Signed links work without signing in, expire automatically, and can be revoked.
- Choose public, unlisted, password-protected, or private visibility. A successful password unlock lasts for the session. Password-protected articles stay out of listings, search, RSS, sitemaps, and recommendations.
- Approve comments, mark them as spam, or delete them. Comments start in moderation and are disabled on nonpublic articles.
- Administrators can create author accounts and manage site-wide categories, tags, and series. Authors can sign in to the dashboard and work on their own articles. Login attempts are rate-limited, disabled accounts cannot sign in, and sessions regenerate on login.

## How publishing works

Northwind runs as a Laravel 12 application with PHP 8.4 and MariaDB 11.4 in the local environment. Laravel controllers render Blade templates as HTML. A small amount of JavaScript handles autosave, reading progress, and cover previews. Browser requests share the same origin, session, and CSRF protection. The blog needs no separate frontend server or API token.

### Drafts, snapshots, and scheduled posts

Each article keeps three references separate.

| Field or table | Purpose |
| --- | --- |
| `article_drafts` | The working copy, with `revision` and `published_revision` counters |
| `published_version_id` | The immutable snapshot that readers see |
| `scheduled_version_id` and `scheduled_publish_at` | The snapshot queued for publication and its publication time |

Publishing locks the article row in a transaction, increments `version_counter`, inserts an immutable snapshot into `article_versions`, updates the live pointer, and records an audit event. Further edits change only the draft.

See [scheduled publishing](installation.md#scheduled-publishing) for the scheduler command.

The snapshot covers the title, summary, body, and cover. Changes to categories, tags, and series apply immediately. The primary category drives navigation. Each article can belong to one series, and changing `series_position` leaves its URL intact.

### Public listings

The home page, archives, search, feed, and sitemap use the public listing scope. It requires a live version, public visibility, and an article that has not been deleted.

```php
Article::listedPublicly();
```

Direct links follow the article's visibility rules. Authors can preview drafts after signing in or share an expiring preview link.

### Concurrent edits

Autosave sends `base_revision` to `PATCH /admin/articles/{id}/draft`. The update succeeds only when the stored revision matches the editor's copy. This simplified example shows the revision check for an edit to the article body.

```sql
UPDATE article_drafts
SET body_markdown = ?, revision = revision + 1
WHERE id = ? AND revision = ?;
```

When no row matches, the server returns HTTP 409 and the editor shows a conflict warning. Publishing saves the current form first so the most recent keystrokes make it into the snapshot.

## Project layout

| Path | Contents |
| --- | --- |
| `app/Console/Commands/` | Installation, password resets, scheduled publishing, and version rendering |
| `app/Http/` | Controllers, request validation, and middleware for the public site and dashboard |
| `app/Models/` and `app/Policies/` | Users, articles, drafts, versions, categories, tags, series, comments, and access rules |
| `app/Services/` | Rendering, sanitization, media, access control, preview tokens, paths, publishing, draft writes, tables of contents, and auditing |
| `database/migrations/` and `database/seeders/` | Schema and demo content |
| `resources/views/` | Blade pages, components, previews, and error pages |
| `public/css/app.css` and `public/covers/` | Theme and demo cover images |
| `storage/app/private/media/` | Uploaded media outside the document root |
| `tests/Feature/` | Feature and security regression tests |
| `bin/` | Local container scripts |
