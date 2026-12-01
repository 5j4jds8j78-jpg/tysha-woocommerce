<?php
/**
 * Title: Footer
 * Slug: tysha/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Inserter: no
 *
 * @package Tysha
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"tysha-footer","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|40"},"margin":{"top":"0"}}},"backgroundColor":"ink","textColor":"paper","layout":{"type":"constrained"}} -->
<div class="wp-block-group tysha-footer has-paper-color has-ink-background-color has-text-color has-background" style="margin-top:0;padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--40)">
<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|50"}}}} -->
<div class="wp-block-columns alignwide">
<!-- wp:column {"width":"40%"} -->
<div class="wp-block-column" style="flex-basis:40%">
<!-- wp:paragraph {"className":"tysha-footer__brand","fontFamily":"display"} -->
<p class="tysha-footer__brand has-display-font-family">Тиша</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"style":{"color":{"text":"#c9c5bb"}},"fontSize":"small"} -->
<p class="has-text-color has-small-font-size" style="color:#c9c5bb">Листовий чай невеликими партіями та посуд, з яким його приємно заварювати. Відправляємо Новою Поштою по всій Україні.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":2,"className":"tysha-footer__title"} -->
<h2 class="wp-block-heading tysha-footer__title">Каталог</h2>
<!-- /wp:heading -->
<!-- wp:list {"className":"tysha-footer__links"} -->
<ul class="wp-block-list tysha-footer__links">
<!-- wp:list-item --><li><a href="<?php echo esc_url( tysha_term_url( 'green-tea' ) ); ?>">Зелений чай</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( tysha_term_url( 'black-tea' ) ); ?>">Чорний чай</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( tysha_term_url( 'herbal' ) ); ?>">Трав’яні збори</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( tysha_term_url( 'teaware' ) ); ?>">Посуд і аксесуари</a></li><!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
</div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":2,"className":"tysha-footer__title"} -->
<h2 class="wp-block-heading tysha-footer__title">Покупцям</h2>
<!-- /wp:heading -->
<!-- wp:list {"className":"tysha-footer__links"} -->
<ul class="wp-block-list tysha-footer__links">
<!-- wp:list-item --><li><a href="<?php echo esc_url( tysha_page_url( 'delivery' ) ); ?>">Доставка й оплата</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( tysha_page_url( 'about' ) ); ?>">Про крамницю</a></li><!-- /wp:list-item -->
<!-- wp:list-item --><li><a href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ) ); ?>">Мій кабінет</a></li><!-- /wp:list-item -->
</ul>
<!-- /wp:list -->
</div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":2,"className":"tysha-footer__title"} -->
<h2 class="wp-block-heading tysha-footer__title">Зв’язок</h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"style":{"color":{"text":"#c9c5bb"}},"fontSize":"small"} -->
<p class="has-text-color has-small-font-size" style="color:#c9c5bb">Пн–Пт, 10:00–19:00<br>hello@tysha.example</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->

<!-- wp:separator {"align":"wide","className":"tysha-footer__rule","style":{"color":{"background":"#3a3f38"}}} -->
<hr class="wp-block-separator alignwide has-text-color has-alpha-channel-opacity has-background tysha-footer__rule" style="background-color:#3a3f38;color:#3a3f38"/>
<!-- /wp:separator -->

<!-- wp:group {"align":"wide","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group alignwide">
<!-- wp:paragraph {"style":{"color":{"text":"#9d998f"}},"fontSize":"x-small"} -->
<p class="has-text-color has-x-small-font-size" style="color:#9d998f">© <?php echo esc_html( gmdate( 'Y' ) ); ?> «Тиша» — вигаданий бренд. Демо-проєкт на WordPress + WooCommerce, замовлення не виконуються.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"style":{"color":{"text":"#9d998f"}},"fontSize":"x-small"} -->
<p class="has-text-color has-x-small-font-size" style="color:#9d998f">Нова Пошта · WayForPay (тестовий режим)</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
