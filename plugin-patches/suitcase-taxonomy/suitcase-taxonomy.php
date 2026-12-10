<?php
/**
 * Plugin Name: スーツケースえらび 掛け算タクソノミー
 * Description: スーツケースえらびの掛け算の軸（サイズ・泊数・行き先/場面・使う人・用途・色・デザイン・開き方・素材・機能・こだわり）をカスタムタクソノミーとして登録する。記事が少ない一覧ページは検索に出さない（noindex）。一覧ページに見出し・説明文・meta description・OGP画像を出す。掛け算の絞り込み（[suitcase_finder]）。
 * Version:     1.1.0
 * Author:      Keys
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SUITCASE_TAX_VERSION', '1.1.0' );
// 一覧ページを検索に出す最小の記事数（これ未満は noindex,follow）
define( 'SUITCASE_TAX_MIN_INDEX', 3 );

require_once __DIR__ . '/includes/plugin-updater.php';
require_once __DIR__ . '/includes/finder.php';
require_once __DIR__ . '/includes/size-check.php';
add_action( 'init', function () {
	new Suitcase_Plugin_Updater(
		__FILE__,
		'https://raw.githubusercontent.com/yoshimucom-gif/wp-manager/main/plugin-host/api/plugin-update/suitcase-taxonomy'
	);
} );

/**
 * 軸の定義。キー＝タクソノミー名、slug＝URLの階層、hierarchical＝親子を持つか。
 */
function suitcase_tax_axes() {
	return array(
		'sc_size'     => array( 'label' => 'サイズ', 'slug' => 'size', 'hierarchical' => false ),
		'sc_nights'   => array( 'label' => '泊数', 'slug' => 'nights', 'hierarchical' => false ),
		'sc_scene'    => array( 'label' => '行き先・場面', 'slug' => 'scene', 'hierarchical' => false ),
		'sc_user'     => array( 'label' => '使う人', 'slug' => 'user', 'hierarchical' => false ),
		'sc_use'      => array( 'label' => '用途', 'slug' => 'use', 'hierarchical' => false ),
		'sc_color'    => array( 'label' => '色', 'slug' => 'color', 'hierarchical' => false ),
		'sc_design'   => array( 'label' => 'デザイン', 'slug' => 'design', 'hierarchical' => false ),
		'sc_opening'  => array( 'label' => '開き方', 'slug' => 'opening', 'hierarchical' => false ),
		'sc_material' => array( 'label' => '素材', 'slug' => 'material', 'hierarchical' => false ),
		'sc_feature'  => array( 'label' => '機能', 'slug' => 'feature', 'hierarchical' => false ),
		'sc_spec'     => array( 'label' => 'こだわり', 'slug' => 'spec', 'hierarchical' => false ),
	);
}

add_action( 'init', function () {
	foreach ( suitcase_tax_axes() as $tax => $a ) {
		register_taxonomy( $tax, array( 'post' ), array(
			'labels'            => array(
				'name'          => $a['label'],
				'singular_name' => $a['label'],
				'search_items'  => $a['label'] . 'を検索',
				'all_items'     => 'すべての' . $a['label'],
				'edit_item'     => $a['label'] . 'を編集',
				'add_new_item'  => $a['label'] . 'を追加',
				'menu_name'     => $a['label'],
			),
			'public'            => true,
			'hierarchical'      => $a['hierarchical'],
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rest_base'         => $a['slug'],
			'rewrite'           => array( 'slug' => $a['slug'], 'with_front' => false, 'hierarchical' => $a['hierarchical'] ),
		) );
	}
}, 5 );

