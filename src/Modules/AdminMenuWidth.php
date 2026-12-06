<?php
namespace NIBWOZ\AdminControl\Modules;
use NIBWOZ\AdminControl\Core;
if (!defined('ABSPATH')) { exit; }

final class AdminMenuWidth {
    private const RANGES = [
        'large' => ['min'=>1440, 'max'=>null],
        'desktop' => ['min'=>1024, 'max'=>1439],
        'tablet' => ['min'=>783, 'max'=>1023],
        'mobile' => ['min'=>null, 'max'=>782],
    ];

    public static function defaults(): array {
        return [
            'large'=>['enabled'=>false,'width'=>160],
            'desktop'=>['enabled'=>false,'width'=>160],
            'tablet'=>['enabled'=>false,'width'=>160],
            'mobile'=>['enabled'=>false,'width'=>160],
            'preserve_collapsed'=>true,
        ];
    }

    public static function settings(): array {
        $stored=get_option(Core::option_name('admin_menu_width'), []);
        $stored=is_array($stored)?$stored:[];
        $defaults=self::defaults();
        foreach(array_keys(self::RANGES) as $range) {
            $value=isset($stored[$range]) && is_array($stored[$range])?$stored[$range]:[];
            $defaults[$range]['enabled']=!empty($value['enabled']);
            $defaults[$range]['width']=self::width($value['width']??160);
        }
        if(array_key_exists('preserve_collapsed',$stored)) $defaults['preserve_collapsed']=(bool)$stored['preserve_collapsed'];
        return $defaults;
    }

    public static function width($value): int {
        return max(140,min(320,absint(is_scalar($value)?$value:160)));
    }

    public static function boot(): void {
        add_action('admin_enqueue_scripts',[self::class,'styles'],PHP_INT_MAX);
    }

    private static function rule(int $width, bool $preserve): string {
        $body=$preserve?'body.wp-admin:not(.folded)':'body.wp-admin';
        return "{$body}{--nwzac-amw-menu-width:{$width}px!important;}"
            ."{$body} #adminmenuback,{$body} #adminmenuwrap,{$body} #adminmenu{width:{$width}px!important;max-width:none!important;}"
            ."{$body} #wpcontent,{$body} #wpfooter{margin-left:{$width}px!important;}"
            ."{$body} #adminmenu .wp-submenu{width:{$width}px!important;box-sizing:border-box!important;}"
            ."{$body} #adminmenu .wp-not-current-submenu .wp-submenu{left:{$width}px!important;}"
            ."{$body} #adminmenu li.menu-top,{$body} #adminmenu a.menu-top,{$body} #adminmenu .wp-menu-name{box-sizing:border-box!important;}";
    }

    public static function styles(): void {
        $settings=self::settings();
        $css='';
        foreach(self::RANGES as $range=>$bounds) {
            if(!$settings[$range]['enabled']) continue;
            $width=$settings[$range]['width'];
            if('mobile'===$range) {
                // In mobile mode, the menu width changes without shifting the native content layout.
                $css.="@media screen and (max-width:782px){body.wp-admin #adminmenuback,body.wp-admin #adminmenuwrap,body.wp-admin #adminmenu{width:{$width}px!important;max-width:none!important;}body.wp-admin #adminmenu .wp-submenu{width:{$width}px!important;box-sizing:border-box!important;}}";
                continue;
            }
            $query='(min-width:'.$bounds['min'].'px)';
            if(null!==$bounds['max']) $query.=' and (max-width:'.$bounds['max'].'px)';
            $css.='@media screen and '.$query.'{'.self::rule($width,$settings['preserve_collapsed']).'}';
        }
        if(''===$css) return;
        wp_register_style('nwzac-admin-menu-width',false,[],\NIBWOZ\AdminControl\VERSION);
        wp_enqueue_style('nwzac-admin-menu-width');
        wp_add_inline_style('nwzac-admin-menu-width',$css);
    }

}
