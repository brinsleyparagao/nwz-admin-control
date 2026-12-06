<?php
/**
 * Plugin Name:       NIBWOZ Admin Control
 * Plugin URI:        https://nibwoz.com/
 * Description:       Modular tools to customize and manage WordPress: custom login, admin menus, list columns, upload protection and site security.
 * Version:           1.7.1
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            Brinsley Aragão / NIBWOZ
 * Author URI:        https://nibwoz.com/sobre/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nibwoz-admin-control
 * Domain Path:       /languages
 */
namespace NIBWOZ\AdminControl;

if (!defined('ABSPATH')) { exit; }

const VERSION = '1.7.1';
const FILE = __FILE__;

add_action('init', static function (): void {
    // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Loads the bundled pt_BR translation; language packs from WordPress.org still take precedence.
    load_plugin_textdomain('nibwoz-admin-control', false, dirname(plugin_basename(FILE)) . '/languages');
});

require_once __DIR__ . '/assets/nibwoz-ui/Ui.php';
require_once __DIR__ . '/src/Core.php';
require_once __DIR__ . '/src/AdminPage.php';
require_once __DIR__ . '/src/AdminModules.php';
require_once __DIR__ . '/src/Modules/PostStatusColors.php';
require_once __DIR__ . '/src/Modules/AdminActionHover.php';
require_once __DIR__ . '/src/Modules/DashboardDefaultHidden.php';
require_once __DIR__ . '/src/Modules/AdminMenuWidth.php';
require_once __DIR__ . '/src/Modules/AdminSmartColumns.php';
require_once __DIR__ . '/src/Modules/AdminMenuControl.php';
require_once __DIR__ . '/src/Modules/SvgSanitizer.php';
require_once __DIR__ . '/src/Modules/UploadGuard.php';
require_once __DIR__ . '/src/Modules/SiteSecurity.php';
require_once __DIR__ . '/src/Modules/CustomLogin.php';
register_deactivation_hook(FILE, [Modules\SiteSecurity::class, 'clear_recovery_schedule']);
Core::init();
