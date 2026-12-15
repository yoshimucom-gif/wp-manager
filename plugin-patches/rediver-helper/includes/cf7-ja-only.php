<?php
/**
 * Contact Form 7 で日本語の送信だけを受け付ける（1.15.0）
 *
 * ── なぜ要るか（2026-12-16 吉村さん「日本語しか受け付けないにしろよ」）
 * life-mikata.com のお問い合わせに、ロシア語のカジノ勧誘が繰り返し届いた。
 * 国内の読者向けのサイトなので、日本語で書かれていない送信は受け付けなくてよい。
 *
 * ── 判定
 * - 複数行の入力欄（お問い合わせ内容）: ひらがな・カタカナが1字もなければ断る。
 *   漢字だけでは通さない（中国語のスパムが通ってしまうため）。
 * - 名前の欄（name に "name" を含む1行入力）: 漢字・ひらがな・カタカナが1字もなければ断る。
 *   名前は漢字だけで書く人がいるので、かなは求めない。
 * - 空欄は判定しない（必須かどうかは CF7 自身の検査に任せる）。
 * 入力欄の下にエラーを出すので、正規の読者は書き直せる。メールは送られない。
 *
 * ── 有効にする（サイトごと・既定はオフ）
 *   POST /wp-json/rdh/v1/option/rdh_cf7_ja_only  {"value":"1"}
 * 文言を変えるときは option rdh_cf7_ja_only_msg に文字列を入れる。
 */

if (!defined('ABSPATH')) exit;

/*
 * 🚨 \p{Hiragana} / \p{Katakana} は使わない（1.15.1）。
 * 新しい PCRE2 は文字種を Script_Extensions で判定するため、「。」「、」「，」「・」まで
 * かなに数える。句読点だけ持つ中国語の文が通ってしまった（2026-12-16 本番で実測）。
 * 範囲を直接書く。
 */
// ひらがな・カタカナ（長音「ー」含む）・半角カナ
define('RDH_CF7_KANA_RE', '/[\x{3041}-\x{3096}\x{30A1}-\x{30FA}\x{30FC}\x{FF66}-\x{FF9D}]/u');
// かな＋漢字（CJK統合漢字・拡張A・互換・々）
define('RDH_CF7_JA_RE', '/[\x{3041}-\x{3096}\x{30A1}-\x{30FA}\x{30FC}\x{FF66}-\x{FF9D}\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}\x{F900}-\x{FAFF}\x{3005}]/u');

function rdh_cf7_ja_only_msg() {
    $m = trim((string) get_option('rdh_cf7_ja_only_msg', ''));
    return $m !== '' ? $m : '日本語でご記入ください。';
}

function rdh_cf7_ja_value($tag) {
    $name = is_object($tag) ? $tag->name : '';
    if ($name === '' || !isset($_POST[$name])) return '';
    $v = $_POST[$name];
    if (is_array($v)) $v = implode(' ', $v);
    return trim(wp_unslash((string) $v));
}

add_filter('wpcf7_validate_textarea', 'rdh_cf7_ja_only_textarea', 30, 2);
add_filter('wpcf7_validate_textarea*', 'rdh_cf7_ja_only_textarea', 30, 2);
function rdh_cf7_ja_only_textarea($result, $tag) {
    if (!rdh_flag_on(get_option('rdh_cf7_ja_only', ''))) return $result;
    $v = rdh_cf7_ja_value($tag);
    if ($v === '') return $result;
    if (!preg_match(RDH_CF7_KANA_RE, $v)) {
        $result->invalidate($tag, rdh_cf7_ja_only_msg());
    }
    return $result;
}

add_filter('wpcf7_validate_text', 'rdh_cf7_ja_only_name', 30, 2);
add_filter('wpcf7_validate_text*', 'rdh_cf7_ja_only_name', 30, 2);
function rdh_cf7_ja_only_name($result, $tag) {
    if (!rdh_flag_on(get_option('rdh_cf7_ja_only', ''))) return $result;
    if (!is_object($tag) || stripos($tag->name, 'name') === false) return $result;
    $v = rdh_cf7_ja_value($tag);
    if ($v === '') return $result;
    if (!preg_match(RDH_CF7_JA_RE, $v)) {
        $result->invalidate($tag, rdh_cf7_ja_only_msg());
    }
    return $result;
}
