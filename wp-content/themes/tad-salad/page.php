<?php
/**
 * Default Page Template.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main class="inner-main">
		<section class="page-hero">
			<div class="eyebrow">TAD Salad</div>
			<h1><?php the_title(); ?></h1>
		</section>

		<article class="article-shell page-content-shell">
			<div class="article-content">
				<?php the_content(); ?>
			</div>
		</article>
	</main>
	<?php
endwhile;

get_footer();
