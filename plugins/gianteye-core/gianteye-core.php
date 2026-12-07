<?php
/**
 * Plugin Name: GIANT EYE Core
 * Description: Artwork post type, Collections, artwork fields (details, videos, gallery), Wix-compatible URLs and a small contact form. Kept separate from the theme so content survives a theme change.
 * Version: 1.0.1
 * Author: Nicolas de Cosson
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

const GIANTEYE_CORE_VERSION = '1.0.1';

/* -------------------------------------------------------------------------
 * Post type and taxonomy
 *
 * URLs match the old Wix site:
 *   /portfolio-collections/<collection>/            collection page
 *   /portfolio-collections/<collection>/<artwork>/  artwork page
 * ---------------------------------------------------------------------- */
add_action( 'init', function () {
	register_taxonomy( 'collection', 'artwork', array(
		'labels'            => array(
			'name'          => 'Collections',
			'singular_name' => 'Collection',
			'add_new_item'  => 'Add New Collection',
			'edit_item'     => 'Edit Collection',
			'all_items'     => 'All Collections',
		),
		'hierarchical'      => true, // checkbox UI in the editor
		'public'            => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'portfolio-collections', 'with_front' => false ),
	) );

	register_post_type( 'artwork', array(
		'labels'        => array(
			'name'               => 'Artworks',
			'singular_name'      => 'Artwork',
			'add_new'            => 'Add New Artwork',
			'add_new_item'       => 'Add New Artwork',
			'edit_item'          => 'Edit Artwork',
			'new_item'           => 'New Artwork',
			'view_item'          => 'View Artwork',
			'all_items'          => 'All Artworks',
			'search_items'       => 'Search Artworks',
			'not_found'          => 'No artworks found',
			'featured_image'     => 'Cover image',
			'set_featured_image' => 'Set cover image',
		),
		'public'        => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-art',
		'menu_position' => 5,
		'has_archive'   => 'portfolio-collections',
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
		'taxonomies'    => array( 'collection' ),
		'rewrite'       => array( 'slug' => 'portfolio-collections/%collection%', 'with_front' => false ),
	) );

	// Fields. Exposed in the REST API so the importer can write them.
	$auth = function () { return current_user_can( 'edit_posts' ); };
	register_post_meta( 'artwork', 'ge_details', array(
		'type'          => 'array',
		'single'        => true,
		'default'       => array(),
		'auth_callback' => $auth,
		'show_in_rest'  => array(
			'schema' => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'label' => array( 'type' => 'string' ),
						'text'  => array( 'type' => 'string' ),
					),
				),
			),
		),
	) );
	register_post_meta( 'artwork', 'ge_videos', array(
		'type'          => 'array',
		'single'        => true,
		'default'       => array(),
		'auth_callback' => $auth,
		'show_in_rest'  => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ) ),
	) );
	register_post_meta( 'artwork', 'ge_gallery', array(
		'type'          => 'array',
		'single'        => true,
		'default'       => array(),
		'auth_callback' => $auth,
		'show_in_rest'  => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) ),
	) );
	// Gallery order with videos mixed in, as on Wix: list of "img:<id>" / "vid:<n>" tokens. Optional.
	register_post_meta( 'artwork', 'ge_order', array(
		'type'          => 'array',
		'single'        => true,
		'default'       => array(),
		'auth_callback' => $auth,
		'show_in_rest'  => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ) ),
	) );
	foreach ( array( 'ge_wix_id', 'ge_wix_slug' ) as $k ) {
		register_post_meta( 'artwork', $k, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
	}
	register_post_meta( 'post', 'ge_wix_slug', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
	register_post_meta( 'page', 'ge_hero_video', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
	register_post_meta( 'page', 'ge_wix_slug', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
	// Original Wix media ID on each upload, so the importer can match images.
	register_post_meta( 'attachment', 'ge_wix_id', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
	register_term_meta( 'collection', 'ge_cover', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
	register_term_meta( 'collection', 'ge_order', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
} );

// Allow filtering media by ge_wix_id in the REST API: /wp/v2/media?ge_wix_id=<32hex>
add_filter( 'rest_attachment_query', function ( $args, $request ) {
	$id = $request->get_param( 'ge_wix_id' );
	if ( $id ) {
		$args['meta_query'] = array( array( 'key' => 'ge_wix_id', 'value' => sanitize_text_field( $id ) ) );
	}
	return $args;
}, 10, 2 );

// Fill %collection% in artwork links with the artwork's first collection.
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( 'artwork' !== $post->post_type || false === strpos( $link, '%collection%' ) ) {
		return $link;
	}
	$terms = get_the_terms( $post, 'collection' );
	$slug  = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->slug : 'work';
	return str_replace( '%collection%', $slug, $link );
}, 10, 2 );

// /portfolio-collections/<collection>/<artwork>/ resolves to the artwork.
add_action( 'init', function () {
	add_rewrite_rule(
		'^portfolio-collections/([^/]+)/([^/]+)/?$',
		'index.php?post_type=artwork&name=$matches[2]',
		'top'
	);
}, 20 );

// Order artworks by menu order, then newest, on collection pages.
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_tax( 'collection' ) || $q->is_post_type_archive( 'artwork' ) ) ) {
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
		$q->set( 'posts_per_page', 100 );
	}
} );

