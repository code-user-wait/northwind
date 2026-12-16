# Operations and maintenance

## Tests and maintenance

Run the feature suite against the dedicated MariaDB database `blog_test`. The test configuration assumes the default database gateway and port. If you changed either setting, point the test environment at the isolated test database before running the suite.

```bash
./bin/test.sh
```

The suite covers publishing and autosave conflicts, preview access and expiry, login throttling, output escaping, media isolation, article visibility, archives, search, comment moderation, feeds, sitemaps, version comparisons, time zones, syntax highlighting, and re-rendering.

Audit Composer dependencies from the application container.

```bash
container exec blog-app sh -lc 'COMPOSER_HOME=/tmp/composer php /app/.tools/composer.phar audit'
```

After changing the renderer, preview which historical versions would need new `body_html`. The dry run leaves stored content untouched.

```bash
container exec blog-app php artisan blog:rerender-versions --dry-run
```

## Security and deployment

Follow the [security policy](../SECURITY.md) to report a suspected vulnerability privately. Keep sensitive details out of public issues.

Before exposing a deployment, review the [historical security audit](../SECURITY-AUDIT.md), [hardening roadmap (Chinese)](../SECURITY-ROADMAP.md), and milestone M4 in the [development plan (Chinese)](../PLAN.md).

- Use a production environment with debugging disabled. Replace all demo credentials, keep secrets outside the repository, and configure trusted hosts and the public application URL.
- Serve only the `public/` directory through an HTTPS web server. Enable secure session cookies and keep the development server and database off the public network.
- Run the dependency audit again for the build you plan to deploy. Review outstanding advisories and run the test suite after updates.
- Configure the scheduler, test the site's content security policy, and rehearse restoring the database, private media, and encryption key from a protected backup.

## Verify an installation

| Check | Expected result |
| --- | --- |
| `/up` | The application responds with HTTP 200. |
| `/admin` in a signed-out browser | The browser reaches the sign-in form. |
| Save a change to a published article as a draft | The editor shows the change while the public article keeps its previous text. |
| `/feed` and `/sitemap.xml` | A new public article appears after publication. Drafts stay out of both resources. |

## Roadmap

The [feature roadmap](../FEATURE-ROADMAP.md) describes media, visibility, preview links, and planned map blocks. Other pending work includes permalink presets and redirects, comment notifications, two-factor authentication, self-service password resets, a backup and restore interface, and production deployment tooling. A full Content Security Policy still needs nonces for inline scripts.
