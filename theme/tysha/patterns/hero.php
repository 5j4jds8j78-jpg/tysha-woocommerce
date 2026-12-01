<?php
/**
 * Title: Hero — split with photo
 * Slug: tysha/hero
 * Categories: tysha, banner
 * Description: Headline, short pitch, two actions and a photo.
 *
 * @package Tysha
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","className":"tysha-hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group tysha-hero" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:columns {"verticalAlignment":"center","align":"wide","className":"tysha-hero__cols","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60","top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center tysha-hero__cols">
<!-- wp:column {"verticalAlignment":"center","width":"46%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:46%">
<!-- wp:paragraph {"className":"tysha-eyebrow"} -->
<p class="tysha-eyebrow">Листовий чай · посуд · доставка 1–2 дні</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"className":"tysha-hero__title","fontSize":"display"} -->
<h1 class="wp-block-heading tysha-hero__title has-display-font-size">Чай, заради якого варто зупинитися</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"tysha-lead","fontSize":"large"} -->
<p class="tysha-lead has-large-font-size">Невеликі партії зеленого, чорного й трав’яного чаю. Пробуємо кожну, фасуємо вручну та відправляємо Новою Поштою по всій Україні.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( tysha_shop_url() ); ?>">Перейти до каталогу</a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-tysha-ghost"} -->
<div class="wp-block-button is-style-tysha-ghost"><a class="wp-block-button__link wp-element-button" href="#brew">Як заварювати</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"center","width":"54%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:54%">
<!-- wp:image {"aspectRatio":"4/3","scale":"cover","sizeSlug":"full","linkDestination":"none","className":"tysha-hero__img"} -->
<figure class="wp-block-image size-full tysha-hero__img"><img src="<?php echo esc_url( tysha_image( 'hero.jpg' ) ); ?>" srcset="<?php echo esc_url( tysha_image( 'hero-640.jpg' ) ); ?> 640w, <?php echo esc_url( tysha_image( 'hero.jpg' ) ); ?> 1024w" sizes="(max-width: 781px) 92vw, 680px" alt="Білий чайник, піали та дерев’яна банка для чаю на світлій таці" width="1024" height="727" fetchpriority="high" decoding="async" style="aspect-ratio:4/3;object-fit:cover"/></figure>
<!-- /wp:image -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->

<!-- wp:group {"align":"wide","className":"tysha-facts","layout":{"type":"grid","columnCount":3,"minimumColumnWidth":"14rem"}} -->
<div class="wp-block-group alignwide tysha-facts">
<?php if ( tysha_free_shipping_from() > 0 ) : ?>
<!-- wp:paragraph -->
<p><strong><?php echo esc_html( 'від ' . tysha_money( tysha_free_shipping_from() ) ); ?></strong>доставка безкоштовна</p>
<!-- /wp:paragraph -->
<?php else : ?>
<!-- wp:paragraph -->
<p><strong>Нова Пошта</strong>відділення та поштомати</p>
<!-- /wp:paragraph -->
<?php endif; ?>
<!-- wp:paragraph -->
<p><strong>1–2 дні</strong>до відділення чи поштомата</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>карткою онлайн</strong>Apple Pay, Google Pay, WayForPay</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->
