<?php
namespace NIBWOZ\AdminControl;

use NIBWOZ\UI\V1_4_0\Ui;

if (!defined('ABSPATH')) { exit; }

/**
 * Admin screen rendered with the NIBWOZ UI kit. Field names and data attributes are the
 * contract with Core::save() and assets/admin.js; keep them stable.
 */
final class AdminPage {
    private const INTERFACE_MODULES = ['dashboard_default_hidden', 'admin_menu_width', 'admin_smart_columns'];

    public static function url(string $view): string {
        return add_query_arg(['page' => 'nibwoz-admin-control', 'view' => $view], admin_url('tools.php'));
    }

    public static function render(array $modules, array $navigation, array $icons, string $active_view, string $notice, array $features): void {
        $active_count = 0;
        foreach ($modules as $module_id => $module_meta) {
            if (!empty($module_meta['ready']) && Core::enabled($module_id)) { $active_count++; }
        }
        $items = [[__('Home', 'nibwoz-admin-control'), self::url('overview'), 'dashicons-admin-home', 'overview' === $active_view]];
        foreach ($navigation as $view_id) {
            $label = 'admin_interface' === $view_id ? __('Admin interface', 'nibwoz-admin-control') : ($modules[$view_id]['label'] ?? '');
            if ('' === $label) { continue; }
            $items[] = [$label, self::url($view_id), $icons[$view_id] ?? 'dashicons-admin-generic', $active_view === $view_id];
        }
        $items[] = [__('Diagnostics', 'nibwoz-admin-control'), self::url('diagnostics'), 'dashicons-search', 'diagnostics' === $active_view];
        $items[] = [__('About', 'nibwoz-admin-control'), self::url('about'), 'dashicons-info-outline', 'about' === $active_view];

        Ui::shell_open([
            'title' => 'NIBWOZ Admin Control',
            'product' => 'NWZ Admin Control',
            /* translators: %s: plugin version. */
            'version' => sprintf(__('Version %s', 'nibwoz-admin-control'), VERSION),
            'wordmark_url' => plugins_url('assets/nibwoz-ui/nibwoz-wordmark.svg', FILE),
            'nav_label' => __('NWZ Admin Control sections', 'nibwoz-admin-control'),
            'items' => $items,
            'save' => ['form' => 'nwzac-save-form', 'label' => __('Save settings', 'nibwoz-admin-control'), 'dirty' => __('Unsaved changes', 'nibwoz-admin-control')],
            'leave' => __('There are unsaved changes on this screen.', 'nibwoz-admin-control'),
            'class' => 'nwzac',
        ]);

        $messages = [
            'saved' => __('Settings saved.', 'nibwoz-admin-control'),
            'reset' => __('Initial state restored: all modules are off and their settings are back to the approved defaults.', 'nibwoz-admin-control'),
            'widgets_visible' => __('Dashboard cards shown for your account.', 'nibwoz-admin-control'),
            'module_reset' => __('Module settings restored. The module was turned off; WordPress preferences and log files were kept.', 'nibwoz-admin-control'),
        ];
        if (isset($messages[$notice])) { Ui::toast($messages[$notice]); }

        self::overview($modules, $active_view, $active_count, $features);
        self::auxiliary_forms($modules);

        echo '<form id="nwzac-save-form" class="nwzac-settings-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-nwz-settings>';
        wp_nonce_field('nwzac_save');
        echo '<input type="hidden" name="action" value="nwzac_save"><input type="hidden" id="nwzac-active-view" name="nwzac_active_view" value="' . esc_attr($active_view) . '">';
        $interface_open = false;
        foreach ($modules as $id => $meta) {
            if (empty($meta['ready'])) { continue; }
            $is_interface = in_array($id, self::INTERFACE_MODULES, true);
            if ($is_interface && !$interface_open) {
                self::panel_open('admin_interface', $active_view);
                Ui::page_head(__('Modules', 'nibwoz-admin-control'), __('Admin interface', 'nibwoz-admin-control'), __('Settings for the Dashboard and the admin screens. Each group has its own activation and restore.', 'nibwoz-admin-control'));
                $interface_open = true;
            }
            if ($is_interface) {
                $extra = 'dashboard_default_hidden' === $id ? ' data-dashboard-module-controls data-dashboard-active="' . (Core::enabled($id) ? '1' : '0') . '"' : '';
                echo '<section id="nwzac-function-' . esc_attr($id) . '" class="nwz-card nwzac-module-card nwzac-interface-group" aria-labelledby="nwzac-heading-' . esc_attr($id) . '"' . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra is built from fixed strings.
                self::module_head($id, $meta['label'], $meta['label'], 'dashboard_default_hidden' === $id);
                self::module_settings($id);
                echo '</section>';
                if ('admin_smart_columns' === $id) { echo '</section>'; $interface_open = false; }
                continue;
            }
            self::panel_open($id, $active_view);
            Ui::page_head(__('Module', 'nibwoz-admin-control'), $meta['label'], self::module_intro($id));
            echo '<section class="nwz-card nwzac-module-card" aria-labelledby="nwzac-heading-' . esc_attr($id) . '">';
            self::module_head($id, __('Activation', 'nibwoz-admin-control'), $meta['label'], false);
            echo '</section><section class="nwz-card nwzac-module-settings-card" aria-label="' . esc_attr(sprintf(/* translators: %s: module name. */ __('%s settings', 'nibwoz-admin-control'), $meta['label'])) . '"><h3>' . esc_html__('Settings', 'nibwoz-admin-control') . '</h3>';
            self::module_settings($id);
            echo '</section></section>';
        }
        echo '</form>';

        self::diagnostics($active_view);
        self::about($active_view);
        Ui::shell_close();
    }

