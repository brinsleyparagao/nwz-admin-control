<?php
namespace NIBWOZ\AdminControl\Modules;
use NIBWOZ\AdminControl\Core;
if (!defined('ABSPATH')) { exit; }

/** Visual menu rules only. WordPress capabilities are never changed. */
final class AdminMenuControl {
    public const ROLES = ['administrator'=>'Administrator','editor'=>'Editor','author'=>'Author','contributor'=>'Contributor','subscriber'=>'Subscriber','default'=>'Other roles'];
    public const LEFT = ['dashboard'=>'Dashboard','posts'=>'Posts','media'=>'Media','pages'=>'Pages','comments'=>'Comments','appearance'=>'Appearance','plugins'=>'Plugins','users'=>'Users','tools'=>'Tools','settings'=>'Settings'];
    public const TOP = ['wp-logo'=>'WordPress logo','site-name'=>'Site name','updates'=>'Updates','comments'=>'Comments','new-content'=>'New content','my-account'=>'My account'];

    /** @return array<string,string> */
    public static function role_labels(): array {
        return [
            'administrator' => __('Administrator', 'nibwoz-admin-control'),
            'editor' => __('Editor', 'nibwoz-admin-control'),
            'author' => __('Author', 'nibwoz-admin-control'),
            'contributor' => __('Contributor', 'nibwoz-admin-control'),
            'subscriber' => __('Subscriber', 'nibwoz-admin-control'),
            'default' => __('Other roles', 'nibwoz-admin-control'),
        ];
    }

    /** @return array<string,string> */
    public static function left_labels(): array {
        return [
            'dashboard' => __('Dashboard', 'nibwoz-admin-control'),
            'posts' => __('Posts', 'nibwoz-admin-control'),
            'media' => __('Media', 'nibwoz-admin-control'),
            'pages' => __('Pages', 'nibwoz-admin-control'),
            'comments' => __('Comments', 'nibwoz-admin-control'),
            'appearance' => __('Appearance', 'nibwoz-admin-control'),
            'plugins' => __('Plugins', 'nibwoz-admin-control'),
            'users' => __('Users', 'nibwoz-admin-control'),
            'tools' => __('Tools', 'nibwoz-admin-control'),
            'settings' => __('Settings', 'nibwoz-admin-control'),
        ];
    }

    /** @return array<string,string> */
    public static function top_labels(): array {
        return [
            'wp-logo' => __('WordPress logo', 'nibwoz-admin-control'),
            'site-name' => __('Site name', 'nibwoz-admin-control'),
            'updates' => __('Updates', 'nibwoz-admin-control'),
            'comments' => __('Comments', 'nibwoz-admin-control'),
            'new-content' => __('New content', 'nibwoz-admin-control'),
            'my-account' => __('My account', 'nibwoz-admin-control'),
        ];
    }
    private const LEFT_SLUGS = ['dashboard'=>'index.php','posts'=>'edit.php','media'=>'upload.php','pages'=>'edit.php?post_type=page','comments'=>'edit-comments.php','appearance'=>'themes.php','plugins'=>'plugins.php','users'=>'users.php','tools'=>'tools.php','settings'=>'options-general.php'];

    public static function defaults(): array {
        $left_all=array_fill_keys(array_keys(self::LEFT),false);
        $top=['wp-logo'=>false,'site-name'=>true,'updates'=>false,'comments'=>false,'new-content'=>false,'my-account'=>true];
        $roles=[];
        foreach (self::ROLES as $role=>$label) {
            $left=$left_all;
            $role_top=$top;
            if ('editor'===$role) {
                foreach (['dashboard','posts','media','pages','comments'] as $key) $left[$key]=true;
                $role_top['comments']=true;
                $role_top['new-content']=true;
            } elseif ('author'===$role) {
                foreach (['dashboard','posts','media'] as $key) $left[$key]=true;
                $role_top['new-content']=true;
            } elseif ('contributor'===$role) {
                $left['dashboard']=true;
                $left['posts']=true;
                $role_top['new-content']=true;
            } elseif ('subscriber'===$role || 'default'===$role) {
                $left['dashboard']=true;
            } else {
                $left=array_fill_keys(array_keys(self::LEFT),true);
                $role_top=array_fill_keys(array_keys(self::TOP),true);
            }
            $roles[$role]=['show_all'=>'administrator'===$role,'left_menu'=>$left,'top_menu'=>$role_top,'submenus'=>[],'custom_left'=>[],'custom_top'=>[]];
        }
        return $roles;
    }

