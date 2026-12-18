<?php
namespace NIBWOZ\AdminControl\Modules;
if (!defined('ABSPATH')) { exit; }

final class SiteSecurity {
    private const OPTION = 'nwzac_site_security';
    private const RECOVERY_HOOK = 'nwzac_missed_schedule_recovery_event';
    private const RECOVERY_LOCK = 'nwzac_missed_schedule_lock';
    private const RECOVERY_LAST_RUN = 'nwzac_missed_schedule_last_run';
    private static $body_code_printed = false;
    private const DEFAULTS = [
        'protect_author_email' => true,
        'protect_author_slug' => true,
        'disable_author_archives' => false,
        'disable_comments' => true,
        'rest_mode' => 'public_only',
        'disable_xmlrpc' => true,
        'hide_wp_version' => true,
        'missed_schedule_recovery' => true,
        'schedule_interval' => 300,
        'schedule_grace' => 60,
        'schedule_batch' => 20,
        'sort_plugins' => true,
        'editor_mode' => 'default',
        'widgets_mode' => 'default',
        'code_head' => '',
        'code_body' => '',
        'code_footer' => '',
        'code_head_priority' => 10,
        'code_body_priority' => 10,
        'code_footer_priority' => 10,
    ];

    public static function settings(): array {
        $stored = get_option(self::OPTION, []);
        return array_merge(self::DEFAULTS, is_array($stored) ? $stored : []);
    }

    public static function comments_disabled(): bool {
        return \NIBWOZ\AdminControl\Core::enabled('site_security') && !empty(self::settings()['disable_comments']);
    }

    public static function sanitize(array $input): array {
        $clean = [];
        foreach (self::DEFAULTS as $key => $default) {
            if (is_bool($default)) {
                $clean[$key] = isset($input[$key]) && '1' === (string) $input[$key];
            }
        }
        $clean['rest_mode'] = in_array($input['rest_mode'] ?? '', ['default', 'public_only', 'total'], true) ? $input['rest_mode'] : self::DEFAULTS['rest_mode'];
        foreach (['editor_mode', 'widgets_mode'] as $key) {
            $clean[$key] = in_array($input[$key] ?? '', ['default', 'classic', 'block'], true) ? $input[$key] : self::DEFAULTS[$key];
        }
        foreach (['schedule_interval' => [60, 86400], 'schedule_grace' => [0, 86400], 'schedule_batch' => [1, 100]] as $key => $limits) {
            $clean[$key] = max($limits[0], min($limits[1], (int) ($input[$key] ?? self::DEFAULTS[$key])));
        }
        if (current_user_can('unfiltered_html')) {
            foreach (['code_head', 'code_body', 'code_footer'] as $key) {
                if (isset($input[$key]) && is_string($input[$key])) {
                    $clean[$key] = $input[$key];
                }
            }
            foreach (['code_head_priority', 'code_body_priority', 'code_footer_priority'] as $key) {
                $raw = is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
                $priority = preg_match('/^-?\d+$/D', $raw) ? (int) $raw : 10;
                $clean[$key] = max(-999, min(9999, $priority));
            }
        }
        return $clean;
    }

    /** Preserve schedule tuning when its controls are inactive or not submitted. */
    public static function sanitize_for_save(array $input, bool $module_enabled): array {
        $clean = self::sanitize($input);
        $previous = self::settings();
        foreach (['schedule_interval', 'schedule_grace', 'schedule_batch'] as $key) {
            if (!$module_enabled || empty($clean['missed_schedule_recovery']) || !isset($input[$key])) {
                $clean[$key] = $previous[$key];
            }
        }
        return $clean;
    }

