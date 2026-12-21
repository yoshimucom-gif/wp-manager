<?php
/**
 * Plugin Name: 安全靴ノート 掛け算タクソノミー
 * Description: 安全靴ノートの掛け算の軸（ブランド・形・留め方・機能・先芯・素材・規格・足幅・サイズ・履く人・仕事/現場・色・デザイン・こだわり）をカスタムタクソノミーとして登録する。記事が少ない一覧ページは検索に出さない（noindex）。一覧ページに見出し・説明文・meta description・OGP画像を出す。掛け算の絞り込み（[anzen_finder]）。
 * Version:     1.0.0
 * Author:      Keys
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ANZEN_TAX_VERSION', '1.0.0' );
// 一覧ページを検索に出す最小の記事数（これ未満は noindex,follow）
define( 'ANZEN_TAX_MIN_INDEX', 3 );

require_once __DIR__ . '/includes/plugin-updater.php';
require_once __DIR__ . '/includes/finder.php';
add_action( 'init', function () {
	new Anzen_Plugin_Updater(
		__FILE__,
		'https://raw.githubusercontent.com/yoshimucom-gif/wp-manager/main/plugin-host/api/plugin-update/anzen-taxonomy'
	);
} );

/**
 * 軸の定義。キー＝タクソノミー名、slug＝URLの階層、hierarchical＝親子を持つか。
 */
function anzen_tax_axes() {
	return array(
		'az_brand'    => array( 'label' => 'ブランド', 'slug' => 'brand', 'hierarchical' => false ),
		'az_shape'    => array( 'label' => '形', 'slug' => 'shape', 'hierarchical' => false ),
		'az_closure'  => array( 'label' => '留め方', 'slug' => 'closure', 'hierarchical' => false ),
		'az_feature'  => array( 'label' => '機能', 'slug' => 'feature', 'hierarchical' => false ),
		'az_toecap'   => array( 'label' => '先芯', 'slug' => 'toecap', 'hierarchical' => false ),
		'az_material' => array( 'label' => '素材', 'slug' => 'material', 'hierarchical' => false ),
		'az_standard' => array( 'label' => '規格', 'slug' => 'standard', 'hierarchical' => false ),
		'az_width'    => array( 'label' => '足幅', 'slug' => 'width', 'hierarchical' => false ),
		'az_size'     => array( 'label' => 'サイズ', 'slug' => 'size', 'hierarchical' => false ),
		'az_user'     => array( 'label' => '履く人', 'slug' => 'user', 'hierarchical' => false ),
		'az_job'      => array( 'label' => '仕事・現場', 'slug' => 'job', 'hierarchical' => false ),
		'az_color'    => array( 'label' => '色', 'slug' => 'color', 'hierarchical' => false ),
		'az_design'   => array( 'label' => 'デザイン', 'slug' => 'design', 'hierarchical' => false ),
		'az_spec'     => array( 'label' => 'こだわり', 'slug' => 'spec', 'hierarchical' => false ),
	);
}

add_action( 'init', function () {
	foreach ( anzen_tax_axes() as $tax => $a ) {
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
	foreach ( anzen_tax_axes() as $tax => $a ) {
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
	if ( ! is_tax( array_keys( anzen_tax_axes() ) ) ) {
		return $robots;
	}
	$term = get_queried_object();
	if ( $term && isset( $term->count ) && (int) $term->count < ANZEN_TAX_MIN_INDEX ) {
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
	if ( array_key_exists( $taxonomy, anzen_tax_axes() ) ) {
		$ids = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true, 'fields' => 'id=>count' ) );
		$keep = array();
		if ( ! is_wp_error( $ids ) ) {
			foreach ( $ids as $id => $count ) {
				if ( (int) $count >= ANZEN_TAX_MIN_INDEX ) {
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
 *   見出し       … タームメタ anzen_title（無ければターム名）
 *   説明文       … タームの description（meta description・OGP にも使う）
 *   画像         … タームメタ media_id（カテゴリ画像と同じキー。OGP画像に使う）
 * ------------------------------------------------------------------ */

function anzen_tax_current_term() {
	if ( ! is_tax( array_keys( anzen_tax_axes() ) ) ) {
		return null;
	}
	$t = get_queried_object();
	return ( $t instanceof WP_Term ) ? $t : null;
}

function anzen_tax_heading( $term ) {
	if ( function_exists( 'anzen_finder_is_multi' ) && anzen_finder_is_multi() ) {
		return anzen_finder_multi_heading();
	}
	$h = trim( (string) get_term_meta( $term->term_id, 'anzen_title', true ) );
	return $h !== '' ? $h : $term->name;
}

// カテゴリと同じ位置（diver_archive_main の優先度8）に、同じ class で見出しと説明文を出す
add_action( 'diver_archive_main', function () {
	$term = anzen_tax_current_term();
	if ( ! $term ) {
		return;
	}
	echo '<div class="archive-title-container has-gap-column:10">';
	echo "<h1 class='archive-title-container-title is-margin:0'>" . esc_html( anzen_tax_heading( $term ) ) . '</h1>';
	if ( trim( $term->description ) !== '' && ! anzen_finder_is_multi() ) {
		echo "<div class='archive-title-container-description is-font-size:m'>" . wp_kses_post( nl2br( $term->description ) ) . '</div>';
	}
	echo '</div>';
}, 8 );

// <title>
add_filter( 'document_title_parts', function ( $parts ) {
	$term = anzen_tax_current_term();
	if ( $term ) {
		$parts['title'] = anzen_tax_heading( $term );
	}
	return $parts;
}, 20 );

// meta description（テーマはカテゴリ以外の一覧に出さない）
add_filter( 'custom_post_description', function ( $desc ) {
	$term = anzen_tax_current_term();
	if ( $term && trim( $term->description ) !== '' && ! anzen_finder_is_multi() ) {
		return $term->description;
	}
	return $desc;
} );

// canonical（2ページ目以降はそのページ自身）
add_filter( 'custom_meta_canonical', function ( $url ) {
	$term = anzen_tax_current_term();
	if ( ! $term ) {
		return $url;
	}
	if ( anzen_finder_is_multi() ) {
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
	$term = anzen_tax_current_term();
	if ( ! $term && is_category() ) {
		$term = get_queried_object();
	}
	if ( ! ( $term instanceof WP_Term ) ) {
		return $args;
	}
	if ( is_tax() ) {
		$args['title'] = anzen_tax_heading( $term ) . ' - ' . get_bloginfo( 'name' );
		if ( trim( $term->description ) !== '' && ! anzen_finder_is_multi() ) {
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
