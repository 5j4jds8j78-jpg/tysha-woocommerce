<?php
/**
 * Title: Categories — editorial index
 * Slug: tysha/categories
 * Categories: tysha
 * Description: Numbered list of product categories next to a photo.
 *
 * @package Tysha
 */

defined( 'ABSPATH' ) || exit;

$tysha_rows = array(
	array( 'green-tea', 'Зелений чай', 'Сенча, матча, квітучий жасмин' ),
	array( 'black-tea', 'Чорний чай', 'Класика з бергамотом і без' ),
	array( 'herbal', 'Трав’яні збори', 'Ромашка, шипшина, лучні трави' ),
	array( 'teaware', 'Посуд і аксесуари', 'Чайники, піали, сита' ),
);
?>
<!-- wp:group {"tagName":"section","className":"tysha-cats","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"surface","layout":{"type":"constrained"}} -->
<section class="wp-block-group tysha-cats has-surface-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60","top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-columns alignwide">
<!-- wp:column {"width":"58%"} -->
<div class="wp-block-column" style="flex-basis:58%">
<!-- wp:paragraph {"className":"tysha-eyebrow"} -->
<p class="tysha-eyebrow">Що є в крамниці</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"className":"tysha-cats__title"} -->
<h2 class="wp-block-heading tysha-cats__title">Чотири полиці — і нічого зайвого</h2>
<!-- /wp:heading -->
<!-- wp:list {"className":"is-style-tysha-index"} -->
<ul class="wp-block-list is-style-tysha-index">
<?php foreach ( $tysha_rows as $tysha_row ) : ?>
<!-- wp:list-item -->
<li><a href="<?php echo esc_url( tysha_term_url( $tysha_row[0] ) ); ?>"><span class="tysha-index__name"><?php echo esc_html( $tysha_row[1] ); ?></span><span class="tysha-index__note"><?php echo esc_html( $tysha_row[2] ); ?></span></a></li>
<!-- /wp:list-item -->
<?php endforeach; ?>
</ul>
<!-- /wp:list -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"bottom","width":"42%"} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:42%">
<!-- wp:image {"aspectRatio":"4/5","scale":"cover","sizeSlug":"full","linkDestination":"none","className":"tysha-cats__img"} -->
<figure class="wp-block-image size-full tysha-cats__img"><img src="<?php echo esc_url( tysha_image( 'cat-green.jpg' ) ); ?>" srcset="<?php echo esc_url( tysha_image( 'cat-green-640.jpg' ) ); ?> 640w, <?php echo esc_url( tysha_image( 'cat-green.jpg' ) ); ?> 1024w" sizes="(max-width: 781px) 92vw, 540px" alt="Скручене листя зеленого чаю крупним планом" width="1024" height="681" loading="lazy" decoding="async" style="aspect-ratio:4/5;object-fit:cover"/></figure>
<!-- /wp:image -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</section>
<!-- /wp:group -->
