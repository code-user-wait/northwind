# Northwind Blog

A self-hosted publishing platform for independent writers and small editorial teams, built with PHP and Laravel.

[Quick start](#quick-start) · [Publishing guide](docs/publishing.md) · [Operations](docs/maintenance.md) · [Changelog](CHANGELOG.md) · [Security](SECURITY.md)

![Northwind Blog home page with featured articles and series](docs/screenshots/home.png)

## Publish at your own pace

Northwind keeps the live article, the working draft, and the next scheduled version separate. You can prepare a correction for tomorrow, share it with an editor today, and continue writing without changing what readers see.

| Write | Review | Publish |
| --- | --- | --- |
| Edit Markdown with autosave and conflict warnings. Reuse images from the media library. | Compare revisions in the editor and share a read-only preview that expires. | Publish immediately or schedule a snapshot. Add a short note explaining what changed. |

Restore an earlier version as a draft at any time. The current article stays online until you publish the replacement.

## A reading experience built around series

Give each series a table of contents and a reading order. Readers can move between installments, search public articles, browse by topic, and subscribe through RSS. Reordering a series keeps existing article links intact.

| Article and series navigation | Editorial dashboard |
| --- | --- |
| [![Article page with reading progress and a table of contents](docs/screenshots/article.png)](docs/screenshots/article.png) | [![Dashboard with recent edits and comments](docs/screenshots/admin-dashboard.png)](docs/screenshots/admin-dashboard.png) |

[View the mobile layout](docs/screenshots/mobile-home.png) · [Explore visibility and moderation](docs/publishing.md#writing-and-moderation)

## Quick start

On macOS with Apple silicon, install the Apple `container` CLI and make sure Python 3 and curl are available. Run these commands from the directory where you keep your projects.

```bash
git clone https://github.com/code-user-wait/northwind.git
cd northwind
./bin/container-up.sh
```

If you downloaded a source archive, extract it and run just `./bin/container-up.sh` from the extracted directory.

Open the [blog](http://127.0.0.1:18080) or the [dashboard](http://127.0.0.1:18080/admin). The [installation guide](docs/installation.md) covers sign-in, sample articles, scheduling, and upgrades. The interface and sample articles are in Chinese.

> The quick start uses shared credentials, debug mode, and HTTP. Before exposing a site to the internet, follow the [deployment checklist](docs/maintenance.md#security-and-deployment).

## Documentation

| Guide | What it covers |
| --- | --- |
| [Installation](docs/installation.md) | Set up PHP 8.4 and MariaDB 11.4 with Apple containers, load sample content, and run the scheduler. |
| [Publishing and architecture](docs/publishing.md) | Understand the editorial workflow, article visibility, Laravel 12 and Blade, and revision handling. |
| [Operations and maintenance](docs/maintenance.md) | Run tests, audit dependencies, prepare a deployment, and check the installation. |
| [Changelog](CHANGELOG.md) | Review changes by version. |

## Support and security

For a bug report or feature request, [open an issue](https://github.com/code-user-wait/northwind/issues) with your version and the expected behavior. For suspected vulnerabilities, follow the [security policy](SECURITY.md) and [report privately](https://github.com/code-user-wait/northwind/security/advisories).

## License

Northwind Blog is distributed under the [MIT License](LICENSE). The [content license](CONTENT-LICENSE.md) covers the sample articles. See [credits](CREDITS.md) and [third-party notices](NOTICE.md) for images, fonts, and dependencies.
