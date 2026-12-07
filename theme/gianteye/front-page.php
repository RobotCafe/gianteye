<?php
/**
 * Home: hero image (the Home page's featured image) then the collections.
 */
get_header();

$hero  = 0;
$video = '';
if ( 'page' === get_option( 'show_on_front' ) ) {
	$front = (int) get_option( 'page_on_front' );
	$hero  = (int) get_post_thumbnail_id( $front );
	// Optional looping hero video: Home page custom field ge_hero_video = media library ID of an .mp4.
	$vid   = (int) get_post_meta( $front, 'ge_hero_video', true );
	$video = $vid ? wp_get_attachment_url( $vid ) : '';
}
?>
<?php if ( $video ) : ?>
	<div class="hero">
		<video autoplay muted loop playsinline preload="auto" <?php echo $hero ? 'poster="' . esc_url( wp_get_attachment_image_url( $hero, 'full' ) ) . '"' : ''; ?> aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<source src="<?php echo esc_url( $video ); ?>" type="video/mp4">
		</video>
	</div>
	<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
<?php elseif ( $hero ) : ?>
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
