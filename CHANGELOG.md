# Changelog

All notable changes to this package are documented here.
Format loosely follows [Keep a Changelog](https://keepachangelog.com/), versioning is semver.

## [1.0.0] - 2026-12-21

### Added
- `Badges::put()` (facade) creates or updates a badge with a single call and never throws on network or API errors.
- Badges in `config/zbadges.php`: count of an Eloquent model (optionally with a local scope), own
  `BadgeSource` classes, fixed numbers and fixed texts.
- `badges:push` command with `slug`, `--frequency` and `--dry-run`.
- Scheduler entries for each used frequency, can be turned off with `ZHYLON_BADGES_SCHEDULE=false`.
- `Badges::fake()` with `assertPushed()`, `assertNotPushed()` and `assertNothingPushed()` for tests in your app.
