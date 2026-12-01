<?php
/**
 * Demo content importer for the "Тиша" store.
 *
 * Runs once from the Playground blueprint (runPHP step) after WordPress, WooCommerce,
 * the Tysha theme and UA Commerce Kit are installed. Safe to re-run: it exits if the
 * content already exists.
 *
 * Usage inside a WordPress context:
 *   require 'wp-load.php'; require 'demo/import.php';
 *
 * @package TyshaDemo
 */

defined( 'ABSPATH' ) || exit;

if ( get_option( 'tysha_demo_imported' ) ) {
	echo "Demo content already imported.\n";
	return;
}

if ( ! class_exists( 'WooCommerce' ) ) {
	echo "WooCommerce is not active.\n";
	return;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$tysha_dir = __DIR__;

/*
 * ---------------------------------------------------------------------------
 * 1. Site and store settings.
 * ---------------------------------------------------------------------------
 */
$tysha_options = array(
	'blogname'                                   => 'Тиша',
	'blogdescription'                            => 'Чайна крамниця',
	'permalink_structure'                        => '/%postname%/',
	'timezone_string'                            => 'Europe/Kyiv',
	'date_format'                                => 'd.m.Y',
	'woocommerce_currency'                       => 'UAH',
	'woocommerce_currency_pos'                   => 'right_space',
	'woocommerce_price_thousand_sep'             => ' ',
	'woocommerce_price_decimal_sep'              => ',',
	'woocommerce_price_num_decimals'             => '0',
	'woocommerce_default_country'                => 'UA:',
	'woocommerce_store_city'                     => 'Київ',
	'woocommerce_allowed_countries'              => 'specific',
	'woocommerce_specific_allowed_countries'     => array( 'UA' ),
	'woocommerce_ship_to_countries'              => '',
	'woocommerce_ship_to_destination'            => 'billing_only',
	'woocommerce_weight_unit'                    => 'kg',
	'woocommerce_calc_taxes'                     => 'no',
	'woocommerce_enable_reviews'                 => 'no',
	'woocommerce_enable_guest_checkout'          => 'yes',
	'woocommerce_enable_checkout_login_reminder' => 'no',
	'woocommerce_coming_soon'                    => 'no',
	'woocommerce_store_pages_only'               => 'no',
	'woocommerce_demo_store'                     => 'yes',
	'woocommerce_demo_store_notice'              => 'Демо-проєкт: товари не продаються, оплата працює в тестовому режимі.',
	'woocommerce_onboarding_profile'             => array( 'skipped' => true ),
	'woocommerce_task_list_hidden'               => 'yes',
	'woocommerce_task_list_complete'             => 'yes',
	'woocommerce_show_marketplace_suggestions'   => 'no',
	'woocommerce_allow_tracking'                 => 'no',
	'woocommerce_default_catalog_orderby'        => 'menu_order',
	'woocommerce_catalog_columns'                => 4,
	'woocommerce_thumbnail_cropping'             => '1:1',
	'woocommerce_cod_settings'                   => array(
		'enabled'            => 'yes',
		'title'              => 'Оплата при отриманні',
		'description'        => 'Накладений платіж у відділенні Нової Пошти.',
		'instructions'       => 'Оплатіть замовлення при отриманні у відділенні.',
		'enable_for_methods' => array(),
		'enable_for_virtual' => 'yes',
	),
	'woocommerce_gateway_order'                  => array(
		'uack_wayforpay' => 0,
		'cod'            => 1,
	),
	'woocommerce_bacs_settings'                  => array( 'enabled' => 'no' ),
	'woocommerce_cheque_settings'                => array( 'enabled' => 'no' ),
	'woocommerce_uack_wayforpay_settings'        => array(
		'enabled'          => 'yes',
		'title'            => 'Карткою онлайн (WayForPay)',
		'description'      => 'Visa, Mastercard, Apple Pay, Google Pay. У демо працює тестовий режим — гроші не списуються.',
		'testmode'         => 'yes',
		'merchant_account' => '',
		'secret_key'       => '',
		'merchant_domain'  => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
		'language'         => 'UA',
	),
	'uack_settings'                              => array(
		'np_api_key'         => '',
		'np_test_mode'       => 'yes',
		'np_sender_city_ref' => '',
		'simplify_checkout'  => 'yes',
		'crm_enabled'        => 'yes',
		'crm_api_key'        => '',
		'crm_source_id'      => '1',
		'crm_dry_run'        => 'yes',
	),
);
foreach ( $tysha_options as $tysha_key => $tysha_value ) {
	update_option( $tysha_key, $tysha_value );
}

/*
 * ---------------------------------------------------------------------------
 * 2. Clean default content.
 * ---------------------------------------------------------------------------
 */
foreach ( array( 'hello-world', 'sample-page', 'privacy-policy' ) as $tysha_slug ) {
	$tysha_post = get_page_by_path( $tysha_slug, OBJECT, array( 'post', 'page' ) );
	if ( $tysha_post ) {
		wp_delete_post( $tysha_post->ID, true );
	}
}

/*
 * ---------------------------------------------------------------------------
 * 3. Pages.
 * ---------------------------------------------------------------------------
 */

/**
 * Create or update a page.
 *
 * @param string $slug     Slug.
 * @param string $title    Title.
 * @param string $content  Block markup.
 * @param string $template Optional page template.
 * @return int Page id.
 */
function tysha_demo_page( $slug, $title, $content, $template = '' ) {
	$existing = get_page_by_path( $slug );
	$data     = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => $content,
	);
	if ( $existing ) {
		$data['ID'] = $existing->ID;
		$id         = wp_update_post( $data );
	} else {
		$id = wp_insert_post( $data );
	}
	if ( $template ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	return (int) $id;
}

/**
 * Point a WooCommerce page option to a page with the given slug/title/content.
 *
 * @param string      $option  WooCommerce page option (woocommerce_shop_page_id, …).
 * @param string      $slug    Slug.
 * @param string      $title   Title.
 * @param string|null $content Content (null keeps the existing one).
 */
function tysha_demo_wc_page( $option, $slug, $title, $content = null ) {
	$id   = (int) get_option( $option );
	$data = array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_name'   => $slug,
		'post_title'  => $title,
	);
	if ( null !== $content ) {
		$data['post_content'] = $content;
	}
	if ( $id && get_post( $id ) ) {
		$data['ID'] = $id;
		wp_update_post( $data );
	} else {
		$data['post_content'] = (string) $content;
		$id                   = wp_insert_post( $data );
		update_option( $option, $id );
	}
}

