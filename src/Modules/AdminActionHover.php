<?php
namespace NIBWOZ\AdminControl\Modules;
if (!defined('ABSPATH')) { exit; }
final class AdminActionHover {
    public const DEFAULTS = [
        'style' => 'filled',
        'font_weight' => '400',
        'general_color' => '#1D2327',
        'destructive_color' => '#B32D2E',
    ];

    public const STYLE_PRESETS = ['filled', 'outline', 'soft', 'text'];

    /** @return array<string,string> Preset key => translated label. */
    public static function style_presets(): array {
        return [
            'filled' => __('Filled (current default)', 'nibwoz-admin-control'),
            'outline' => __('Outline', 'nibwoz-admin-control'),
            'soft' => __('Soft background', 'nibwoz-admin-control'),
            'text' => __('Minimal text', 'nibwoz-admin-control'),
        ];
    }

    /** @return array<int,array{label:string,color:string}> */
    public static function general_colors(): array {
        return [
            ['label'=>__('Blue', 'nibwoz-admin-control'),'color'=>'#2271B1'],
            ['label'=>__('Graphite', 'nibwoz-admin-control'),'color'=>'#1D2327'],
            ['label'=>__('Green', 'nibwoz-admin-control'),'color'=>'#238636'],
            ['label'=>__('Purple', 'nibwoz-admin-control'),'color'=>'#7952A8'],
            ['label'=>__('Orange', 'nibwoz-admin-control'),'color'=>'#B65F00'],
            ['label'=>__('Teal', 'nibwoz-admin-control'),'color'=>'#287C85'],
        ];
    }

    /** @return array<int,array{label:string,color:string}> */
    public static function destructive_colors(): array {
        return [
            ['label'=>__('Red', 'nibwoz-admin-control'),'color'=>'#B32D2E'],
            ['label'=>__('Wine', 'nibwoz-admin-control'),'color'=>'#842029'],
            ['label'=>__('Dark orange', 'nibwoz-admin-control'),'color'=>'#A54800'],
        ];
    }

    private static function normalize_color($color): ?string {
        if (!is_string($color)) { return null; }
        $color = sanitize_hex_color($color);
        if (!$color) { return null; }
        if (4 === strlen($color)) {
            $color = '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3];
        }
        return 7 === strlen($color) ? strtoupper($color) : null;
    }

    public static function settings(): array {
        $stored = get_option(\NIBWOZ\AdminControl\Core::option_name('admin_action_hover'), []);
        if (!is_array($stored)) { $stored = []; }
        $settings = self::DEFAULTS;
        $style = isset($stored['style']) && is_string($stored['style']) ? $stored['style'] : '';
        if (in_array($style, self::STYLE_PRESETS, true)) { $settings['style'] = $style; }
        $weight = isset($stored['font_weight']) && is_string($stored['font_weight']) ? $stored['font_weight'] : '';
        if (in_array($weight, ['400','600','700'], true)) {
            $settings['font_weight'] = $weight;
        }
        foreach (['general_color','destructive_color'] as $key) {
            $color = self::normalize_color($stored[$key] ?? null);
            if ($color) { $settings[$key] = $color; }
        }
        return $settings;
    }

    public static function sanitize($input): array {
        if (!is_array($input)) { return []; }
        $clean = [];
        if (isset($input['style']) && is_string($input['style']) && in_array($input['style'], self::STYLE_PRESETS, true)) {
            $clean['style'] = $input['style'];
        }
        if (isset($input['font_weight']) && is_string($input['font_weight']) && in_array($input['font_weight'], ['400','600','700'], true)) {
            $clean['font_weight'] = $input['font_weight'];
        }
        foreach (['general_color','destructive_color'] as $key) {
            $color = self::normalize_color($input[$key] ?? null);
            if ($color) { $clean[$key] = $color; }
        }
        return $clean;
    }

    private static function rgb(string $hex): string {
        $hex = ltrim(self::normalize_color($hex) ?: '#000000', '#');
        return hexdec(substr($hex, 0, 2)) . ', ' . hexdec(substr($hex, 2, 2)) . ', ' . hexdec(substr($hex, 4, 2));
    }