    private static function module_intro(string $id): string {
        $intro = [
            'custom_login' => __('Login address, blocking of the default addresses and appearance of the login screen.', 'nibwoz-admin-control'),
            'admin_menu_control' => __('Side menu and toolbar items shown to each user role.', 'nibwoz-admin-control'),
            'post_status_colors' => __('Row colors of posts and attachments according to the publishing status.', 'nibwoz-admin-control'),
            'admin_action_hover' => __('Appearance of the admin list actions on mouse hover or keyboard focus.', 'nibwoz-admin-control'),
            'site_security' => __('Security, compatibility, scheduling, editor and custom code features.', 'nibwoz-admin-control'),
            'upload_guard' => __('Accepted formats, size limit and content validation of uploaded files.', 'nibwoz-admin-control'),
        ];
        return $intro[$id] ?? '';
    }

    private static function panel_open(string $view, string $active_view): void {
        echo '<section id="nwzac-panel-' . esc_attr($view) . '" class="nwzac-panel" data-view-panel="' . esc_attr($view) . '"' . ($view === $active_view ? '' : ' hidden') . '>';
    }

    private static function module_head(string $id, string $heading, string $label, bool $dashboard): void {
        echo '<div class="nwz-card-head"><h3 id="nwzac-heading-' . esc_attr($id) . '">' . esc_html($heading) . '</h3>';
        /* translators: %s: module name. */
        echo '<button class="button" type="submit" form="nwzac-reset-module-' . esc_attr($id) . '" aria-label="' . esc_attr(sprintf(__('Restore this module\'s defaults: %s', 'nibwoz-admin-control'), $label)) . '"' . ($dashboard ? ' data-dashboard-action' : '') . disabled($dashboard && !Core::enabled($id), true, false) . '><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span>' . esc_html__('Restore this module\'s defaults', 'nibwoz-admin-control') . '</button></div>';
        echo '<label class="nwz-toggle nwzac-module-switch"><input type="checkbox" role="switch" name="nwzac_enabled[' . esc_attr($id) . ']" data-module-toggle="' . esc_attr($id) . '" value="1"' . checked(Core::enabled($id), true, false) . ' aria-describedby="nwzac-module-help-' . esc_attr($id) . '">';
        echo '<span class="nwz-toggle-control" aria-hidden="true"></span><span class="nwz-toggle-text"><strong>' . esc_html__('Module active', 'nibwoz-admin-control') . '</strong><small id="nwzac-module-help-' . esc_attr($id) . '">' . esc_html__('Turns the module on or off. The change applies after saving; turning it off keeps the settings.', 'nibwoz-admin-control') . '</small></span></label>';
    }

    private static function auxiliary_forms(array $modules): void {
        foreach (['nwzac_hide_my_widgets' => 'nwzac-hide-my-widgets', 'nwzac_show_my_widgets' => 'nwzac-show-my-widgets'] as $action => $form_id) {
            echo '<form id="' . esc_attr($form_id) . '" class="nwzac-hidden-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            wp_nonce_field($action);
            echo '<input type="hidden" name="action" value="' . esc_attr($action) . '"></form>';
        }
        foreach ($modules as $reset_id => $reset_meta) {
            if (empty($reset_meta['ready'])) { continue; }
            echo '<form id="nwzac-reset-module-' . esc_attr($reset_id) . '" class="nwzac-hidden-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-nwzac-reset-module-form data-module-label="' . esc_attr($reset_meta['label']) . '">';
            wp_nonce_field('nwzac_reset_module');
            echo '<input type="hidden" name="action" value="nwzac_reset_module"><input type="hidden" name="module_id" value="' . esc_attr($reset_id) . '"></form>';
        }
    }