    public static function debug_enabled(): bool {
        $stored=get_option(Core::option_name('admin_menu_control'),[]);
        return is_array($stored) && !empty($stored['debug']);
    }

    private static function debug_log(string $message): void {
        if (!self::debug_enabled() || !is_user_logged_in()) return;
        $message=wp_strip_all_tags($message);
        $message=preg_replace('/[\r\n\t]+/',' ',$message);
        error_log('[NIBWOZ Admin Control] '.$message); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Opt-in diagnostics switch for administrators; off by default.
    }

    public static function debug_role(): void {
        if (!self::debug_enabled() || !is_user_logged_in()) return;
        $user=wp_get_current_user();
        $roles=$user && is_array($user->roles)?implode(', ',array_map('sanitize_key',$user->roles)):'(no role)';
        self::debug_log('ROLES | roles='.$roles.' | applied role='.self::effective_role());
    }

    public static function debug_left_menu(): void {
        if (!self::debug_enabled() || !is_user_logged_in()) return;
        global $menu, $submenu;
        self::debug_log('===== MENU LATERAL =====');
        if (is_array($menu)) foreach ($menu as $item) {
            if (!is_array($item)) continue;
            $title=isset($item[0])?wp_strip_all_tags((string)$item[0]):'';
            $slug=isset($item[2])?(string)$item[2]:'';
            if ($slug!=='') self::debug_log('MENU | title='.$title.' | slug='.$slug);
        }
        if (is_array($submenu)) foreach ($submenu as $parent=>$items) {
            if (!is_array($items)) continue;
            foreach ($items as $item) {
                if (!is_array($item)) continue;
                $title=isset($item[0])?wp_strip_all_tags((string)$item[0]):'';
                $slug=isset($item[2])?(string)$item[2]:'';
                if ($slug!=='') self::debug_log('SUBMENU | pai='.$parent.' | title='.$title.' | slug='.$slug);
            }
        }
    }

    public static function debug_top_menu($bar): void {
        if (!self::debug_enabled() || !is_user_logged_in() || !is_object($bar) || !method_exists($bar,'get_nodes')) return;
        self::debug_log('===== BARRA SUPERIOR =====');
        foreach ((array)$bar->get_nodes() as $node) {
            if (!is_object($node) || empty($node->id)) continue;
            $title=isset($node->title)?wp_strip_all_tags((string)$node->title):'';
            $parent=!empty($node->parent)?(string)$node->parent:'(raiz)';
            self::debug_log('NODE | id='.$node->id.' | parent='.$parent.' | title='.$title);
        }
    }

    public static function settings(): array {
        $stored=get_option(Core::option_name('admin_menu_control'),[]);
        $defaults=self::defaults();
        if (!is_array($stored)) return $defaults;
        return self::sanitize($stored['roles']??[]);
    }

    /** Accept slug=show or slug=hide, one rule per line. */
    private static function rules($input, bool $submenu): array {
        if (is_array($input)) {
            $lines=[];
            foreach ($input as $slug=>$visible) $lines[]=(string)$slug.'='.($visible?'show':'hide');
        } else {
            $lines=preg_split('/\r\n|\r|\n/',is_scalar($input)?(string)$input:'');
        }
        $out=[];
        foreach ($lines as $line) {
            if (!preg_match('/^(.*)=(show|hide)$/i',trim($line),$parts)) continue;
            $slug=trim($parts[1]);
            $value=strtolower($parts[2]);
            if (strlen($slug)>200) continue;
            // Slugs may contain query strings; reject whitespace, control characters and markup.
            if ($slug==='' || preg_match('/[\s<>\x00-\x1f]/',$slug)) continue;
            if ($submenu) {
                $pair=explode('|',$slug);
                if (count($pair)!==2 || $pair[0]==='' || $pair[1]==='') continue;
            } elseif (str_contains($slug,'|')) continue;
            $out[$slug]='show'===$value;
        }
        return $out;
    }

