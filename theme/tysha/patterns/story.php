<?php
/**
 * Title: Story — how we work
 * Slug: tysha/story
 * Categories: tysha, about
 * Description: Photo and three short principles.
 *
 * @package Tysha
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","className":"tysha-story","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group tysha-story" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60","top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center">
<!-- wp:column {"verticalAlignment":"center","width":"40%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:40%">
<!-- wp:image {"aspectRatio":"4/5","scale":"cover","sizeSlug":"full","linkDestination":"none","className":"tysha-story__img"} -->
<figure class="wp-block-image size-full tysha-story__img"><img src="<?php echo esc_url( tysha_image( 'story.jpg' ) ); ?>" srcset="<?php echo esc_url( tysha_image( 'story-480.jpg' ) ); ?> 480w, <?php echo esc_url( tysha_image( 'story.jpg' ) ); ?> 727w" sizes="(max-width: 781px) 92vw, 480px" alt="Дві керамічні піали та чайник на дерев’яному столі" width="727" height="1024" loading="lazy" decoding="async" style="aspect-ratio:4/5;object-fit:cover"/></figure>
<!-- /wp:image -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"center","width":"60%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:60%">
<!-- wp:paragraph {"className":"tysha-eyebrow"} -->
<p class="tysha-eyebrow">Як ми працюємо</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Маленька крамниця з короткою полицею</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"tysha-steps","layout":{"type":"grid","columnCount":3,"minimumColumnWidth":"12rem"}} -->
<div class="wp-block-group tysha-steps">
<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"className":"tysha-steps__num"} -->
<p class="tysha-steps__num">01</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Беремо в асортимент лише те, що самі п’ємо щодня. Тому позицій небагато.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"className":"tysha-steps__num"} -->
<p class="tysha-steps__num">02</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Фасуємо в день відправки в пакети з зіп-замком, щоб аромат не вивітрювався.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"className":"tysha-steps__num"} -->
<p class="tysha-steps__num">03</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>До кожного чаю додаємо картку з температурою та часом заварювання.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</section>
<!-- /wp:group -->
