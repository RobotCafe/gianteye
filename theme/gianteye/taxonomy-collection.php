<?php
/**
 * A collection: title, description, grid of artworks.
 */
get_header();
$term = get_queried_object();
?>
<div class="collection-head">
	<a class="back-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">&lsaquo;&nbsp; Back to Portfolio</a>
	<h1><?php echo esc_html( $term->name ); ?></h1>
	<?php if ( $term->description ) : ?>
		<p><?php echo esc_html( $term->description ); ?></p>
	<?php endif; ?>
</div>

<div class="artworks-grid">
	<?php while ( have_posts() ) : the_post(); ?>
		<a class="artwork-card" href="<?php the_permalink(); ?>">
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( 'ge-card', array( 'alt' => '', 'loading' => 'lazy' ) );
			}
			?>
			<span class="label"><?php the_title(); ?></span>
		</a>
	<?php endwhile; ?>
</div>
<?php
get_footer();
