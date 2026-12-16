# Northwind Blog

Northwind Blog is a self-hosted PHP blog for independent writers and small editorial teams. Authors can revise a published article without changing what readers see. Readers can follow a series in order, browse by topic, and see what changed with each update.

**Development status** — The publishing workflow runs locally. The project has no tagged release yet. The setup below uses HTTP, debug mode, and a public demo password. Keep it on your development machine.

[Quick start](#quick-start) · [Features](#features) · [How publishing works](#how-publishing-works) · [Security policy](SECURITY.md) · [Changelog](CHANGELOG.md) · [License](#license)

![Northwind Blog home page with featured posts and series](docs/screenshots/home.png)

## Quick start

The development scripts use the Apple `container` CLI on macOS with Apple silicon. The original setup was tested with CLI version 1.3.1.

From the repository root, run:

```bash
./bin/container-up.sh
```

| Local resource | Address or credentials |
| --- | --- |
| Blog | <http://127.0.0.1:18080> |
| Admin dashboard | <http://127.0.0.1:18080/admin> |
| Demo administrator | `admin@example.com` |
| Demo password | `password123` |

> **Local use only.** Change the demo credentials before deploying. Never forward the application or database port to the public internet.

The script starts the container service if necessary, creates or starts `blog-db` and `blog-app`, creates the `blog_test` database, and mounts the project at `/app`. On the first run, it installs PHP extensions and Composer dependencies, prepares `.env` and `APP_KEY`, runs migrations, and creates the administrator and default categories.

The development server maps port `8080` in the container to `127.0.0.1:18080` on the host. By default, MariaDB binds to the Apple container gateway at `192.168.65.1:13306`. The application uses `DB_HOST=192.168.65.1` and `DB_PORT=13306`.

```bash
./bin/logs.sh             # Show application and database logs
./bin/shell.sh            # Open a shell in the application container
./bin/test.sh             # Run PHPUnit in the container
./bin/container-down.sh   # Stop the containers and keep the database volume
```

### Try the editorial workflow

With the containers running, load the demo content. The seeder skips existing article slugs and can update categories, tags, and series.

```bash
container exec blog-app php artisan db:seed --class=DemoContentSeeder --force
```

1. Open the [featured article](http://127.0.0.1:18080/posts/build-a-blog-with-laravel) and follow the series navigation. The demo includes six published posts and both approved and pending comments.
2. Sign in to the dashboard, edit the [article on drafts](http://127.0.0.1:18080/posts/draft-and-published-version), and save the change as a draft. Preview it in the editor.
3. Open the public article in a separate browser window. Readers still see the previous version until you publish the draft.

![Article page with reading tools and series navigation](docs/screenshots/article.png)

## Features

### Reading

- Browse featured posts, recent updates, series, and topics on the home page. Visit `/category/{slug}`, `/tag/{slug}`, or `/series/{slug}` for an archive.
- Follow a table of contents, track reading progress, and see an estimated reading time. Each article can include an author card, related posts, tags, and links to the previous and next installments.
- Expand the update history to see publication dates and the author's notes for each version.
- Read code with syntax highlighting generated on the server at publication time. Unknown or omitted languages fall back to monospaced plain text.
- Search current public versions at `/search?q=`. The RSS feed at `/feed` and the sitemap at `/sitemap.xml` also include only publicly listed articles.
- Use keyboard navigation and reduced motion on responsive layouts.

![Mobile layout of the Northwind Blog home page](docs/screenshots/mobile-home.png)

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

Scheduled publication requires a running Laravel scheduler. To try it locally, keep the following command running in a separate terminal. The scheduler checks for due snapshots every minute.

```bash
container exec blog-app php artisan schedule:work
```

The snapshot covers the title, summary, body, and cover. Changes to categories, tags, and series apply immediately. The primary category drives navigation. Each article can belong to one series, and changing `series_position` leaves its URL intact.

### Public listings

The home page, archives, search, feed, and sitemap use the public listing scope. It requires a live version, public visibility, and an article that has not been deleted.

```php
Article::listedPublicly();
```

Direct links follow the article's visibility rules. Authors can preview drafts after signing in or share an expiring preview link.

### Concurrent edits

Autosave sends `base_revision` to `PATCH /admin/articles/{id}/draft`. The update succeeds only when the stored revision matches the editor's copy.

```sql
UPDATE article_drafts
SET ..., revision = revision + 1
WHERE article_id = ? AND revision = ?;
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

## Tests and maintenance

Run the feature suite against the dedicated MariaDB database `blog_test`.

```bash
./bin/test.sh
```

The previous local run documented 79 passing tests and 381 assertions. Coverage includes publishing and autosave conflicts, preview access and expiry, login throttling, output escaping, media isolation, article visibility, archives, search, comment moderation, feeds, sitemaps, version comparisons, time zones, syntax highlighting, and re-rendering.

Audit Composer dependencies from the application container.

```bash
container exec blog-app sh -lc 'COMPOSER_HOME=/tmp/composer php /app/.tools/composer.phar audit'
```

After changing the renderer, preview which historical versions would need new `body_html`. The dry run leaves stored content untouched.

```bash
container exec blog-app php artisan blog:rerender-versions --dry-run
```

## Security and deployment

Follow the [security policy](SECURITY.md) to report a suspected vulnerability privately. Keep sensitive details out of public issues.

The local setup is intended for development. Before exposing a deployment, review the [historical security audit](SECURITY-AUDIT.md), [hardening roadmap (Chinese)](SECURITY-ROADMAP.md), and milestone M4 in the [development plan (Chinese)](PLAN.md).

- Use a production environment with debugging disabled. Replace all demo credentials, keep secrets outside the repository, and configure trusted hosts and the public application URL.
- Serve only the `public/` directory through an HTTPS web server. Enable secure session cookies and keep the development server and database off the public network.
- Run the dependency audit again for the build you plan to deploy. Review outstanding advisories and run the test suite after updates.
- Configure the scheduler, test the site's content security policy, and rehearse restoring the database, private media, and encryption key from a protected backup.

## Roadmap

The [feature roadmap](FEATURE-ROADMAP.md) describes media, visibility, preview links, and planned map blocks. Other pending work includes permalink presets and redirects, comment notifications, two-factor authentication, self-service password resets, a backup and restore interface, and production deployment tooling. A full Content Security Policy still needs nonces for inline scripts.

## License

- The [MIT License](LICENSE) covers the source code. The current copyright holder is Northwind Blog contributors.
- [CC BY 4.0](CONTENT-LICENSE.md) covers the demo article text. Screenshots are for documentation and contain third-party photographs.
- See [Credits](CREDITS.md) and [Third-party notices](NOTICE.md) for the licenses of images, fonts, and software dependencies.
