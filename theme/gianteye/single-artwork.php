<?php
/**
 * One artwork: title, detail columns, description, then images and videos.
 */
get_header();

while ( have_posts() ) :
	the_post();
	$details = get_post_meta( get_the_ID(), 'ge_details', true ) ?: array();
	$items   = function_exists( 'gianteye_media_items' ) ? gianteye_media_items( get_the_ID() ) : array();
	$terms   = get_the_terms( get_the_ID(), 'collection' );
	$term    = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
	?>
	<article <?php post_class( 'narrow artwork-head' ); ?>>
		<?php if ( $term ) : ?>
			<a class="back-link" href="<?php echo esc_url( get_term_link( $term ) ); ?>">&lsaquo;&nbsp; <?php echo esc_html( $term->name ); ?></a>
		<?php endif; ?>
		<h1><?php the_title(); ?></h1>

		<?php if ( $details ) : ?>
			<div class="artwork-details">
				<?php foreach ( $details as $d ) : ?>
					<div>
						<?php if ( ! empty( $d['label'] ) ) : ?><h3><?php echo esc_html( $d['label'] ); ?></h3><?php endif; ?>
						<?php if ( ! empty( $d['text'] ) ) : ?><p><?php echo esc_html( $d['text'] ); ?></p><?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="artwork-body entry-content"><?php the_content(); ?></div>
	</article>

	<?php if ( $items ) : ?>
		<div class="media-stack" data-lightbox>
			<?php foreach ( $items as $it ) : ?>
				<?php if ( 'image' === $it['type'] ) : ?>
					<?php $full = wp_get_attachment_image_url( $it['id'], 'full' ); ?>
					<?php if ( $full ) : ?>
						<a class="lb" href="<?php echo esc_url( $full ); ?>">
							<?php echo wp_get_attachment_image( $it['id'], 'ge-large', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 820px) 100vw, 820px' ) ); ?>
						</a>
					<?php endif; ?>
				<?php else : ?>
					<?php echo gianteye_video_embed( $it['url'] ); // phpcs:ignore -- oEmbed HTML from WordPress. ?>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<nav class="narrow artwork-nav" aria-label="More artworks">
		<?php
		// Previous/next within the same collection.
		if ( $term ) {
			$ids = get_posts( array(
				'post_type'      => 'artwork',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'tax_query'      => array( array( 'taxonomy' => 'collection', 'terms' => $term->term_id ) ),
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			) );
			$i = array_search( get_the_ID(), $ids, true );
			if ( false !== $i ) {
				$prev = $ids[ $i - 1 ] ?? null;
				$next = $ids[ $i + 1 ] ?? null;
				echo '<span>' . ( $prev ? '<a href="' . esc_url( get_permalink( $prev ) ) . '">&lsaquo;&nbsp; ' . esc_html( get_the_title( $prev ) ) . '</a>' : '' ) . '</span>';
				echo '<span>' . ( $next ? '<a href="' . esc_url( get_permalink( $next ) ) . '">' . esc_html( get_the_title( $next ) ) . ' &nbsp;&rsaquo;</a>' : '' ) . '</span>';
			}
		}
		?>
	</nav>
	<?php
endwhile;

get_footer();
