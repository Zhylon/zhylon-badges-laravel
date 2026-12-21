# Security Policy

## Reporting a Vulnerability

**Preferred:** Use GitHub's private vulnerability reporting for this repository
(Security tab → "Report a vulnerability"). This creates a private draft security
advisory that only maintainers can see, and keeps the whole conversation — including
any patch discussion — in one place.

**Alternative:** If you can't use GitHub's reporting feature, email
**security@zhylon.net**.

Please do **not** open a public GitHub issue for security vulnerabilities.

### What to Include

To help us triage quickly, please include:

- Type of vulnerability (e.g. information disclosure, injection, broken access control)
- Affected file(s) or component, and affected version(s)
- Steps to reproduce, or a minimal proof of concept
- Potential impact (what an attacker could achieve)
- A suggested fix or mitigation, if you have one (optional)

### What to Expect

- **Acknowledgement:** within 48 hours
- **Initial assessment** (whether it's confirmed, and a rough fix timeline): within 7
  days
- **Fix timeline:** depends on severity — critical issues are prioritized immediately;
  others are scheduled into the next release

We follow coordinated disclosure: we'll keep you updated on progress and agree on a
disclosure timeline with you before anything is made public. We won't publish details
of a reported vulnerability until a fix is available, unless you and we agree otherwise.

## Supported Versions

This package follows a rolling major-version support policy:

- **Current major version** — receives full support: new features, bug fixes, and
  security fixes.
- **Previous major version** — receives **security fixes only** (no new features, no
  routine bug fixes) for up to **2 years** after the current major version's release
  date.
- **Any version older than that** — unsupported. Please upgrade.

We deliberately don't pin exact version numbers or dates in this file — that would mean
updating this file by hand on every release. Check the repository's tags/releases page
for exact release dates if you need to calculate where a specific version currently
stands.

### Exception: PHP / Laravel end-of-life

If, at the time a new major version is released, the previous major version depends on
a PHP or Laravel version that has itself already reached end-of-life (i.e. no longer
receives security fixes from the PHP/Laravel project itself), the security-fix window
for that previous major version is shortened to **1 year (12 months)** instead of the
standard 2 years — counted from the new major version's release date, not from the
PHP/Laravel version's own end-of-life date.

**Example:** PHP 8.2 reaches end-of-life in December. We don't drop PHP 8.2 support
until version 3.0 ships in the following March. Because PHP 8.2 is already end-of-life
at that point, version 2.x (which still supports PHP 8.2) receives security fixes only
until the following March (12 months after 3.0's release) — not the usual 2 years, and
independent of when PHP 8.2's own end-of-life actually was.

If, instead, the PHP/Laravel version being dropped is still officially supported at the
time of the major bump, the standard 2-year window applies as normal.

If in doubt about which case applies to a specific release, check that release's
changelog entry — it will state explicitly whether the major bump was driven by a
PHP/Laravel EOL or by an internal change.

## Scope Notes

This package reads the API key from the Laravel config (`.env`) and sends it only as a bearer token
to the configured `url`. It never writes the key to logs, exceptions or return values. If you
believe a key has leaked through this package, please report it as a vulnerability.

The package sends only the configured badge values: slug, number or text, label and color. Other
data of your app, such as models, user data or request data, never leaves the app. Anything else
reaching the badge service through this package is a bug worth reporting.

The package never throws an exception into your app because of a network or API error. A code path
through which an unreachable badge service disturbs the app or its scheduler is also a bug worth
reporting.