    private static function overview(array $modules, string $active_view, int $active_count, array $features): void {
        self::panel_open('overview', $active_view);
        Ui::page_head(__('Home', 'nibwoz-admin-control'), __('Overview', 'nibwoz-admin-control'), __('Summary of the saved settings. Changes made on the module screens show up here after saving.', 'nibwoz-admin-control'));
        $login = Core::enabled('custom_login') ? Modules\CustomLogin::settings() : null;
        $route = $login && !empty($login['route_enabled']);
        echo '<div class="nwz-stat-grid">';
        /* translators: %d: total number of modules. */
        Ui::stat(__('Active modules', 'nibwoz-admin-control'), $active_count . ' / ' . count($modules), sprintf(__('of %d available modules', 'nibwoz-admin-control'), count($modules)), 'blue');
        Ui::stat(__('Custom login', 'nibwoz-admin-control'), $route ? '/' . trim((string) $login['slug'], '/') : ($login ? __('Appearance only', 'nibwoz-admin-control') : __('Off', 'nibwoz-admin-control')), $route ? __('Custom route active', 'nibwoz-admin-control') : __('Default WordPress login', 'nibwoz-admin-control'), $route ? 'green' : 'dark');
        Ui::stat(__('Upload protection', 'nibwoz-admin-control'), Core::enabled('upload_guard') ? _x('On', 'protection status', 'nibwoz-admin-control') : _x('Off', 'protection status', 'nibwoz-admin-control'), Core::enabled('upload_guard') ? __('Formats and content validated', 'nibwoz-admin-control') : __('WordPress default rules', 'nibwoz-admin-control'), Core::enabled('upload_guard') ? 'green' : 'dark');
        Ui::stat(__('Site security', 'nibwoz-admin-control'), Core::enabled('site_security') ? _x('On', 'protection status', 'nibwoz-admin-control') : _x('Off', 'protection status', 'nibwoz-admin-control'), Core::enabled('site_security') ? __('Review the features turned on below', 'nibwoz-admin-control') : __('No rules applied', 'nibwoz-admin-control'), Core::enabled('site_security') ? 'orange' : 'dark');
        echo '</div>';
        echo '<section class="nwz-card"><h3>' . esc_html__('Modules', 'nibwoz-admin-control') . '</h3><ul class="nwz-chips">';
        foreach ($modules as $module_id => $module_meta) {
            $on = Core::enabled($module_id);
            echo '<li class="' . ($on ? 'is-on' : 'is-off') . '"><span class="dashicons ' . ($on ? 'dashicons-yes-alt' : 'dashicons-minus') . '" aria-hidden="true"></span>' . esc_html($module_meta['label']) . '<span class="screen-reader-text"> — ' . esc_html($on ? __('on', 'nibwoz-admin-control') : __('off', 'nibwoz-admin-control')) . '</span></li>';
        }
        echo '</ul></section>';
        if ($active_count) {
            echo '<div class="nwz-grid-2">';
            foreach ($modules as $module_id => $module_meta) {
                if (empty($module_meta['ready']) || !Core::enabled($module_id)) { continue; }
                $view = in_array($module_id, self::INTERFACE_MODULES, true) ? 'admin_interface' : $module_id;
                echo '<section class="nwz-card nwzac-summary-card"><div class="nwz-card-head"><h3>' . esc_html($module_meta['label']) . '</h3><span class="nwz-pill is-ok">' . esc_html__('Active', 'nibwoz-admin-control') . '</span></div>';
                if (!empty($features[$module_id])) {
                    echo '<ul class="nwz-list">';
                    foreach ($features[$module_id] as $feature) { echo '<li>' . esc_html($feature) . '</li>'; }
                    echo '</ul>';
                } else {
                    echo '<p>' . esc_html__('The module is active.', 'nibwoz-admin-control') . '</p>';
                }
                echo '<p class="nwz-actions"><a class="button" href="' . esc_url(self::url($view)) . '"><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>' . esc_html__('Open settings', 'nibwoz-admin-control') . '</a></p></section>';
            }
            echo '</div>';
        } else {
            Ui::notice('info', [__('No module is active right now. Open a module in the sidebar, turn on “Module active” and save.', 'nibwoz-admin-control')]);
        }
        echo '<p class="description">' . esc_html__('If another solution handles the same function, turn one of them off to avoid duplicate effects.', 'nibwoz-admin-control') . '</p></section>';
    }

