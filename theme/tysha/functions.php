<?php
/**
 * Tysha theme bootstrap.
 *
 * The theme is almost fully declarative (theme.json + HTML templates + patterns).
 * PHP is only used for things theme.json cannot do: WooCommerce support flags,
 * font preloading, block style variations and a small inlined stylesheet.
 *
 * @package Tysha
 */

defined( 'ABSPATH' ) || exit;

define( 'TYSHA_VERSION', '0.2.0' );

/**
 * Theme supports and text domain.
 */
function tysha_setup() {
	load_theme_textdomain( 'tysha', get_template_directory() . '/languages' );

	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	add_editor_style( 'assets/css/theme.css' );
}
add_action( 'after_setup_theme', 'tysha_setup' );

/**
 * Front-end stylesheet.
 *
 * Registering the file path lets WordPress inline it (wp_maybe_inline_styles)
 * instead of issuing an extra render-blocking request.
 */
function tysha_enqueue_assets() {
	$path = get_theme_file_path( 'assets/css/theme.css' );

	wp_enqueue_style(
		'tysha',
		get_theme_file_uri( 'assets/css/theme.css' ),
		array(),
		TYSHA_VERSION . '-' . (string) filemtime( $path )
	);
	wp_style_add_data( 'tysha', 'path', $path );
}
add_action( 'wp_enqueue_scripts', 'tysha_enqueue_assets' );

/**
 * Raise the inline-style budget so the theme stylesheet and small block styles are inlined
 * (fewer render-blocking requests; the HTML grows by a few KB gzipped).
 *
 * @param int $limit Total bytes of styles WordPress may inline.
 * @return int
 */
function tysha_inline_styles_limit( $limit ) {
	return max( (int) $limit, 120000 );
}
add_filter( 'styles_inline_size_limit', 'tysha_inline_styles_limit' );

/**
 * Preload the two Cyrillic font files used above the fold (LCP text).
 */
function tysha_preload_fonts() {
	$fonts = array( 'manrope-cyrillic.woff2', 'literata-cyrillic.woff2' );
	foreach ( $fonts as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_theme_file_uri( 'assets/fonts/' . $font ) )
		);
	}
}
add_action( 'wp_head', 'tysha_preload_fonts', 1 );

/**
 * Emoji detection script is not needed on a shop front-end.
 */
function tysha_disable_emoji() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
}
add_action( 'init', 'tysha_disable_emoji' );

/**
 * Block style variations used by the patterns.
 */
function tysha_register_block_styles() {
	register_block_style(
		'core/table',
		array(
			'name'  => 'tysha-guide',
			'label' => __( 'Brewing guide', 'tysha' ),
		)
	);
	register_block_style(
		'core/categories',
		array(
			'name'  => 'tysha-chips',
			'label' => __( 'Chips', 'tysha' ),
		)
	);
	register_block_style(
		'core/button',
		array(
			'name'  => 'tysha-ghost',
			'label' => __( 'Ghost', 'tysha' ),
		)
	);
	register_block_style(
		'core/list',
		array(
			'name'  => 'tysha-index',
			'label' => __( 'Numbered index', 'tysha' ),
		)
	);
}
add_action( 'init', 'tysha_register_block_styles' );

/**
 * Pattern category for the theme's own patterns.
 */
function tysha_register_pattern_category() {
	register_block_pattern_category(
		'tysha',
		array( 'label' => __( 'Tysha', 'tysha' ) )
	);
}
add_action( 'init', 'tysha_register_pattern_category' );

/**
 * Four products per row in classic loops (cross-sells, shortcodes).
 *
 * @return int
 */
function tysha_loop_columns() {
	return 4;
}
add_filter( 'loop_shop_columns', 'tysha_loop_columns' );

/**
 * URL of a product category by slug, with a safe fallback.
 *
 * Patterns use these helpers instead of hard-coded paths, so links keep
 * working when the site lives in a sub-directory (e.g. WordPress Playground).
 *
 * @param string $slug Product category slug.
 * @return string
 */
function tysha_term_url( $slug ) {
	$link = taxonomy_exists( 'product_cat' ) ? get_term_link( $slug, 'product_cat' ) : '';
	return is_string( $link ) && '' !== $link ? $link : tysha_shop_url();
}