    public static function rules_text(array $rules): string {
        $lines=[];
        foreach ($rules as $slug=>$visible) $lines[]=$slug.'='.($visible?'show':'hide');
        return implode("\n",$lines);
    }

    public static function sanitize($input): array {
        $defaults=self::defaults();
        if (!is_array($input)) return $defaults;
        foreach ($defaults as $role=>&$config) {
            if (!isset($input[$role]) || !is_array($input[$role])) continue;
            $posted=$input[$role];
            $config['show_all']=isset($posted['show_all']) && ('1'===(string)$posted['show_all'] || true===$posted['show_all']);
            foreach (['left_menu','top_menu'] as $group) {
                $values=isset($posted[$group]) && is_array($posted[$group])?$posted[$group]:[];
                foreach ($config[$group] as $key=>$default) $config[$group][$key]=isset($values[$key]) && ('1'===(string)$values[$key] || true===$values[$key]);
            }
            foreach (['submenus','custom_left','custom_top'] as $group) {
                $config[$group]=self::rules($posted[$group]??'', 'submenus'===$group);
            }
        }
        unset($config);
        return $defaults;
    }

    /** Disabled/missing comment controls must never overwrite personal menu choices. */
    public static function sanitize_for_save($input, bool $comments_disabled, array $present): array {
        $clean = self::sanitize($input);
        $previous = self::settings();
        foreach (self::ROLES as $role => $label) {
            foreach (['left_menu', 'top_menu'] as $group) {
                if ($comments_disabled || empty($present[$role][$group])) {
                    $clean[$role][$group]['comments'] = $previous[$role][$group]['comments'];
                }
            }
        }
        return $clean;
    }

    public static function boot(): void {
        add_action('admin_menu',[self::class,'left'],PHP_INT_MAX);
        add_action('admin_head',[self::class,'left'],PHP_INT_MAX);
        add_action('admin_bar_menu',[self::class,'top'],PHP_INT_MAX);
        if (self::debug_enabled()) {
            add_action('admin_init',[self::class,'debug_role'],1);
            add_action('admin_menu',[self::class,'debug_left_menu'],PHP_INT_MAX);
            add_action('admin_bar_menu',[self::class,'debug_top_menu'],PHP_INT_MAX-1);
        }
    }

    private static function effective_role(): string {
        if (!is_user_logged_in()) return 'default';
        $user=wp_get_current_user();
        $roles=$user && is_array($user->roles)?array_map('sanitize_key',$user->roles):[];
        foreach (['administrator','editor','author','contributor','subscriber'] as $role) {
            if (in_array($role,$roles,true)) return $role;
        }
        return 'default';
    }

    private static function active_rules(): ?array {
        $settings=self::settings();
        $rules=$settings[self::effective_role()];
        return $rules['show_all']?null:$rules;
    }

    public static function left(): void {
        $config=self::active_rules();
        if (null===$config) return;
        foreach (self::LEFT_SLUGS as $key=>$slug) if (!$config['left_menu'][$key]) remove_menu_page($slug);
        foreach ($config['custom_left'] as $slug=>$visible) if (!$visible) remove_menu_page($slug);
        foreach ($config['submenus'] as $compound=>$visible) {
            if (!$visible) {
                [$parent,$child]=explode('|',$compound,2);
                remove_submenu_page($parent,$child);
            }
        }
    }

    public static function top($bar): void {
        $config=self::active_rules();
        if (null===$config) return;
        foreach ($config['top_menu'] as $id=>$visible) if (!$visible) $bar->remove_node($id);
        foreach ($config['custom_top'] as $id=>$visible) if (!$visible) $bar->remove_node($id);
    }
}
