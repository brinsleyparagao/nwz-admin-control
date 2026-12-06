<?php
/**
 * Uninstall routine. Settings are deleted only when “Delete settings on uninstall” is on.
 *
 * @package nibwoz-admin-control
 */

if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }

wp_clear_scheduled_hook('nwzac_missed_schedule_recovery_event');
delete_transient('nwzac_missed_schedule_lock');
delete_option('nwzac_missed_schedule_last_run');

$nibwoz_admin_control_lifecycle = get_option('nwzac_lifecycle', array());
// Returning keeps the settings and lets WordPress continue removing the plugin files.
if (!is_array($nibwoz_admin_control_lifecycle) || empty($nibwoz_admin_control_lifecycle['delete_on_removal'])) { return; }

require_once __DIR__ . '/src/Core.php';
require_once __DIR__ . '/src/Modules/UploadGuard.php';
\NIBWOZ\AdminControl\Modules\UploadGuard::delete_log();
\NIBWOZ\AdminControl\Core::delete_configuration_options();