/* -------------------------------------------------------------------------
 * One-time setup: blog posts at /post/<slug>/ like Wix, then flush rules.
 * ---------------------------------------------------------------------- */
function gianteye_core_activate() {
	global $wp_rewrite;
	if ( ! get_option( 'gianteye_core_setup_done' ) ) {
		// set_permalink_structure() updates the option AND the in-memory rules,
		// so the flush below builds rules for the new structure.
		$wp_rewrite->set_permalink_structure( '/post/%postname%/' );
		update_option( 'gianteye_core_setup_done', 1 );
	}
	flush_rewrite_rules();
}
// On activation, make the next page load (with everything registered) run the setup.
register_activation_hook( __FILE__, function () {
	delete_option( 'gianteye_core_version' );
} );
add_action( 'init', function () {
	if ( get_option( 'gianteye_core_version' ) !== GIANTEYE_CORE_VERSION ) {
		gianteye_core_activate();
		update_option( 'gianteye_core_version', GIANTEYE_CORE_VERSION );
	}
}, 99 );

/* -------------------------------------------------------------------------
 * Admin: fields box on the Artwork screen
 * ---------------------------------------------------------------------- */
add_action( 'add_meta_boxes_artwork', function () {
	add_meta_box( 'ge_fields', 'Artwork details, videos and gallery', 'gianteye_core_fields_box', 'artwork', 'normal', 'high' );
} );

function gianteye_core_fields_box( $post ) {
	wp_nonce_field( 'ge_fields_save', 'ge_fields_nonce' );
	$details = get_post_meta( $post->ID, 'ge_details', true ) ?: array();
	$videos  = get_post_meta( $post->ID, 'ge_videos', true ) ?: array();
	$gallery = get_post_meta( $post->ID, 'ge_gallery', true ) ?: array();
	while ( count( $details ) < 3 ) {
		$details[] = array( 'label' => '', 'text' => '' );
	}
	?>
	<style>
		.ge-row{display:flex;gap:8px;margin-bottom:6px}.ge-row input:first-child{width:30%}.ge-row input:last-child{flex:1}
		#ge-gallery-list{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0;min-height:20px}
		#ge-gallery-list li{list-style:none;margin:0;cursor:move;position:relative}
		#ge-gallery-list img{width:90px;height:90px;object-fit:cover;display:block;border:1px solid #ccc}
		#ge-gallery-list .ge-x{position:absolute;top:0;right:0;background:#000;color:#fff;border:0;cursor:pointer;line-height:1;padding:2px 5px}
	</style>
	<h4 style="margin-bottom:4px">Details</h4>
	<p class="description" style="margin-top:0">Shown as columns under the title, for example "Project type / Kinect Depth", "Date / 2012", "Location / Windsor Riverfront". Leave a row empty to hide it.</p>
	<div id="ge-details">
		<?php foreach ( $details as $i => $d ) : ?>
			<div class="ge-row">
				<input type="text" name="ge_details[<?php echo (int) $i; ?>][label]" value="<?php echo esc_attr( $d['label'] ?? '' ); ?>" placeholder="Label">
				<input type="text" name="ge_details[<?php echo (int) $i; ?>][text]" value="<?php echo esc_attr( $d['text'] ?? '' ); ?>" placeholder="Text">
			</div>
		<?php endforeach; ?>
	</div>
	<button type="button" class="button" id="ge-add-detail">Add a row</button>

	<h4 style="margin-bottom:4px">Videos</h4>
	<p class="description" style="margin-top:0">One YouTube or Vimeo link per line.</p>
	<textarea name="ge_videos" rows="4" style="width:100%"><?php echo esc_textarea( implode( "\n", $videos ) ); ?></textarea>

	<h4 style="margin-bottom:4px">Gallery</h4>
	<p class="description" style="margin-top:0">Images shown on the artwork page, in this order. Drag to reorder.</p>
	<ul id="ge-gallery-list">
		<?php foreach ( $gallery as $id ) : $src = wp_get_attachment_image_url( $id, 'thumbnail' ); if ( ! $src ) { continue; } ?>
			<li data-id="<?php echo (int) $id; ?>"><img src="<?php echo esc_url( $src ); ?>" alt=""><button type="button" class="ge-x" title="Remove">&times;</button></li>
		<?php endforeach; ?>
	</ul>
	<input type="hidden" name="ge_gallery" id="ge-gallery" value="<?php echo esc_attr( implode( ',', $gallery ) ); ?>">
	<button type="button" class="button button-primary" id="ge-add-images">Add images</button>
	<script>
	jQuery(function ($) {
		var $list = $('#ge-gallery-list'), $field = $('#ge-gallery');
		function sync() { $field.val($list.children().map(function () { return $(this).data('id'); }).get().join(',')); }
		$list.sortable({ update: sync });
		$list.on('click', '.ge-x', function () { $(this).parent().remove(); sync(); });
		var frame;
		$('#ge-add-images').on('click', function () {
			frame = frame || wp.media({ title: 'Add images to gallery', multiple: 'add', library: { type: 'image' }, button: { text: 'Add to gallery' } });
			frame.off('select').on('select', function () {
				frame.state().get('selection').each(function (a) {
					a = a.toJSON();
					var src = (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url);
					$list.append('<li data-id="' + a.id + '"><img src="' + src + '" alt=""><button type="button" class="ge-x" title="Remove">&times;</button></li>');
				});
				sync();
			});
			frame.open();
		});
		var n = $('#ge-details .ge-row').length;
		$('#ge-add-detail').on('click', function () {
			$('#ge-details').append('<div class="ge-row"><input type="text" name="ge_details[' + n + '][label]" placeholder="Label"><input type="text" name="ge_details[' + n + '][text]" placeholder="Text"></div>');
			n++;
		});
	});
	</script>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( $screen && 'artwork' === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
		wp_enqueue_script( 'jquery-ui-sortable' );
	}
} );

