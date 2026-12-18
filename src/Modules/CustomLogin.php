<?php
namespace NIBWOZ\AdminControl\Modules;
if (!defined('ABSPATH')) { exit; }

final class CustomLogin {
    private const OPTION = 'nwzac_custom_login';
    private const DEFAULTS = [
        'route_enabled' => false,
        'slug' => 'painel',
        'block_response' => '404',
        'logout_redirect' => 'home',
        'show_logo' => true,
        'use_site_icon' => true,
        'icon_size' => 100,
        'icon_radius' => 'small',
        'fluent_design' => true,
        'colored_background' => true,
        'background_strength' => 'soft',
        'width' => 340,
        'position' => 'center',
        'accent' => '#0067C0',
        'field_font' => 'variable',
        'user_font_size' => 16,
        'pass_font_size' => 17,
        'shadow' => true,
    ];
    // 16 px is the floor: iPhone Safari zooms the page on focus below it.
    public const FONT_SIZE_MIN = 16;
    public const FONT_SIZE_MAX = 24;
    private const ACCENT_PRESETS = [
        ['label'=>'Blue','color'=>'#0067C0'],
        ['label'=>'Red','color'=>'#D32F2F'],
        ['label'=>'Green','color'=>'#2E7D32'],
        ['label'=>'Yellow','color'=>'#E6B800'],
        ['label'=>'Purple','color'=>'#7047A3'],
        ['label'=>'Orange','color'=>'#F06A18'],
        ['label'=>'Teal','color'=>'#007C78'],
        ['label'=>'Pink','color'=>'#B83280'],
    ];

