# NIBWOZ Admin Control

Modular admin toolkit for WordPress: custom login, menus per role, smart columns, upload protection and site security, each module turned on separately.

![Latest release](https://img.shields.io/github/v/release/brinsleyparagao/nwz-admin-control?label=release) ![WordPress 7.0+](https://img.shields.io/badge/WordPress-7.0%2B-21759b) ![Tested up to 7.2](https://img.shields.io/badge/tested%20up%20to-7.2-21759b) ![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777bb4) ![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

## The problem

Small admin adjustments usually end up spread across several plugins or copied into a theme's functions.php: a login address that is not the default, menus that clients should not see, upload rules, list columns added by SEO plugins. Each one adds its own settings screen, and some keep running even when nobody needs them.

## How it works

| Module | What it does |
|---|---|
| Custom login | Custom login address, blocking of the default addresses for visitors, logout destination, and a login screen with your colors, icon, layout, field text size and an asterisk password mask. |
| Admin interface | Dashboard widgets: starts the Dashboard clean for each user. Menu width: admin menu width per screen range. Smart columns: hides native, SEO or custom columns on content lists, with dynamic widths. |
| Menu control | Chooses which side menu and toolbar items each user role sees. The rules are visual and do not change capabilities. |
| Status colors | Colors the rows of posts, pages and attachments by publishing status. |
| Action highlight | Styles row actions on hover and keyboard focus, with a separate color for destructive actions. |
| Site security | Protects author e-mails and author enumeration, disables comments, XML-RPC or the REST API for visitors, hides the WordPress version, recovers missed scheduled posts, chooses the classic or block editors and inserts front-end code snippets. |
| Upload protection | Allow-list of file extensions, real MIME type validation, double-extension blocking, size limit, optional SVG with a restrictive sanitizer and an optional local block log. |

Every module starts off and is turned on separately. The screens are under **Tools > NWZ Admin Control**.

## Security and privacy

- Uploads are checked against an allow-list of extensions and their real MIME type; files with double extensions are blocked, and SVG files, when allowed, go through a restrictive sanitizer.
- With the custom route on, visitors who request the default login addresses get a 404 page or a redirect to the home page.
- Menu control only hides menu and toolbar items; it does not change user capabilities.
- Data: settings in the site's options table (`nwzac_*`); the Dashboard widgets module also keeps per-user preferences. When turned on, the upload block log is a text file in `wp-content/uploads/nibwoz-admin-control/` with a random name, limited to about 1 MB, with the date, file name, extension and reason, and no IP address or user data.
- External requests: none. No telemetry, nothing is sent to NIBWOZ. Fonts are bundled with the plugin.
- Deactivating keeps everything. Uninstalling deletes the plugin data only when **Delete all data on uninstall** is on (**Tools > NWZ Admin Control > About**).
- Source strings in English, with a bundled Brazilian Portuguese (pt_BR) translation and the POT file in `languages/`.
- Release packages pass Plugin Check with no errors or warnings, and the PHP code is checked with the WordPress Coding Standards (security and i18n) and PHPCompatibilityWP for PHP 8.3+.
- To report a vulnerability, see [SECURITY.md](SECURITY.md).

## Requirements

| Requirement | Version |
|---|---|
| WordPress | 7.0 or later (tested up to 7.2) |
| PHP | 8.3 or later |
| Site type | Single site |
| Latest release | 1.9.4 |

## Installation

1. Download `nibwoz-admin-control.zip` from the [latest release](../../releases/latest).
2. In WordPress, go to **Plugins > Add New Plugin > Upload Plugin**, choose the ZIP file and click **Install Now**, then **Activate**.
3. Open **Tools > NWZ Admin Control**, turn on the modules you want and click **Save settings**.

Main features:
- **Custom login**: login address, blocking of the default addresses and the look of the login screen (**Tools > NWZ Admin Control > Custom login**).
- **Menu control**: menu and toolbar items per user role (**Tools > NWZ Admin Control > Menu control**).
- **Admin interface**: Dashboard widgets, menu width and smart list columns, including the columns added by Yoast SEO, Rank Math and SEOPress (**Tools > NWZ Admin Control > Admin interface**).
- **Site security**: author protection, comments, XML-RPC, REST API, missed schedules, editors and code snippets (**Tools > NWZ Admin Control > Site security**).
- **Upload protection**: accepted formats, size limit, content validation and SVG sanitizer (**Tools > NWZ Admin Control > Upload protection**).

## License

NIBWOZ Admin Control is free software: you can redistribute it and/or modify it under the terms of the [GNU General Public License](LICENSE) as published by the Free Software Foundation, either version 2 of the License, or (at your option) any later version (GPL-2.0-or-later). It is distributed in the hope that it will be useful, but without any warranty.

The bundled Manrope and Changa fonts are under the SIL Open Font License 1.1, compatible with the GPL; their license texts are in `assets/nibwoz-ui/fonts/`.

Copyright © 2026 Brinsley Aragão / NIBWOZ.

## Company

**NIBWOZ**: hosting, WordPress, domains, development and technical support.

- Website: [nibwoz.com](https://nibwoz.com/) · [About the company](https://nibwoz.com/sobre/)
- E-mail: [falecom@nibwoz.com](mailto:falecom@nibwoz.com)
- Support: [Knowledge base](https://central.nibwoz.com/knowledgebase) · [Open a ticket](https://central.nibwoz.com/submitticket.php?step=2&deptid=1)
- [Privacy policy](https://nibwoz.com/politica-de-privacidade/)

## Author

**Brinsley Aragão**, developer at NIBWOZ.

- GitHub: [@brinsleyparagao](https://github.com/brinsleyparagao)
