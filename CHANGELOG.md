# Changelog

## Unreleased

### Changed

- Requires Matomo 6.

## [5.2.1] - 2026-12-07

### Changed

- "Check for notifications when a page is opened" is on unless it was turned off, so a new or changed notification shows on the next page a user opens. An installation where the setting was never saved gets the new behaviour.

## [5.2.0] - 2026-11-30

### Security

- HTML in a message is cleaned wherever it is saved (page, API, console) and again when it is shown: only the allowed tags are kept, without attributes, and a link keeps only a web or mail address.
- A message without raw HTML is shown as text on the manage page.
- `rebelnotifications:create` only enables a notification and raw HTML when `--enabled` and `--raw` are given.
- Changes on the manage page have to be posted.

### Added

- A setting to check for notifications when a page is opened: users see new and changed ones without logging in again, and ones that are over are taken away.
- Who sees a notification: users with a role, users of picked websites, named users. Existing notifications stay for everybody.
- A start and an end for a notification, in UTC.
- "Preview" shows what is in the form as a notification, without saving it.
- Deleting asks first.
- The API checks title, message, context, priority and type.
- Changes are announced with events, which RebelAuditLog logs.
- The table is removed when the plugin is uninstalled.
- PHPStan check, Dependabot and a security policy.

### Changed

- The choices of the form are written in words instead of the stored values, and the list shows each notification as it looks.
- A form that is refused keeps what was written.
- The menu item is shown to super users only.
- All texts of the pages are translated (English, Swedish, French).

## [5.0.8] - 2026-03-02

### Fixed

- Make sure integer values really are integers.

## [5.0.7] - 2026-03-01

### Security

- Added CSRF nonce protection

### Added

- More tests, to check for nonce.
- Added nonce field to create form, converted delete link to POST form
- Added nonce field to update form

### Changed

- Code improvements for `API.php`
- Removed duplicate option in `Commands/CreateNotification.php`


## [5.0.6] - 2026-02-27

### Security

- Added filter for HTML - setting allowed tags, so a user with Super admin access can not inject scripts.

## [5.0.4] - 2025-01-03

### Added

- Console commands to create and list notifications.
- Improved usability on the manage page for notifications.

## [5.0.3] - 2025-01-02

### Added

- Changelog :)
- Copied README.md to docs/index.md

## [5.0.2] - 2025-01-02

### Added

- Missing translation for menu.

### Changed

- More code adjustment to make both code and test work as designed.

## [5.0.1] - 2025-01-02

### Changed

- Some code fixes for tests.

## [5.0.0] - 2025-01-02

### Added

- First release