    public static function boot(): void {
        $s = self::settings();
        if (self::has_injection_code($s)) {
            add_action('wp_head', [self::class, 'output_head_code'], (int) $s['code_head_priority']);
            add_action('wp_body_open', [self::class, 'output_body_code'], (int) $s['code_body_priority']);
            add_action('wp_footer', [self::class, 'output_body_code_fallback'], (int) $s['code_body_priority']);
            add_action('wp_footer', [self::class, 'output_footer_code'], (int) $s['code_footer_priority']);
        }
        if ($s['protect_author_email']) {
            add_filter('get_the_author_email', [self::class, 'obfuscate_email']);
            add_filter('the_author_email', [self::class, 'obfuscate_email']);
            add_filter('rest_prepare_user', [self::class, 'hide_public_email'], 10, 3);
        }
        if ($s['protect_author_slug'] || $s['disable_author_archives']) {
            add_action('template_redirect', [self::class, 'protect_author_request'], 0);
        }
        if ($s['protect_author_slug']) {
            add_filter('rest_endpoints', [self::class, 'hide_public_users']);
        }
        if ($s['disable_comments']) { self::boot_comments(); }
        if ('default' !== $s['rest_mode']) { add_filter('rest_authentication_errors', [self::class, 'rest_auth'], 99); }
        if ($s['disable_xmlrpc']) {
            add_filter('xmlrpc_enabled', '__return_false');
            add_filter('xmlrpc_methods', '__return_empty_array', 999);
            add_action('init', [self::class, 'block_xmlrpc_request'], 0);
            add_filter('wp_headers', [self::class, 'remove_pingback_header']);
            add_action('init', [self::class, 'remove_xmlrpc_links']);
        }
        if ($s['hide_wp_version']) {
            remove_action('wp_head', 'wp_generator');
            add_filter('the_generator', '__return_empty_string');
            add_filter('style_loader_src', [self::class, 'remove_version_query'], 9999);
            add_filter('script_loader_src', [self::class, 'remove_version_query'], 9999);
        }
        if ($s['missed_schedule_recovery']) {
            add_filter('cron_schedules', [self::class, 'cron_schedules']);
            add_action('init', [self::class, 'schedule_recovery'], 20);
            add_action(self::RECOVERY_HOOK, [self::class, 'recover_scheduled']);
            add_action('init', [self::class, 'maybe_recover_scheduled'], 999);
        }
        if ($s['sort_plugins']) { add_filter('plugins_list', [self::class, 'sort_plugins'], PHP_INT_MAX); }
        if ('classic' === $s['editor_mode']) {
            foreach (['use_block_editor_for_post', 'use_block_editor_for_post_type', 'gutenberg_can_edit_post', 'gutenberg_can_edit_post_type'] as $hook) {
                add_filter($hook, '__return_false', 100);
            }
        } elseif ('block' === $s['editor_mode']) {
            add_filter('use_block_editor_for_post_type', [self::class, 'block_editor_for_type'], 100, 2);
            add_filter('gutenberg_can_edit_post_type', [self::class, 'block_editor_for_type'], 100, 2);
            add_filter('use_block_editor_for_post', [self::class, 'block_editor_for_post'], 100, 2);
            add_filter('gutenberg_can_edit_post', [self::class, 'block_editor_for_post'], 100, 2);
        }
        if ('classic' === $s['widgets_mode'] || 'block' === $s['widgets_mode']) {
            $callback = 'classic' === $s['widgets_mode'] ? '__return_false' : '__return_true';
            add_filter('use_widgets_block_editor', $callback, 100);
            add_filter('gutenberg_use_widgets_block_editor', $callback, 100);
        }
    }


    private static function has_injection_code(array $settings): bool {
        foreach (['code_head', 'code_body', 'code_footer'] as $key) {
            if (isset($settings[$key]) && is_string($settings[$key]) && '' !== trim($settings[$key])) {
                return true;
            }
        }
        return false;
    }

    private static function print_injection_code(string $key, string $location): void {
        if (is_admin() || is_feed()) { return; }
        $settings = self::settings();
        $code = $settings[$key] ?? '';
        if (!is_string($code) || '' === trim($code)) { return; }
        echo "\n<!-- NIBWOZ Admin Control: custom code — " . esc_html($location) . " -->\n";
        echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Snippet saved only by users with unfiltered_html; printing it as-is is the purpose of this feature.
        echo "\n";
        if ('code_body' === $key) { self::$body_code_printed = true; }
    }

    public static function output_head_code(): void { self::print_injection_code('code_head', 'head'); }
    public static function output_body_code(): void {
        if (!self::$body_code_printed) { self::print_injection_code('code_body', 'body open'); }
    }
    public static function output_body_code_fallback(): void { self::output_body_code(); }
    public static function output_footer_code(): void { self::print_injection_code('code_footer', 'footer'); }

