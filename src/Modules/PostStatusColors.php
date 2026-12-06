<?php
namespace NIBWOZ\AdminControl\Modules;
if (!defined('ABSPATH')) { exit; }

final class PostStatusColors {
    private static function builtin_labels(): array {
        return [
            'publish' => __('Published', 'nibwoz-admin-control'),
            'future' => __('Scheduled', 'nibwoz-admin-control'),
            'draft' => __('Draft', 'nibwoz-admin-control'),
            'pending' => __('Pending', 'nibwoz-admin-control'),
            'private' => __('Private', 'nibwoz-admin-control'),
            'trash' => __('Trash', 'nibwoz-admin-control'),
            'auto-draft' => __('Auto draft', 'nibwoz-admin-control'),
            'inherit' => __('Inherited (attachments)', 'nibwoz-admin-control'),
        ];
    }

    private const BUILTIN_COLORS = [
        'publish' => ['#f0f8f2', '#e5f3e8', '#3a9544'],
        'draft' => ['#fff9e6', '#fff3cc', '#dba617'],
        'auto-draft' => ['#fff9e6', '#fff3cc', '#dba617'],
        'pending' => ['#fff4e8', '#ffe9d1', '#d97706'],
        'future' => ['#eef6ff', '#e0efff', '#2271b1'],
        'private' => ['#f6f0fa', '#eee2f5', '#8b5ca8'],
        'trash' => ['#fff0f0', '#ffe3e3', '#d63638'],
        'inherit' => ['#f1f5f8', '#e4ebf0', '#607d8b'],
    ];

    private const CUSTOM_PALETTE = [
        ['#edf7f8', '#dceff1', '#287c85'],
        ['#f0f2fc', '#e3e7f8', '#4f63b6'],
        ['#fdf0f6', '#fae1ed', '#b94f7c'],
        ['#ecf9f6', '#d9f2ec', '#278a76'],
        ['#f8f3ef', '#f0e7df', '#8a684e'],
        ['#f1f5f8', '#e4ebf0', '#607d8b'],
        ['#f5f7ec', '#ebefd9', '#778447'],
        ['#f5f0fa', '#ebe0f5', '#7952a8'],
    ];

    public static function boot(): void {
        add_filter('post_class', [self::class, 'post_class'], 10, 3);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_styles']);
    }

    public static function available_statuses(): array {
        $statuses = [];
        foreach (self::builtin_labels() as $slug => $label) {
            $statuses[$slug] = $label;
        }
        $registered = get_post_stati([], 'objects');
        foreach ((array) $registered as $slug => $object) {
            $slug = sanitize_key((string) $slug);
            if ('' === $slug) { continue; }
            $label = is_object($object) && isset($object->label) ? (string) $object->label : $slug;
            $statuses[$slug] = self::builtin_labels()[$slug] ?? ($label ?: $slug);
        }
        return $statuses;
    }

    private static function default_triplet(string $status): array {
        if (isset(self::BUILTIN_COLORS[$status])) { return self::BUILTIN_COLORS[$status]; }
        $index = hexdec(substr(md5($status), 0, 6)) % count(self::CUSTOM_PALETTE);
        return self::CUSTOM_PALETTE[$index];
    }

    public static function settings(): array {
        $stored = get_option(\NIBWOZ\AdminControl\Core::option_name('post_status_colors'), []);
        $stored_colors = is_array($stored) && isset($stored['colors']) && is_array($stored['colors']) ? $stored['colors'] : [];
        $colors = [];
        foreach (self::available_statuses() as $status => $label) {
            $default = self::default_triplet($status)[0];
            $saved = isset($stored_colors[$status]) && is_string($stored_colors[$status]) ? sanitize_hex_color($stored_colors[$status]) : false;
            $colors[$status] = [
                'label' => $label,
                'color' => $saved ?: $default,
                'default' => $default,
            ];
        }
        return ['colors' => $colors];
    }

    public static function sanitize($input): array {
        if (!is_array($input) || !isset($input['colors']) || !is_array($input['colors'])) { return []; }
        $allowed = self::available_statuses();
        $clean = [];
        foreach ($input['colors'] as $status => $color) {
            $status = sanitize_key((string) $status);
            if (!isset($allowed[$status]) || !is_string($color)) { continue; }
            $hex = sanitize_hex_color($color);
            if ($hex) { $clean[$status] = strtoupper($hex); }
        }
        return ['colors' => $clean];
    }

    public static function post_class($classes, $class, $post_id) {
        if (is_admin()) {
            $status = get_post_status($post_id);
            if ($status) { $classes[] = 'nwzac-status-' . sanitize_html_class($status); }
        }
        return $classes;
    }

    private static function mix(string $hex, string $target, float $amount): string {
        $hex = ltrim($hex, '#');
        $target = ltrim($target, '#');
        $parts = [];
        for ($i = 0; $i < 3; $i++) {
            $from = hexdec(substr($hex, $i * 2, 2));
            $to = hexdec(substr($target, $i * 2, 2));
            $parts[] = str_pad(dechex((int) round($from + (($to - $from) * $amount))), 2, '0', STR_PAD_LEFT);
        }
        return '#' . implode('', $parts);
    }

    private static function status_colors(string $status, array $settings): ?array {
        if (!isset($settings['colors'][$status]['color'])) { return null; }
        $default = self::default_triplet($status);
        $color = $settings['colors'][$status]['color'];
        return strtolower($color) === strtolower($default[0])
            ? $default
            : [$color, self::mix($color, '#ffffff', 0.14), self::mix($color, '#000000', 0.28)];
    }

    private static function row_rule(string $selector, array $colors): string {
        return $selector . '{--nwzac-bg:' . $colors[0] . ';--nwzac-hover:' . $colors[1] . ';--nwzac-border:' . $colors[2] . ';}';
    }

    /** Row colors for the post lists (edit.php) and the Media Library list (upload.php). */
    public static function enqueue_styles(string $hook): void {
        $scopes = ['edit.php' => ['edit-php', 'nwzac-status-', ''], 'upload.php' => ['upload-php', 'status-', '!important']];
        if (!isset($scopes[$hook])) { return; }
        [$body, $prefix, $important] = $scopes[$hook];
        $settings = self::settings();
        $base = 'body.wp-admin.' . $body . ' .wp-list-table';
        $css = '';
        foreach ($settings['colors'] as $status => $config) {
            $colors = self::status_colors($status, $settings);
            if ($colors) {
                $css .= self::row_rule($base . ' tbody tr.' . $prefix . sanitize_html_class($status), $colors);
            }
        }
        $any = $base . ' tbody tr[class*="' . $prefix . '"]';
        $css .= $any . ' > th,' . $any . ' > td{background-color:var(--nwzac-bg)!important;transition:background-color .15s ease;}';
        $css .= $any . ':hover > th,' . $any . ':hover > td{background-color:var(--nwzac-hover)!important;}';
        $css .= 'body.wp-admin.' . $body . ' ' . ('edit-php' === $body ? '' : '.wp-list-table ') . '#the-list tr[class*="' . $prefix . '"] > :first-child{box-shadow:inset 4px 0 0 var(--nwzac-border)' . $important . ';}';
        wp_register_style('nwzac-status-colors', false, [], \NIBWOZ\AdminControl\VERSION);
        wp_enqueue_style('nwzac-status-colors');
        wp_add_inline_style('nwzac-status-colors', $css);
    }
}
