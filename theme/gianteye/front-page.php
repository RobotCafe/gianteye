<?php
/**
 * Home: hero image (the Home page's featured image) then the collections.
 */
get_header();

$hero = 0;
if ( 'page' === get_option( 'show_on_front' ) ) {
	$hero = (int) get_post_thumbnail_id( (int) get_option( 'page_on_front' ) );
}
?>
<?php if ( $hero ) : ?>
	<div class="hero">
		<?php echo wp_get_attachment_image( $hero, 'full', false, array( 'alt' => get_bloginfo( 'name' ), 'fetchpriority' => 'high', 'sizes' => '100vw' ) ); ?>
	</div>
	<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
<?php else : ?>
	<h1 class="hero-title"><?php bloginfo( 'name' ); ?></h1>
<?php endif; ?>

<?php
// Any text written on the Home page shows above the collections.
if ( 'page' === get_option( 'show_on_front' ) ) {
	$home = get_post( (int) get_option( 'page_on_front' ) );
	if ( $home && trim( $home->post_content ) ) {
		echo '<div class="narrow entry-content" style="margin-top:64px">' . apply_filters( 'the_content', $home->post_content ) . '</div>'; // phpcs:ignore
	}
}
gianteye_collections_grid();
get_footer();
