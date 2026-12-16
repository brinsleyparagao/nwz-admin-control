<?php
namespace NIBWOZ\AdminControl;

use NIBWOZ\AdminControl\Modules\AdminActionHover;
use NIBWOZ\AdminControl\Modules\AdminMenuControl;
use NIBWOZ\AdminControl\Modules\AdminMenuWidth;
use NIBWOZ\AdminControl\Modules\AdminSmartColumns;
use NIBWOZ\AdminControl\Modules\CustomLogin;
use NIBWOZ\AdminControl\Modules\PostStatusColors;
use NIBWOZ\AdminControl\Modules\SvgSanitizer;
use NIBWOZ\AdminControl\Modules\UploadGuard;
use NIBWOZ\AdminControl\Modules\SiteSecurity;

if (!defined('ABSPATH')) { exit; }

/**
 * Settings fields of each module. Field names and data-* attributes are the contract with
 * Core::save() and assets/admin.js; keep them stable.
 */
final class AdminModules {

    public static function render(string $id): void {
        $method = 'render_' . $id;
        if (method_exists(self::class, $method)) {
            self::$method();
        }
    }

    /** Kit switch without a hidden "0" field: an unchecked box is simply not submitted. */
    private static function toggle(string $name, bool $checked, string $label, array $attrs = [], string $class = '', string $help = '', string $help_attrs = ''): void {
        $extra = '';
        foreach ($attrs as $key => $value) {
            $extra .= true === $value ? ' ' . esc_attr($key) . ('disabled' === $key ? '="disabled"' : '') : ' ' . esc_attr($key) . '="' . esc_attr((string) $value) . '"';
        }
        echo '<label class="' . esc_attr(trim('nwz-toggle ' . $class)) . '"><input type="checkbox" role="switch" name="' . esc_attr($name) . '" value="1"' . checked($checked, true, false) . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra is escaped above.
        echo '<span class="nwz-toggle-control" aria-hidden="true"></span><span class="nwz-toggle-text"><strong>' . esc_html($label) . '</strong>';
        if ('' !== $help) {
            echo '<small' . $help_attrs . '>' . esc_html($help) . '</small>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $help_attrs is a fixed attribute string built by the callers in this class.
        }
        echo '</span></label>';
    }

    private static function options(array $choices, string $current): void {
        foreach ($choices as $value => $label) {
            echo '<option value="' . esc_attr((string) $value) . '"' . selected($current, (string) $value, false) . '>' . esc_html($label) . '</option>';
        }
    }

