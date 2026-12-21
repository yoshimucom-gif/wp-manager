<?php
/**
 * 見出しの「変な改行」を直す（re:Diver 0.7.3 で入った text-wrap:balance を外す）
 *
 * ── 原因（2026-12-21 実測）
 * re:Diver 0.7.3 から、body に `has-natural-linebreak` クラスが付き、
 * テーマの CSS が次を当てるようになった:
 *   :where(.has-natural-linebreak) :where(h1,h2,h3,h4,h5,h6){ text-wrap:balance }
 *
 * balance は「2行以上になったとき、各行の長さを揃える」挙動。
 * 英語では読みやすくなるが、日本語の見出しでは
 * **1行目にまだ入る幅が残っているのに改行する**ため、
 * 「意図的に改行したように見える」不自然な位置で折れる。
 *
 *   例: 巻きポカの使い方｜足首用と
 *       手首用のサイズと温熱シートの交換      ← 1行目に空きがあるのに折れている
 *
 * balance を外すと1行目が端まで埋まり、「入らないから折れた」形になる。
 *
 * ひやぽかLAB（karada-thermo.com）の公開278本で実測:
 *   balance あり … 1行122本 / 2行156本。2行のうち86本が1行目に空きを残して改行
 *   balance なし … 1行122本 / 2行156本。どれも1行目が端まで埋まる
 * 行数は変わらない。変わるのは折る位置だけ。
 *
 * ── 0.7.2 のサイトには has-natural-linebreak が無い
 * テーマを 0.7.3 に上げたサイトだけで起きる。先に上げた2サイト
 * （karada-thermo.com・kaguashi.com）で出た。
 *
 * ── 設定
 * option rdh_heading_wrap:
 *   ""（未設定）/ "auto" … balance を外す（既定）
 *   "balance"            … テーマのまま（何もしない）
 *
 *   POST /wp-json/rdh/v1/option/rdh_heading_wrap  {"value":"balance"}
 *
 * コードから止めるときは:
 *   add_filter('rdh_heading_wrap_fix', '__return_false');
 */

if (!defined('ABSPATH')) exit;

add_action('wp_head', function () {
    if (is_admin()) return;
    if (!apply_filters('rdh_heading_wrap_fix', true)) return;

    $mode = strtolower(trim((string) get_option('rdh_heading_wrap', '')));
    if ($mode === 'balance') return;   // テーマのままにする

    // テーマ本体より後に出す（wp_head の優先度で担保）。
    // :where() は詳細度0なので、同じ形で上書きすると後勝ちになる。
    $css = ':where(.has-natural-linebreak) :where(h1,h2,h3,h4,h5,h6),'
         . 'h1.single-post-title,.single-title,.entry-title,'
         . '.archive-title,.page-title{'
         . 'text-wrap:wrap;'
         . 'text-wrap-style:auto;'
         . '}';

    echo "\n<style id=\"rdh-heading-wrap\">" . $css . "</style>\n";
}, 100);
