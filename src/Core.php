<?php
namespace NIBWOZ\AdminControl;
use NIBWOZ\UI\V1_4_0\Ui;
if (!defined('ABSPATH')) { exit; }
final class Core {
    private const NAVIGATION_ORDER = [
        'custom_login',
        'admin_interface',
        'admin_menu_control',
        'post_status_colors',
        'admin_action_hover',
        'site_security',
        'upload_guard',
    ];
    private const NAVIGATION_ICONS = [
        'custom_login' => 'dashicons-lock',
        'admin_interface' => 'dashicons-admin-generic',
        'admin_menu_control' => 'dashicons-menu',
        'post_status_colors' => 'dashicons-yes-alt',
        'admin_action_hover' => 'dashicons-admin-links',
        'dashboard_default_hidden' => 'dashicons-dashboard',
        'site_security' => 'dashicons-shield',
        'admin_menu_width' => 'dashicons-menu-alt3',
        'admin_smart_columns' => 'dashicons-screenoptions',
        'upload_guard' => 'dashicons-upload',
    ];
    private const MODULES = [
        'post_status_colors' => ['label'=>'Status colors','class'=>'PostStatusColors','ready'=>true],
        'admin_action_hover' => ['label'=>'Action highlight','class'=>'AdminActionHover','ready'=>true],
        'site_security' => ['label'=>'Site security','class'=>'SiteSecurity','ready'=>true],
        'custom_login' => ['label'=>'Custom login','class'=>'CustomLogin','ready'=>true],
        'admin_menu_control' => ['label'=>'Menu control','class'=>'AdminMenuControl','ready'=>true],
        'dashboard_default_hidden' => ['label'=>'Dashboard widgets','class'=>'DashboardDefaultHidden','ready'=>true],
        'admin_menu_width' => ['label'=>'Menu width','class'=>'AdminMenuWidth','ready'=>true],
        'admin_smart_columns' => ['label'=>'Smart columns','class'=>'AdminSmartColumns','ready'=>true],
        'upload_guard' => ['label'=>'Upload protection','class'=>'UploadGuard','ready'=>true],
    ];
    /** Modules with translated labels, for screens and confirmations. */
    public static function modules(): array {
        $labels = [
            'post_status_colors' => __('Status colors', 'nibwoz-admin-control'),
            'admin_action_hover' => __('Action highlight', 'nibwoz-admin-control'),
            'site_security' => __('Site security', 'nibwoz-admin-control'),
            'custom_login' => __('Custom login', 'nibwoz-admin-control'),
            'admin_menu_control' => __('Menu control', 'nibwoz-admin-control'),
            'dashboard_default_hidden' => __('Dashboard widgets', 'nibwoz-admin-control'),
            'admin_menu_width' => __('Menu width', 'nibwoz-admin-control'),
            'admin_smart_columns' => __('Smart columns', 'nibwoz-admin-control'),
            'upload_guard' => __('Upload protection', 'nibwoz-admin-control'),
        ];
        $modules = self::MODULES;
        foreach ($modules as $id => $meta) { $modules[$id]['label'] = $labels[$id] ?? $meta['label']; }
        return $modules;
    }
    private static function valid_view($view): string {
        $view = is_string($view) ? sanitize_key($view) : 'overview';
        if (in_array($view, ['dashboard_default_hidden', 'admin_menu_width', 'admin_smart_columns'], true)) {
            return 'admin_interface';
        }
        if ('reset' === $view) { return 'diagnostics'; }
        return ('overview' === $view || 'about' === $view || 'diagnostics' === $view || 'admin_interface' === $view || isset(self::MODULES[$view])) ? $view : 'overview';
    }
    public static function option_name(string $id): string { return 'nwzac_' . $id; }
    public static function enabled(string $id): bool { $value=get_option(self::option_name($id), []); return is_array($value) && !empty($value['enabled']); }
    public static function setting(string $id, string $key, bool $default): bool {
        $value=get_option(self::option_name($id), []);
        return is_array($value) && array_key_exists($key,$value) ? (bool)$value[$key] : $default;
    }
    private static function require_enabled_module(string $id): void {
        if (!self::enabled($id)) {
            wp_die(esc_html__('Turn the module on and save the settings before using this action.','nibwoz-admin-control'), '', ['response'=>403]);
        }
    }
    public static function init(): void {
        add_action('update_option_permalink_structure', ['NIBWOZ\\AdminControl\\Modules\\CustomLogin','permalink_structure_changed'], 10, 2);
        add_action('admin_menu', [self::class,'menu']);
        add_filter('plugin_action_links_' . plugin_basename(FILE), [self::class,'plugin_action_links']);
        add_action('admin_enqueue_scripts', [self::class,'assets']);
        // The notice flag set after redirects is dropped from the address bar by wp_admin_canonical_url(), so a reload does not repeat it.
        add_filter('removable_query_args', static function (array $args): array { $args[] = 'nwzac_notice'; return $args; });
        add_action('admin_post_nwzac_save', [self::class,'save']);
        add_action('admin_post_nwzac_reset', [self::class,'reset']);
        add_action('admin_post_nwzac_reset_module', [self::class,'reset_module']);
        // Keep Upload Guard log downloads available even while that module is disabled.
        add_action('admin_post_nwzac_upload_guard_download_log', ['NIBWOZ\\AdminControl\\Modules\\UploadGuard','download_log']);
        add_action('admin_post_nwzac_show_my_widgets', [self::class,'show_my_widgets']);
        add_action('admin_post_nwzac_hide_my_widgets', [self::class,'hide_my_widgets']);
        add_action('wp_dashboard_setup', ['NIBWOZ\\AdminControl\\Modules\\DashboardDefaultHidden','hide_requested_widgets'], PHP_INT_MAX);
        foreach(self::MODULES as $id=>$meta) {
            if (!empty($meta['ready']) && self::enabled($id)) {
                $class='NIBWOZ\\AdminControl\\Modules\\'.$meta['class'];
                $class::boot();
            }
        }
    }
    public static function assets($hook): void {
        if ('plugins.php' === $hook) {
            wp_enqueue_script('nwzac-plugin-list',plugins_url('assets/plugin-list.js',FILE),[],VERSION,true);
            return;
        }
        if ('tools_page_nibwoz-admin-control' !== $hook) { return; }
        $ui=Ui::enqueue('nwzac',plugins_url('assets/nibwoz-ui/',FILE));
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_style('nwzac-admin',plugins_url('assets/admin.css',FILE),[$ui,'wp-color-picker'],VERSION);
        wp_enqueue_script('nwzac-admin',plugins_url('assets/admin.js',FILE),['jquery','wp-color-picker'],VERSION,true);
        wp_localize_script('nwzac-admin','nwzacAdmin',[
            /* translators: 1: number of allowed extensions, 2: number of extensions in the group. */
            'uploadCount' => __('%1$d of %2$d extensions allowed','nibwoz-admin-control'),
            /* translators: %s: module name. */
            'resetModule' => __('Restore %s to its defaults? The module will be turned off. The settings of the other modules, the WordPress preferences and the log files are kept.','nibwoz-admin-control'),
        ]);
    }
    public static function menu(): void { add_management_page('NIBWOZ Admin Control','NWZ Admin Control','manage_options','nibwoz-admin-control',[self::class,'page']); }
    public static function plugin_action_links(array $links): array {
        if (current_user_can('manage_options')) {
            unset($links['settings']);
            $links = ['settings' => '<a href="' . esc_url(admin_url('tools.php?page=nibwoz-admin-control')) . '">' . esc_html__('Settings','nibwoz-admin-control') . '</a>'] + $links;
        }
        return $links;
    }
    private static function redirect(string $notice, string $view = 'overview'): void {
        wp_safe_redirect(add_query_arg(['page'=>'nibwoz-admin-control','nwzac_notice'=>$notice,'view'=>self::valid_view($view)],admin_url('tools.php')));
        exit;
    }
    public static function save(): void {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You do not have permission to do this.','nibwoz-admin-control')); }
        check_admin_referer('nwzac_save');
        $active_view = self::valid_view(isset($_POST['nwzac_active_view']) ? sanitize_key(wp_unslash($_POST['nwzac_active_view'])) : 'overview');
        $delete_on_removal = isset($_POST['nwzac_delete_on_removal']) && '1' === sanitize_text_field(wp_unslash($_POST['nwzac_delete_on_removal']));
        $lifecycle_settings=get_option('nwzac_lifecycle', []);
        if (!is_array($lifecycle_settings)) { $lifecycle_settings=[]; }
        $lifecycle_settings['delete_on_removal']=$delete_on_removal;
        update_option('nwzac_lifecycle', $lifecycle_settings, false);
        // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw arrays are passed to each module's sanitize(), which validates every field against an allow-list.
        // All available modules are submitted together. Persist each module in its own option.
        $posted = isset($_POST['nwzac_enabled']) && is_array($_POST['nwzac_enabled'])
            ? wp_unslash($_POST['nwzac_enabled']) : [];
        // Use the submitted effective state, regardless of module iteration order.
        $security_post = isset($_POST['nwzac_settings']['site_security']) && is_array($_POST['nwzac_settings']['site_security'])
            ? wp_unslash($_POST['nwzac_settings']['site_security']) : [];
        $comments_disabled = isset($posted['site_security']) && '1' === (string) $posted['site_security']
            && isset($security_post['disable_comments']) && '1' === (string) $security_post['disable_comments'];
        foreach (self::MODULES as $id => $meta) {
            if (empty($meta['ready'])) { continue; }
            $enabled = isset($posted[$id]) && '1' === (string) $posted[$id];
            $existing = get_option(self::option_name($id), []);
            if (!is_array($existing)) { $existing = []; }
            $existing['enabled'] = $enabled;
            // Dashboard settings are disabled in the UI while the module is off.
            // Preserve their stored values instead of treating omitted fields as false.
            if ('dashboard_default_hidden' === $id && !$enabled) {
                update_option(self::option_name($id), $existing, false);
                continue;
            }
            if ('post_status_colors' === $id) {
                $settings = isset($_POST['nwzac_settings'][$id]) && is_array($_POST['nwzac_settings'][$id])
                    ? wp_unslash($_POST['nwzac_settings'][$id]) : [];
                $clean = \NIBWOZ\AdminControl\Modules\PostStatusColors::sanitize($settings);
                if (isset($clean['colors'])) {
                    $existing['colors'] = array_merge(
                        isset($existing['colors']) && is_array($existing['colors']) ? $existing['colors'] : [],
                        $clean['colors']
                    );
                }
            }
            if ('admin_action_hover' === $id) {
                $settings = isset($_POST['nwzac_settings'][$id]) && is_array($_POST['nwzac_settings'][$id])
                    ? wp_unslash($_POST['nwzac_settings'][$id]) : [];
                $existing = array_merge($existing, \NIBWOZ\AdminControl\Modules\AdminActionHover::sanitize($settings));
            }
            if ('dashboard_default_hidden' === $id) {
                $settings=isset($_POST['nwzac_settings']) && is_array($_POST['nwzac_settings'])
                    && isset($_POST['nwzac_settings'][$id]) && is_array($_POST['nwzac_settings'][$id])
                    ? wp_unslash($_POST['nwzac_settings'][$id]) : [];
                foreach (['hide_all_default','hide_new_widgets','allow_user_changes'] as $key) {
                    $existing[$key]=isset($settings[$key]) && '1' === (string)$settings[$key];
                }
            }
            if ('admin_menu_width' === $id) {
                $settings=isset($_POST['nwzac_settings'][$id]) && is_array($_POST['nwzac_settings'][$id])
                    ? wp_unslash($_POST['nwzac_settings'][$id]) : [];
                foreach (['large','desktop','tablet','mobile'] as $range) {
                    $range_post=isset($settings[$range]) && is_array($settings[$range])?$settings[$range]:[];
                    $existing[$range]=[
                        'enabled'=>isset($range_post['enabled']) && '1'===(string)$range_post['enabled'],
                        'width'=>\NIBWOZ\AdminControl\Modules\AdminMenuWidth::width($range_post['width']??160),
                    ];
                }
                $existing['preserve_collapsed']=isset($settings['preserve_collapsed']) && '1'===(string)$settings['preserve_collapsed'];
                unset($existing['debug'],$existing['icons_only']);
            }
            if ('admin_smart_columns' === $id) {
                $settings=isset($_POST['nwzac_settings'][$id]) && is_array($_POST['nwzac_settings'][$id])
                    ? wp_unslash($_POST['nwzac_settings'][$id]) : [];
                $existing=array_merge($existing,\NIBWOZ\AdminControl\Modules\AdminSmartColumns::sanitize($settings));
            }
            if ('admin_menu_control' === $id) {
                $settings=isset($_POST['nwzac_settings'][$id]) && is_array($_POST['nwzac_settings'][$id])
                    ? wp_unslash($_POST['nwzac_settings'][$id]) : [];
                $comment_fields = isset($_POST['nwzac_menu_comment_fields']) && is_array($_POST['nwzac_menu_comment_fields'])
                    ? wp_unslash($_POST['nwzac_menu_comment_fields']) : [];
                $existing['roles']=\NIBWOZ\AdminControl\Modules\AdminMenuControl::sanitize_for_save($settings, $comments_disabled, $comment_fields);
                $existing['debug']=isset($settings['debug']) && '1' === (string)$settings['debug'];
            }
            if ('upload_guard' === $id) {
                $settings=isset($_POST['nwzac_settings'][$id]) && is_array($_POST['nwzac_settings'][$id])
                    ? wp_unslash($_POST['nwzac_settings'][$id]) : [];
                $existing=array_merge($existing,\NIBWOZ\AdminControl\Modules\UploadGuard::sanitize($settings));
            }
            if ('site_security' === $id) {
                $settings=isset($_POST['nwzac_settings'][$id]) && is_array($_POST['nwzac_settings'][$id])
                    ? wp_unslash($_POST['nwzac_settings'][$id]) : [];
                $existing=array_merge($existing,\NIBWOZ\AdminControl\Modules\SiteSecurity::sanitize_for_save($settings, $enabled));
            }
            if ('custom_login' === $id) {
                $settings=isset($_POST['nwzac_settings'][$id]) && is_array($_POST['nwzac_settings'][$id])
                    ? wp_unslash($_POST['nwzac_settings'][$id]) : [];
                // A disabled shadow checkbox is omitted by browsers. Preserve its saved value while Fluent is off.
                if (!isset($settings['shadow']) && isset($settings['shadow_preserved'])) {
                    $settings['shadow'] = $settings['shadow_preserved'];
                }
                unset($settings['shadow_preserved']);
                $existing=array_merge($existing,\NIBWOZ\AdminControl\Modules\CustomLogin::sanitize($settings));
            }
            update_option(self::option_name($id), $existing, false);
        }
        \NIBWOZ\AdminControl\Modules\SiteSecurity::sync_recovery_schedule();
        self::redirect('saved', $active_view);
        // phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    }
    public static function delete_configuration_options(): void {
        foreach (self::MODULES as $id=>$meta) {
            if (!empty($meta['ready'])) { delete_option(self::option_name($id)); }
        }
        delete_option('nwzac_lifecycle');
        global $wpdb;
        // Per-user data of the Dashboard widgets module, removed for every user in one query each.
        foreach (['nwzac_hide_dashboard_requested', $wpdb->get_blog_prefix() . 'nwzac_dashboard_known_widgets', $wpdb->get_blog_prefix() . 'nwzac_dashboard_initialized'] as $meta_key) {
            delete_metadata('user', 0, $meta_key, '', true);
        }
    }
    public static function reset(): void {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You do not have permission to do this.','nibwoz-admin-control')); }
        check_admin_referer('nwzac_reset');
        foreach (self::factory_defaults() as $id=>$settings) {
            if (!isset(self::MODULES[$id]) || empty(self::MODULES[$id]['ready'])) { continue; }
            update_option(self::option_name($id), $settings, false);
        }
        \NIBWOZ\AdminControl\Modules\SiteSecurity::clear_recovery_schedule();
        self::redirect('reset', 'diagnostics');
    }

    /**
     * Approved initial state for the “Restore settings” button.
     * Every module is turned off; the stored values match the initial configuration
     * reviewed on the screen, so no hidden option is left in a different state.
     */
    private static function factory_defaults(): array {
        $roles = \NIBWOZ\AdminControl\Modules\AdminMenuControl::defaults();
        $columns = \NIBWOZ\AdminControl\Modules\AdminSmartColumns::defaults();
        $upload_extensions = \NIBWOZ\AdminControl\Modules\UploadGuard::default_extensions();

        return [
            'post_status_colors' => ['enabled'=>false],
            'admin_action_hover' => array_merge(
                ['enabled'=>false],
                \NIBWOZ\AdminControl\Modules\AdminActionHover::DEFAULTS
            ),
            'site_security' => [
                'enabled'=>false,
                'protect_author_email'=>false,
                'protect_author_slug'=>false,
                'disable_author_archives'=>false,
                'disable_comments'=>false,
                'rest_mode'=>'public_only',
                'disable_xmlrpc'=>false,
                'hide_wp_version'=>false,
                'missed_schedule_recovery'=>false,
                'schedule_interval'=>300,
                'schedule_grace'=>60,
                'schedule_batch'=>20,
                'sort_plugins'=>false,
                'editor_mode'=>'default',
                'widgets_mode'=>'default',
                'code_head'=>'',
                'code_body'=>'',
                'code_footer'=>'',
                'code_head_priority'=>10,
                'code_body_priority'=>10,
                'code_footer_priority'=>10,
            ],
            'custom_login' => [
                'enabled'=>false,
                'route_enabled'=>false,
                'slug'=>'painel',
                'block_response'=>'home',
                'logout_redirect'=>'home',
                'show_logo'=>true,
                'use_site_icon'=>false,
                'icon_size'=>100,
                'icon_radius'=>'small',
                'fluent_design'=>true,
                'colored_background'=>true,
                'background_strength'=>'soft',
                'width'=>340,
                'position'=>'center',
                'accent'=>'#0067C0',
                'field_font'=>'variable',
                'user_font_size'=>16,
                'pass_font_size'=>17,
                'shadow'=>true,
            ],
            'admin_menu_control'=>[
                'enabled'=>false,
                'debug'=>false,
                'roles'=>$roles,
            ],
            'dashboard_default_hidden'=>[
                'enabled'=>false,
                'hide_all_default'=>true,
                'hide_new_widgets'=>true,
                'allow_user_changes'=>true,
            ],
            'admin_menu_width'=>[
                'enabled'=>false,
                'large'=>['enabled'=>true,'width'=>160],
                'desktop'=>['enabled'=>true,'width'=>160],
                'tablet'=>['enabled'=>true,'width'=>160],
                'mobile'=>['enabled'=>true,'width'=>160],
                'preserve_collapsed'=>true,
            ],
            'admin_smart_columns'=>array_merge(['enabled'=>false], $columns),
            'upload_guard'=>array_merge(
                ['enabled'=>false],
                \NIBWOZ\AdminControl\Modules\UploadGuard::default_config(),
                ['extensions'=>$upload_extensions,'max_size_mb'=>2]
            ),
        ];
    }
    public static function reset_module(): void {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You do not have permission to do this.','nibwoz-admin-control')); }
        check_admin_referer('nwzac_reset_module');
        $id = isset($_POST['module_id']) ? sanitize_key(wp_unslash($_POST['module_id'])) : '';
        if ('' === $id || !isset(self::MODULES[$id]) || empty(self::MODULES[$id]['ready'])) {
            wp_die(esc_html__('Invalid module.','nibwoz-admin-control'), '', ['response'=>400]);
        }
        if ('dashboard_default_hidden' === $id) { self::require_enabled_module($id); }
        delete_option(self::option_name($id));
        if ('site_security' === $id) {
            \NIBWOZ\AdminControl\Modules\SiteSecurity::clear_recovery_schedule();
        }
        self::redirect('module_reset', $id);
    }
    public static function show_my_widgets(): void {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You do not have permission to do this.','nibwoz-admin-control')); }
        check_admin_referer('nwzac_show_my_widgets');
        self::require_enabled_module('dashboard_default_hidden');
        $user_id=get_current_user_id();
        update_user_meta($user_id, 'metaboxhidden_dashboard', []);
        update_user_meta($user_id, 'show_welcome_panel', 1);
        delete_user_meta($user_id, 'nwzac_hide_dashboard_requested');
        delete_user_option($user_id, 'metaboxhidden_dashboard');
        self::redirect('widgets_visible');
    }
    public static function hide_my_widgets(): void {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You do not have permission to do this.','nibwoz-admin-control')); }
        check_admin_referer('nwzac_hide_my_widgets');
        self::require_enabled_module('dashboard_default_hidden');
        \NIBWOZ\AdminControl\Modules\DashboardDefaultHidden::request_hide_all(get_current_user_id());
        wp_safe_redirect(admin_url('index.php?nwzac_widgets_hidden=1'));
        exit;
    }
    private static function overview_features(): array {
        $on_off = static fn($value, $yes, $no) => $value ? $yes : $no;
        $summary=[];
        foreach (self::MODULES as $id=>$meta) {
            if (empty($meta['ready']) || !self::enabled($id)) { continue; }
            $features=[];
            if ('post_status_colors' === $id) {
                $features[]=__('Colors list rows by publishing status.', 'nibwoz-admin-control');
            } elseif ('admin_action_hover' === $id) {
                $s=Modules\AdminActionHover::settings();
                $presets=Modules\AdminActionHover::style_presets();
                /* translators: 1: appearance preset name, 2: hex color. */
                $features[]=sprintf(__('General actions: %1$s preset, color %2$s.', 'nibwoz-admin-control'), $presets[$s['style']] ?? $presets['filled'], $s['general_color']);
                /* translators: 1: hex color, 2: font weight (400, 600 or 700). */
                $features[]=sprintf(__('Destructive actions: color %1$s; font weight %2$s.', 'nibwoz-admin-control'), $s['destructive_color'], $s['font_weight']);
            } elseif ('site_security' === $id) {
                $s=Modules\SiteSecurity::settings();
                foreach ([
                    'protect_author_email'=>__('Authors\' public e-mail protected', 'nibwoz-admin-control'),
                    'protect_author_slug'=>__('Author enumeration blocked', 'nibwoz-admin-control'),
                    'disable_author_archives'=>__('Author archives disabled', 'nibwoz-admin-control'),
                    'disable_comments'=>__('Comments and pingbacks disabled', 'nibwoz-admin-control'),
                    'disable_xmlrpc'=>__('XML-RPC blocked', 'nibwoz-admin-control'),
                    'hide_wp_version'=>__('WordPress version hidden', 'nibwoz-admin-control'),
                    'missed_schedule_recovery'=>__('Missed scheduled posts recovery', 'nibwoz-admin-control'),
                    'sort_plugins'=>__('Active plugins listed first', 'nibwoz-admin-control'),
                ] as $key=>$label) { if (!empty($s[$key])) { $features[]=$label; } }
                $rest=['public_only'=>__('logged-in users only', 'nibwoz-admin-control'),'total'=>__('blocked for logged-in users too', 'nibwoz-admin-control'),'default'=>__('WordPress default', 'nibwoz-admin-control')];
                /* translators: %s: REST API access mode. */
                $features[]=sprintf(__('REST API: %s', 'nibwoz-admin-control'), $rest[$s['rest_mode']] ?? $rest['default']);
                /* translators: %s: editor type (classic or blocks). */
                if ('default' !== $s['editor_mode']) { $features[]=sprintf(__('Content editor: %s', 'nibwoz-admin-control'), 'classic'===$s['editor_mode'] ? __('classic', 'nibwoz-admin-control') : __('blocks', 'nibwoz-admin-control')); }
                /* translators: %s: editor type (classic or blocks). */
                if ('default' !== $s['widgets_mode']) { $features[]=sprintf(__('Widgets editor: %s', 'nibwoz-admin-control'), 'classic'===$s['widgets_mode'] ? __('classic', 'nibwoz-admin-control') : __('blocks', 'nibwoz-admin-control')); }
                /* translators: 1: interval in seconds, 2: grace period in seconds, 3: batch size. */
                if (!empty($s['missed_schedule_recovery'])) { $features[]=sprintf(__('Scheduling: interval %1$d s, grace %2$d s, batch %3$d', 'nibwoz-admin-control'), (int) $s['schedule_interval'], (int) $s['schedule_grace'], (int) $s['schedule_batch']); }
                $code_locations=[];
                foreach (['code_head'=>__('head', 'nibwoz-admin-control'),'code_body'=>__('body', 'nibwoz-admin-control'),'code_footer'=>__('footer', 'nibwoz-admin-control')] as $code_key=>$code_label) { if (!empty($s[$code_key]) && is_string($s[$code_key])) { $code_locations[]=$code_label; } }
                /* translators: %s: comma-separated list of page locations. */
                if ($code_locations) { $features[]=sprintf(__('Custom front-end code: %s.', 'nibwoz-admin-control'), implode(', ',$code_locations)); }
            } elseif ('custom_login' === $id) {
                $s=Modules\CustomLogin::settings();
                /* translators: 1: login path, 2: response for blocked requests. */
                if (!empty($s['route_enabled'])) { $features[]=sprintf(__('Custom route /%1$s active; default login requests from visitors get %2$s.', 'nibwoz-admin-control'), trim($s['slug'],'/'), '404'===$s['block_response'] ? __('a 404 page', 'nibwoz-admin-control') : __('a redirect to the home page', 'nibwoz-admin-control')); }
                /* translators: %s: icon source. */
                if (!empty($s['show_logo'])) { $features[]=sprintf(__('Icon on the login screen: %s.', 'nibwoz-admin-control'), $on_off(!empty($s['use_site_icon']), __('site icon', 'nibwoz-admin-control'), __('WordPress default icon', 'nibwoz-admin-control'))); }
                if (!empty($s['fluent_design'])) { $features[]=__('Fluent appearance on.', 'nibwoz-admin-control'); }
                $strength=['soft'=>__('soft', 'nibwoz-admin-control'),'medium'=>__('medium', 'nibwoz-admin-control'),'strong'=>__('strong', 'nibwoz-admin-control')];
                /* translators: %s: background intensity. */
                if (!empty($s['colored_background'])) { $features[]=sprintf(__('Colored background on (%s).', 'nibwoz-admin-control'), $strength[$s['background_strength']] ?? $strength['soft']); }
                if (!empty($s['shadow'])) { $features[]=__('Form shadow on.', 'nibwoz-admin-control'); }
                /* translators: %s: hex color. */
                $features[]=sprintf(__('Login main color: %s.', 'nibwoz-admin-control'), $s['accent']);
                /* translators: %s: font style. */
                $features[]=sprintf(__('Field font: %s.', 'nibwoz-admin-control'), 'fixed'===$s['field_font'] ? __('fixed width', 'nibwoz-admin-control') : __('variable width', 'nibwoz-admin-control'));
                /* translators: 1: username text size in pixels, 2: password text size in pixels. */
                $features[]=sprintf(__('Field text size: username %1$d px, password %2$d px.', 'nibwoz-admin-control'), Modules\CustomLogin::font_size($s['user_font_size']), Modules\CustomLogin::font_size($s['pass_font_size']));
                $features[]=__('Fixed "by NIBWOZ" signature.', 'nibwoz-admin-control');
                /* translators: %s: destination after logout. */
                if (!empty($s['route_enabled'])) { $features[]=sprintf(__('Redirect after logout: %s.', 'nibwoz-admin-control'), 'login'===$s['logout_redirect'] ? __('custom login', 'nibwoz-admin-control') : __('home page', 'nibwoz-admin-control')); }
            } elseif ('admin_menu_control' === $id) {
                $features[]=__('Sets which side menu and toolbar items each user role sees.', 'nibwoz-admin-control');
                $features[]=__('The rules are visual and do not change access permissions.', 'nibwoz-admin-control');
            } elseif ('dashboard_default_hidden' === $id) {
                foreach ([
                    'hide_all_default'=>__('Hide widgets on the first visit', 'nibwoz-admin-control'),
                    'hide_new_widgets'=>__('Hide new widgets by default', 'nibwoz-admin-control'),
                    'allow_user_changes'=>__('Allow changes in Screen Options', 'nibwoz-admin-control'),
                ] as $key=>$label) { if (self::setting($id,$key,true)) { $features[]=$label; } }
                $features[]=__('Clear and restore actions for the cards on the Dashboard screen.', 'nibwoz-admin-control');
            } elseif ('admin_menu_width' === $id) {
                $s=Modules\AdminMenuWidth::settings();
                foreach (['large'=>__('Large monitor', 'nibwoz-admin-control'),'desktop'=>__('Desktop', 'nibwoz-admin-control'),'tablet'=>__('Tablet', 'nibwoz-admin-control'),'mobile'=>__('Mobile', 'nibwoz-admin-control')] as $range=>$label) {
                    /* translators: 1: screen range name, 2: width in pixels. */
                    if (!empty($s[$range]['enabled'])) { $features[]=sprintf(__('%1$s: %2$d px.', 'nibwoz-admin-control'), $label, (int) $s[$range]['width']); }
                }
                if (!empty($s['preserve_collapsed'])) { $features[]=__('Keeps the collapsed menu behavior.', 'nibwoz-admin-control'); }
            } elseif ('admin_smart_columns' === $id) {
                $s=Modules\AdminSmartColumns::settings();
                if (!empty($s['posts'])) { $features[]=__('Columns adjusted on the Posts list.', 'nibwoz-admin-control'); }
                if (!empty($s['pages'])) { $features[]=__('Columns adjusted on the Pages list.', 'nibwoz-admin-control'); }
                /* translators: %s: comma-separated list of post type slugs. */
                if (!empty($s['post_types'])) { $features[]=sprintf(__('Additional content types: %s.', 'nibwoz-admin-control'), implode(', ',$s['post_types'])); }
                if (!empty($s['dynamic_width'])) { $features[]=__('Secondary column widths calculated dynamically.', 'nibwoz-admin-control'); }
                $native=Modules\AdminSmartColumns::native_labels();
                $hidden=array_keys(array_filter($s['native']));
                /* translators: %s: comma-separated list of column names. */
                if ($hidden) { $features[]=sprintf(__('Native columns hidden: %s.', 'nibwoz-admin-control'), implode(', ',array_map(static fn($key)=>$native[$key]??$key,$hidden))); }
                $seo_hidden=array_keys(array_filter($s['seo']));
                /* translators: %s: comma-separated list of SEO plugin names. */
                if (!empty($s['hide_seo']) && $seo_hidden) { $features[]=sprintf(__('SEO columns hidden: %s.', 'nibwoz-admin-control'), implode(', ',array_map(static fn($key)=>Modules\AdminSmartColumns::SEO[$key]??$key,$seo_hidden))); }
                /* translators: %s: comma-separated list of column IDs. */
                if (!empty($s['hide_custom']) && !empty($s['custom_ids'])) { $features[]=sprintf(__('Custom column IDs hidden: %s.', 'nibwoz-admin-control'), implode(', ',$s['custom_ids'])); }
            } elseif ('upload_guard' === $id) {
                $s=Modules\UploadGuard::settings();
                $allowed=array_keys(array_filter($s['extensions']));
                $group_labels=Modules\UploadGuard::group_labels();
                $groups=[];
                foreach (Modules\UploadGuard::GROUPS as $group=>$extensions) {
                    $selected=array_values(array_intersect($extensions,$allowed));
                    if ($selected) { $groups[]=($group_labels[$group] ?? $group).': .'.implode(', .',$selected); }
                }
                /* translators: %s: allowed formats grouped by type. */
                if ($groups) { $features[]=sprintf(__('Allowed formats — %s.', 'nibwoz-admin-control'), implode('; ',$groups)); }
                if (!empty($s['validate_real_mime'])) { $features[]=__('Real MIME type of the content validated.', 'nibwoz-admin-control'); }
                if (!empty($s['block_double_extension'])) { $features[]=__('Dangerous extensions in the middle of the name blocked.', 'nibwoz-admin-control'); }
                if (!empty($s['log_blocks'])) { $features[]=__('Blocks recorded in the module log.', 'nibwoz-admin-control'); }
                /* translators: %s: size limit, such as "2.0 MB", or "off". */
                $features[]=sprintf(__('Extra size limit per file: %s.', 'nibwoz-admin-control'), 0.0===(float)$s['max_size_mb'] ? __('off', 'nibwoz-admin-control') : number_format_i18n((float) $s['max_size_mb'], 1).' MB');
            }
            $summary[$id]=$features;
        }
        return $summary;
    }

    public static function page(): void {
        if (!current_user_can('manage_options')) { return; }
        $notice=isset($_GET['nwzac_notice'])?sanitize_key(wp_unslash($_GET['nwzac_notice'])):''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag after a redirect.
        $active_view=self::valid_view(isset($_GET['view'])?sanitize_key(wp_unslash($_GET['view'])):'overview'); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view selection.
        AdminPage::render(self::modules(), self::NAVIGATION_ORDER, self::NAVIGATION_ICONS, $active_view, $notice, self::overview_features());
    }
}
