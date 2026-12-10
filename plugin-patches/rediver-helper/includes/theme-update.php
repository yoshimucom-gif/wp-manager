<?php
/**
 * 親テーマ re:Diver の即時更新（1.14.0）: POST /wp-json/rdh/v1/theme-update  {dry_run}
 *
 * re:Diver は更新確認（plugin-update-checker）を「管理画面かつ管理者」のときにしか組み立てない。
 * REST からは更新が見えず、/wp/v2/themes にも更新の口が無い。
 * ここでは、テーマ自身の更新確認を管理画面と同じ条件で一度だけ組み立て、確認をやり直してから
 * 親テーマだけを Theme_Upgrader で更新する。子テーマ（rediver-child）には触らない。
 */
if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function () {
    register_rest_route(RDH_NS, '/theme-update', [
        'methods'             => 'POST',
        'permission_callback' => function () { return current_user_can('update_themes'); },
        'callback'            => 'rdh_theme_update',
    ]);
});

/** テーマの更新確認（PUC）のインスタンスを、フックに登録された callback から拾う */
function rdh_find_theme_checker($slug) {
    global $wp_filter;
    foreach (['site_transient_update_themes', 'pre_set_site_transient_update_themes'] as $hook) {
        if (empty($wp_filter[$hook])) continue;
        foreach ($wp_filter[$hook]->callbacks as $cbs) {
            foreach ($cbs as $cb) {
                $fn = $cb['function'];
                if (!is_array($fn) || !is_object($fn[0])) continue;
                $o = $fn[0];
                if (method_exists($o, 'checkForUpdates') && method_exists($o, 'getUpdate')
                    && stripos(get_class($o), 'Theme') !== false) {
                    return $o;   // テーマの更新確認は re:Diver の1つだけ
                }
            }
        }
    }
    return null;
}

function rdh_theme_update(WP_REST_Request $req) {
    $slug    = get_template();               // 親テーマ（rediver）
    $dry_run = rest_sanitize_boolean($req->get_param('dry_run'));
    $theme   = wp_get_theme($slug);
    if (!$theme->exists()) {
        return new WP_Error('rdh_no_theme', '親テーマが見つからない: ' . $slug, ['status' => 404]);
    }
    $before      = $theme->get('Version');
    $stylesheet  = get_stylesheet();

    $checker = rdh_find_theme_checker($slug);
    if (!$checker) {
        // テーマの更新確認は is_admin() のときだけ組み立てられる。管理画面の「更新」画面と同じ状態にして一度だけ呼ぶ
        $init = $GLOBALS['initialize'] ?? null;
        if (!is_object($init) || !method_exists($init, 'update_checker')) {
            return new WP_Error('rdh_no_checker', 'テーマの更新確認を起動できない（テーマの作りが想定と違う）', ['status' => 500]);
        }
        require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
        require_once ABSPATH . 'wp-admin/includes/screen.php';
        $prev = $GLOBALS['current_screen'] ?? null;
        $GLOBALS['current_screen'] = WP_Screen::get('update-core');
        try {
            $m = new ReflectionMethod($init, 'update_checker');
            $m->setAccessible(true);
            $m->invoke($init);
        } catch (Throwable $e) {
            $GLOBALS['current_screen'] = $prev;
            return new WP_Error('rdh_checker_fail', 'テーマの更新確認の起動に失敗: ' . $e->getMessage(), ['status' => 500]);
        }
        $GLOBALS['current_screen'] = $prev;
        $checker = rdh_find_theme_checker($slug);
        if (!$checker) {
            return new WP_Error('rdh_no_checker', 'テーマの更新確認が登録されなかった', ['status' => 500]);
        }
    }

    $checker->checkForUpdates();
    $update    = $checker->getUpdate();
    $available = $update ? (string) $update->version : '';

    $base = ['ok' => true, 'theme' => $slug, 'version_before' => $before, 'available' => $available];
    if (!$update || version_compare($available, $before, '<=')) {
        return $base + ['updated' => false, 'note' => '配信版との差がない'];
    }
    if ($dry_run) {
        return $base + ['updated' => false, 'dry_run' => true];
    }

    // WP標準の更新情報に、テーマ自身の更新確認が差し込む（フィルタ経由）
    delete_site_transient('update_themes');
    wp_update_themes();

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    require_once ABSPATH . 'wp-admin/includes/theme.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    $skin = new Automatic_Upgrader_Skin();
    $up   = new Theme_Upgrader($skin);
    $res  = $up->upgrade($slug);

    wp_clean_themes_cache(false);
    $after = wp_get_theme($slug)->get('Version');
    return [
        'ok'               => $res === true,
        'updated'          => $res === true && version_compare($after, $before, '>'),
        'theme'            => $slug,
        'version_before'   => $before,
        'version_after'    => $after,
        'available'        => $available,
        'stylesheet_kept'  => get_stylesheet() === $stylesheet,
        'error'            => is_wp_error($res) ? $res->get_error_message() : ($res === true ? null : 'upgrade returned ' . var_export($res, true)),
        'messages'         => array_slice(array_map('wp_strip_all_tags', (array) $skin->get_upgrade_messages()), -8),
    ];
}
