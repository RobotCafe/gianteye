<?php
/**
 * GIANT EYE theme setup.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	register_nav_menus( array( 'primary' => 'Main menu' ) );
	add_image_size( 'ge-card', 900, 900, true );
	add_image_size( 'ge-large', 1640, 0, false );
} );

// Content width for embeds.
$GLOBALS['content_width'] = 820;

add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'gianteye-fonts', 'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Space+Grotesk:wght@400;500;700&display=swap', array(), null );
	wp_enqueue_style( 'gianteye', get_stylesheet_uri(), array( 'gianteye-fonts' ), $v );
	wp_enqueue_script( 'gianteye', get_template_directory_uri() . '/assets/site.js', array(), $v, array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

add_filter( 'wp_resource_hints', function ( $urls, $type ) {
	if ( 'preconnect' === $type ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}, 10, 2 );

/** Collections in display order (term meta ge_order), hiding empty ones. */
function gianteye_collections() {
	if ( ! taxonomy_exists( 'collection' ) ) {
		return array();
	}
	$terms = get_terms( array( 'taxonomy' => 'collection', 'hide_empty' => true ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort( $terms, function ( $a, $b ) {
		return (int) get_term_meta( $a->term_id, 'ge_order', true ) <=> (int) get_term_meta( $b->term_id, 'ge_order', true );
	} );
	return $terms;
}

/** Cover image ID for a collection: its own cover, else the cover of its first artwork. */
function gianteye_collection_cover( $term ) {
	$id = (int) get_term_meta( $term->term_id, 'ge_cover', true );
	if ( $id ) {
		return $id;
	}
	$p = get_posts( array(
		'post_type'      => 'artwork',
		'posts_per_page' => 1,
		'tax_query'      => array( array( 'taxonomy' => 'collection', 'terms' => $term->term_id ) ),
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'fields'         => 'ids',
	) );
	return $p ? (int) get_post_thumbnail_id( $p[0] ) : 0;
}

/** Grid of collection cards, used on the home page and /portfolio-collections/. */
function gianteye_collections_grid() {
	$terms = gianteye_collections();
	if ( ! $terms ) {
		return;
	}
	echo '<div class="collections-grid">';
	foreach ( $terms as $t ) {
		$img = gianteye_collection_cover( $t );
		printf(
			'<a class="collection-card" href="%s">%s<span>%s</span></a>',
			esc_url( get_term_link( $t ) ),
			$img ? wp_get_attachment_image( $img, 'ge-card', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '',
			esc_html( $t->name )
		);
	}
	echo '</div>';
}

/** Responsive embed for a YouTube/Vimeo link; plain link for anything else. */
function gianteye_video_embed( $url ) {
	$html = wp_oembed_get( $url, array( 'width' => 820 ) );
	if ( $html ) {
		return '<div class="video-embed">' . $html . '</div>';
	}
	return '<p class="video-link"><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Watch video</a></p>';
}

/** Fallback menu matching the old Wix site, used until a menu is set in Appearance > Menus. */
function gianteye_fallback_menu() {
	$items = '';
	$work  = '';
	foreach ( gianteye_collections() as $t ) {
		$work .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $t ) ), esc_html( $t->name ) );
	}
	$items .= '<li class="menu-item-has-children"><a href="' . esc_url( home_url( '/' ) ) . '">Work</a>' . ( $work ? '<ul class="sub-menu">' . $work . '</ul>' : '' ) . '</li>';
	foreach ( array( 'about' => 'About', 'cv' => 'CV', 'blog' => 'Blog' ) as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$items .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $page ) ), esc_html( $label ) );
		}
	}
	$items .= '<li><a href="http://robotcafe.ca/">RobotCaf&eacute;</a></li>';
	echo '<ul>' . $items . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
}

/** Open Graph tags and a description, so shared links show the artwork. */
add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
		return; // an SEO plugin handles this.
	}
	$title = wp_get_document_title();
	$desc  = get_bloginfo( 'description' );
	$img   = '';
	$url   = home_url( add_query_arg( array() ) );
	if ( is_singular() ) {
		$post = get_queried_object();
		$desc = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 30, '…' );
		$img  = get_the_post_thumbnail_url( $post, 'large' );
		$url  = get_permalink( $post );
	} elseif ( is_tax( 'collection' ) ) {
		$term = get_queried_object();
		$desc = $term->description ?: $desc;
		$id   = gianteye_collection_cover( $term );
		$img  = $id ? wp_get_attachment_image_url( $id, 'large' ) : '';
		$url  = get_term_link( $term );
	}
	if ( ! $desc ) {
		$desc = 'Interactive art, installation art and public sculpture by Nicolas de Cosson.';
	}
	printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $desc ) );
	printf( "<meta property=\"og:title\" content=\"%s\">\n", esc_attr( $title ) );
	printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $desc ) );
	printf( "<meta property=\"og:url\" content=\"%s\">\n", esc_url( $url ) );
	printf( "<meta property=\"og:type\" content=\"%s\">\n", is_singular( 'post' ) ? 'article' : 'website' );
	printf( "<meta property=\"og:site_name\" content=\"%s\">\n", esc_attr( get_bloginfo( 'name' ) ) );
	if ( $img ) {
		printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $img ) );
		echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
	}
}, 5 );

// "js" class as early as possible, so scroll-reveal styles only apply when scripts run.
add_action( 'wp_head', function () {
	echo "<script>document.documentElement.classList.add('js');</script>
";
}, 1 );

// page-slug-<slug> body class, for page-specific layout (About).
add_filter( 'body_class', function ( $classes ) {
	if ( is_page() ) {
		$classes[] = 'page-slug-' . sanitize_html_class( get_post_field( 'post_name', get_queried_object_id() ) );
	}
	return $classes;
} );
