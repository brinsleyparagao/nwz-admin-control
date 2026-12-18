=== NIBWOZ Admin Control ===
Contributors: brinsleyparagao
Tags: admin, login, security, uploads, dashboard
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.9.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Modular admin toolkit: custom login, menus per role, smart columns, upload protection and site security, each module turned on separately.

== Description ==

NIBWOZ Admin Control groups small administration tools in a single screen (Tools → NWZ Admin Control). Every module starts off and is turned on separately, so you only run what you need.

Modules:

* **Custom login** – custom login address with blocking of the default addresses, logout destination and a login screen with your colors, icon and layout.
* **Menu control** – choose which side menu and toolbar items each user role sees. The rules are visual and do not change capabilities.
* **Status colors** – color the rows of posts, pages and attachments by publishing status.
* **Action highlight** – appearance of the row actions on hover and keyboard focus, with a separate color for destructive actions and readable text contrast.
* **Dashboard widgets** – start the Dashboard clean for each user, with per-user restore actions.
* **Menu width** – admin menu width per screen range.
* **Smart columns** – hide native, SEO or custom columns on the content lists, with dynamic widths.
* **Upload protection** – allow-list of file extensions, real MIME type validation, double-extension blocking, size limit, optional SVG with a restrictive sanitizer and an optional local block log.
* **Site security** – protect author e-mails and author enumeration, disable comments, XML-RPC or the REST API for visitors, hide the WordPress version, recover missed scheduled posts, choose the classic or block editors and insert front-end code snippets.

The interface follows the NIBWOZ UI 1.4.0 kit, with fonts served by the plugin itself.

= Privacy and external requests =

* The plugin makes no requests to external services and sends no data or telemetry anywhere.
* Settings are stored in the WordPress options table of your site.
* The fonts used on the settings screen and on the login signature are bundled with the plugin (SIL Open Font License 1.1). The password mask font is an original NIBWOZ drawing under GPLv2 or later.
* When the Upload protection log is turned on, blocked uploads are recorded in a text file inside the uploads folder (`wp-content/uploads/nibwoz-admin-control/`), with a random file name and access rules for Apache and IIS. Each line holds the date in UTC, the file name, its extension and the reason. No IP address or user data is recorded. The log is limited to about 1 MB.
* The "Insert code on the front end" feature outputs only the code an administrator pastes there; any external service loaded by that code is the administrator's choice and responsibility.
* The About screen has links to the NIBWOZ website; nothing is loaded from them unless you click.

== Installation ==

1. Upload the `nibwoz-admin-control` folder to `/wp-content/plugins/`, or install the ZIP file through Plugins → Add New → Upload Plugin.
2. Activate the plugin through the Plugins screen.
3. Open Tools → NWZ Admin Control, turn on the modules you want and click "Save settings".

== Frequently Asked Questions ==

= I locked myself out with the custom login address. What now? =

Rename the folder `wp-content/plugins/nibwoz-admin-control` through FTP or your hosting file manager. The plugin is deactivated and the default `wp-login.php` works again.

= Does the custom login route need pretty permalinks? =

Yes. Without a permalink structure (an address without "index.php"), the route cannot be turned on and the default login stays reachable.

= Does Menu control remove permissions? =

No. It only hides menu items. A user who knows the direct address and has the capability can still open the screen.

= Are SVG uploads safe? =

SVG is off by default. When allowed, each file is rebuilt with only permitted vector elements and attributes; scripts, event handlers, CSS and external references are removed. The PHP DOM extension and direct file access are required; without them SVG stays blocked.

= What happens to my settings when I uninstall? =

Deactivating always keeps the settings. Uninstalling deletes them only if "Delete all data on uninstall" is on in About.

= Does it work on multisite? =

It was validated on single-site installations only.

== Changelog ==

= 1.9.6 =
* Upload protection: when several uploads were blocked at the same time, the block log kept only some of them. Each block is now added to the end of the log, so all of them are kept.

= 1.9.5 =
* "Restore default settings" now gives every module the same values as a fresh install and as "Restore this module's defaults". Before, it turned the Site security protections off, sent blocked login requests to the home page, turned the site icon off on the login screen, turned the menu width ranges on and set a 2 MB upload limit.

= 1.9.4 =
* Missed-schedule recovery: several page views at the same moment could publish the same overdue post more than once, repeating the notifications that other plugins send on publish. Only one run now works at a time.
* Missed-schedule recovery: the time of the last run is loaded with the other site options, saving one database query per page view.

= 1.9.3 =
* With the hidden login address on, password links e-mailed from the dashboard (new user, "Send password reset") opened a 404 page. They now open the password form at the hidden address; public login links stay unchanged.

= 1.9.2 =
* Releases are published automatically from the version tag, with the installation package built from the tagged commit.

