# Northwind Blog changelog

## v0.1.1

- Enforce media permissions for article covers and inline images across draft saves, version restores, and immediate or scheduled publication.
- Keep draft content and image references in sync when a save fails.
- Apply the same access rules to existing media references. If an image is unavailable after upgrading, select a replacement from the article author’s library.

No database migration is required for this patch.

## v0.1.0

The first Northwind Blog release brings Markdown editing, versioned publishing, and series navigation to independent writers and small editorial teams.

### Publishing

- Write in Markdown with autosave, revision checks, and server-rendered previews.
- Keep working drafts separate from published articles. Compare versions, restore earlier drafts, and schedule publication.
- Organize articles with categories, tags, and ordered series. Manage covers and inline images in the media library.

### Reading and access

- Browse articles by topic or series, search published content, and subscribe through RSS.
- View reading progress, a table of contents, and the author's update history.
- Choose public, unlisted, password-protected, or private visibility. Share expiring previews and moderate comments.

### Project documentation

- Added an English [setup guide](README.md) and [security policy](SECURITY.md).
- Documented the [private advisory process](docs/security/cve-request-playbook.md) for maintainers.

### Dependencies

- Updated Laravel Framework to 12.77.0, Guzzle to 7.17.5, and Guzzle PSR-7 to 2.13.8.
