<?php
/**
 * 記事ページの <title> からサイト名を外す（1.13.0・既定はオフ）
 *
 * ── なぜ要るか（2026-11-30 実測・ke-ys.co.jp）
 * WordPress は記事の <title> の末尾にサイト名を付ける。
 *   「Amazonビジネスは個人でも使える？対象になる人と屋号なしの可否 - Keys株式会社」
 * 検索結果に出る見出しの幅はおおむね32字相当（半角0.5字換算）で、
 * ke-ys.co.jp では「 - Keys株式会社」の7.5字が溢れ、
 * **318本中237本（75%）が尻切れ**になっていた。記事のタイトル自体が
 * 上限を超えていたのは1本だけで、原因はサイト名の付加だけだった。
 *
 * 尻切れたタイトルはクリックされない。実測では9位で表示202・クリック0、
 * 6.5位で表示351・クリック1（CTR 0.28%）という状態だった。
 *
 * ── 作り
 * document_title_parts から site と tagline を外す。WP は空の要素を落とすので、
 * 区切り（ - ）も一緒に消える。記事本文・DBには一切触らない。
 *
 * ── 有効にする（サイトごと・既定はオフ）
 *   投稿だけ外す:
 *     POST /wp-json/rdh/v1/option/rdh_title_site_name  {"value":"off"}
 *   投稿タイプを指定して外す:
 *     POST /wp-json/rdh/v1/option/rdh_title_site_name  {"value":{"post":"off","page":"off"}}
 *   戻す:
 *     POST /wp-json/rdh/v1/option/rdh_title_site_name  {"value":"","allow_empty":true}
 *
 * トップ・一覧・カテゴリは対象外（単一ページのときだけ効く）。
 * 会社サイトとしての見え方を変えたくない場合に、記事だけを対象にできる。
 *
 * 止めたいときは functions.php 等で:
 *   add_filter('rdh_title_site_name_fix', '__return_false');
 */

if (!defined('ABSPATH')) exit;

/**
 * 「外す」と読める値か。rdh_flag_on の逆で、明示的に off と書いたときだけ true。
 * 空文字・未設定は false（＝何もしない）にして、入れていないサイトに影響させない。
 */
function rdh_title_flag_off($v) {
    if ($v === false) return true;
    return in_array(strtolower(trim((string) $v)), ['off', 'no', 'false', 'hide'], true);
}

/**
 * オプションの値から、サイト名を外す投稿タイプの一覧を作る。
 * 文字列 "off" は投稿（post）だけ。配列なら値が off のキーを投稿タイプとして使う。
 * テストから直接呼べるよう関数にしておく。
 */
function rdh_title_drop_types($opt) {
    if (is_array($opt)) {
        $out = [];
        foreach ($opt as $type => $v) {
            if (rdh_title_flag_off($v)) $out[] = (string) $type;
        }
        return $out;
    }
    return rdh_title_flag_off($opt) ? ['post'] : [];
}

add_filter('document_title_parts', function ($parts) {
    if (!apply_filters('rdh_title_site_name_fix', true)) return $parts;

    $types = rdh_title_drop_types(get_option('rdh_title_site_name', ''));
    if (!$types) return $parts;
    if (!is_singular($types)) return $parts;

    // タイトルが空のときは外さない（サイト名しか出なくなるため）
    if (!isset($parts['title']) || trim((string) $parts['title']) === '') return $parts;

    unset($parts['site'], $parts['tagline']);
    return $parts;
}, 20);
