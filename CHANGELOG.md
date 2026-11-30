# Changelog

All notable changes to laravel-error-tracker will be documented in this file.

## [Unreleased]

## [1.1.2] - 2026-11-30

### Fixed

- Run exception capture in a transaction on the tracker's resolved database connection so issues, events, and trends roll back together.
- Omit query strings from captured request and feedback URLs. Redact sensitive values in new event messages, issue titles, and issue samples while preserving existing fingerprints. Historical records are not cleaned by this update.
- Redact stored message samples and issue titles before sharing them with GitHub and Slack, respectively.
- Update Vite to 6.4.6 for the VitePress build and refresh affected transitive npm dependencies within their current major versions.

### Changed

- Add PHP 8.5 with Laravel 13 to CI and run transaction regressions on SQLite and PostgreSQL. Audit Composer dependencies before installation on Laravel 12 and 13. Run the Laravel 11 compatibility tests and security audit as separate CI checks.
- Add npm updates to Dependabot and run the documentation build and npm audit in CI.

### Known issue

- The dedicated Laravel 11 (legacy) audit check fails when Composer reports advisories, independently of the PHP 8.3 / Laravel 11 compatibility tests. The audit reports advisories in Laravel 11.57.2 for concurrency task output injection, XSS on the debug page, temporary signed URL path confusion, and CRLF injection in email validation. The package's Laravel 11 constraint remains available.

## [1.1.1] - 2026-05-28

### Fixed

- Updated the Vite documentation dependency override to address recent Vite security advisories.
- Resolved Dependabot alerts for Vite `server.fs.deny` bypass on Windows alternate paths.
- Resolved Dependabot alert for `launch-editor` UNC path handling through the patched Vite version.

## [1.1.0] - 2026-05-26

### Added

- GitHub Issue Integration.
- Create GitHub issues from internal Error Tracker issues.
- Link existing GitHub issues by URL, `owner/repository#number`, `#number`, or bare number.
- Refresh linked GitHub issue title, state, URL, and metadata from GitHub.
- Unlink support that removes only the local external issue association.
- Generic external issue persistence for future providers.
- Dashboard UI for linked and unlinked external issues.
- GitHub integration configuration and diagnostics.
- Documentation for GitHub Issue Integration.

## [1.0.1] - 2026-05-05

### Fixed

- Added explicit read-only `GITHUB_TOKEN` permissions to the CI workflow.
- Resolved Dependabot alerts for Vite and esbuild used by the VitePress documentation build.
- Added npm overrides for Vite and esbuild while keeping the public PHP API unchanged.

## [1.0.0] - 2026-04-28

### Added

- Initial stable release.
- Exception capture through Laravel's exception pipeline.
- Dashboard with issue grouping, filters, issue detail, and event detail.
- Smart stack trace grouping with source context.
- Advanced search.
- Auto Resolve.
- Notification cooldown.
- User feedback support.
- Configuration diagnostics page.
- `error-tracker:doctor`.
- `error-tracker:demo`.
- Guided installer.
- VitePress documentation.

### Added

* Initial package structure.
* Exception capture and grouping.
* Dashboard for issues and events.
* Issue status actions.
* Notifications.
* Custom production error page.
* User feedback form.
* Prune command.
* Pest test suite.
