# Security Policy

## Reporting a vulnerability

Do not publish exploitable details, customer IP addresses, order records, credentials,
API keys, database dumps or other personal data in a public issue.

Report suspected vulnerabilities privately to the JihadLabs maintainer through an
official contact channel. Include the plugin version, Botble version, PHP version,
impact and minimal reproduction steps with sensitive values removed.

## Operational guidance

- Keep Botble, Laravel, PHP and dependencies supported and patched.
- Restrict `orders.edit` access to trusted administrative users.
- Configure trusted proxies correctly before relying on client IP capture.
- Protect backups and database records containing IP addresses.
- Define and enforce an appropriate data-retention policy.
