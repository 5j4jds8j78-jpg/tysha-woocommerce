<?php
/**
 * Title: Brewing guide
 * Slug: tysha/brewing-guide
 * Categories: tysha
 * Description: Dark section with a temperature / time table.
 *
 * @package Tysha
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","anchor":"brew","className":"tysha-brew","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"leaf","textColor":"paper","layout":{"type":"constrained"}} -->
<section id="brew" class="wp-block-group tysha-brew has-paper-color has-leaf-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60","top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-columns alignwide">
<!-- wp:column {"width":"36%"} -->
<div class="wp-block-column" style="flex-basis:36%">
<!-- wp:paragraph {"className":"tysha-eyebrow"} -->
<p class="tysha-eyebrow">Шпаргалка</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Три числа, які вирішують смак</h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"style":{"color":{"text":"#d5dccd"}}} -->
<p class="has-text-color" style="color:#d5dccd">Температура води, час і кількість заварювань. Окріп «варить» зелений чай і робить його гірким, а трав’яним зборам, навпаки, потрібен саме він.</p>
<!-- /wp:paragraph -->
<!-- wp:image {"aspectRatio":"3/4","scale":"cover","sizeSlug":"full","linkDestination":"none","className":"tysha-brew__img"} -->
<figure class="wp-block-image size-full tysha-brew__img"><img src="<?php echo esc_url( tysha_image( 'brew.jpg' ) ); ?>" srcset="<?php echo esc_url( tysha_image( 'brew-480.jpg' ) ); ?> 480w, <?php echo esc_url( tysha_image( 'brew.jpg' ) ); ?> 727w" sizes="320px" alt="Зелений чай наливають із чайника в керамічну чашку" width="727" height="1024" loading="lazy" decoding="async" style="aspect-ratio:3/4;object-fit:cover"/></figure>
<!-- /wp:image -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"top","width":"64%"} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:64%">
<!-- wp:table {"hasFixedLayout":false,"className":"is-style-tysha-guide"} -->
<figure class="wp-block-table is-style-tysha-guide"><table><thead><tr><th>Чай</th><th>Вода</th><th>Час</th><th>Заварювань</th></tr></thead><tbody><tr><td>Зелений<br><small>сенча, жасмин</small></td><td>75–80 °C</td><td>1–2 хв</td><td>3</td></tr><tr><td>Матча<br><small>2 г на 70 мл</small></td><td>70–80 °C</td><td>збити віничком</td><td>1</td></tr><tr><td>Чорний<br><small>з бергамотом</small></td><td>90–95 °C</td><td>3–4 хв</td><td>2</td></tr><tr><td>Трав’яний<br><small>ромашка, шипшина</small></td><td>100 °C</td><td>5–8 хв</td><td>1–2</td></tr></tbody></table></figure>
<!-- /wp:table -->
<!-- wp:paragraph {"fontSize":"small","style":{"color":{"text":"#d5dccd"}}} -->
<p class="has-text-color has-small-font-size" style="color:#d5dccd">Базова пропорція — 1 чайна ложка (3–4 г) на 200 мл води. Точні параметри для кожного чаю — у його картці.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</section>
<!-- /wp:group -->
