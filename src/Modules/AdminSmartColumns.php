<?php
namespace NIBWOZ\AdminControl\Modules;
use NIBWOZ\AdminControl\Core;
if (!defined('ABSPATH')) { exit; }

final class AdminSmartColumns {
    public const NATIVE = ['author'=>'Author','categories'=>'Categories','tags'=>'Tags','comments'=>'Comments','date'=>'Date'];

    /** @return array<string,string> Column key => translated label. */
    public static function native_labels(): array {
        return [
            'author' => __('Author', 'nibwoz-admin-control'),
            'categories' => __('Categories', 'nibwoz-admin-control'),
            'tags' => __('Tags', 'nibwoz-admin-control'),
            'comments' => __('Comments', 'nibwoz-admin-control'),
            'date' => __('Date', 'nibwoz-admin-control'),
        ];
    }
    public const SEO = ['yoast'=>'Yoast SEO','rank_math'=>'Rank Math','seopress'=>'SEOPress'];

    public static function defaults(): array {
        return [
            'posts'=>true,'pages'=>true,'post_types'=>[],
            'dynamic_width'=>true,'title_min'=>280,'secondary_min'=>62,'secondary_max'=>190,'mobile_breakpoint'=>782,
            'native'=>['author'=>false,'categories'=>false,'tags'=>false,'comments'=>true,'date'=>false],
            'post'=>['author'=>'inherit','categories'=>'inherit','tags'=>'inherit','comments'=>'inherit','date'=>'inherit'],
            'page'=>['author'=>'inherit','comments'=>'inherit','date'=>'inherit'],
            'hide_seo'=>true,'seo'=>['yoast'=>true,'rank_math'=>true,'seopress'=>true],
            'hide_custom'=>false,'custom_ids'=>[],
        ];
    }

    public static function settings(): array {
        $stored=get_option(Core::option_name('admin_smart_columns'), []);
        if (!is_array($stored)) $stored=[];
        $defaults=self::defaults();
        $settings=array_merge($defaults,array_intersect_key($stored,$defaults));
        foreach(['native','post','page','seo'] as $group) {
            $values=isset($stored[$group]) && is_array($stored[$group]) ? $stored[$group] : [];
            $settings[$group]=array_merge($defaults[$group],array_intersect_key($values,$defaults[$group]));
        }
        return $settings;
    }

    private static function ids($raw, bool $post_types): array {
        if (!is_array($raw)) $raw=preg_split('/[\s,]+/',(string)$raw,-1,PREG_SPLIT_NO_EMPTY);
        $ids=[];
        foreach($raw as $id) {
            $pattern=$post_types?'/^[a-z0-9_-]+$/D':'/^[a-zA-Z0-9_-]+$/D';
            if (!is_string($id) || !preg_match($pattern,$id)) continue;
            if ($post_types && in_array($id,['post','page'],true)) continue;
            if (!$post_types && in_array($id,['cb','title'],true)) continue;
            $ids[]=$id;
        }
        return array_values(array_unique($ids));
    }

    public static function sanitize($input): array {
        $input=is_array($input)?$input:[];
        $out=self::defaults();
        foreach(['posts','pages','dynamic_width','hide_seo','hide_custom'] as $key) {
            $out[$key]=isset($input[$key]) && '1'===(string)$input[$key];
        }
        foreach(['title_min'=>[160,700],'secondary_min'=>[35,150],'secondary_max'=>[35,450],'mobile_breakpoint'=>[480,1600]] as $key=>$bounds) {
            $value=$input[$key]??$out[$key];
            $out[$key]=max($bounds[0],min($bounds[1],absint(is_scalar($value)?$value:$out[$key])));
        }
        $out['secondary_max']=max($out['secondary_min'],$out['secondary_max']);
        $out['post_types']=self::ids($input['post_types']??'',true);
        $out['custom_ids']=self::ids($input['custom_ids']??'',false);
        foreach(['native','seo'] as $group) {
            $values=isset($input[$group]) && is_array($input[$group])?$input[$group]:[];
            foreach($out[$group] as $key=>$default) $out[$group][$key]=isset($values[$key]) && '1'===(string)$values[$key];
        }
        foreach(['post','page'] as $group) {
            $values=isset($input[$group]) && is_array($input[$group])?$input[$group]:[];
            foreach($out[$group] as $key=>$default) {
                $value=$values[$key]??'inherit';
                $out[$group][$key]=in_array($value,['inherit','hide','show'],true)?$value:'inherit';
            }
        }
        return $out;
    }