    private static function render_post_status_colors(): void {
        $settings = PostStatusColors::settings();
        echo '<div class="nwzac-module-settings nwzac-status-settings">';
        echo '<p>' . esc_html__('Default WordPress statuses and additional statuses registered on this site. The selected color is applied to the row background; the hover highlight and the side stripe are derived from it. Prefer light tones to keep the text readable.', 'nibwoz-admin-control') . '</p>';
        echo '<div class="nwzac-status-actions"><button type="button" class="button" data-nwzac-status-reset-all>' . esc_html__('Restore all default colors', 'nibwoz-admin-control') . '</button></div>';
        echo '<div class="nwzac-status-table-wrap"><table class="widefat striped nwzac-status-table"><thead><tr>';
        foreach ([__('Status', 'nibwoz-admin-control'), __('Slug', 'nibwoz-admin-control'), __('Current color', 'nibwoz-admin-control'), __('Color picker', 'nibwoz-admin-control'), __('Action', 'nibwoz-admin-control')] as $heading) {
            echo '<th scope="col">' . esc_html($heading) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($settings['colors'] as $status => $config) {
            echo '<tr data-nwzac-status-row="' . esc_attr($status) . '"><th scope="row">' . esc_html($config['label']) . '</th><td><code>' . esc_html($status) . '</code></td>';
            echo '<td><span class="nwzac-status-swatch" data-nwzac-status-preview style="--nwzac-status-preview:' . esc_attr($config['color']) . '" aria-hidden="true"></span><code data-nwzac-status-hex>' . esc_html(strtoupper($config['color'])) . '</code></td>';
            /* translators: %s: post status name. */
            echo '<td><input type="text" class="nwzac-status-color-picker" data-nwzac-status-color data-default-color="' . esc_attr($config['default']) . '" name="nwzac_settings[post_status_colors][colors][' . esc_attr($status) . ']" value="' . esc_attr($config['color']) . '" aria-label="' . esc_attr(sprintf(__('Background color for %s', 'nibwoz-admin-control'), $config['label'])) . '" pattern="#[0-9a-fA-F]{6}"></td>';
            echo '<td><button type="button" class="button" data-nwzac-status-reset>' . esc_html__('Use default', 'nibwoz-admin-control') . '</button></td></tr>';
        }
        echo '</tbody></table></div></div>';
    }

    private static function color_presets(array $presets, string $current, string $target): void {
        echo '<div class="nwzac-action-palette-buttons">';
        foreach ($presets as $preset) {
            $pressed = strtolower($current) === strtolower($preset['color']) ? 'true' : 'false';
            echo '<button type="button" class="nwzac-action-color-preset" data-nwzac-action-color-preset="' . esc_attr($preset['color']) . '" data-nwzac-action-target="' . esc_attr($target) . '" style="--nwzac-action-preset-color:' . esc_attr($preset['color']) . '" aria-pressed="' . esc_attr($pressed) . '"><span aria-hidden="true"></span>' . esc_html($preset['label']) . '</button>';
        }
        echo '</div>';
    }

    private static function color_field(string $key, string $id, string $label, string $current): void {
        echo '<div class="nwzac-action-color-field"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label><div class="nwzac-action-color-picker-wrap">';
        echo '<input id="' . esc_attr($id) . '" type="text" class="nwzac-action-color-picker" data-nwzac-action-color data-nwzac-action-target="' . esc_attr($key) . '" data-default-color="' . esc_attr(AdminActionHover::DEFAULTS[$key]) . '" name="nwzac_settings[admin_action_hover][' . esc_attr($key) . ']" value="' . esc_attr($current) . '" pattern="#[0-9a-fA-F]{6}"></div>';
        echo '<button type="button" class="button" data-nwzac-action-reset-color="' . esc_attr($key) . '">' . esc_html__('Use default color', 'nibwoz-admin-control') . '</button></div>';
    }

    private static function rgb(string $hex): string {
        return implode(', ', array_map('hexdec', str_split(ltrim($hex, '#'), 2)));
    }

    private static function render_admin_action_hover(): void {
        $s = AdminActionHover::settings();
        echo '<div class="nwzac-module-settings nwzac-action-settings" data-nwzac-action-controls>';
        echo '<p>' . esc_html__('The general style applies to WordPress actions and to actions added by plugins. Trash, delete and spam use the destructive color set below. Changes take effect after clicking “Save settings”.', 'nibwoz-admin-control') . '</p>';
        echo '<fieldset class="nwzac-action-group"><legend>' . esc_html__('General style', 'nibwoz-admin-control') . '</legend><div class="nwzac-action-select-grid">';
        echo '<label>' . esc_html__('Appearance preset', 'nibwoz-admin-control') . ' <select data-nwzac-action-style name="nwzac_settings[admin_action_hover][style]">';
        self::options(AdminActionHover::style_presets(), $s['style']);
        echo '</select></label><label>' . esc_html__('Font weight', 'nibwoz-admin-control') . ' <select name="nwzac_settings[admin_action_hover][font_weight]">';
        self::options(['400' => __('Normal', 'nibwoz-admin-control'), '600' => __('Semibold', 'nibwoz-admin-control'), '700' => __('Bold', 'nibwoz-admin-control')], $s['font_weight']);
        echo '</select></label></div>';
        echo '<fieldset class="nwzac-action-palette"><legend>' . esc_html__('General actions color', 'nibwoz-admin-control') . '</legend>';
        self::color_presets(AdminActionHover::general_colors(), $s['general_color'], 'general_color');
        self::color_field('general_color', 'nwzac-action-general-color', __('Custom color', 'nibwoz-admin-control'), $s['general_color']);
        echo '<p class="description">' . esc_html__('The appearance preset defines whether the color appears as background, outline or text on hover and keyboard focus. Text on filled backgrounds always gets a color with at least 4.5:1 contrast when possible.', 'nibwoz-admin-control') . '</p></fieldset></fieldset>';
        echo '<fieldset class="nwzac-action-group"><legend>' . esc_html__('Destructive actions', 'nibwoz-admin-control') . '</legend>';
        echo '<p class="description">' . esc_html__('Trash, delete and spam stay identified separately to keep the visual signal of risk.', 'nibwoz-admin-control') . '</p>';
        self::color_presets(AdminActionHover::destructive_colors(), $s['destructive_color'], 'destructive_color');
        self::color_field('destructive_color', 'nwzac-action-destructive-color', __('Custom color for destructive actions', 'nibwoz-admin-control'), $s['destructive_color']);
        echo '</fieldset>';
        $style = '--nwzac-preview-general:' . $s['general_color'] . ';--nwzac-preview-general-rgb:' . self::rgb($s['general_color']) . ';--nwzac-preview-general-contrast:' . AdminActionHover::contrast_text($s['general_color'])
            . ';--nwzac-preview-danger:' . $s['destructive_color'] . ';--nwzac-preview-danger-rgb:' . self::rgb($s['destructive_color']) . ';--nwzac-preview-danger-contrast:' . AdminActionHover::contrast_text($s['destructive_color'])
            . ';--nwzac-preview-weight:' . $s['font_weight'];
        echo '<div class="nwzac-action-preview-wrap"><h3>' . esc_html__('Preview', 'nibwoz-admin-control') . '</h3><div class="nwzac-action-preview" data-nwzac-action-preview data-style="' . esc_attr($s['style']) . '" style="' . esc_attr($style) . '">';
        echo '<span class="nwzac-preview-action">' . esc_html__('Edit', 'nibwoz-admin-control') . '</span><span class="nwzac-preview-action is-preview-hover">' . esc_html__('Plugin action', 'nibwoz-admin-control') . '</span><span class="nwzac-preview-action is-preview-danger is-preview-hover">' . esc_html__('Trash', 'nibwoz-admin-control') . '</span></div>';
        echo '<p class="description">' . esc_html__('The preview shows a regular action, a plugin action and the hover state.', 'nibwoz-admin-control') . '</p></div></div>';
    }

    private static function render_dashboard_default_hidden(): void {
        $enabled = Core::enabled('dashboard_default_hidden');
        echo '<div class="nwzac-module-settings">';
        echo '<p>' . esc_html__('Applies defaults per user. Turning the module off does not change the choices saved on each user\'s Dashboard. Turn the module on and save it to edit these options or use the actions below.', 'nibwoz-admin-control') . '</p>';
        foreach (['hide_all_default' => __('Hide all widgets on the first visit', 'nibwoz-admin-control'), 'hide_new_widgets' => __('Hide new widgets by default', 'nibwoz-admin-control'), 'allow_user_changes' => __('Allow choices in Screen Options', 'nibwoz-admin-control')] as $key => $label) {
            self::toggle('nwzac_settings[dashboard_default_hidden][' . $key . ']', Core::setting('dashboard_default_hidden', $key, true), $label, $enabled ? [] : ['disabled' => true]);
        }
        echo '<p>' . esc_html__('These actions affect only your account and include the welcome panel. The widgets can be shown again later.', 'nibwoz-admin-control') . '</p>';
        echo '<div class="nwzac-widget-actions"><button type="submit" form="nwzac-hide-my-widgets" class="button" data-dashboard-action' . disabled(!$enabled, true, false) . '>' . esc_html__('Clear the area for me', 'nibwoz-admin-control') . '</button>';
        echo '<button type="submit" form="nwzac-show-my-widgets" class="button" data-dashboard-action' . disabled(!$enabled, true, false) . '>' . esc_html__('Show all cards again', 'nibwoz-admin-control') . '</button></div></div>';
    }

    private static function render_admin_menu_width(): void {
        $s = AdminMenuWidth::settings();
        echo '<div class="nwzac-module-settings">';
        echo '<p>' . esc_html__('Set the menu width for each screen range. Each range can be configured separately; the limits are 140 to 320 px.', 'nibwoz-admin-control') . '</p>';
        foreach (['large' => __('Large monitor (≥ 1440 px)', 'nibwoz-admin-control'), 'desktop' => __('Desktop (1024–1439 px)', 'nibwoz-admin-control'), 'tablet' => __('Tablet (783–1023 px)', 'nibwoz-admin-control'), 'mobile' => __('Mobile (≤ 782 px)', 'nibwoz-admin-control')] as $range => $label) {
            echo '<div>';
            self::toggle('nwzac_settings[admin_menu_width][' . $range . '][enabled]', !empty($s[$range]['enabled']), $label);
            echo '<label class="nwzac-inline-number">' . esc_html__('Width:', 'nibwoz-admin-control') . ' <input type="number" min="140" max="320" step="1" name="nwzac_settings[admin_menu_width][' . esc_attr($range) . '][width]" value="' . esc_attr((string) $s[$range]['width']) . '"> px</label></div>';
        }
        self::toggle('nwzac_settings[admin_menu_width][preserve_collapsed]', !empty($s['preserve_collapsed']), __('Keep the collapsed menu behavior', 'nibwoz-admin-control'), [], '', __('To collapse the menu and show icons only, use the WordPress control at the bottom of the admin menu.', 'nibwoz-admin-control'));
        echo '</div>';
    }

    private static function render_admin_smart_columns(): void {
        $s = AdminSmartColumns::settings();
        $native = AdminSmartColumns::native_labels();
        echo '<div class="nwzac-module-settings">';
        echo '<p>' . esc_html__('Choose the columns to hide on the content lists. The checkbox and the Title column are always kept.', 'nibwoz-admin-control') . '</p><div>';
        self::toggle('nwzac_settings[admin_smart_columns][posts]', !empty($s['posts']), __('Posts', 'nibwoz-admin-control'));
        self::toggle('nwzac_settings[admin_smart_columns][pages]', !empty($s['pages']), __('Pages', 'nibwoz-admin-control'));
        echo '</div><label>' . esc_html__('Additional content types (comma-separated slugs):', 'nibwoz-admin-control') . '<br><input type="text" class="regular-text" name="nwzac_settings[admin_smart_columns][post_types]" value="' . esc_attr(implode(', ', (array) $s['post_types'])) . '" placeholder="product, portfolio"></label>';
        self::toggle('nwzac_settings[admin_smart_columns][dynamic_width]', !empty($s['dynamic_width']), __('Calculate secondary widths dynamically', 'nibwoz-admin-control'));
        echo '<div class="nwzac-numeric-grid">';
        $limits = ['title_min' => [160, 700], 'secondary_min' => [35, 150], 'secondary_max' => [35, 450], 'mobile_breakpoint' => [480, 1600]];
        foreach (['title_min' => __('Minimum title width (px)', 'nibwoz-admin-control'), 'secondary_min' => __('Minimum secondary column (px)', 'nibwoz-admin-control'), 'secondary_max' => __('Maximum secondary column (px)', 'nibwoz-admin-control'), 'mobile_breakpoint' => __('Mobile breakpoint (px)', 'nibwoz-admin-control')] as $key => $label) {
            echo '<label>' . esc_html($label) . '<br><input type="number" min="' . esc_attr((string) $limits[$key][0]) . '" max="' . esc_attr((string) $limits[$key][1]) . '" name="nwzac_settings[admin_smart_columns][' . esc_attr($key) . ']" value="' . esc_attr((string) $s[$key]) . '"></label>';
        }
        echo '</div><strong>' . esc_html__('Hide native columns', 'nibwoz-admin-control') . '</strong><div class="nwzac-check-grid">';
        foreach ($native as $key => $label) {
            echo '<label><input type="checkbox" name="nwzac_settings[admin_smart_columns][native][' . esc_attr($key) . ']" value="1"' . checked(!empty($s['native'][$key]), true, false) . '> ' . esc_html($label) . '</label>';
        }
        echo '</div><strong>' . esc_html__('Specific rules (inherit, hide or show)', 'nibwoz-admin-control') . '</strong>';
        foreach (['post' => __('Posts', 'nibwoz-admin-control'), 'page' => __('Pages', 'nibwoz-admin-control')] as $screen => $screen_label) {
            echo '<div class="nwzac-select-grid"><span>' . esc_html($screen_label) . '</span>';
            foreach ($s[$screen] as $key => $value) {
                echo '<label>' . esc_html($native[$key] ?? $key) . ' <select name="nwzac_settings[admin_smart_columns][' . esc_attr($screen) . '][' . esc_attr($key) . ']">';
                self::options(['inherit' => __('Inherit', 'nibwoz-admin-control'), 'hide' => __('Hide', 'nibwoz-admin-control'), 'show' => __('Show', 'nibwoz-admin-control')], (string) $value);
                echo '</select></label>';
            }
            echo '</div>';
        }
        self::toggle('nwzac_settings[admin_smart_columns][hide_seo]', !empty($s['hide_seo']), __('Hide SEO admin columns', 'nibwoz-admin-control'));
        echo '<div class="nwzac-check-grid">';
        foreach (AdminSmartColumns::SEO as $key => $label) {
            echo '<label><input type="checkbox" name="nwzac_settings[admin_smart_columns][seo][' . esc_attr($key) . ']" value="1"' . checked(!empty($s['seo'][$key]), true, false) . '> ' . esc_html($label) . '</label>';
        }
        echo '</div>';
        self::toggle('nwzac_settings[admin_smart_columns][hide_custom]', !empty($s['hide_custom']), __('Hide custom column IDs', 'nibwoz-admin-control'));
        echo '<label>' . esc_html__('Custom IDs (comma-separated):', 'nibwoz-admin-control') . '<br><input type="text" class="regular-text" name="nwzac_settings[admin_smart_columns][custom_ids]" value="' . esc_attr(implode(', ', (array) $s['custom_ids'])) . '" placeholder="my_plugin_column"></label></div>';
    }

    private static function menu_checkboxes(string $role, string $group, array $labels, array $config, bool $locked): void {
        echo '<div class="nwzac-role-option-grid">';
        foreach ($labels as $key => $label) {
            $is_comments = 'comments' === $key;
            echo '<label>';
            if ($is_comments) {
                echo '<input type="hidden" data-nwzac-menu-comments-present name="nwzac_menu_comment_fields[' . esc_attr($role) . '][' . esc_attr($group) . ']" value="1"' . disabled($locked, true, false) . '>';
            }
            $preferred = !empty($config[$group][$key]);
            echo '<input type="checkbox" name="nwzac_settings[admin_menu_control][' . esc_attr($role) . '][' . esc_attr($group) . '][' . esc_attr($key) . ']" value="1"' . checked($preferred && (!$is_comments || !$locked), true, false);
            if ($is_comments) {
                echo ' data-nwzac-menu-comments data-nwzac-preferred="' . ($preferred ? '1' : '0') . '" aria-describedby="nwzac-menu-comments-notice"' . disabled($locked, true, false);
            }
            echo '> ' . esc_html($label) . '</label>';
        }
        echo '</div>';
    }

    private static function render_admin_menu_control(): void {
        $settings = AdminMenuControl::settings();
        $locked = SiteSecurity::comments_disabled();
        echo '<div class="nwzac-module-settings">';
        echo '<p>' . esc_html__('Visual rules per user role. Hiding an item does not change permissions; the direct URL stays reachable when the role has the capability for it.', 'nibwoz-admin-control') . '</p>';
        echo '<p id="nwzac-menu-comments-notice" class="description"' . ($locked ? '' : ' hidden') . '>' . esc_html__('Comments are disabled by the Site security module. The controls below are unavailable, even with “Show all items” on. Your previous choices come back when comments are enabled again.', 'nibwoz-admin-control') . '</p>';
        self::toggle('nwzac_settings[admin_menu_control][debug]', AdminMenuControl::debug_enabled(), __('Menu and slug diagnostics', 'nibwoz-admin-control'), [], '', __('Turn on temporarily, browse the admin screens and check the PHP error log (with WP_DEBUG_LOG on) to find the slugs and IDs of custom menus. Turn it off afterwards.', 'nibwoz-admin-control'));
        echo '<div class="nwzac-role-grid">';
        $custom = ['submenus' => __('Submenus (parent|slug=hide)', 'nibwoz-admin-control'), 'custom_left' => __('Extra side menu items (slug=hide)', 'nibwoz-admin-control'), 'custom_top' => __('Extra toolbar items (ID=hide)', 'nibwoz-admin-control')];
        foreach (AdminMenuControl::role_labels() as $role => $role_label) {
            $config = $settings[$role];
            echo '<section class="nwzac-role-card nwzac-role-card-' . esc_attr($role) . '" aria-labelledby="nwzac-role-title-' . esc_attr($role) . '"><h3 id="nwzac-role-title-' . esc_attr($role) . '">' . esc_html($role_label) . '</h3>';
            self::toggle('nwzac_settings[admin_menu_control][' . $role . '][show_all]', !empty($config['show_all']), __('Show all items (ignore the rules for this role)', 'nibwoz-admin-control'), [], 'nwzac-role-show-all');
            echo '<h4>' . esc_html__('Side menu', 'nibwoz-admin-control') . '</h4>';
            self::menu_checkboxes($role, 'left_menu', AdminMenuControl::left_labels(), $config, $locked);
            echo '<h4>' . esc_html__('Toolbar', 'nibwoz-admin-control') . '</h4>';
            self::menu_checkboxes($role, 'top_menu', AdminMenuControl::top_labels(), $config, $locked);
            echo '<div class="nwzac-role-custom-settings"><h4>' . esc_html__('Custom rules', 'nibwoz-admin-control') . '</h4>';
            foreach ($custom as $group => $label) {
                echo '<label class="nwzac-role-custom-field">' . esc_html($label) . '<textarea name="nwzac_settings[admin_menu_control][' . esc_attr($role) . '][' . esc_attr($group) . ']" rows="2" class="large-text code" placeholder="my-item=hide">' . esc_textarea(AdminMenuControl::rules_text($config[$group])) . '</textarea></label>';
            }
            echo '</div></section>';
        }
        echo '</div></div>';
    }

    private static function render_upload_guard(): void {
        $s = UploadGuard::settings();
        $svg_available = SvgSanitizer::available();
        $group_labels = UploadGuard::group_labels();
        echo '<div class="nwzac-module-settings">';
        echo '<p>' . esc_html__('Only the checked extensions are accepted. Executable formats stay blocked. SVG is off by default and, when allowed, is sanitized before being saved. The rule applies to the Media Library and to imports that use the native WordPress flows. ZIP packages sent through the official plugin and theme install or update forms follow WordPress\'s own validation; the .zip option and the size limit of this module do not block them.', 'nibwoz-admin-control') . '</p>';
        echo '<label>' . esc_html__('Extra size limit per file (MB; 0 turns the extra limit off):', 'nibwoz-admin-control') . ' <input class="nwzac-small-number" type="number" min="0" max="512" step="0.1" name="nwzac_settings[upload_guard][max_size_mb]" value="' . esc_attr((string) $s['max_size_mb']) . '"></label>';
        foreach (['validate_real_mime' => __('Validate the real MIME type of the content', 'nibwoz-admin-control'), 'block_double_extension' => __('Block dangerous extensions in the middle of the name', 'nibwoz-admin-control'), 'log_blocks' => __('Record blocks in the module log', 'nibwoz-admin-control')] as $key => $label) {
            $help = 'log_blocks' === $key ? __('The log is a text file in the uploads folder, with a random name. Download it from Diagnostics.', 'nibwoz-admin-control') : '';
            self::toggle('nwzac_settings[upload_guard][' . $key . ']', !empty($s[$key]), $label, [], '', $help);
        }
        echo '<div class="nwzac-upload-groups">';
        foreach (UploadGuard::GROUPS as $group => $extensions) {
            $configurable = array_values(array_filter($extensions, static function ($extension) use ($svg_available) { return 'svg' !== $extension || $svg_available; }));
            $enabled = array_values(array_filter($configurable, static function ($extension) use ($s) { return !empty($s['extensions'][$extension]); }));
            echo '<section class="nwzac-upload-group nwzac-upload-group-' . esc_attr($group) . '" data-nwzac-upload-group><header class="nwzac-upload-group-header"><div><h3>' . esc_html($group_labels[$group] ?? $group) . '</h3>';
            /* translators: 1: number of allowed extensions, 2: number of extensions in the group. */
            echo '<p class="nwzac-upload-group-count" data-nwzac-upload-group-count>' . esc_html(sprintf(__('%1$d of %2$d extensions allowed', 'nibwoz-admin-control'), count($enabled), count($configurable))) . '</p></div>';
            echo '<div class="nwzac-upload-group-actions"><button type="button" class="button" data-nwzac-upload-select>' . esc_html__('Select all', 'nibwoz-admin-control') . '</button><button type="button" class="button" data-nwzac-upload-clear>' . esc_html__('Clear all', 'nibwoz-admin-control') . '</button></div></header><div class="nwzac-upload-extension-grid">';
            foreach ($extensions as $extension) {
                $fixed = 'svg' === $extension && !$svg_available;
                echo '<label class="' . ($fixed ? 'is-fixed-blocked' : '') . '"><input type="checkbox" name="nwzac_settings[upload_guard][extensions][' . esc_attr($extension) . ']" value="1"' . checked(!empty($s['extensions'][$extension]), true, false) . disabled($fixed, true, false) . '> .' . esc_html($extension) . ($fixed ? ' — ' . esc_html__('not available on the server', 'nibwoz-admin-control') : '') . '</label>';
            }
            echo '</div>';
            if (in_array('svg', $extensions, true)) {
                echo '<div class="nwzac-upload-svg-divider" aria-hidden="true"></div><p class="description nwzac-upload-svg-note">' . esc_html__('SVG is off by default. When allowed, the file is rebuilt before being saved using only permitted vector elements and attributes; scripts, events, CSS and external references are removed. SVGs with advanced features may lose parts. The server needs the PHP DOM extension; without it, SVG stays blocked. There is also an 8 MB limit per SVG.', 'nibwoz-admin-control') . '</p>';
            }
            echo '</section>';
        }
        echo '</div></div>';
    }

    private static function render_site_security(): void {
        $s = SiteSecurity::settings();
        echo '<div class="nwzac-module-settings">';
        echo '<p>' . esc_html__('Configure security, compatibility and custom code features. If another solution already does the same job, turn one of them off to avoid conflicts.', 'nibwoz-admin-control') . '</p>';
        foreach ([
            'protect_author_email' => __('Protect author e-mails', 'nibwoz-admin-control'),
            'protect_author_slug' => __('Block author enumeration', 'nibwoz-admin-control'),
            'disable_author_archives' => __('Disable author archives', 'nibwoz-admin-control'),
            'disable_comments' => __('Disable comments and pingbacks', 'nibwoz-admin-control'),
            'disable_xmlrpc' => __('Disable XML-RPC', 'nibwoz-admin-control'),
            'hide_wp_version' => __('Hide the visible WordPress version', 'nibwoz-admin-control'),
            'sort_plugins' => __('List active plugins first', 'nibwoz-admin-control'),
        ] as $key => $label) {
            self::toggle('nwzac_settings[site_security][' . $key . ']', !empty($s[$key]), $label);
        }
        echo '<div class="nwz-field nwzac-rest-field"><label for="nwzac-rest-mode">' . esc_html__('REST API', 'nibwoz-admin-control') . '</label><select id="nwzac-rest-mode" name="nwzac_settings[site_security][rest_mode]">';
        self::options(['default' => __('WordPress default', 'nibwoz-admin-control'), 'public_only' => __('Logged-in users only', 'nibwoz-admin-control'), 'total' => __('Block logged-in users too', 'nibwoz-admin-control')], $s['rest_mode']);
        echo '</select><small>' . esc_html__('The “Block logged-in users too” REST mode can break the block editor and integrations.', 'nibwoz-admin-control') . '</small></div>';

        echo '<fieldset class="nwzac-recovery-options"><legend>' . esc_html__('Scheduled posts recovery', 'nibwoz-admin-control') . '</legend>';
        self::toggle('nwzac_settings[site_security][missed_schedule_recovery]', !empty($s['missed_schedule_recovery']), __('Recover missed scheduled posts', 'nibwoz-admin-control'), ['data-nwzac-recovery-toggle' => true], '', __('Recovery uses WordPress scheduling events. The settings are available when the module and recovery are on. Turning recovery off keeps the configured values, the posts and the scheduling records.', 'nibwoz-admin-control'));
        echo '<fieldset class="nwzac-recovery-settings" data-nwzac-recovery-settings' . disabled(!Core::enabled('site_security') || empty($s['missed_schedule_recovery']), true, false) . '><div class="nwzac-numeric-grid">';
        foreach (['schedule_interval' => [__('Recovery interval (seconds)', 'nibwoz-admin-control'), 60, 86400], 'schedule_grace' => [__('Delay tolerance (seconds)', 'nibwoz-admin-control'), 0, 86400], 'schedule_batch' => [__('Maximum batch per run', 'nibwoz-admin-control'), 1, 100]] as $key => $field) {
            echo '<label>' . esc_html($field[0]) . '<br><input type="number" min="' . esc_attr((string) $field[1]) . '" max="' . esc_attr((string) $field[2]) . '" name="nwzac_settings[site_security][' . esc_attr($key) . ']" value="' . esc_attr((string) $s[$key]) . '"></label>';
        }
        echo '</div></fieldset></fieldset>';

        echo '<fieldset class="nwzac-editor-options"><legend>' . esc_html__('WordPress editors', 'nibwoz-admin-control') . '</legend>';
        echo '<p>' . esc_html__('Choose each editor separately. “WordPress default” leaves the decision to core and other plugins; current versions usually use the block editor.', 'nibwoz-admin-control') . '</p><div class="nwzac-editor-choice-grid">';
        foreach ([
            'editor_mode' => [__('Content editor', 'nibwoz-admin-control'), ['default' => __('WordPress default', 'nibwoz-admin-control'), 'classic' => __('Classic editor', 'nibwoz-admin-control'), 'block' => __('Block editor (new)', 'nibwoz-admin-control')]],
            'widgets_mode' => [__('Widgets editor', 'nibwoz-admin-control'), ['default' => __('WordPress default', 'nibwoz-admin-control'), 'classic' => __('Classic widgets', 'nibwoz-admin-control'), 'block' => __('Block widgets (new)', 'nibwoz-admin-control')]],
        ] as $key => $field) {
            echo '<label>' . esc_html($field[0]) . '<select name="nwzac_settings[site_security][' . esc_attr($key) . ']">';
            self::options($field[1], $s[$key]);
            echo '</select></label>';
        }
        echo '</div><div class="nwzac-editor-preview-grid" role="group" aria-label="' . esc_attr__('Schematic preview of the four editors', 'nibwoz-admin-control') . '">';
        $previews = [
            ['nwzac-preview-content-classic', __('Classic content editor', 'nibwoz-admin-control'), '<div class="nwzac-preview-toolbar"><i></i><i></i><i></i></div><div class="nwzac-preview-title"></div><div class="nwzac-preview-tabs"><b>' . esc_html__('Visual', 'nibwoz-admin-control') . '</b><span>' . esc_html__('Code', 'nibwoz-admin-control') . '</span></div><div class="nwzac-preview-paper"><i></i><i></i><i></i><i></i></div>', __('A single editing area, with Visual and Code modes.', 'nibwoz-admin-control')],
            ['nwzac-preview-content-blocks', __('Block editor (new)', 'nibwoz-admin-control'), '<div class="nwzac-preview-toolbar"><i></i><i></i><i></i></div><div class="nwzac-preview-title"></div><div class="nwzac-preview-block"><b></b><i></i><i></i></div><div class="nwzac-preview-block is-small"><b></b><i></i></div>', __('Content organized in independent blocks.', 'nibwoz-admin-control')],
            ['nwzac-preview-widgets-classic', __('Classic widgets', 'nibwoz-admin-control'), '<div class="nwzac-preview-toolbar"><i></i><i></i></div><div class="nwzac-preview-columns"><div><b></b><i></i><i></i><i></i></div><div><b></b><i></i><b></b><i></i></div></div>', __('Widgets added to the theme sidebars and areas.', 'nibwoz-admin-control')],
            ['nwzac-preview-widgets-blocks', __('Block widgets (new)', 'nibwoz-admin-control'), '<div class="nwzac-preview-toolbar"><i></i><i></i><i></i></div><div class="nwzac-preview-columns"><div class="nwzac-preview-blocklist"><i></i><i></i><i></i></div><div class="nwzac-preview-widget-area"><b></b><i></i><i></i><i></i></div></div>', __('Widget areas edited with blocks, depending on theme support.', 'nibwoz-admin-control')],
        ];
        foreach ($previews as $preview) {
            echo '<figure class="nwzac-editor-preview-card"><figcaption>' . esc_html($preview[1]) . '</figcaption><div class="nwzac-editor-preview ' . esc_attr($preview[0]) . '" aria-hidden="true">' . wp_kses($preview[2], ['div' => ['class' => true], 'i' => [], 'b' => [], 'span' => []]) . '</div><p>' . esc_html($preview[3]) . '</p></figure>';
        }
        echo '</div><p class="description">' . esc_html__('The images are simplified representations; the availability of widget areas depends on the theme.', 'nibwoz-admin-control') . '</p></fieldset>';

        echo '<fieldset class="nwzac-code-injection"><legend>' . esc_html__('Insert code on the front end', 'nibwoz-admin-control') . '</legend>';
        echo '<p>' . esc_html__('Use it for HTML, JavaScript or CSS snippets such as Analytics, Tag Manager, pixels or domain verification. The code is added only to the public site while this module is on. PHP is not executed. The priority sets the order among callbacks on the same hook: lower values run first; the WordPress default is 10.', 'nibwoz-admin-control') . '</p>';
        if (current_user_can('unfiltered_html')) {
            foreach ([
                'head' => __('Head — inside &lt;head&gt;', 'nibwoz-admin-control'),
                'body' => __('Body — right after the opening &lt;body&gt;', 'nibwoz-admin-control'),
                'footer' => __('Footer — inside wp_footer, usually before &lt;/body&gt;', 'nibwoz-admin-control'),
            ] as $slot => $label) {
                echo '<div class="nwzac-code-slot"><label for="nwzac-code-' . esc_attr($slot) . '">' . wp_kses($label, []) . ' <textarea id="nwzac-code-' . esc_attr($slot) . '" name="nwzac_settings[site_security][code_' . esc_attr($slot) . ']" rows="7" spellcheck="false" maxlength="100000" placeholder="' . esc_attr__('Paste the complete snippet here, including the required tags.', 'nibwoz-admin-control') . '">' . esc_textarea($s['code_' . $slot]) . '</textarea></label>';
                echo '<label for="nwzac-code-' . esc_attr($slot) . '-priority">' . esc_html__('Priority', 'nibwoz-admin-control') . ' <input id="nwzac-code-' . esc_attr($slot) . '-priority" type="number" min="-999" max="9999" step="1" name="nwzac_settings[site_security][code_' . esc_attr($slot) . '_priority]" value="' . esc_attr((string) $s['code_' . $slot . '_priority']) . '"></label></div>';
            }
            echo '<p class="description">' . esc_html__('Only users allowed to post unfiltered HTML can edit these fields. The content is sent to site visitors; use only code from trusted sources. If the theme lacks the wp_body_open hook, the body snippet is added in wp_footer with the body priority.', 'nibwoz-admin-control') . '</p>';
        } else {
            echo '<p class="description">' . esc_html__('Your profile lacks the unfiltered_html capability needed to edit snippets. Previously saved code stays preserved and active.', 'nibwoz-admin-control') . '</p>';
        }
        echo '</fieldset></div>';
    }

    private static function render_custom_login(): void {
        $s = CustomLogin::settings();
        $route_supported = CustomLogin::supports_custom_route();
        echo '<div class="nwzac-module-settings nwzac-login-settings">';
        echo '<p>' . esc_html__('Appearance and route are configured separately. Before blocking the default addresses, test login and password recovery. Avoid having two solutions control the same route.', 'nibwoz-admin-control') . '</p>';
        echo '<fieldset class="nwzac-login-group"><legend>' . esc_html__('Access and route', 'nibwoz-admin-control') . '</legend>';
        if (!$route_supported) {
            $link = '<a href="' . esc_url(admin_url('options-permalink.php')) . '">' . esc_html__('Settings → Permalinks', 'nibwoz-admin-control') . '</a>';
            /* translators: %s: link to the Permalinks settings screen. */
            $text = sprintf(__('The custom route needs pretty permalinks, without “index.php” in the address. In %s, choose a structure such as “Post name” and save. Until then, the default login stays reachable.', 'nibwoz-admin-control'), $link);
            echo '<div class="nwz-notice is-warning" role="status"><span class="dashicons dashicons-flag" aria-hidden="true"></span><div><p>' . wp_kses($text, ['a' => ['href' => true]]) . '</p></div></div>';
        }
        self::toggle('nwzac_settings[custom_login][route_enabled]', $route_supported && !empty($s['route_enabled']), __('Turn on the custom route and block default requests from visitors', 'nibwoz-admin-control'), $route_supported ? [] : ['disabled' => true]);
        echo '<label>' . esc_html__('Login address (slug):', 'nibwoz-admin-control') . ' <input type="text" name="nwzac_settings[custom_login][slug]" value="' . esc_attr($s['slug']) . '" placeholder="my-login" pattern="[a-zA-Z0-9_-]+" required' . ($route_supported ? '' : ' readonly aria-disabled="true"') . '></label>';
        echo '<div class="nwzac-select-grid"><label>' . esc_html__('Response to blocked requests', 'nibwoz-admin-control') . ' <select name="nwzac_settings[custom_login][block_response]">';
        self::options(['404' => __('404 page', 'nibwoz-admin-control'), 'home' => __('Redirect to the home page', 'nibwoz-admin-control')], $s['block_response']);
        echo '</select></label><label>' . esc_html__('Destination after logout', 'nibwoz-admin-control') . ' <select name="nwzac_settings[custom_login][logout_redirect]">';
        self::options(['home' => __('Home page', 'nibwoz-admin-control'), 'login' => __('Custom login', 'nibwoz-admin-control')], $s['logout_redirect']);
        echo '</select></label></div></fieldset>';

        echo '<fieldset class="nwzac-login-group nwzac-login-background-group"><legend>' . esc_html__('Background and main color', 'nibwoz-admin-control') . '</legend>';
        self::toggle('nwzac_settings[custom_login][colored_background]', !empty($s['colored_background']), __('Use a colored background', 'nibwoz-admin-control'));
        echo '<div class="nwzac-login-palette"><span class="nwzac-login-palette-label">' . esc_html__('Ready-made colors', 'nibwoz-admin-control') . '</span><div class="nwzac-login-palette-buttons">';
        foreach (CustomLogin::accent_presets() as $preset) {
            $selected = strtolower($s['accent']) === strtolower($preset['color']);
            echo '<button type="button" class="nwzac-login-preset' . ($selected ? ' is-selected' : '') . '" data-nwzac-color="' . esc_attr($preset['color']) . '" style="--nwzac-preset-color:' . esc_attr($preset['color']) . '" aria-pressed="' . ($selected ? 'true' : 'false') . '"><span aria-hidden="true"></span>' . esc_html($preset['label']) . '</button>';
        }
        echo '</div></div><div class="nwzac-login-custom-options"><div class="nwzac-login-color-field"><label for="nwzac-login-accent">' . esc_html__('Custom color', 'nibwoz-admin-control') . '</label><div class="nwzac-login-color-picker-wrap"><input id="nwzac-login-accent" type="text" class="nwzac-color-picker" data-nwzac-login-color data-default-color="#0067C0" name="nwzac_settings[custom_login][accent]" value="' . esc_attr($s['accent']) . '" pattern="#[0-9a-fA-F]{6}" placeholder="#0067C0"></div></div>';
        echo '<label for="nwzac-login-background-strength">' . esc_html__('Background intensity', 'nibwoz-admin-control') . '<select id="nwzac-login-background-strength" data-nwzac-login-background-strength name="nwzac_settings[custom_login][background_strength]">';
        self::options(['soft' => __('Soft', 'nibwoz-admin-control'), 'medium' => __('Medium', 'nibwoz-admin-control'), 'strong' => __('Strong', 'nibwoz-admin-control')], $s['background_strength']);
        echo '</select></label></div></fieldset>';

        echo '<fieldset class="nwzac-login-group"><legend>' . esc_html__('Login form', 'nibwoz-admin-control') . '</legend>';
        self::toggle('nwzac_settings[custom_login][fluent_design]', !empty($s['fluent_design']), __('Apply Fluent Design to the form', 'nibwoz-admin-control'), [], '', __('The form width, the button color, the card shadow and the text size of the fields apply with Fluent Design on.', 'nibwoz-admin-control'));
        self::toggle('nwzac_settings[custom_login][show_logo]', !empty($s['show_logo']), __('Show an icon at the top of the screen', 'nibwoz-admin-control'), ['data-nwzac-login-show-logo' => true]);
        echo '<label>' . esc_html__('Icon shown', 'nibwoz-admin-control') . ' <select data-nwzac-login-icon-source name="nwzac_settings[custom_login][use_site_icon]">';
        self::options(['1' => __('Site icon (favicon)', 'nibwoz-admin-control'), '0' => __('WordPress default icon', 'nibwoz-admin-control')], $s['use_site_icon'] ? '1' : '0');
        echo '</select></label><label>' . esc_html__('Site icon corners', 'nibwoz-admin-control') . ' <select data-nwzac-login-icon-radius name="nwzac_settings[custom_login][icon_radius]">';
        self::options(['small' => __('Slightly rounded', 'nibwoz-admin-control'), 'medium' => __('Medium rounding', 'nibwoz-admin-control'), 'large' => __('More rounded', 'nibwoz-admin-control')], $s['icon_radius']);
        echo '</select></label><label for="nwzac-login-icon-size">' . esc_html__('Icon size', 'nibwoz-admin-control') . ' <output data-nwzac-login-icon-size-output>' . esc_html((string) $s['icon_size']) . '%</output><br><input id="nwzac-login-icon-size" type="range" min="50" max="150" step="10" data-nwzac-login-icon-size name="nwzac_settings[custom_login][icon_size]" value="' . esc_attr((string) $s['icon_size']) . '"></label>';
        self::toggle('nwzac_settings[custom_login][shadow]', !empty($s['shadow']), __('Show a shadow on the card', 'nibwoz-admin-control'), array_merge(['data-nwzac-login-shadow' => true], empty($s['fluent_design']) ? ['disabled' => true] : []), 'nwzac-login-shadow-control', __('The shadow can be changed when Fluent Design is on.', 'nibwoz-admin-control'), ' data-nwzac-shadow-help' . (!empty($s['fluent_design']) ? ' hidden' : ''));
        echo '<input type="hidden" data-nwzac-shadow-preserved name="nwzac_settings[custom_login][shadow_preserved]" value="' . ($s['shadow'] ? '1' : '0') . '"' . disabled(!empty($s['fluent_design']), true, false) . '>';
        echo '<div class="nwzac-numeric-grid"><label>' . esc_html__('Form width (300 to 520 px)', 'nibwoz-admin-control') . '<br><input type="number" min="300" max="520" name="nwzac_settings[custom_login][width]" value="' . esc_attr((string) $s['width']) . '"></label>';
        echo '<label>' . esc_html__('Font of the username and password fields', 'nibwoz-admin-control') . ' <select data-nwzac-login-field-font name="nwzac_settings[custom_login][field_font]">';
        self::options(['variable' => __('Variable width', 'nibwoz-admin-control'), 'fixed' => __('Fixed width (monospace)', 'nibwoz-admin-control')], $s['field_font']);
        echo '</select></label>';
        foreach (['user_font_size' => __('Username text size (16 to 24 px)', 'nibwoz-admin-control'), 'pass_font_size' => __('Password text size (16 to 24 px)', 'nibwoz-admin-control')] as $key => $label) {
            echo '<label>' . esc_html($label) . '<br><input type="number" min="' . (int) CustomLogin::FONT_SIZE_MIN . '" max="' . (int) CustomLogin::FONT_SIZE_MAX . '" step="1" name="nwzac_settings[custom_login][' . esc_attr($key) . ']" value="' . esc_attr((string) CustomLogin::font_size($s[$key])) . '"></label>';
        }
        echo '</div><label>' . esc_html__('Vertical position of the form', 'nibwoz-admin-control') . ' <select data-nwzac-login-position name="nwzac_settings[custom_login][position]">';
        self::options(['top' => __('Top', 'nibwoz-admin-control'), 'center' => __('Center', 'nibwoz-admin-control'), 'bottom' => __('Bottom', 'nibwoz-admin-control')], $s['position']);
        echo '</select></label></fieldset>';

        $site_icon = get_site_icon_url(128);
        $wordpress_icon = admin_url('images/w-logo-blue.png');
        $radius = ($s['use_site_icon'] && $site_icon) ? (['small' => '10%', 'medium' => '24%', 'large' => '38%'][$s['icon_radius']] ?? '10%') : '0';
        $classes = ['nwzac-login-preview', 'is-position-' . $s['position']];
        if ($s['show_logo']) { $classes[] = 'has-logo'; }
        if ($s['fluent_design']) { $classes[] = 'is-fluent'; }
        if ($s['colored_background']) { $classes[] = 'has-color-background'; }
        if ($s['shadow'] && $s['fluent_design']) { $classes[] = 'has-shadow'; }
        if (in_array($s['background_strength'], ['medium', 'strong'], true)) { $classes[] = 'is-background-' . $s['background_strength']; }
        if ('fixed' === $s['field_font']) { $classes[] = 'has-fixed-field-font'; }
        $style = '--nwzac-preview-accent:' . $s['accent'] . ';--nwzac-preview-icon-size:' . number_format(84 * (int) $s['icon_size'] / 100, 1, '.', '') . 'px;--nwzac-preview-icon-radius:' . $radius;
        echo '<section class="nwzac-login-preview-wrap" aria-label="' . esc_attr__('Login preview', 'nibwoz-admin-control') . '"><h3>' . esc_html__('Login screen preview', 'nibwoz-admin-control') . '</h3>';
        echo '<div class="' . esc_attr(implode(' ', $classes)) . '" data-nwzac-login-preview style="' . esc_attr($style) . '"><div class="nwzac-login-preview-login"><div class="nwzac-login-preview-logo" data-nwzac-preview-logo>';
        echo '<img data-nwzac-preview-icon src="' . esc_url(($s['use_site_icon'] && $site_icon) ? $site_icon : $wordpress_icon) . '" data-site-icon="' . esc_url($site_icon ?: $wordpress_icon) . '" data-wordpress-icon="' . esc_url($wordpress_icon) . '" alt="' . esc_attr__('Icon shown on the login screen', 'nibwoz-admin-control') . '"></div>';
        echo '<div class="nwzac-login-preview-card"><span class="nwzac-login-preview-label">' . esc_html__('Username or Email Address', 'nibwoz-admin-control') . '</span><div class="nwzac-login-preview-input">user@example.com</div><span class="nwzac-login-preview-label">' . esc_html__('Password', 'nibwoz-admin-control') . '</span><div class="nwzac-login-preview-input">••••••••</div>';
        echo '<span class="nwzac-login-preview-button" aria-hidden="true">' . esc_html__('Log In', 'nibwoz-admin-control') . '</span><div class="nwzac-login-preview-link">' . esc_html__('Lost your password?', 'nibwoz-admin-control') . '</div></div></div>';
        /* translators: Signature shown below the login form, followed by the NIBWOZ brand name. */
        echo '<div class="nwzac-login-preview-signature">' . esc_html(_x('by', 'login signature', 'nibwoz-admin-control')) . ' <strong>NIBWOZ</strong></div></div></section></div>';
    }
}