add_action( 'save_post_artwork', function ( $post_id ) {
	if ( ! isset( $_POST['ge_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ge_fields_nonce'] ) ), 'ge_fields_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$details = array();
	foreach ( (array) ( $_POST['ge_details'] ?? array() ) as $row ) {
		$label = sanitize_text_field( wp_unslash( $row['label'] ?? '' ) );
		$text  = sanitize_text_field( wp_unslash( $row['text'] ?? '' ) );
		if ( '' !== $label || '' !== $text ) {
			$details[] = array( 'label' => $label, 'text' => $text );
		}
	}
	update_post_meta( $post_id, 'ge_details', $details );

	$videos = array_values( array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( "\n", wp_unslash( $_POST['ge_videos'] ?? '' ) ) ) ) ) );
	update_post_meta( $post_id, 'ge_videos', $videos );

	$old_gallery = get_post_meta( $post_id, 'ge_gallery', true ) ?: array();
	$gallery     = array_values( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ge_gallery'] ?? '' ) ) ) ) ) );
	update_post_meta( $post_id, 'ge_gallery', $gallery );
	// Edited by hand: the imported mixed order no longer applies.
	if ( $gallery !== $old_gallery || count( $videos ) !== count( get_post_meta( $post_id, 'ge_videos', true ) ?: array() ) ) {
		delete_post_meta( $post_id, 'ge_order' );
	}
	// No cover set: use the first gallery image.
	if ( ! has_post_thumbnail( $post_id ) && $gallery ) {
		set_post_thumbnail( $post_id, $gallery[0] );
	}
} );

/* -------------------------------------------------------------------------
 * Helpers for the theme
 * ---------------------------------------------------------------------- */

/** Ordered list of ['type'=>'image','id'=>..] / ['type'=>'video','url'=>..] for an artwork. */
function gianteye_media_items( $post_id ) {
	$gallery = get_post_meta( $post_id, 'ge_gallery', true ) ?: array();
	$videos  = get_post_meta( $post_id, 'ge_videos', true ) ?: array();
	$order   = get_post_meta( $post_id, 'ge_order', true ) ?: array();
	$items   = array();
	if ( $order ) {
		$used_img = array();
		$used_vid = array();
		foreach ( $order as $tok ) {
			list( $kind, $val ) = array_pad( explode( ':', $tok, 2 ), 2, '' );
			if ( 'img' === $kind && in_array( (int) $val, $gallery, true ) ) {
				$items[]    = array( 'type' => 'image', 'id' => (int) $val );
				$used_img[] = (int) $val;
			} elseif ( 'vid' === $kind && isset( $videos[ (int) $val ] ) ) {
				$items[]    = array( 'type' => 'video', 'url' => $videos[ (int) $val ] );
				$used_vid[] = (int) $val;
			}
		}
		// Anything added later that the order list doesn't know about goes at the end.
		foreach ( $gallery as $id ) {
			if ( ! in_array( $id, $used_img, true ) ) {
				$items[] = array( 'type' => 'image', 'id' => $id );
			}
		}
		foreach ( $videos as $i => $url ) {
			if ( ! in_array( $i, $used_vid, true ) ) {
				$items[] = array( 'type' => 'video', 'url' => $url );
			}
		}
		return $items;
	}
	foreach ( $videos as $url ) {
		$items[] = array( 'type' => 'video', 'url' => $url );
	}
	foreach ( $gallery as $id ) {
		$items[] = array( 'type' => 'image', 'id' => $id );
	}
	return $items;
}

