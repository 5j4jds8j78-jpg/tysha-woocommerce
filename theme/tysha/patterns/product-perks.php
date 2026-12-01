<?php
/**
 * Title: Product perks (delivery and payment)
 * Slug: tysha/product-perks
 * Categories: tysha, woo-commerce
 * Inserter: no
 *
 * @package Tysha
 */

defined( 'ABSPATH' ) || exit;

$tysha_free = tysha_free_shipping_from();
?>
<!-- wp:group {"className":"tysha-product__perks","layout":{"type":"default"}} -->
<div class="wp-block-group tysha-product__perks">
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">Нова Пошта: 1–2 дні<?php echo $tysha_free > 0 ? esc_html( ' · безкоштовно від ' . tysha_money( $tysha_free ) ) : ''; ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">Оплата карткою онлайн або при отриманні</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