= 1.9.1 =
* The LICENSE file now holds the unchanged text of the GNU GPL v2; the copyright and font license notices are in the README.

= 1.9.0 =
* Custom login: text size of the username and password fields, each from 16 to 24 px (16 px is the minimum that keeps phones from zooming in when the field is tapped). Defaults: 16 px and 17 px. Applies with Fluent Design on.
* Custom login: the password keeps the same size when the show-password button reveals it.

= 1.8.0 =
* Custom login: with Fluent Design on, the password field shows asterisks instead of dots, in a text one point larger. The field stays a password field, so the show-password button and password managers keep working.
* Bundled font: a 500-byte asterisk drawing used only for the password mask (original work, GPLv2 or later).

= 1.7.2 =
* Tested up to WordPress 7.2.
* Custom login: the two buttons on the administration email check and on the password reset screen keep a 12 px gap, side by side or wrapped.

= 1.7.1 =
* License: GPLv2 or later, with the full license text in the LICENSE file. The 1.7.0 package declared the MIT license by mistake.

= 1.7.0 =
* Repository files for GitHub: README, changelog, security policy and Git settings.

= 1.6.0 =
* Interface updated to the NIBWOZ UI 1.4.0 kit, with the standard About section of the NIBWOZ plugins: development, support, about NIBWOZ, and storage and connections.
* The Uninstall and Restore default settings cards moved from Diagnostics to About, with the same actions, permissions and confirmations. The uninstall switch can be saved with its own “Save preference” button.
* Removed the repeated brand banner from the About section.

= 1.5.0 =
* Interface updated to the NIBWOZ UI 1.3.0 kit: text, number and selection fields, text areas, help texts and focus keep the same look even when the theme, another plugin or the server adds CSS to the admin.
* Field values use the regular font weight; selection fields measure 40 px on phones too; code snippet fields use the kit text area style.
* Field help texts follow the kit: inside the switch they explain, or below the field they belong to.
* Keyboard and mouse focus on fields shows only the blue border; buttons keep the kit focus outline.
* Fix: saving the Custom login settings with missing fields no longer raises PHP warnings.

= 1.4.0 =
* Interface updated to the NIBWOZ UI 1.2.0 kit.
* Save confirmation uses the kit notice: a large message in the center of the screen that fades out after 4 seconds, pauses while hovered, and closes with Escape or a click. Errors stay fixed at the top.
* Busy buttons show the update icon spinning while the request runs.
* Reloading the page no longer repeats the confirmation, using the WordPress removable query arguments.

= 1.3.0 =
* Internal names unified under the plugin prefix (`nwzac_` options, hooks and handles; `nwzac-` CSS classes). Settings saved by 1.2.0 are not carried over.
* The Site security module has its own internal ID (`site_security`), and the Upload protection settings use English keys.
* Saving shows a temporary notice that disappears after a few seconds, pauses while hovered or focused, can be closed with its button or Escape, and does not return when the page is reloaded.
* Allowed upload formats are shown inside the WordPress uploader instead of an admin notice on the Media screens.
* Uninstall with settings cleanup also removes the per-user data of the Dashboard widgets module.
* Removed migration code for pre-release versions.

= 1.2.0 =
* English source strings with a bundled Brazilian Portuguese (pt_BR) translation.
* Text on filled action highlights always reaches 4.5:1 contrast when possible.
* Login screen styles enqueued through WordPress; signature font bundled.
* Upload block log stored in the uploads folder with a random name and size rotation.

== Upgrade Notice ==

= 1.9.6 =
The upload block log keeps every entry. Data and settings are kept.

= 1.9.5 =
The two restore buttons now use the same defaults. Current data and settings are kept.

= 1.9.4 =
Scheduled posts recovered by Site security are published only once. Data and settings are kept.

= 1.9.3 =
Fixes password links sent from the dashboard when the hidden login address is on. Data and settings are kept.

= 1.9.2 =
Release process update only, no change to the plugin code. Data and settings are kept.

= 1.9.1 =
License file update only. Data and settings are kept.

= 1.9.0 =
New text size settings for the login fields. Settings are kept; the password text goes from 17.33 px to 17 px by default.

= 1.8.0 =
The login password field now shows asterisks when Fluent Design is on. Settings are kept.

= 1.7.2 =
Spacing fix for the buttons on the administration email check. Settings are kept.

= 1.7.1 =
License restored to GPLv2 or later. No functional changes; settings are kept.

= 1.6.0 =
Standard About section from the NIBWOZ UI 1.4.0 kit; uninstall and restore moved to About. Settings are kept.

= 1.5.0 =
NIBWOZ UI 1.3.0 kit with protected fields and focus; settings are kept.

= 1.4.0 =
Interface updated to the NIBWOZ UI 1.2.0 kit; settings are kept.

= 1.3.0 =
Internal names changed: settings saved by 1.2.0 start over from the defaults.