    public static function settings(): array {
        $stored = get_option(self::OPTION, []);
        $stored = is_array($stored) ? $stored : [];
        $settings = array_merge(self::DEFAULTS, $stored);
        if (!in_array($settings['background_strength'], ['soft', 'medium', 'strong'], true)) {
            $settings['background_strength'] = 'soft';
        }
        if (!in_array($settings['icon_radius'], ['small', 'medium', 'large'], true)) {
            $settings['icon_radius'] = 'small';
        }
        if (!in_array($settings['field_font'], ['variable', 'fixed'], true)) {
            $settings['field_font'] = 'variable';
        }
        return $settings;
    }
    /** @return array<int,array{label:string,color:string}> */
    public static function accent_presets(): array {
        $labels = [
            '#0067C0' => __('Blue', 'nibwoz-admin-control'),
            '#D32F2F' => __('Red', 'nibwoz-admin-control'),
            '#2E7D32' => __('Green', 'nibwoz-admin-control'),
            '#E6B800' => __('Yellow', 'nibwoz-admin-control'),
            '#7047A3' => __('Purple', 'nibwoz-admin-control'),
            '#F06A18' => __('Orange', 'nibwoz-admin-control'),
            '#007C78' => __('Teal', 'nibwoz-admin-control'),
            '#B83280' => __('Pink', 'nibwoz-admin-control'),
        ];
        return array_map(static function ($preset) use ($labels) { $preset['label'] = $labels[$preset['color']] ?? $preset['label']; return $preset; }, self::ACCENT_PRESETS);
    }
    public static function supports_custom_route(): bool {
        return self::supports_permalink_structure(get_option('permalink_structure', ''));
    }
    private static function supports_permalink_structure($structure): bool {
        // Index-style permalinks also cannot serve a bare /painel/ path.
        return is_string($structure) && '' !== $structure
            && !preg_match('#(?:^|/)index\.php(?:/|$)#i', $structure);
    }
    public static function permalink_structure_changed($old_value, $new_value): void {
        if (self::supports_permalink_structure($new_value)) { return; }
        $stored = get_option(self::OPTION, []);
        if (!is_array($stored) || empty($stored['route_enabled'])) { return; }
        $stored['route_enabled'] = false;
        update_option(self::OPTION, $stored, false);
    }
    public static function sanitize(array $input): array {
        $clean = [];
        foreach (['route_enabled', 'show_logo', 'use_site_icon', 'fluent_design', 'colored_background', 'shadow'] as $key) {
            $clean[$key] = isset($input[$key]) && is_scalar($input[$key]) && '1' === (string) $input[$key];
        }
        $clean['slug'] = self::valid_slug($input['slug'] ?? self::DEFAULTS['slug']);
        if (!self::supports_custom_route()) { $clean['route_enabled'] = false; }
        $clean['block_response'] = self::choice($input, 'block_response', ['404', 'home'], '404');
        $clean['logout_redirect'] = self::choice($input, 'logout_redirect', ['home', 'login'], 'home');
        $clean['width'] = max(300, min(520, (int) (is_scalar($input['width'] ?? null) ? $input['width'] : 340)));
        $icon_size = (int) (is_scalar($input['icon_size'] ?? null) ? $input['icon_size'] : 100);
        $icon_size = max(50, min(150, $icon_size));
        $clean['icon_size'] = 50 + (int) round(($icon_size - 50) / 10) * 10;
        $clean['icon_radius'] = self::choice($input, 'icon_radius', ['small', 'medium', 'large'], 'small');
        $clean['position'] = self::choice($input, 'position', ['top', 'center', 'bottom'], 'center');
        $clean['accent'] = is_string($input['accent'] ?? null) ? (sanitize_hex_color($input['accent']) ?: '#0067C0') : '#0067C0';
        $clean['background_strength'] = self::choice($input, 'background_strength', ['soft', 'medium', 'strong'], 'soft');
        $clean['field_font'] = self::choice($input, 'field_font', ['variable', 'fixed'], 'variable');
        foreach (['user_font_size', 'pass_font_size'] as $key) {
            $clean[$key] = self::font_size($input[$key] ?? self::DEFAULTS[$key]);
        }
        return $clean;
    }
    public static function font_size($value): int {
        return max(self::FONT_SIZE_MIN, min(self::FONT_SIZE_MAX, (int) (is_scalar($value) ? $value : self::FONT_SIZE_MIN)));
    }
    /** Value from the allow-list, or the default when it is missing or not allowed. */
    private static function choice(array $input, string $key, array $allowed, string $default): string {
        $value = $input[$key] ?? $default;
        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }
    private static function valid_slug($value): string {
        $slug = is_string($value) ? sanitize_title(trim($value, "/ \t\n\r\0\x0B")) : '';
        $reserved = ['wp-admin', 'wp-login.php', 'login', 'login.php', 'admin', 'dashboard', 'xmlrpc.php'];
        return $slug && !in_array(strtolower($slug), $reserved, true) ? $slug : 'painel-seguro';
    }
    public static function boot(): void {
        $s = self::settings();
        if ($s['show_logo'] && $s['use_site_icon']) {
            add_filter('login_headerurl', [self::class, 'home_url'], PHP_INT_MAX);
            add_filter('login_headertext', [self::class, 'site_name'], PHP_INT_MAX);
        }
        add_action('login_enqueue_scripts', [self::class, 'enqueue_branding_styles']);
        add_action('login_enqueue_scripts', [self::class, 'enqueue_inline_styles'], PHP_INT_MAX);
        add_action('login_footer', [self::class, 'footer'], PHP_INT_MAX);
        if ($s['colored_background']) {
            add_action('login_enqueue_scripts', [self::class, 'enqueue_background_css']);
            add_filter('login_body_class', [self::class, 'background_body_class']);
        }
        if ($s['fluent_design']) {
            add_action('login_enqueue_scripts', [self::class, 'enqueue_css']);
        }
        // A path-only route needs the server to forward pretty URLs to WordPress.
        // Never hide wp-login.php if plain permalinks are in use.
        if (!$s['route_enabled'] || !self::supports_custom_route()) { return; }
        // WordPress applies wp_lang automatically only when the request is
        // served as wp-login.php. The custom route is rewritten through the
        // front controller, so resolve its locale before core loads translations.
        add_filter('pre_determine_locale', [self::class, 'custom_login_locale'], PHP_INT_MAX);
        add_filter('site_url', [self::class, 'filter_site_url'], 9999, 4);
        add_filter('network_site_url', [self::class, 'filter_network_site_url'], 9999, 3);
        add_filter('login_url', [self::class, 'login_url'], 9999, 3);
        add_filter('lostpassword_url', [self::class, 'lostpassword_url'], 9999, 2);
        add_filter('lostpassword_redirect', [self::class, 'lostpassword_redirect'], 9999);
        add_filter('login_redirect', [self::class, 'login_redirect'], 9999, 3);
        add_filter('logout_redirect', [self::class, 'logout_redirect'], 9999, 3);
        add_action('init', [self::class, 'protect_request'], -9999);
    }
    public static function custom_login_locale($locale) {
        if (!self::context()) { return $locale; }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Same read-only language switch wp-login.php performs.
        if (isset($_GET['wp_lang']) && is_string($_GET['wp_lang']) && '' !== $_GET['wp_lang']) {
            $requested = sanitize_locale_name(wp_unslash($_GET['wp_lang']));
        } elseif (isset($_COOKIE['wp_lang']) && is_string($_COOKIE['wp_lang']) && '' !== $_COOKIE['wp_lang']) {
            $requested = sanitize_locale_name(wp_unslash($_COOKIE['wp_lang']));
        } else {
            return $locale;
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $available = get_available_languages();
        if ('en_US' !== $requested && !in_array($requested, $available, true)) { return $locale; }
        return $requested;
    }
    public static function home_url(): string { return home_url('/'); }
    public static function site_name(): string { return get_bloginfo('name'); }
    private static function icon_css(): string {
        $s = self::settings();
        $url = '';
        if ($s['use_site_icon']) {
            $url = get_site_icon_url(512);
            if (!$url) {
                $id = (int) get_option('site_icon');
                $url = $id > 0 ? wp_get_attachment_image_url($id, 'full') : '';
            }
        }
        $dimension = number_format(84 * (int) $s['icon_size'] / 100, 1, '.', '');
        // Round only an actual Site Icon; the WordPress fallback logo stays square.
        $radius = $url ? (['small'=>'10%', 'medium'=>'24%', 'large'=>'38%'][$s['icon_radius']] ?? '10%') : '0';
        $image_rule = $url ? 'background-image:url("' . esc_url($url) . '")!important;' : '';
        return 'body.login div#login h1 a,body.login #login h1 a,body.login h1.wp-login-logo a,body.login .wp-login-logo a,body.login #login .wp-login-logo a{' . $image_rule . 'background-repeat:no-repeat!important;background-position:center!important;background-size:contain!important;width:' . esc_attr($dimension) . 'px!important;height:' . esc_attr($dimension) . 'px!important;min-width:' . esc_attr($dimension) . 'px!important;min-height:' . esc_attr($dimension) . 'px!important;margin-left:auto!important;margin-right:auto!important;padding:0!important;text-indent:-9999px!important;overflow:hidden!important;display:block!important;border-radius:' . esc_attr($radius) . '!important}';
    }
    private static function hide_logo_css(): string {
        return 'body.login #login h1,body.login h1.wp-login-logo,body.login .wp-login-logo{display:none!important}';
    }
    public static function enqueue_css(): void {
        wp_enqueue_style('nwzac-login-design', plugins_url('assets/login.css', \NIBWOZ\AdminControl\FILE), [], \NIBWOZ\AdminControl\VERSION);
    }
    public static function enqueue_branding_styles(): void {
        wp_enqueue_style('nwzac-login-font', plugins_url('assets/login-font.css', \NIBWOZ\AdminControl\FILE), [], \NIBWOZ\AdminControl\VERSION);
        wp_enqueue_style('nwzac-login-branding', plugins_url('assets/login-branding.css', \NIBWOZ\AdminControl\FILE), ['nwzac-login-font'], \NIBWOZ\AdminControl\VERSION);
    }
    public static function enqueue_background_css(): void {
        wp_enqueue_style('nwzac-login-background', plugins_url('assets/login-background.css', \NIBWOZ\AdminControl\FILE), [], \NIBWOZ\AdminControl\VERSION);
    }
    public static function background_body_class($classes): array {
        $classes = is_array($classes) ? $classes : [];
        $strength = self::settings()['background_strength'];
        $classes[] = 'nwzac-login-background-' . (in_array($strength, ['soft', 'medium', 'strong'], true) ? $strength : 'soft');
        return array_values(array_unique($classes));
    }
    private static function design_variables(): string {
        $s = self::settings();
        $shadow = $s['shadow'] ? '0 12px 38px rgba(0, 0, 0, .10), 0 2px 8px rgba(0, 0, 0, .05)' : 'none';
        $alignment = ['top'=>'flex-start', 'center'=>'center', 'bottom'=>'flex-end'][$s['position']] ?? 'center';
        $field_font = 'fixed' === $s['field_font'] ? 'ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace' : 'system-ui,-apple-system,BlinkMacSystemFont,sans-serif';
        return ':root{--nwzac-login-accent:' . esc_html($s['accent']) . ';--nwzac-login-width:' . (int) $s['width'] . 'px;--nwzac-login-shadow:' . esc_html($shadow) . ';--nwzac-login-align:' . esc_html($alignment) . ';--nwzac-login-field-font:' . esc_html($field_font) . ';--nwzac-login-user-size:' . self::font_size($s['user_font_size']) . 'px;--nwzac-login-pass-size:' . self::font_size($s['pass_font_size']) . 'px}body.login #login{display:flex;flex-direction:column;justify-content:var(--nwzac-login-align,center);min-height:calc(100vh - 104px);box-sizing:border-box}body.login:has(.language-switcher) #login{min-height:calc(100vh - 200px)!important}body.login form .input,body.login input[type=text],body.login input[type=email],body.login input[type=password]{font-family:var(--nwzac-login-field-font)!important}';
    }
    /**
     * Settings-driven rules (icon, logo visibility, layout variables), printed after every login stylesheet.
     * Values come from sanitized settings: hex colours, integers, fixed keywords and esc_url().
     */
    public static function enqueue_inline_styles(): void {
        $s = self::settings();
        $deps = array_values(array_filter(['login', 'nwzac-login-branding', 'nwzac-login-design', 'nwzac-login-background'], static function ($handle) { return wp_style_is($handle, 'enqueued'); }));
        wp_register_style('nwzac-login-settings', false, $deps, \NIBWOZ\AdminControl\VERSION);
        wp_enqueue_style('nwzac-login-settings');
        wp_add_inline_style('nwzac-login-settings', ($s['show_logo'] ? self::icon_css() : self::hide_logo_css()) . self::design_variables());
    }
    public static function footer(): void {
        /* translators: Signature shown below the login form, followed by the NIBWOZ brand name. */
        $by = _x('by', 'login signature', 'nibwoz-admin-control');
        echo '<div class="nwzac-login-footer-branding">' . esc_html($by) . ' <span class="nwzac-login-brand-name">NIBWOZ</span></div>';
    }

    private static function path($url): string {
        $path = wp_parse_url($url, PHP_URL_PATH);
        $path = rawurldecode(is_string($path) ? $path : '/');
        $path = preg_replace('#/+#', '/', $path);
        return '/' === $path ? '/' : (rtrim($path, '/') ?: '/');
    }
    private static function request_path(): string {
        $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/';
        return self::path($uri);
    }
    public static function custom_url(): string { return home_url('/' . self::valid_slug(self::settings()['slug']) . '/'); }
    private static function context(): bool {
        return self::request_path() === self::path(self::custom_url()) || defined('NIBWOZ_CUSTOM_LOGIN_REQUEST');
    }
    private static function rewrite_login_path($url, $path) {
        if (!is_string($path) || 0 !== stripos(ltrim($path, '/'), 'wp-login.php')) { return $url; }
        $query = wp_parse_url($url, PHP_URL_QUERY);
        // Password links e-mailed from the dashboard are built outside the hidden address; they carry a secret key, so they do not reveal it publicly.
        if (!self::context() && !self::is_password_link(is_string($query) ? $query : '')) { return $url; }
        return self::custom_url() . (is_string($query) && $query !== '' ? '?' . $query : '');
    }
    private static function is_password_link(string $query): bool {
        parse_str($query, $args);
        return isset($args['action']) && in_array($args['action'], ['rp', 'resetpass'], true);
    }
    public static function filter_site_url($url, $path, $scheme, $blog_id) { return self::rewrite_login_path($url, $path); }
    public static function filter_network_site_url($url, $path, $scheme) { return self::rewrite_login_path($url, $path); }
    public static function login_url($url, $redirect, $force_reauth) {
        if (!self::context()) { return $url; }
        $url = self::custom_url();
        if ($redirect) { $url = add_query_arg('redirect_to', $redirect, $url); }
        return $force_reauth ? add_query_arg('reauth', '1', $url) : $url;
    }
    public static function lostpassword_url($url, $redirect) {
        if (!self::context()) { return $url; }
        $url = add_query_arg('action', 'lostpassword', self::custom_url());
        return $redirect ? add_query_arg('redirect_to', $redirect, $url) : $url;
    }
    public static function lostpassword_redirect($url) {
        return self::context() ? add_query_arg('checkemail', 'confirm', self::custom_url()) : $url;
    }
    public static function login_redirect($redirect_to, $requested, $user) {
        if (is_wp_error($user) || !($user instanceof \WP_User) || !self::context()) { return $redirect_to; }
        if (is_string($requested) && trim($requested) !== '') {
            $safe = wp_validate_redirect($requested, '');
            if ($safe !== '' && !in_array(self::path($safe), [self::path(site_url('/wp-login.php')), self::path(self::custom_url())], true)) { return $safe; }
        }
        return admin_url();
    }
    public static function logout_redirect($redirect_to, $requested, $user) {
        return self::settings()['logout_redirect'] === 'login' ? add_query_arg('loggedout', 'true', self::custom_url()) : home_url('/');
    }
    private static function block_request(): void {
        nocache_headers();
        if (self::settings()['block_response'] === 'home') { wp_safe_redirect(home_url('/'), 302, 'NIBWOZ Custom Login'); exit; }
        status_header(404);
        header('Content-Type: text/html; charset=' . get_option('blog_charset'));
        echo '<!DOCTYPE html><html><head><meta charset="' . esc_attr(get_option('blog_charset')) . '"><meta name="robots" content="noindex,nofollow"><title>404</title></head><body>404</body></html>';
        exit;
    }
    public static function protect_request(): void {
        $current = self::request_path();
        if ($current === self::path(self::custom_url())) {
            nocache_headers();
            if (!defined('NIBWOZ_CUSTOM_LOGIN_REQUEST')) { define('NIBWOZ_CUSTOM_LOGIN_REQUEST', true); }
            // wp-login.php expects global scope; its functions read these through `global`.
            global $error, $interim_login, $action, $user_login;
            if (!isset($user_login)) { $user_login = ''; }
            require ABSPATH . 'wp-login.php';
            exit;
        }
        if (is_user_logged_in()) { return; }
        if ($current === self::path(site_url('/wp-login.php'))) {
            // Password-protected posts submit here; postpass only sets a cookie and redirects, without a login form.
            $is_postpass = isset($_REQUEST['action']) && 'postpass' === sanitize_key(wp_unslash($_REQUEST['action'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check; wp-login.php handles the request.
                && isset($_SERVER['REQUEST_METHOD']) && 'POST' === sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']));
            if (!$is_postpass) { self::block_request(); }
            return;
        }
        $aliases = [];
        foreach (['/wp-admin', '/admin', '/dashboard', '/login', '/login.php'] as $alias) { $aliases[] = self::path(home_url($alias)); }
        foreach (['/admin', '/dashboard', '/login', '/login.php'] as $alias) { $aliases[] = self::path(site_url($alias)); }
        if (in_array($current, $aliases, true)) { self::block_request(); }
        $admin = self::path(admin_url('/'));
        if ($current !== $admin && 0 !== strpos($current, $admin . '/')) { return; }
        $relative = ltrim(substr($current, strlen($admin)), '/');
        if (in_array($relative, ['admin-ajax.php', 'admin-post.php', 'load-styles.php', 'load-scripts.php'], true)) { return; }
        foreach (['css/', 'js/', 'images/'] as $allowed) { if (0 === strpos($relative, $allowed)) { return; } }
        self::block_request();
    }
}