// 有効化時にパーマリンクの規則を作り直す（一覧ページが404にならないように）
register_activation_hook( __FILE__, function () {
	foreach ( suitcase_tax_axes() as $tax => $a ) {
		register_taxonomy( $tax, array( 'post' ), array(
			'public'       => true,
			'hierarchical' => $a['hierarchical'],
			'rewrite'      => array( 'slug' => $a['slug'], 'with_front' => false, 'hierarchical' => $a['hierarchical'] ),
		) );
	}
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/**
 * 記事が少ない一覧ページは検索に出さない。中身の薄いページを量産しないため。
 */
// 999: 後から noindex が外れる（どこかの wp_robots フィルタ）ので、最後に当てる（2026-12-09 実測: 記事1本の一覧が follow だけで出ていた）
add_filter( 'wp_robots', function ( $robots ) {
	if ( ! is_tax( array_keys( suitcase_tax_axes() ) ) ) {
		return $robots;
	}
	$term = get_queried_object();
	if ( $term && isset( $term->count ) && (int) $term->count < SUITCASE_TAX_MIN_INDEX ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
}, 999 );

/**
 * サイトマップ（WP標準）からも、記事が少ない一覧ページを外す。
 */
add_filter( 'wp_sitemaps_taxonomies_query_args', function ( $args, $taxonomy ) {
	if ( array_key_exists( $taxonomy, suitcase_tax_axes() ) ) {
		$ids = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true, 'fields' => 'id=>count' ) );
		$keep = array();
		if ( ! is_wp_error( $ids ) ) {
			foreach ( $ids as $id => $count ) {
				if ( (int) $count >= SUITCASE_TAX_MIN_INDEX ) {
					$keep[] = (int) $id;
				}
			}
		}
		$args['include'] = $keep ? $keep : array( 0 );
	}
	return $args;
}, 10, 2 );

/* ------------------------------------------------------------------
 * 一覧ページの見出し・説明文・SEO
 * re:Diver はカテゴリにしか見出しと説明文を出さない（Archive.php は is_category() だけ）。
 * 掛け算の一覧ページも、カテゴリと同じ見た目・同じSEOにそろえる。
 *   見出し       … タームメタ suitcase_title（無ければターム名）
 *   説明文       … タームの description（meta description・OGP にも使う）
 *   画像         … タームメタ media_id（カテゴリ画像と同じキー。OGP画像に使う）
 * ------------------------------------------------------------------ */

function suitcase_tax_current_term() {
	if ( ! is_tax( array_keys( suitcase_tax_axes() ) ) ) {
		return null;
	}
	$t = get_queried_object();
	return ( $t instanceof WP_Term ) ? $t : null;
}

function suitcase_tax_heading( $term ) {
	if ( function_exists( 'suitcase_finder_is_multi' ) && suitcase_finder_is_multi() ) {
		return suitcase_finder_multi_heading();
	}
	$h = trim( (string) get_term_meta( $term->term_id, 'suitcase_title', true ) );
	return $h !== '' ? $h : $term->name;
}

// カテゴリと同じ位置（diver_archive_main の優先度8）に、同じ class で見出しと説明文を出す
add_action( 'diver_archive_main', function () {
	$term = suitcase_tax_current_term();
	if ( ! $term ) {
		return;
	}
	echo '<div class="archive-title-container has-gap-column:10">';
	echo "<h1 class='archive-title-container-title is-margin:0'>" . esc_html( suitcase_tax_heading( $term ) ) . '</h1>';
	if ( trim( $term->description ) !== '' && ! suitcase_finder_is_multi() ) {
		echo "<div class='archive-title-container-description is-font-size:m'>" . wp_kses_post( nl2br( $term->description ) ) . '</div>';
	}
	echo '</div>';
}, 8 );

// <title>
add_filter( 'document_title_parts', function ( $parts ) {
	$term = suitcase_tax_current_term();
	if ( $term ) {
		$parts['title'] = suitcase_tax_heading( $term );
	}
	return $parts;
}, 20 );

// meta description（テーマはカテゴリ以外の一覧に出さない）
add_filter( 'custom_post_description', function ( $desc ) {
	$term = suitcase_tax_current_term();
	if ( $term && trim( $term->description ) !== '' && ! suitcase_finder_is_multi() ) {
		return $term->description;
	}
	return $desc;
} );

// canonical（2ページ目以降はそのページ自身）
add_filter( 'custom_meta_canonical', function ( $url ) {
	$term = suitcase_tax_current_term();
	if ( ! $term ) {
		return $url;
	}
	if ( suitcase_finder_is_multi() ) {
		return '';   // 掛け算の結果ページは noindex。1軸の一覧へ寄せない
	}
	$link  = get_term_link( $term );
	$paged = (int) get_query_var( 'paged' );
	if ( $paged > 1 ) {
		$link = trailingslashit( $link ) . user_trailingslashit( 'page/' . $paged, 'paged' );
	}
	return is_wp_error( $link ) ? $url : $link;
} );

// OGP（説明・URL・画像）。カテゴリもテーマ既定の screenshot.png になるので、カテゴリ画像に差し替える
add_filter( 'diver_ogp_data', function ( $args ) {
	$term = suitcase_tax_current_term();
	if ( ! $term && is_category() ) {
		$term = get_queried_object();
	}
	if ( ! ( $term instanceof WP_Term ) ) {
		return $args;
	}
	if ( is_tax() ) {
		$args['title'] = suitcase_tax_heading( $term ) . ' - ' . get_bloginfo( 'name' );
		if ( trim( $term->description ) !== '' && ! suitcase_finder_is_multi() ) {
			$args['description'] = $term->description;
		}
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			$args['url'] = $link;
		}
	}
	$mid = (int) get_term_meta( $term->term_id, 'media_id', true );
	if ( $mid && ( $src = wp_get_attachment_image_src( $mid, 'full' ) ) ) {
		$args['image'] = $src[0];
	}
	return $args;
} );
