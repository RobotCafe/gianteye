<?php
/**
 * A blog post.
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'narrow single-post-head' ); ?>>
		<a class="back-link" href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ?: home_url( '/' ) ); ?>">&lsaquo;&nbsp; Blog</a>
		<h1><?php the_title(); ?></h1>
		<div class="meta"><?php echo esc_html( get_the_date() ); ?></div>
		<div class="entry-content" data-lightbox><?php the_content(); ?></div>
		<nav class="pagination" aria-label="More posts">
			<span><?php previous_post_link( '%link', '&lsaquo;&nbsp; %title' ); ?></span>
			<span><?php next_post_link( '%link', '%title &nbsp;&rsaquo;' ); ?></span>
		</nav>
	</article>
	<?php
endwhile;
get_footer();