/**
 * Shop (catalog) URL.
 *
 * @return string
 */
function tysha_shop_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		return wc_get_page_permalink( 'shop' );
	}
	return home_url( '/' );
}

/**
 * URL of a page by its path, falling back to the home page.
 *
 * @param string $path Page path, e.g. "delivery".
 * @return string
 */
function tysha_page_url( $path ) {
	$page = get_page_by_path( $path );
	return $page ? get_permalink( $page ) : home_url( '/' );
}

/**
 * URL of an image shipped with the theme.
 *
 * @param string $file File name inside assets/images.
 * @return string
 */
function tysha_image( $file ) {
	return get_theme_file_uri( 'assets/images/' . $file );
}

/**
 * Lighter front-end on pages built only from blocks.
 *
 * The home page, catalog and category archives use WooCommerce blocks only, so the
 * classic WooCommerce stylesheets (≈ 100 KB, render-blocking) are not needed there.
 * Product, cart, checkout and account pages keep them (gallery, classic checkout form).
 *
 * @param array $styles Stylesheets WooCommerce wants to enqueue.
 * @return array
 */
function tysha_trim_woocommerce_styles( $styles ) {
	if ( is_front_page() || ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) ) {
		return array();
	}
	return $styles;
}
add_filter( 'woocommerce_enqueue_styles', 'tysha_trim_woocommerce_styles' );

/**
 * Print jQuery in the footer on the front-end: nothing in the theme needs it in <head>,
 * and WooCommerce scripts that depend on it are footer scripts too.
 */
function tysha_jquery_to_footer() {
	/*
	 * Opt out with add_filter( 'tysha_scripts_in_footer', '__return_false' ) if a plugin prints
	 * inline scripts in <head> that expect jQuery to be loaded already.
	 */
	if ( is_admin() || is_customize_preview() || ! apply_filters( 'tysha_scripts_in_footer', true ) ) {
		return;
	}
	// WooCommerce's classic helpers (store notice, cookies) pull jQuery into <head>; move them too.
	foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate', 'wc-jquery-blockui', 'jquery-blockui', 'wc-js-cookie', 'js-cookie', 'woocommerce' ) as $handle ) {
		wp_scripts()->add_data( $handle, 'group', 1 );
	}
}
add_action( 'wp_enqueue_scripts', 'tysha_jquery_to_footer', 100 );

/**
 * Basic meta description when no SEO plugin is active.
 */
function tysha_meta_description() {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'AIOSEO\\Plugin\\AIOSEO' ) ) {
		return;
	}

	$description = '';
	if ( is_front_page() ) {
		$description = get_bloginfo( 'description' );
	} elseif ( is_singular() ) {
		$description = has_excerpt() ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( (string) get_post_field( 'post_content', get_queried_object_id() ) ), 28, '…' );
	} elseif ( is_tax() || is_category() ) {
		$description = term_description();
	}

	$description = trim( wp_strip_all_tags( (string) $description ) );
	if ( '' !== $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_html_excerpt( $description, 160, '…' ) ) );
	}
}
add_action( 'wp_head', 'tysha_meta_description', 2 );

/**
 * "Free delivery from" amount, read from the Nova Poshta shipping method settings,
 * so the theme never shows a number that differs from what checkout charges.
 *
 * @return float 0 when there is no free-delivery threshold.
 */
function tysha_free_shipping_from() {
	static $amount = null;
	if ( null !== $amount ) {
		return $amount;
	}
	$amount = 0.0;
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return $amount;
	}
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		foreach ( $zone['shipping_methods'] as $method ) {
			if ( 'uack_nova_poshta' !== $method->id || 'yes' !== $method->enabled ) {
				continue;
			}
			$value = (float) $method->get_option( 'free_from', 0 );
			if ( $value > 0 ) {
				$amount = $amount > 0 ? min( $amount, $value ) : $value;
			}
		}
	}
	return $amount;
}

/**
 * Amount as "1 200 ₴" in the store's number format.
 *
 * @param float $amount Amount.
 * @return string
 */
function tysha_money( $amount ) {
	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '₴';
	return number_format_i18n( $amount ) . ' ' . $symbol;
}
