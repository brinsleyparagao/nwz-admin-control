# Changelog

All notable changes to NIBWOZ Admin Control. Versions follow the `Version` header of the plugin.

## [1.9.6] - 2026-12-18
### Fixed
- Upload protection: when several uploads were blocked at the same time, the block log kept only some of them. Each block is now added to the end of the log, so all of them are kept.

## [1.9.5] - 2026-12-18
### Fixed
- "Restore default settings" now gives every module the same values as a fresh install and as "Restore this module's defaults". Before, it turned the Site security protections off, sent blocked login requests to the home page, turned the site icon off on the login screen, turned the menu width ranges on and set a 2 MB upload limit.

## [1.9.4] - 2026-12-18
### Fixed
- Missed-schedule recovery: several page views at the same moment could publish the same overdue post more than once, repeating the notifications that other plugins send on publish. Only one run now works at a time.

### Changed
- Missed-schedule recovery: the time of the last run is loaded with the other site options, saving one database query per page view.

## [1.9.3] - 2026-12-18
### Fixed
- With the hidden login address on, password links e-mailed from the dashboard (new user, "Send password reset") opened a 404 page. They now open the password form at the hidden address; public login links stay unchanged.

## [1.9.2] - 2026-12-16
### Added
- Releases are published automatically from the version tag, with the installation package built from the tagged commit.

## [1.9.1] - 2026-12-16
### Changed
- The LICENSE file now holds the unchanged text of the GNU GPL v2; the copyright and font license notices are in the README.

## [1.9.0] - 2026-12-15
### Added
- Custom login: text size of the username and password fields, each from 16 to 24 px (defaults 16 and 17 px). 16 px is the floor because iPhone Safari zooms the page when a smaller field is tapped. Applies with Fluent Design on.
### Changed
- Custom login: the revealed password (show-password button) keeps the password text size; the default password size is 17 px instead of 17.33 px.

## [1.8.0] - 2026-12-15
### Added
- Custom login: with Fluent Design on, the password field shows asterisks instead of dots, in a text one point larger. Done with a bundled 500-byte font that redraws only the bullet characters, so the field stays `type=password` (show-password button and password managers keep working). Browsers that ignore the font show the usual dots.

## [1.7.2] - 2026-12-14
### Changed
- Tested up to WordPress 7.2.

### Fixed
- Custom login: the buttons on the administration email check (and on the password reset screen) no longer touch when they wrap to two lines; both rows keep a 12 px gap.

## [1.7.1] - 2026-12-06
### Fixed
- License is GPL-2.0-or-later, with the full license text in `LICENSE`. The 1.7.0 package declared the MIT license by mistake.

## [1.7.0] - 2026-12-06
### Added
- Repository files for GitHub: README, changelog, security policy, `.gitignore` and `.gitattributes`.

## [1.6.0] - 2026-11-30
### Changed
- Interface updated to the NIBWOZ UI 1.4.0 kit, with the standard About section of the NIBWOZ plugins.
- The Uninstall and Restore default settings cards moved from Diagnostics to About, with the same actions, permissions and confirmations.
### Removed
- Repeated brand banner in the About section.

## [1.5.0] - 2026-11-30
### Changed
- Interface updated to the NIBWOZ UI 1.3.0 kit: fields, help texts and focus keep the same look when the theme, another plugin or the server adds CSS to the admin.
- Field help texts placed inside the switch they explain or below their field.
### Fixed
- Saving the Custom login settings with missing fields raised PHP warnings.

## [1.4.0] - 2026-11-23
### Changed
- Interface updated to the NIBWOZ UI 1.2.0 kit; save confirmation shown as a temporary notice in the center of the screen.

## [1.3.0] - 2026-11-23
### Changed
- Internal names unified under the `nwzac` prefix. Settings saved by 1.2.0 are not carried over.
- Allowed upload formats shown inside the WordPress uploader instead of an admin notice.

## [1.2.0] - 2026-11-23
### Added
- English source strings with a bundled Brazilian Portuguese translation.
### Changed
- New name: NIBWOZ Admin Control (previously NIBWOZ WordPress Control).
### Fixed
- Text on filled action highlights reaches 4.5:1 contrast when possible.

[1.9.6]: ../../releases/tag/v1.9.6
[1.9.5]: ../../releases/tag/v1.9.5
[1.9.4]: ../../releases/tag/v1.9.4
[1.9.3]: ../../releases/tag/v1.9.3
[1.9.2]: ../../releases/tag/v1.9.2
[1.9.1]: ../../releases/tag/v1.9.1
[1.9.0]: ../../releases/tag/v1.9.0
[1.8.0]: ../../releases/tag/v1.8.0
[1.7.2]: ../../releases/tag/v1.7.2
[1.7.1]: ../../releases/tag/v1.7.1
[1.7.0]: ../../releases/tag/v1.7.0
[1.6.0]: ../../releases/tag/v1.6.0
[1.5.0]: ../../releases/tag/v1.5.0
[1.4.0]: ../../releases/tag/v1.4.0
[1.3.0]: ../../releases/tag/v1.3.0
[1.2.0]: ../../releases/tag/v1.2.0