tysha_demo_wc_page( 'woocommerce_shop_page_id', 'catalog', 'Каталог' );
tysha_demo_wc_page( 'woocommerce_cart_page_id', 'cart', 'Кошик' );
// Classic checkout: the Nova Poshta picker uses the classic checkout hooks.
tysha_demo_wc_page( 'woocommerce_checkout_page_id', 'checkout', 'Оформлення замовлення', '<!-- wp:woocommerce/classic-shortcode {"shortcode":"checkout"} /-->' );
tysha_demo_wc_page( 'woocommerce_myaccount_page_id', 'account', 'Мій кабінет' );

$tysha_home = tysha_demo_page( 'home', 'Головна', '' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $tysha_home );

tysha_demo_page(
	'delivery',
	'Доставка й оплата',
	'<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">Відправляємо замовлення Новою Поштою щодня, крім неділі. Замовлення, оформлене до 14:00, їде того ж дня.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Доставка</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>У відділення або поштомат Нової Пошти — 80 ₴, від 1200 ₴ безкоштовно.</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Місто й відділення обираєте під час оформлення: почніть вводити назву, і список підкаже варіанти.</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Самовивіз — з нашої крамниці в Києві, після дзвінка менеджера.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Оплата</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>Карткою онлайн через WayForPay: Visa, Mastercard, Apple Pay, Google Pay.</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li>Накладеним платежем при отриманні.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:paragraph {"fontSize":"small","textColor":"ink-soft"} -->
<p class="has-ink-soft-color has-text-color has-small-font-size">Це демонстраційний магазин: оплата працює в тестовому режимі WayForPay, замовлення не відправляються.</p>
<!-- /wp:paragraph -->'
);

tysha_demo_page(
	'about',
	'Про крамницю',
	'<!-- wp:pattern {"slug":"tysha/story"} /-->

<!-- wp:pattern {"slug":"tysha/brewing-guide"} /-->',
	'page-wide'
);

/*
 * ---------------------------------------------------------------------------
 * 4. Categories.
 * ---------------------------------------------------------------------------
 */