    public static function obfuscate_email($value) {
        return is_string($value) && strpos($value, '@') !== false ? antispambot($value) : $value;
    }
    public static function hide_public_email($response, $user, $request) {
        if (!is_user_logged_in() && is_object($response) && method_exists($response, 'get_data')) {
            $data = $response->get_data();
            if (is_array($data)) { unset($data['email']); $response->set_data($data); }
        }
        return $response;
    }
    public static function protect_author_request(): void {
        $s = self::settings();
        $enumeration = $s['protect_author_slug'] && !is_user_logged_in() && isset($_GET['author']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Presence check on a public query var; nothing is processed.
        if (!$enumeration && !($s['disable_author_archives'] && is_author())) { return; }
        global $wp_query;
        if ($wp_query instanceof \WP_Query) { $wp_query->set_404(); }
        status_header(404);
        nocache_headers();
        $template = get_404_template();
        if ($template) { include $template; exit; }
        wp_die(esc_html__('Page not found.', 'nibwoz-admin-control'), '', ['response' => 404]);
    }
    public static function hide_public_users($endpoints) {
        if (is_user_logged_in() || !is_array($endpoints)) { return $endpoints; }
        foreach (array_keys($endpoints) as $route) {
            if (preg_match('#^/wp/v2/users(?:/|$)#', $route)) { unset($endpoints[$route]); }
        }
        return $endpoints;
    }
    private static function boot_comments(): void {
        add_filter('comments_open', '__return_false', 20, 2);
        add_filter('pings_open', '__return_false', 20, 2);
        add_filter('comments_array', '__return_empty_array', 10, 2);
        add_filter('comments_pre_query', [self::class, 'hide_public_comment_query'], 10, 2);
        add_filter('pre_render_block', [self::class, 'hide_comment_blocks'], 10, 2);
        add_action('init', [self::class, 'remove_comment_support'], 100);
        add_action('admin_menu', [self::class, 'remove_comments_menu'], 999);
        add_action('wp_before_admin_bar_render', [self::class, 'remove_comments_toolbar']);
        add_action('admin_init', [self::class, 'redirect_comments_admin']);
        add_action('admin_init', [self::class, 'remove_comment_metaboxes']);
        // Comment feeds are routed through the generic feed actions on current
        // WordPress versions, so the legacy do_feed_*_comments hooks do not
        // reliably stop /comments/feed/ from exposing existing comments.
        add_action('template_redirect', [self::class, 'disable_comment_feed_request'], 0);
        add_filter('feed_links_show_comments_feed', '__return_false');
        add_action('init', [self::class, 'remove_comment_feed_links']);
        add_filter('xmlrpc_methods', [self::class, 'remove_pingback_methods']);
        add_filter('rest_endpoints', [self::class, 'remove_comment_endpoints']);
    }
    public static function remove_comment_support(): void {
        foreach (get_post_types([], 'names') as $type) {
            if (post_type_supports($type, 'comments')) { remove_post_type_support($type, 'comments'); }
            if (post_type_supports($type, 'trackbacks')) { remove_post_type_support($type, 'trackbacks'); }
        }
    }
    public static function hide_public_comment_query($comments, $query) {
        if (is_admin() || !($query instanceof \WP_Comment_Query)) { return $comments; }
        $query->found_comments = 0;
        $query->max_num_pages = 0;
        return !empty($query->query_vars['count']) ? 0 : [];
    }
    public static function hide_comment_blocks($pre_render, $block) {
        if (is_admin() || !is_array($block)) { return $pre_render; }
        return in_array($block['blockName'] ?? '', [
            'core/comments', 'core/post-comments', 'core/post-comments-form',
            'core/latest-comments', 'core/post-comments-count',
        ], true) ? '' : $pre_render;
    }
    public static function remove_comments_menu(): void { remove_menu_page('edit-comments.php'); }
    public static function remove_comments_toolbar(): void {
        global $wp_admin_bar;
        if (is_object($wp_admin_bar)) { $wp_admin_bar->remove_node('comments'); }
    }
    public static function redirect_comments_admin(): void {
        global $pagenow;
        if ('edit-comments.php' === $pagenow) { wp_safe_redirect(admin_url()); exit; }
    }
    public static function remove_comment_metaboxes(): void {
        foreach (get_post_types([], 'names') as $type) {
            remove_meta_box('commentstatusdiv', $type, 'normal');
            remove_meta_box('commentsdiv', $type, 'normal');
        }
    }
    public static function disable_comment_feed(): void {
        wp_die(esc_html__('Comments are disabled on this site.', 'nibwoz-admin-control'), '', ['response' => 404]);
    }
    public static function disable_comment_feed_request(): void {
        if (is_comment_feed()) { self::disable_comment_feed(); }
    }
    public static function remove_comment_feed_links(): void { remove_action('wp_head', 'feed_links_extra', 3); }
    public static function remove_pingback_methods($methods) {
        unset($methods['pingback.ping'], $methods['pingback.extensions.getPingbacks']);
        return $methods;
    }
    public static function remove_comment_endpoints($endpoints) {
        foreach (array_keys($endpoints) as $route) {
            if (preg_match('#^/wp/v2/comments(?:/|$)#', $route)) { unset($endpoints[$route]); }
        }
        return $endpoints;
    }
    public static function rest_auth($result) {
        if (!empty($result)) { return $result; }
        $mode = self::settings()['rest_mode'];
        if ('public_only' === $mode && !is_user_logged_in()) {
            return new \WP_Error('nwzac_rest_auth_required', __('The REST API is available to logged-in users only.', 'nibwoz-admin-control'), ['status' => 401]);
        }
        if ('total' === $mode) {
            return new \WP_Error('nwzac_rest_disabled', __('The REST API is disabled on this site.', 'nibwoz-admin-control'), ['status' => 403]);
        }
        return $result;
    }
    public static function remove_pingback_header($headers) { unset($headers['X-Pingback']); return $headers; }
    public static function block_xmlrpc_request(): void {
        if (!defined('XMLRPC_REQUEST') || !XMLRPC_REQUEST) { return; }
        status_header(403);
        nocache_headers();
        wp_die(esc_html__('XML-RPC is disabled on this site.', 'nibwoz-admin-control'), '', ['response' => 403]);
    }
    public static function remove_xmlrpc_links(): void {
        remove_action('wp_head', 'rsd_link');
        remove_action('wp_head', 'wlwmanifest_link');
    }
    public static function remove_version_query($src) {
        if (!is_string($src) || strpos($src, 'ver=') === false) { return $src; }
        $parts = wp_parse_url($src);
        if (empty($parts['query'])) { return $src; }
        parse_str($parts['query'], $args);
        return isset($args['ver']) && (string) $args['ver'] === (string) get_bloginfo('version') ? remove_query_arg('ver', $src) : $src;
    }
    public static function cron_schedules($schedules) {
        $interval = self::settings()['schedule_interval'];
        $schedules['nwzac_missed_schedule_interval'] = ['interval' => $interval, 'display' => sprintf('NIBWOZ: a cada %d segundos', $interval)];
        return $schedules;
    }
    public static function schedule_recovery(): void {
        $interval = (int) self::settings()['schedule_interval'];
        $event = function_exists('wp_get_scheduled_event') ? wp_get_scheduled_event(self::RECOVERY_HOOK) : false;
        if ($event && isset($event->interval) && (int) $event->interval !== $interval) {
            wp_clear_scheduled_hook(self::RECOVERY_HOOK);
            $event = false;
        }
        if (!$event && !wp_next_scheduled(self::RECOVERY_HOOK)) {
            wp_schedule_event(time() + 60, 'nwzac_missed_schedule_interval', self::RECOVERY_HOOK);
        }
    }
    public static function sync_recovery_schedule(): void {
        $settings = self::settings();
        if (!\NIBWOZ\AdminControl\Core::enabled('site_security') || empty($settings['missed_schedule_recovery'])) {
            self::clear_recovery_schedule();
            return;
        }
        add_filter('cron_schedules', [self::class, 'cron_schedules']);
        self::schedule_recovery();
    }
    public static function clear_recovery_schedule(): void {
        wp_clear_scheduled_hook(self::RECOVERY_HOOK);
        self::release_lock();
        delete_option(self::RECOVERY_LAST_RUN);
    }
    public static function recover_scheduled(): void {
        global $wpdb;
        $s = self::settings();
        $interval = $s['schedule_interval'];
        $grace = $s['schedule_grace'];
        $batch = $s['schedule_batch'];
        if (!self::acquire_lock((int) $interval)) { return; }
        try {
            $threshold = gmdate('Y-m-d H:i:s', time() - $grace);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh read of overdue scheduled posts; a cached result would defeat the recovery.
            $ids = $wpdb->get_col($wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'future' AND post_date_gmt <> '0000-00-00 00:00:00' AND post_date_gmt <= %s ORDER BY post_date_gmt ASC LIMIT %d",
                $threshold, $batch
            ));
            foreach ((array) $ids as $id) {
                $id = (int) $id;
                if ($id <= 0) { continue; }
                $post = get_post($id);
                if (!$post || 'future' !== $post->post_status) { continue; }
                $timestamp = get_post_time('U', true, $post);
                if ($timestamp && $timestamp <= time() - $grace) { wp_publish_post($id); }
            }
        } finally {
            self::release_lock();
        }
    }
    /** One run at a time across processes: INSERT IGNORE creates the lock row atomically (add_option() checks first, then writes). */
    private static function acquire_lock(int $ttl): bool {
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic lock row, the same pattern as WP_Upgrader::create_lock(); a cached read would defeat it.
        if ($wpdb->query($wpdb->prepare('INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, %s)', $wpdb->options, self::RECOVERY_LOCK, (string) time(), 'off'))) {
            return true;
        }
        $since = (string) $wpdb->get_var($wpdb->prepare('SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, self::RECOVERY_LOCK));
        if ((int) $since > time() - $ttl) { return false; }
        // A run that crashed left its lock behind: take it over only if no other process did first.
        $taken = 1 === (int) $wpdb->query($wpdb->prepare('UPDATE %i SET option_value = %s WHERE option_name = %s AND option_value = %s', $wpdb->options, (string) time(), self::RECOVERY_LOCK, $since));
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        return $taken;
    }
    private static function release_lock(): void {
        global $wpdb;
        $wpdb->delete($wpdb->options, ['option_name' => self::RECOVERY_LOCK]); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Lock row written directly above; it never goes through the options cache.
    }
    public static function maybe_recover_scheduled(): void {
        if (wp_doing_cron() || wp_doing_ajax()) { return; }
        $interval = self::settings()['schedule_interval'];
        $last = (int) get_option(self::RECOVERY_LAST_RUN, 0);
        if (time() - $last < $interval) { return; }
        // Autoloaded: it is read on every request, so it should come with the other options instead of its own query.
        update_option(self::RECOVERY_LAST_RUN, time(), true);
        self::recover_scheduled();
    }
    public static function sort_plugins($plugins) {
        if (!is_admin() || !is_array($plugins) || !$plugins) { return $plugins; }
        global $pagenow, $status, $orderby, $order;
        if ('plugins.php' !== $pagenow || !empty($_REQUEST['orderby']) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of the list sorting.
            !in_array($status, ['all', 'search'], true)) { return $plugins; }
        foreach (['all', 'search'] as $list) {
            if ('search' === $list && 'search' !== $status) { continue; }
            if (empty($plugins[$list]) || !is_array($plugins[$list])) { continue; }
            foreach ($plugins[$list] as $file => &$data) {
                if (!is_array($data)) { continue; }
                $active = is_multisite() && is_network_admin() ? is_plugin_active_for_network($file) : is_plugin_active($file);
                $name = isset($data['Name']) ? wp_strip_all_tags($data['Name']) : $file;
                $data['NibStatusSort'] = sprintf('%d|%s|%s', $active ? 0 : 1, strtolower(remove_accents($name)), strtolower($file));
            }
            unset($data);
        }
        $orderby = 'NibStatusSort';
        $order = 'ASC';
        return $plugins;
    }
    public static function block_editor_for_type($use, $type) {
        $object = get_post_type_object($type);
        return $object && post_type_supports($type, 'editor') && !empty($object->show_in_rest) ? true : $use;
    }
    public static function block_editor_for_post($use, $post) {
        return $post instanceof \WP_Post ? self::block_editor_for_type($use, $post->post_type) : $use;
    }
}
