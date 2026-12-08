# Third-party notices

This project is built with open-source software and uses third-party assets.
This file is a practical inventory, not legal advice. Always check the upstream
license for the exact version you deploy.

## Runtime and libraries

| Component | License | Notes |
|---|---|---|
| Laravel / Illuminate | MIT | https://laravel.com |
| league/commonmark | BSD-3-Clause | Markdown rendering |
| eZYang HTMLPurifier | LGPL-2.1-or-later | HTML sanitization |
| Intervention Image | MIT | Server-side image decode/re-encode |
| Symfony components | MIT | Used by Laravel |
| PHP | PHP License 3.01 | https://www.php.net/license/ |
| MariaDB | GPL-2.0 | Development database container; see upstream for distribution terms |
| Apple container CLI | See upstream | Local development tool, not bundled |
| Alpine Linux / PHP Docker image | See upstream | Development container base |

Composer dependency licenses are recorded in `composer.lock` and can be listed with:

```bash
composer licenses
```

## Fonts

The UI loads these fonts from Google Fonts:

| Font | License |
|---|---|
| Space Grotesk | SIL Open Font License 1.1 |
| Inter | SIL Open Font License 1.1 |
| Noto Sans SC | SIL Open Font License 1.1 |

If the network is unavailable, the CSS falls back to system fonts.

## Images

The demo cover images in `public/covers/` come from Unsplash and are used under
the [Unsplash License](https://unsplash.com/license). They are free to use, but
they are **not** public-domain/CC0 works. See [CREDITS.md](CREDITS.md) for the
file-to-source mapping.

## Icons

The interface uses small inline SVG icons authored for this project. No
third-party icon font is required.