$tysha_categories = array(
	'green-tea' => array( 'Зелений чай', 'Свіжий, трав’янистий, з солодким післясмаком. Заварюйте водою 75–80 °C.' ),
	'black-tea' => array( 'Чорний чай', 'Повнотілий чай на кожен день — з бергамотом і без.' ),
	'herbal'    => array( 'Трав’яні збори', 'Без кофеїну: ромашка, шипшина, лучні трави. Можна пити ввечері.' ),
	'teaware'   => array( 'Посуд і аксесуари', 'Чайники, піали та дрібниці, з якими заварювати приємніше.' ),
);
$tysha_term_ids   = array();
$tysha_order      = 0;
foreach ( $tysha_categories as $tysha_slug => $tysha_cat ) {
	$tysha_term = term_exists( $tysha_slug, 'product_cat' );
	if ( ! $tysha_term ) {
		$tysha_term = wp_insert_term(
			$tysha_cat[0],
			'product_cat',
			array(
				'slug'        => $tysha_slug,
				'description' => $tysha_cat[1],
			)
		);
	}
	$tysha_term_ids[ $tysha_slug ] = (int) $tysha_term['term_id'];
	update_term_meta( $tysha_term_ids[ $tysha_slug ], 'order', $tysha_order++ );
}

// Hide the default "Uncategorized" category from the catalog chips.
$tysha_uncat = get_term_by( 'slug', 'uncategorized', 'product_cat' );
if ( $tysha_uncat && 0 === (int) $tysha_uncat->count ) {
	wp_update_term( $tysha_uncat->term_id, 'product_cat', array( 'name' => 'Інше' ) );
}

/*
 * ---------------------------------------------------------------------------
 * 5. Products.
 * ---------------------------------------------------------------------------
 */

/**
 * Import an image from demo/images into the media library.
 *
 * @param string $file Image file name.
 * @param string $alt  Alt text.
 * @return int Attachment id (0 on failure).
 */
