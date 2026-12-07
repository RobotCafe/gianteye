<?php
/**
 * Blog index and any other list (search, archives).
 */
get_header();
?>
<div class="post-list">
	<h1><?php echo is_home() ? esc_html( get_the_title( get_option( 'page_for_posts' ) ) ?: 'Blog' ) : wp_kses_post( get_the_archive_title() ); ?></h1>
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<a class="post-card" href="<?php the_permalink(); ?>">
				<div><?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'ge-card', array( 'alt' => '', 'loading' => 'lazy' ) ); } ?></div>
				<div>
					<div class="meta"><?php echo esc_html( get_the_date() ); ?></div>
					<h2><?php the_title(); ?></h2>
					<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 35, '…' ) ); ?></p>
				</div>
			</a>
		<?php endwhile; ?>
		<nav class="pagination">
			<span><?php previous_posts_link( '&lsaquo;&nbsp; Newer' ); ?></span>
			<span><?php next_posts_link( 'Older &nbsp;&rsaquo;' ); ?></span>
		</nav>
	<?php else : ?>
		<p>Nothing here yet.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
