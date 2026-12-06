<?php
namespace NIBWOZ\AdminControl\Modules;

if (!defined('ABSPATH')) { exit; }

final class DashboardDefaultHidden {
    private const KNOWN = 'nwzac_dashboard_known_widgets';
    private const INITIALIZED = 'nwzac_dashboard_initialized';
    private const HIDE_REQUESTED = 'nwzac_hide_dashboard_requested';

    public static function boot(): void {
        add_action('wp_dashboard_setup', [self::class, 'apply'], PHP_INT_MAX);
        add_filter('screen_options_show_screen', [self::class, 'screen_options'], 10, 2);
    }

    /** Resolve a one-time request after Dashboard widgets have been registered. */
    public static function hide_requested_widgets(): void {
        $user_id = get_current_user_id();
        if (!$user_id || !get_user_meta($user_id, self::HIDE_REQUESTED, true)) return;
        if (!\NIBWOZ\AdminControl\Core::enabled('dashboard_default_hidden')) {
            delete_user_meta($user_id, self::HIDE_REQUESTED);
            return;
        }
        $screen = get_current_screen();
        if (!$screen || 'dashboard' !== $screen->id) return;

        $registered = self::widget_ids();
        if (!$registered) return;
        $hidden = get_user_meta($user_id, 'metaboxhidden_dashboard', true);
        if (!is_array($hidden)) $hidden = [];
        update_user_meta($user_id, 'metaboxhidden_dashboard', array_values(array_unique(array_merge($hidden, $registered))));
        delete_user_meta($user_id, self::HIDE_REQUESTED);
    }

    public static function request_hide_all(int $user_id): void {
        update_user_meta($user_id, self::HIDE_REQUESTED, 1);
        update_user_meta($user_id, 'show_welcome_panel', 0);
    }

    private static function widget_ids(): array {
        global $wp_meta_boxes;
        $ids = [];
        if (empty($wp_meta_boxes['dashboard']) || !is_array($wp_meta_boxes['dashboard'])) return $ids;
        foreach ($wp_meta_boxes['dashboard'] as $contexts) {
            if (!is_array($contexts)) continue;
            foreach ($contexts as $boxes) {
                if (!is_array($boxes)) continue;
                foreach ($boxes as $id => $data) {
                    if (!empty($id)) $ids[] = (string)$id;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        sort($ids);
        return $ids;
    }

    public static function apply(): void {
        if (!is_admin() || !is_user_logged_in() || !function_exists('get_current_screen')) return;
        $screen = get_current_screen();
        if (!$screen || 'dashboard' !== $screen->id) return;
        $user_id = get_current_user_id();
        if (!$user_id) return;
        $registered = self::widget_ids();
        if (!$registered) return;

        $known = get_user_option(self::KNOWN, $user_id);
        if (!is_array($known)) $known = [];
        $hidden = get_user_meta($user_id, 'metaboxhidden_dashboard', true);
        if (!is_array($hidden)) $hidden = [];

        if (!(bool)get_user_option(self::INITIALIZED, $user_id)) {
            if (\NIBWOZ\AdminControl\Core::setting('dashboard_default_hidden', 'hide_all_default', true)) {
                update_user_meta($user_id, 'metaboxhidden_dashboard', array_values(array_unique(array_merge($hidden, $registered))));
            }
            update_user_option($user_id, self::KNOWN, $registered);
            update_user_option($user_id, self::INITIALIZED, 1);
            return;
        }

        if (!\NIBWOZ\AdminControl\Core::setting('dashboard_default_hidden', 'hide_new_widgets', true)) return;
        $new = array_values(array_diff($registered, $known));
        if (!$new) return;
        update_user_meta($user_id, 'metaboxhidden_dashboard', array_values(array_unique(array_merge($hidden, $new))));
        update_user_option($user_id, self::KNOWN, $registered);
    }

    public static function screen_options($show, $screen) {
        if (\NIBWOZ\AdminControl\Core::setting('dashboard_default_hidden', 'allow_user_changes', true)) return $show;
        return $screen && 'dashboard' === $screen->id ? false : $show;
    }
}