    private static function luminance(string $hex): float {
        $hex = ltrim(self::normalize_color($hex) ?: '#000000', '#');
        $channels = [];
        for ($i = 0; $i < 3; $i++) {
            $channel = hexdec(substr($hex, $i * 2, 2)) / 255;
            $channels[] = $channel <= 0.04045 ? $channel / 12.92 : pow(($channel + 0.055) / 1.055, 2.4);
        }
        return (0.2126 * $channels[0]) + (0.7152 * $channels[1]) + (0.0722 * $channels[2]);
    }

    /**
     * Text colour for a filled action background: white or the admin dark grey when either reaches
     * WCAG AA (4.5:1); for mid tones where neither does, the candidate with the highest contrast (black included).
     */
    public static function contrast_text(string $hex): string {
        $background = self::luminance($hex);
        $best = '#FFFFFF';
        $best_ratio = 0.0;
        foreach (['#FFFFFF', '#1D2327', '#000000'] as $index => $candidate) {
            $text = self::luminance($candidate);
            $ratio = (max($background, $text) + 0.05) / (min($background, $text) + 0.05);
            if ($index < 2 && $ratio >= 4.5) { return $candidate; }
            if ($ratio > $best_ratio) { $best = $candidate; $best_ratio = $ratio; }
        }
        return $best;
    }

    private static function hover_variables(string $color, string $preset): array {
        $rgb = self::rgb($color);
        if ('outline' === $preset) {
            return ['background'=>'transparent','color'=>'#1D2327','border'=>$color,'shadow'=>'none','decoration'=>'none','decoration_color'=>$color];
        }
        if ('soft' === $preset) {
            return ['background'=>'rgba(' . $rgb . ', .13)','color'=>'#1D2327','border'=>'transparent','shadow'=>'none','decoration'=>'none','decoration_color'=>$color];
        }
        if ('text' === $preset) {
            return ['background'=>'transparent','color'=>$color,'border'=>'transparent','shadow'=>'none','decoration'=>'underline','decoration_color'=>$color];
        }
        // Avoid an external shadow that visually fills the gap between adjacent row actions.
        return ['background'=>$color,'color'=>self::contrast_text($color),'border'=>$color,'shadow'=>'none','decoration'=>'none','decoration_color'=>$color];
    }

    private static function css_variables(array $settings): string {
        $general = self::hover_variables($settings['general_color'], $settings['style']);
        $danger = self::hover_variables($settings['destructive_color'], $settings['style']);
        $values = [
            '--nwzac-action-general' => $settings['general_color'],
            '--nwzac-action-general-rgb' => self::rgb($settings['general_color']),
            '--nwzac-action-general-contrast' => self::contrast_text($settings['general_color']),
            '--nwzac-action-danger' => $settings['destructive_color'],
            '--nwzac-action-danger-rgb' => self::rgb($settings['destructive_color']),
            '--nwzac-action-danger-contrast' => self::contrast_text($settings['destructive_color']),
            '--nwzac-action-hover-background' => $general['background'],
            '--nwzac-action-hover-color' => $general['color'],
            '--nwzac-action-hover-border' => $general['border'],
            '--nwzac-action-hover-shadow' => $general['shadow'],
            '--nwzac-action-hover-decoration' => $general['decoration'],
            '--nwzac-action-hover-decoration-color' => $general['decoration_color'],
            '--nwzac-action-danger-hover-background' => $danger['background'],
            '--nwzac-action-danger-hover-color' => $danger['color'],
            '--nwzac-action-danger-hover-border' => $danger['border'],
            '--nwzac-action-danger-hover-shadow' => $danger['shadow'],
            '--nwzac-action-danger-hover-decoration' => $danger['decoration'],
            '--nwzac-action-danger-hover-decoration-color' => $danger['decoration_color'],
            '--nwzac-action-font-weight' => $settings['font_weight'],
        ];
        $rules = [];
        foreach ($values as $property => $value) { $rules[] = $property . ':' . $value; }
        return ':root{' . implode(';', $rules) . '}';
    }

    public static function boot(): void { add_action('admin_enqueue_scripts',[self::class,'styles']); }
    public static function styles(): void {
        $handle = 'nwzac-admin-action-hover';
        wp_enqueue_style($handle,plugins_url('assets/action-hover.css',\NIBWOZ\AdminControl\FILE),[],\NIBWOZ\AdminControl\VERSION);
        wp_add_inline_style($handle, self::css_variables(self::settings()));
    }
}
