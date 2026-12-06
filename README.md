# NIBWOZ Admin Control

Modular admin toolkit for WordPress: custom login, admin menus per role, smart list columns, upload protection and site security. Every module starts off and is turned on separately.

![WordPress 7.0+](https://img.shields.io/badge/WordPress-7.0%2B-21759b) ![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4) ![License: GPL v2 or later](https://img.shields.io/badge/License-GPLv2%2B-blue)

## Modules

| Module | What it does |
|---|---|
| Custom login | Custom login address, blocking of the default addresses, logout destination, and a login screen with your colors, icon and layout. |
| Menu control | Chooses which side menu and toolbar items each user role sees. The rules are visual and do not change capabilities. |
| Status colors | Colors the rows of posts, pages and attachments by publishing status. |
| Action highlight | Styles row actions on hover and keyboard focus, with a separate color for destructive actions and readable text contrast. |
| Dashboard widgets | Starts the Dashboard clean for each user, with per-user restore actions. |
| Menu width | Sets the admin menu width per screen range. |
| Smart columns | Hides native, SEO or custom columns on content lists, with dynamic widths. |
| Upload protection | Allow-list of file extensions, real MIME type validation, double-extension blocking, size limit, optional SVG with a restrictive sanitizer and an optional local block log. |
| Site security | Protects author e-mails and author enumeration, disables comments, XML-RPC or the REST API for visitors, hides the WordPress version, recovers missed scheduled posts, chooses the classic or block editors and inserts front-end code snippets. |

Settings live under **Tools → NWZ Admin Control**.

## Requirements

- WordPress 7.0 or later (tested up to 7.1)
- PHP 8.3 or later
- Single site (multisite was not validated)

## Installation

1. Download `nibwoz-admin-control.zip` from the [latest release](../../releases/latest).
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, choose the ZIP file and activate it.
3. Open **Tools → NWZ Admin Control**, turn on the modules you want and click **Save settings**.

To install from this repository instead, copy the folder to `wp-content/plugins/nibwoz-admin-control/`. The files listed in `.gitattributes` are development files and are not needed on a site.

## Privacy

- No external requests, no telemetry, nothing sent to NIBWOZ. Fonts are bundled with the plugin.
- Settings are stored in the site's options table (`nwzac_*`); the Dashboard widgets module also keeps per-user preferences.
- When turned on, the Upload protection log is a text file in `wp-content/uploads/nibwoz-admin-control/` with a random name, limited to about 1 MB. It records the date, file name, extension and reason; no IP address or user data.
- Deactivating keeps everything. Uninstalling deletes the plugin data only when **Delete all data on uninstall** is on (Tools → NWZ Admin Control → About).

## Translations

Source strings are in English. A Brazilian Portuguese (pt_BR) translation is included in `languages/`, with the POT file for other languages.

## Development

- PHP code follows the WordPress Coding Standards (security and i18n sniffs) and is checked with PHPCompatibilityWP for PHP 8.3+.
- Release packages pass [Plugin Check](https://wordpress.org/plugins/plugin-check/) with no errors or warnings: `wp plugin check nibwoz-admin-control`.
- The interface uses the NIBWOZ UI kit, bundled unchanged in `assets/nibwoz-ui/`.

## Support

- E-mail: [falecom@nibwoz.com](mailto:falecom@nibwoz.com)
- [Knowledge base](https://central.nibwoz.com/knowledgebase) · [Open a ticket](https://central.nibwoz.com/submitticket.php?step=2&deptid=1)
- Security issues: see [SECURITY.md](SECURITY.md).

## License

Copyright © 2026 Brinsley Aragão / [NIBWOZ](https://nibwoz.com/).

This program is free software: you can redistribute it and/or modify it under the terms of the [GNU General Public License](LICENSE) as published by the Free Software Foundation, either version 2 of the License, or (at your option) any later version. It is distributed in the hope that it will be useful, but without any warranty.

The bundled Manrope and Changa fonts are under the SIL Open Font License 1.1, which is compatible with the GPL (license texts in `assets/nibwoz-ui/fonts/`).