    private static function diagnostics(string $active_view): void {
        global $wp_version;
        self::panel_open('diagnostics', $active_view);
        Ui::page_head(__('Diagnostics', 'nibwoz-admin-control'), __('Environment', 'nibwoz-admin-control'), __('Requirements that affect the modules, scheduling status and logs.', 'nibwoz-admin-control'));
        $yes = __('Yes', 'nibwoz-admin-control');
        $no = __('No', 'nibwoz-admin-control');
        $server = isset($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : '';
        echo '<div class="nwz-grid-2"><section class="nwz-card"><h3>' . esc_html__('Environment', 'nibwoz-admin-control') . '</h3>';
        Ui::dl([
            [__('WordPress', 'nibwoz-admin-control'), esc_html((string) $wp_version)],
            [__('PHP', 'nibwoz-admin-control'), esc_html(PHP_VERSION)],
            [__('Web server', 'nibwoz-admin-control'), esc_html('' !== $server ? $server : __('Not reported', 'nibwoz-admin-control'))],
            [__('Installation', 'nibwoz-admin-control'), esc_html(is_multisite() ? __('Multisite (not validated)', 'nibwoz-admin-control') : __('Single site', 'nibwoz-admin-control'))],
            [__('Plugin version', 'nibwoz-admin-control'), esc_html(VERSION)],
        ]);
        echo '</section><section class="nwz-card"><h3>' . esc_html__('Module requirements', 'nibwoz-admin-control') . '</h3>';
        $uploads = wp_upload_dir(null, false);
        Ui::dl([
            [__('Pretty permalinks (login route)', 'nibwoz-admin-control'), Ui::badge(Modules\CustomLogin::supports_custom_route(), $yes, $no)],
            [__('PHP DOM extension (SVG)', 'nibwoz-admin-control'), Ui::badge(Modules\SvgSanitizer::available(), $yes, $no)],
            [__('PHP Fileinfo extension (real MIME type)', 'nibwoz-admin-control'), Ui::badge(function_exists('finfo_open'), $yes, $no)],
            [__('Writable uploads folder and direct file access (upload log)', 'nibwoz-admin-control'), Ui::badge(empty($uploads['error']) && wp_is_writable($uploads['basedir']) && 'direct' === get_filesystem_method([], $uploads['basedir']), $yes, $no)],
            [__('WP-Cron active', 'nibwoz-admin-control'), Ui::badge(!(defined('DISABLE_WP_CRON') && DISABLE_WP_CRON), $yes, $no)],
        ]);
        echo '</section><section class="nwz-card"><h3>' . esc_html__('Scheduling and logs', 'nibwoz-admin-control') . '</h3>';
        $next = wp_next_scheduled('nwzac_missed_schedule_recovery_event');
        $log = Modules\UploadGuard::log_file_path();
        $log_exists = is_file($log) && is_readable($log);
        Ui::dl([
            [__('Scheduled posts recovery', 'nibwoz-admin-control'), esc_html($next ? sprintf(/* translators: %s: date and time. */ __('Next run: %s', 'nibwoz-admin-control'), wp_date(get_option('date_format') . ' ' . get_option('time_format'), $next)) : __('No event scheduled', 'nibwoz-admin-control'))],
            [__('Upload block log', 'nibwoz-admin-control'), esc_html($log_exists ? size_format((int) filesize($log)) : __('Not created yet', 'nibwoz-admin-control'))],
        ]);
        if ($log_exists) {
            echo '<p class="nwz-actions"><a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=nwzac_upload_guard_download_log'), 'nwzac_upload_guard_download_log')) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html__('Download block log (.txt)', 'nibwoz-admin-control') . '</a></p>';
        }
        echo '<p class="description">' . esc_html__('The log is stored in the uploads folder, with a random file name, and is kept when the plugin is updated.', 'nibwoz-admin-control') . '</p></section></div>';

        echo '</section>';
    }

    private static function about(string $active_view): void {
        self::panel_open('about', $active_view);
        Ui::about([
            'kicker' => __('Information', 'nibwoz-admin-control'),
            'title' => __('About', 'nibwoz-admin-control'),
            /* translators: Plugin name. */
            'intro' => sprintf(__('Development, environment, support and storage of %s.', 'nibwoz-admin-control'), 'NIBWOZ Admin Control'),
            'development_title' => __('Development', 'nibwoz-admin-control'),
            'developer_label' => __('Developer', 'nibwoz-admin-control'),
            'company_label' => __('Company', 'nibwoz-admin-control'),
            'version_label' => __('Installed version', 'nibwoz-admin-control'),
            'kit_label' => __('Interface kit', 'nibwoz-admin-control'),
            'support_title' => __('Support and documentation', 'nibwoz-admin-control'),
            'support_text' => __('For questions about the plugin or services, use the official company channels.', 'nibwoz-admin-control'),
            'kb_label' => __('Knowledge base', 'nibwoz-admin-control'),
            'ticket_label' => __('Open a ticket', 'nibwoz-admin-control'),
            'nibwoz_title' => __('About NIBWOZ', 'nibwoz-admin-control'),
            'nibwoz_text' => __('Hosting, WordPress, domains, development and technical support.', 'nibwoz-admin-control'),
            'site_label' => __('NIBWOZ website', 'nibwoz-admin-control'),
            'company_link_label' => __('About the company', 'nibwoz-admin-control'),
            'storage_title' => __('Storage and connections', 'nibwoz-admin-control'),
            'privacy_label' => __('NIBWOZ privacy policy', 'nibwoz-admin-control'),
            'uninstall_title' => __('Uninstall', 'nibwoz-admin-control'),
            'restore_title' => __('Restore default settings', 'nibwoz-admin-control'),
            'version' => VERSION,
            'storage_items' => [
                __('Module settings and front-end code snippets are stored in this site’s options table; the Dashboard widgets module also keeps per-user preferences.', 'nibwoz-admin-control'),
                __('The plugin makes no external requests and sends nothing to NIBWOZ; the fonts are served by the plugin itself.', 'nibwoz-admin-control'),
                __('When turned on, the Upload protection log is a text file in the uploads folder, with a random name, limited to about 1 MB.', 'nibwoz-admin-control'),
                __('Deactivating keeps everything. Uninstalling removes the settings, the per-user data and the upload log only when “Delete all data on uninstall” is on.', 'nibwoz-admin-control'),
            ],
            'uninstall' => [self::class, 'uninstall_form'],
            'restore' => [self::class, 'restore_form'],
        ]);
        echo '</section>';
    }

    /**
     * Uninstall card. The switch belongs to the main settings form (saved by Core::save() with its
     * nonce and capability check), as before; the button submits that same form.
     */
    public static function uninstall_form(): void {
        $lifecycle = get_option('nwzac_lifecycle', []);
        $delete_on_removal = is_array($lifecycle) && !empty($lifecycle['delete_on_removal']);
        echo '<label class="nwz-toggle"><input type="checkbox" role="switch" form="nwzac-save-form" name="nwzac_delete_on_removal" value="1"' . checked($delete_on_removal, true, false) . '><span class="nwz-toggle-control" aria-hidden="true"></span><span class="nwz-toggle-text"><strong>' . esc_html__('Delete all data on uninstall', 'nibwoz-admin-control') . '</strong>';
        echo '<small>' . esc_html__('Uninstalling deletes the module settings, front-end code snippets, this policy, the per-user data of the Dashboard widgets module and the upload log. Deactivating always keeps them.', 'nibwoz-admin-control') . '</small></span></label>';
        echo '<p class="description">' . esc_html__('Off is the safe default: the settings stay saved if the plugin is removed.', 'nibwoz-admin-control') . '</p>';
        echo '<button type="submit" form="nwzac-save-form" class="button" data-nwz-busy-on-submit><span class="dashicons dashicons-saved" aria-hidden="true"></span>' . esc_html__('Save preference', 'nibwoz-admin-control') . '</button>';
    }

    /** Restore card: same action, nonce and confirmation as before (Core::reset()). */
    public static function restore_form(): void {
        echo '<form id="nwzac-reset-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<p>' . esc_html__('Turns all modules off and returns the settings to their initial values. The uninstall policy, the upload log and personal Dashboard preferences are kept.', 'nibwoz-admin-control') . '</p>';
        wp_nonce_field('nwzac_reset');
        echo '<input type="hidden" name="action" value="nwzac_reset"><p><button class="button nwz-button-danger" type="submit" data-nwz-busy-on-submit data-nwz-confirm="' . esc_attr__('Turn the modules off and restore the default settings?', 'nibwoz-admin-control') . '"><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span>' . esc_html__('Restore default settings', 'nibwoz-admin-control') . '</button></p></form>';
    }

    private static function module_settings(string $id): void {
        AdminModules::render($id);
    }
}
