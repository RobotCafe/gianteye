<?php
/**
 * Pages (About, CV, ...): title in the left column, text on the right, as on the old site.
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'page-layout' ); ?>>
		<h1><?php the_title(); ?></h1>
		<div class="entry-content"><?php the_content(); ?></div>
	</article>
	<?php
endwhile;
get_footer();
