# Security policy

## Supported versions

Northwind Blog receives security fixes on the `main` branch. When reporting an issue, include the release tag or full commit ID. We plan to support the latest minor release line and the previous minor line as the project grows.

| Version | Security support |
| --- | --- |
| Latest commit on `main` | Supported |
| `v0.1.x` | Report issues against the latest patch release |
| Archived forks and snapshots | Unsupported |

## Report a vulnerability

**Keep vulnerability details private.** Sign in to GitHub, open [Northwind Blog security advisories](https://github.com/code-user-wait/northwind/security/advisories), and select **Report a vulnerability** if available. If you cannot see that option, ask the [maintainer](https://github.com/code-user-wait) for a private reporting channel. Do not post the report in a public issue, discussion, or pull request.

Please include the following information in your private report.

- The affected version or full commit ID from `git rev-parse HEAD`.
- The relevant configuration and the minimum access required, such as visitor, author, or administrator.
- What you expected, what you observed, and the minimum steps needed to verify the behavior with test data.
- The security impact, including whose data or permissions are affected.
- Any previous disclosure, existing advisory, or CVE ID for the same issue.

Remove credentials, session tokens, and personal information from supporting material. Use your own deployment and test accounts. Avoid load testing or bulk scanning live systems, and leave other people's data untouched.

## Response and disclosure

We aim to acknowledge reports within **three business days**. Once we confirm a vulnerability, we will share a remediation plan with the reporter. Please keep the details private while we coordinate a fix.

We assess the impact on other people's deployments and the security boundary involved when deciding whether to request a CVE. We may request an ID while the advisory is private. We plan to release the fix before publishing the advisory and will credit the reporter with their consent.

## Scope

We accept reports about application code under `app/`, `routes/`, `resources/views/`, `config/`, and `database/migrations/`, and about frontend assets under `public/`.

The following items fall outside this project's vulnerability reporting scope.

- Vulnerabilities confined to third-party dependencies in `vendor/`. Report these to the upstream maintainer.
- Local development scripts in `bin/`, `.container/`, and `.tools/`.
- Local defaults such as `APP_DEBUG=true`, `APP_ENV=local`, and the example database credentials in `.env.example`.
- Actions already permitted by a server or database administrator's existing privileges.
- Hardening suggestions without a demonstrated security impact, such as additional CSP nonces or trusted host rules.

The [security audit](SECURITY-AUDIT.md) lists known deployment blockers and lower-risk findings. If a known item has a new security impact, explain the difference in your private report.
