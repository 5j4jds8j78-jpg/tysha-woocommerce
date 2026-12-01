<?php
/**
 * Title: Header
 * Slug: tysha/header
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 *
 * @package Tysha
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"tysha-header","style":{"spacing":{"padding":{"top":"0.85rem","bottom":"0.85rem"}}},"backgroundColor":"paper","layout":{"type":"constrained"}} -->
<div class="wp-block-group tysha-header has-paper-background-color has-background" style="padding-top:0.85rem;padding-bottom:0.85rem">
<!-- wp:group {"align":"wide","className":"tysha-header__row","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide tysha-header__row">
<!-- wp:group {"className":"tysha-brand","style":{"spacing":{"blockGap":"0.65rem"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"center"}} -->
<div class="wp-block-group tysha-brand">
<!-- wp:site-title {"level":0} /-->
<!-- wp:paragraph {"className":"tysha-brand__tag"} -->
<p class="tysha-brand__tag">чайна<br>крамниця</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:navigation {"overlayMenu":"mobile","className":"tysha-nav","style":{"spacing":{"blockGap":"1.75rem"}},"layout":{"type":"flex","justifyContent":"center"}} -->
<!-- wp:navigation-link {"label":"Каталог","url":"<?php echo esc_url( tysha_shop_url() ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Зелений","url":"<?php echo esc_url( tysha_term_url( 'green-tea' ) ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Чорний","url":"<?php echo esc_url( tysha_term_url( 'black-tea' ) ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Трав’яні","url":"<?php echo esc_url( tysha_term_url( 'herbal' ) ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Посуд","url":"<?php echo esc_url( tysha_term_url( 'teaware' ) ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Доставка","url":"<?php echo esc_url( tysha_page_url( 'delivery' ) ); ?>","kind":"custom"} /-->
<!-- /wp:navigation -->

<!-- wp:group {"className":"tysha-header__actions","style":{"spacing":{"blockGap":"0.25rem"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group tysha-header__actions">
<!-- wp:woocommerce/customer-account {"displayStyle":"icon_only","iconStyle":"line","iconClass":"wc-block-customer-account__account-icon"} /-->
<!-- wp:woocommerce/mini-cart {"hasHiddenPrice":true} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
