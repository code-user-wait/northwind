# Install Northwind Blog

## Apple container setup

The setup scripts use the Apple `container` CLI on macOS with Apple silicon, plus Python 3 and curl. We tested the setup with CLI version 1.3.1.

Extract the source archive or clone the repository. Run the following command from the project root.

```bash
./bin/container-up.sh
```

| Local resource | Address or credentials |
| --- | --- |
| Blog | <http://127.0.0.1:18080> |
| Admin dashboard | <http://127.0.0.1:18080/admin> |
| Demo administrator | `admin@example.com` |
| Demo password | `password123` |

> **Before deployment**, replace the demo credentials, disable debug mode, and configure HTTPS. The quick start uses HTTP and a shared demo password. Keep both development ports off the public internet.

## Containers and ports

The script starts the container service if necessary, creates or starts `blog-db` and `blog-app`, creates the `blog_test` database, and mounts the project at `/app`. On the first run, it installs PHP extensions and Composer dependencies, prepares `.env` and `APP_KEY`, runs migrations, and creates the administrator and default categories.

The development server maps port `8080` in the container to `127.0.0.1:18080` on the host. By default, MariaDB binds to the Apple container gateway at `192.168.65.1:13306`. The application uses `DB_HOST=192.168.65.1` and `DB_PORT=13306`.

```bash
./bin/logs.sh             # Show application and database logs
./bin/shell.sh            # Open a shell in the application container
./bin/test.sh             # Run PHPUnit in the container
./bin/container-down.sh   # Stop the containers and keep the database volume
```

## Try the editorial workflow

On a fresh installation, you can load the optional sample content. Skip this step on an existing site. The seeder skips existing article slugs and can update categories, tags, and series.

```bash
container exec blog-app php artisan db:seed --class=DemoContentSeeder --force
```

1. Open the [featured article](http://127.0.0.1:18080/posts/build-a-blog-with-laravel) and follow the series navigation. The demo includes six published posts and both approved and pending comments.
2. Sign in to the dashboard, edit the [article on drafts](http://127.0.0.1:18080/posts/draft-and-published-version), and save the change as a draft. Preview it in the editor.
3. Open the public article in a separate browser window. Readers still see the previous version until you publish the draft.

## Scheduled publishing

Scheduled publication requires a running Laravel scheduler. To try it locally, keep the following command running in a separate terminal. The scheduler checks for due snapshots every minute.

```bash
container exec blog-app php artisan schedule:work
```

## Updating an existing installation

Back up the database, private media, and application key before upgrading. Keep the existing application key and site configuration. Review the [changelog](../CHANGELOG.md) before checking out the target version.

For an installation using the containers above, run the following commands with the new source in place. The startup script skips dependency installation when the vendor directory already exists.

```bash
container exec blog-app sh -lc 'COMPOSER_HOME=/tmp/composer php /app/.tools/composer.phar install --no-interaction --prefer-dist'
container exec blog-app php artisan migrate:status
```

Review any pending migrations before applying them. Restart long-running scheduler processes after an update. Check the [maintenance guide](maintenance.md) before making a site publicly accessible.