function tysha_demo_image( $file, $alt ) {
	$source = __DIR__ . '/images/' . $file;
	if ( ! file_exists( $source ) ) {
		return 0;
	}
	$tmp = wp_tempnam( $file );
	copy( $source, $tmp );
	$id = media_handle_sideload(
		array(
			'name'     => $file,
			'tmp_name' => $tmp,
		),
		0,
		$alt
	);
	if ( is_wp_error( $id ) ) {
		echo 'Image error: ' . esc_html( $id->get_error_message() ) . "\n";
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return (int) $id;
}

/**
 * Local (non-taxonomy) product attribute.
 *
 * @param string $name      Name.
 * @param array  $options   Values.
 * @param bool   $variation Used for variations.
 * @param int    $position  Order.
 * @return WC_Product_Attribute
 */
function tysha_demo_attribute( $name, array $options, $variation, $position ) {
	$attribute = new WC_Product_Attribute();
	$attribute->set_name( $name );
	$attribute->set_options( $options );
	$attribute->set_visible( true );
	$attribute->set_variation( $variation );
	$attribute->set_position( $position );
	return $attribute;
}

$tysha_products = array(
	array(
		'name'     => 'Сенча «Ранкова роса»',
		'slug'     => 'sencha-rankova-rosa',
		'sku'      => 'TY-GRN-001',
		'cat'      => 'green-tea',
		'image'    => 'p-sencha.jpg',
		'alt'      => 'Скручене листя зеленого чаю сенча',
		'featured' => true,
		'short'    => 'Японський зелений чай з яскравим трав’янистим смаком і легкою морською солоністю. Добре тримає три заварювання.',
		'desc'     => 'Листя пропарюють одразу після збору, тому чай зберігає свіжий зелений колір і аромат молодої трави. Смак — солодкуватий, з нотами шпинату й водоростей, без гіркоти, якщо не перегріти воду.',
		'attrs'    => array( 'Походження' => 'Японія', 'Вода' => '75–80 °C', 'Час' => '1–2 хв' ),
		'variants' => array(
			array( '50 г', '220', 0.06 ),
			array( '100 г', '400', 0.11 ),
		),
	),
	array(
		'name'     => 'Матча церемоніальна',
		'slug'     => 'matcha-ceremonial',
		'sku'      => 'TY-GRN-002',
		'cat'      => 'green-tea',
		'image'    => 'p-matcha.jpg',
		'alt'      => 'Порошок матча на помаранчевій тарілці',
		'featured' => true,
		'regular'  => '520',
		'sale'     => '460',
		'weight'   => 0.05,
		'short'    => 'Тонко змелений зелений чай для збивання віничком. Яскраво-зелений колір, вершковий смак без гіркоти.',
		'desc'     => '2 г матчі на 70 мл води 75 °C — збийте бамбуковим віничком зигзагом до густої піни. Для латте — 3 г на 150 мл молока.',
		'attrs'    => array( 'Походження' => 'Японія', 'Вода' => '70–80 °C', 'Фасування' => '30 г' ),
	),
	array(
		'name'     => 'Квітучий чай «Жасминова зірка»',
		'slug'     => 'flowering-jasmine-star',
		'sku'      => 'TY-GRN-003',
		'cat'      => 'green-tea',
		'image'    => 'p-flowering-jasmine.jpg',
		'alt'      => 'Квітучий чай розкрився у скляному чайнику',
		'regular'  => '260',
		'weight'   => 0.05,
		'short'    => 'Зв’язані вручну кульки зеленого чаю, які розкриваються у квітку прямо в чайнику. 6 штук у коробці.',
		'desc'     => 'Заварюйте в прозорому чайнику, щоб бачити, як розкривається квітка. Одна кулька — на 400–500 мл води 80–85 °C.',
		'attrs'    => array( 'Вода' => '80–85 °C', 'Час' => '3–4 хв', 'Фасування' => '6 шт' ),
	),
	array(
		'name'     => 'Чорний чай з бергамотом',
		'slug'     => 'black-tea-bergamot',
		'sku'      => 'TY-BLK-001',
		'cat'      => 'black-tea',
		'image'    => 'p-earl-grey.jpg',
		'alt'      => 'Листовий чорний чай з пелюстками волошки у скляній банці',
		'featured' => true,
		'regular'  => '240',
		'weight'   => 0.12,
		'short'    => 'Цейлонський чорний чай з олією бергамоту та пелюстками волошки. Класика для ранку й до десерту.',
		'desc'     => 'Великий лист, м’який терпкий смак і цитрусовий аромат, який не перебиває сам чай. Смачний і з молоком.',
		'attrs'    => array( 'Походження' => 'Шрі-Ланка', 'Вода' => '90–95 °C', 'Час' => '3–4 хв', 'Фасування' => '100 г' ),
	),
	array(
		'name'     => 'Збір «Лучні трави»',
		'slug'     => 'meadow-herbs-blend',
		'sku'      => 'TY-HRB-001',
		'cat'      => 'herbal',
		'image'    => 'p-meadow-blend.jpg',
		'alt'      => 'Сушені подрібнені трави на білому тлі',
		'regular'  => '190',
		'weight'   => 0.09,
		'short'    => 'М’ята, чебрець, липа й меліса. Трав’яний збір без кофеїну для вечора.',
		'desc'     => 'Заваріть 1 столову ложку на 300 мл окропу і дайте настоятися 6–8 хвилин під кришкою.',
		'attrs'    => array( 'Склад' => 'м’ята, чебрець, липа, меліса', 'Вода' => '100 °C', 'Час' => '6–8 хв', 'Фасування' => '80 г' ),
	),
	array(
		'name'     => 'Ромашка цілими квітами',
		'slug'     => 'chamomile-whole-flowers',
		'sku'      => 'TY-HRB-002',
		'cat'      => 'herbal',
		'image'    => 'p-chamomile.jpg',
		'alt'      => 'Квіти ромашки у склянці з чаєм',
		'regular'  => '150',
		'weight'   => 0.06,
		'short'    => 'Цілі суцвіття аптечної ромашки — м’який медовий смак і заспокійливий аромат.',
		'desc'     => 'Цілі квіти дають прозорий настій без пилу. 2 чайні ложки на 250 мл окропу, 5 хвилин.',
		'attrs'    => array( 'Вода' => '100 °C', 'Час' => '5 хв', 'Фасування' => '50 г' ),
	),
	array(
		'name'     => 'Шипшина сушена',
		'slug'     => 'dried-rosehip',
		'sku'      => 'TY-HRB-003',
		'cat'      => 'herbal',
		'image'    => 'p-rosehip.jpg',
		'alt'      => 'Сушені плоди шипшини крупним планом',
		'regular'  => '170',
		'weight'   => 0.21,
		'short'    => 'Цілі плоди шипшини для настою в термосі. Кисло-солодкий смак, багато вітаміну C.',
		'desc'     => 'Злегка розімніть 2 столові ложки плодів, залийте 500 мл води 90 °C у термосі й залиште на 4–6 годин.',
		'attrs'    => array( 'Вода' => '90 °C', 'Час' => '4–6 год у термосі', 'Фасування' => '200 г' ),
	),
	array(
		'name'     => 'Чайник «Сутінки», 600 мл',
		'slug'     => 'teapot-dusk-600',
		'sku'      => 'TY-WRE-001',
		'cat'      => 'teaware',
		'image'    => 'p-teapot-dusk.jpg',
		'alt'      => 'Темно-синій керамічний чайник з червоним обідком',
		'featured' => true,
		'regular'  => '1150',
		'weight'   => 0.9,
		'short'    => 'Керамічний чайник глибокого синього кольору з вбудованим ситечком. На 3–4 чашки.',
		'desc'     => 'Товсті стінки довго тримають тепло, а ситечко в носику не пропускає дрібне листя. Не для плити й мікрохвильовки.',
		'attrs'    => array( 'Матеріал' => 'кераміка', 'Об’єм' => '600 мл' ),
	),
	array(
		'name'     => 'Кюсю «Сніг», 300 мл',
		'slug'     => 'kyusu-snow-300',
		'sku'      => 'TY-WRE-002',
		'cat'      => 'teaware',
		'image'    => 'p-kyusu-white.jpg',
		'alt'      => 'Білий порцеляновий чайник кюсю з боковою ручкою',
		'regular'  => '890',
		'weight'   => 0.5,
		'short'    => 'Японський чайник з боковою ручкою — зручно наливати однією рукою. Ідеальний для сенчі.',
		'desc'     => 'Біла порцеляна не вбирає аромати, тож в одному кюсю можна заварювати різні зелені чаї.',
		'attrs'    => array( 'Матеріал' => 'порцеляна', 'Об’єм' => '300 мл' ),
	),
	array(
		'name'     => 'Піала «Глина», 120 мл',
		'slug'     => 'cup-clay-120',
		'sku'      => 'TY-WRE-003',
		'cat'      => 'teaware',
		'image'    => 'p-cup-clay.jpg',
		'alt'      => 'Керамічна піала кольору червоної глини',
		'regular'  => '320',
		'weight'   => 0.2,
		'short'    => 'Невелика піала з матовою глазур’ю кольору обпаленої глини. Зручно тримати в долонях.',
		'desc'     => 'Ручна робота, тому відтінок кожної піали трохи відрізняється. Можна мити в посудомийній машині.',
		'attrs'    => array( 'Матеріал' => 'кераміка', 'Об’єм' => '120 мл' ),
	),
	array(
		'name'     => 'Сито-кулька для заварювання',
		'slug'     => 'tea-infuser-ball',
		'sku'      => 'TY-WRE-004',
		'cat'      => 'teaware',
		'image'    => 'p-infuser.jpg',
		'alt'      => 'Металеве сито-кулька з чорним чаєм на темному столі',
		'regular'  => '120',
		'weight'   => 0.05,
		'short'    => 'Сито з нержавіючої сталі на ланцюжку — щоб заварити листовий чай просто в чашці.',
		'desc'     => 'Діаметр 5 см — достатньо, щоб листя розкрилося. Дрібна сітка не пропускає чаїнки.',
		'attrs'    => array( 'Матеріал' => 'нержавіюча сталь', 'Діаметр' => '5 см' ),
	),
);

$tysha_menu_order = 0;
foreach ( $tysha_products as $tysha_data ) {
	$tysha_is_variable = ! empty( $tysha_data['variants'] );
	$tysha_product     = $tysha_is_variable ? new WC_Product_Variable() : new WC_Product_Simple();

	$tysha_product->set_name( $tysha_data['name'] );
	$tysha_product->set_slug( $tysha_data['slug'] );
	$tysha_product->set_status( 'publish' );
	$tysha_product->set_sku( $tysha_data['sku'] );
	$tysha_product->set_short_description( $tysha_data['short'] );
	$tysha_product->set_description( $tysha_data['desc'] );
	$tysha_product->set_category_ids( array( $tysha_term_ids[ $tysha_data['cat'] ] ) );
	$tysha_product->set_featured( ! empty( $tysha_data['featured'] ) );
	$tysha_product->set_menu_order( $tysha_menu_order++ );
	$tysha_product->set_manage_stock( false );
	$tysha_product->set_stock_status( 'instock' );

	$tysha_image = tysha_demo_image( $tysha_data['image'], $tysha_data['alt'] );
	if ( $tysha_image ) {
		$tysha_product->set_image_id( $tysha_image );
	}

	$tysha_attributes = array();
	$tysha_position   = 0;
	if ( $tysha_is_variable ) {
		$tysha_attributes[] = tysha_demo_attribute( 'Фасування', wp_list_pluck( $tysha_data['variants'], 0 ), true, $tysha_position++ );
	}
	foreach ( $tysha_data['attrs'] as $tysha_attr_name => $tysha_attr_value ) {
		$tysha_attributes[] = tysha_demo_attribute( $tysha_attr_name, array( $tysha_attr_value ), false, $tysha_position++ );
	}
	$tysha_product->set_attributes( $tysha_attributes );

	if ( ! $tysha_is_variable ) {
		$tysha_product->set_regular_price( $tysha_data['regular'] );
		if ( ! empty( $tysha_data['sale'] ) ) {
			$tysha_product->set_sale_price( $tysha_data['sale'] );
		}
		$tysha_product->set_weight( (string) $tysha_data['weight'] );
	}

	$tysha_product_id = $tysha_product->save();

	if ( $tysha_is_variable ) {
		$tysha_attr_key = sanitize_title( 'Фасування' );
		foreach ( $tysha_data['variants'] as $tysha_variant ) {
			$tysha_variation = new WC_Product_Variation();
			$tysha_variation->set_parent_id( $tysha_product_id );
			$tysha_variation->set_attributes( array( $tysha_attr_key => $tysha_variant[0] ) );
			$tysha_variation->set_regular_price( $tysha_variant[1] );
			$tysha_variation->set_weight( (string) $tysha_variant[2] );
			$tysha_variation->set_sku( $tysha_data['sku'] . '-' . (int) $tysha_variant[0] );
			$tysha_variation->set_stock_status( 'instock' );
			$tysha_variation->save();
		}
		$tysha_product = wc_get_product( $tysha_product_id );
		$tysha_product->set_default_attributes( array( $tysha_attr_key => $tysha_data['variants'][0][0] ) );
		$tysha_product->save();
		WC_Product_Variable::sync( $tysha_product_id );
	}
}

/*
 * ---------------------------------------------------------------------------
 * 6. Shipping zone "Україна": Nova Poshta + local pickup.
 * ---------------------------------------------------------------------------
 */
$tysha_zone = new WC_Shipping_Zone();
$tysha_zone->set_zone_name( 'Україна' );
$tysha_zone->set_zone_order( 0 );
$tysha_zone->add_location( 'UA', 'country' );
$tysha_zone->save();

$tysha_np_instance = $tysha_zone->add_shipping_method( 'uack_nova_poshta' );
update_option(
	'woocommerce_uack_nova_poshta_' . $tysha_np_instance . '_settings',
	array(
		'title'      => 'Нова Пошта — відділення або поштомат',
		'cost'       => '80',
		'free_from'  => '1200',
		'live_price' => 'no',
	)
);

$tysha_pickup_instance = $tysha_zone->add_shipping_method( 'local_pickup' );
update_option(
	'woocommerce_local_pickup_' . $tysha_pickup_instance . '_settings',
	array(
		'title'      => 'Самовивіз з крамниці (Київ)',
		'tax_status' => 'none',
		'cost'       => '0',
	)
);

/*
 * ---------------------------------------------------------------------------
 * 7. Finish.
 * ---------------------------------------------------------------------------
 */
WC_Cache_Helper::get_transient_version( 'shipping', true );
delete_transient( 'wc_term_counts' );
flush_rewrite_rules( false );
update_option( 'tysha_demo_imported', gmdate( 'c' ) );

echo 'Imported ' . count( $tysha_products ) . " products.\n";
