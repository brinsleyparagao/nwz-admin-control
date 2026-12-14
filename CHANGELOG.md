# Changelog

All notable changes to NIBWOZ Admin Control. Versions follow the `Version` header of the plugin.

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

[1.7.2]: ../../releases/tag/v1.7.2
[1.7.1]: ../../releases/tag/v1.7.1
[1.7.0]: ../../releases/tag/v1.7.0
[1.6.0]: ../../releases/tag/v1.6.0
[1.5.0]: ../../releases/tag/v1.5.0
[1.4.0]: ../../releases/tag/v1.4.0
[1.3.0]: ../../releases/tag/v1.3.0
[1.2.0]: ../../releases/tag/v1.2.0