/* -------------------------------------------------------------------------
 * Redirects from old Wix URLs that changed shape
 * ---------------------------------------------------------------------- */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	$map  = array(
		'portfolio-collections' => '/',
		'portfolio'             => '/',
		'work'                  => '/',
	);
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
	// An artwork reached with the wrong collection segment.
	if ( preg_match( '#^portfolio-collections/[^/]+/([^/]+)$#', $path, $m ) ) {
		$p = get_page_by_path( $m[1], OBJECT, 'artwork' );
		if ( $p ) {
			wp_safe_redirect( get_permalink( $p ), 301 );
			exit;
		}
	}
} );

/* -------------------------------------------------------------------------
 * Contact form: [gianteye_contact]
 * Sends to the site admin email. Honeypot field plus a minimum fill time.
 * ---------------------------------------------------------------------- */
add_shortcode( 'gianteye_contact', function () {
	$status = isset( $_GET['contact'] ) ? sanitize_key( $_GET['contact'] ) : '';
	ob_start();
	if ( 'sent' === $status ) {
		echo '<p class="ge-contact-msg">Thanks, your message was sent.</p>';
	} elseif ( 'error' === $status ) {
		echo '<p class="ge-contact-msg ge-contact-err">Sorry, the message could not be sent. Please check the fields and try again.</p>';
	}
	?>
	<form class="ge-contact" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="gianteye_contact">
		<input type="hidden" name="ge_t" value="<?php echo esc_attr( time() ); ?>">
		<?php wp_nonce_field( 'gianteye_contact', 'ge_contact_nonce' ); ?>
		<p><label>Name<br><input type="text" name="ge_name" required maxlength="100" autocomplete="name"></label></p>
		<p><label>Email<br><input type="email" name="ge_email" required maxlength="200" autocomplete="email"></label></p>
		<p><label>Message<br><textarea name="ge_message" required rows="6" maxlength="5000"></textarea></label></p>
		<p class="ge-hp" aria-hidden="true"><label>Leave this empty<input type="text" name="ge_website" tabindex="-1" autocomplete="off"></label></p>
		<p><button type="submit">Send</button></p>
	</form>
	<?php
	return ob_get_clean();
} );

function gianteye_contact_handle() {
	$back = wp_get_referer() ?: home_url( '/' );
	$back = remove_query_arg( 'contact', $back );
	$ok   = isset( $_POST['ge_contact_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ge_contact_nonce'] ) ), 'gianteye_contact' );
	$name = sanitize_text_field( wp_unslash( $_POST['ge_name'] ?? '' ) );
	$mail = sanitize_email( wp_unslash( $_POST['ge_email'] ?? '' ) );
	$msg  = sanitize_textarea_field( wp_unslash( $_POST['ge_message'] ?? '' ) );
	$hp   = (string) ( $_POST['ge_website'] ?? '' );
	$t    = (int) ( $_POST['ge_t'] ?? 0 );
	// Bots: pretend success so they learn nothing.
	if ( '' !== $hp || ( time() - $t ) < 3 ) {
		wp_safe_redirect( add_query_arg( 'contact', 'sent', $back ) . '#contact' );
		exit;
	}
	if ( ! $ok || '' === $name || ! is_email( $mail ) || '' === $msg ) {
		wp_safe_redirect( add_query_arg( 'contact', 'error', $back ) . '#contact' );
		exit;
	}
	$sent = wp_mail(
		get_option( 'admin_email' ),
		'[GIANT EYE] Message from ' . $name,
		"Name: $name\nEmail: $mail\n\n$msg",
		array( 'Reply-To: ' . $name . ' <' . $mail . '>' )
	);
	wp_safe_redirect( add_query_arg( 'contact', $sent ? 'sent' : 'error', $back ) . '#contact' );
	exit;
}
add_action( 'admin_post_nopriv_gianteye_contact', 'gianteye_contact_handle' );
add_action( 'admin_post_gianteye_contact', 'gianteye_contact_handle' );