    public static function boot(): void {
        $settings=self::settings();
        if (!empty($settings['posts'])) add_filter('manage_post_posts_columns',[self::class,'columns'],PHP_INT_MAX);
        if (!empty($settings['pages'])) add_filter('manage_page_posts_columns',[self::class,'columns'],PHP_INT_MAX);
        foreach((array)$settings['post_types'] as $post_type) {
            if (is_string($post_type) && preg_match('/^[a-z0-9_-]+$/D',$post_type)) {
                add_filter('manage_'.$post_type.'_posts_columns',[self::class,'columns'],PHP_INT_MAX);
            }
        }
        add_action('admin_enqueue_scripts',[self::class,'assets']);
    }

    private static function current_type(): ?string {
        if (!is_admin() || !function_exists('get_current_screen')) return null;
        $screen=get_current_screen();
        if (!$screen || 'edit'!==$screen->base) return null;
        $type=(string)$screen->post_type;
        $settings=self::settings();
        if ('post'===$type && $settings['posts']) return $type;
        if ('page'===$type && $settings['pages']) return $type;
        return in_array($type,(array)$settings['post_types'],true)?$type:null;
    }

    public static function columns($columns) {
        $type=self::current_type();
        if (null===$type || !is_array($columns)) return $columns;
        $settings=self::settings();
        foreach(array_keys($columns) as $id) {
            if (in_array($id,['cb','title'],true)) continue;
            $hide=!empty($settings['native'][$id]);
            if (isset($settings[$type][$id])) {
                if ('hide'===$settings[$type][$id]) $hide=true;
                if ('show'===$settings[$type][$id]) $hide=false;
            }
            if ($settings['hide_custom'] && in_array($id,(array)$settings['custom_ids'],true)) $hide=true;
            if ($settings['hide_seo']) {
                foreach(['yoast'=>'wpseo-','rank_math'=>'rank_math_','seopress'=>'seopress_'] as $group=>$prefix) {
                    if (!empty($settings['seo'][$group]) && str_starts_with((string)$id,$prefix)) $hide=true;
                }
            }
            if ($hide) unset($columns[$id]);
        }
        return $columns;
    }

    public static function assets($hook): void {
        if ('edit.php'!==$hook || null===self::current_type()) return;
        $settings=self::settings();
        $title=max(160,min(700,(int)$settings['title_min']));
        $secondary_min=max(35,min(150,(int)$settings['secondary_min']));
        $secondary_max=max($secondary_min,min(450,(int)$settings['secondary_max']));
        $mobile=max(480,min(1600,(int)$settings['mobile_breakpoint']));
        wp_register_style('nwzac-smart-columns',false,[],\NIBWOZ\AdminControl\VERSION);
        wp_enqueue_style('nwzac-smart-columns');
        $css='.wp-list-table.nwzac-asc-layout{table-layout:fixed;width:100%;max-width:100%;box-sizing:border-box;}'
            .'.wp-list-table.nwzac-asc-layout th,.wp-list-table.nwzac-asc-layout td{box-sizing:border-box;}'
            .'.wp-list-table.nwzac-asc-layout th.column-title,.wp-list-table.nwzac-asc-layout td.column-title{min-width:0;overflow-wrap:anywhere;}'
            .'.wp-list-table.nwzac-asc-layout th:not(.column-title):not(.check-column),.wp-list-table.nwzac-asc-layout td:not(.column-title):not(.check-column){overflow-wrap:anywhere;word-break:normal;}'
            .'.wp-list-table.nwzac-asc-layout th.check-column,.wp-list-table.nwzac-asc-layout td.check-column{width:2.2em;}'
            .'@media screen and (max-width:'.$mobile.'px){.wp-list-table.nwzac-asc-layout{table-layout:auto;min-width:0!important;}.wp-list-table.nwzac-asc-layout th.column-title,.wp-list-table.nwzac-asc-layout td.column-title{min-width:0;}}';
        wp_add_inline_style('nwzac-smart-columns',$css);
        wp_enqueue_script('nwzac-smart-columns',plugins_url('assets/smart-columns.js',\NIBWOZ\AdminControl\FILE),[],\NIBWOZ\AdminControl\VERSION,true);
        wp_add_inline_script('nwzac-smart-columns','window.nwzacSmartColumns='.wp_json_encode([
            'titleMin'=>$title,'secondaryMin'=>$secondary_min,'secondaryMax'=>$secondary_max,
            'mobile'=>$mobile,'dynamic'=>(bool)$settings['dynamic_width'],
        ]).';','before');
    }
}
