<?php
/**
 * Project-specific helpers used by block render.php files.
 *
 * @package lc-bot2026
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print an image from an attachment ID, falling back to a plain URL.
 *
 * @param int    $id      Attachment ID, 0 if none.
 * @param string $url     Fallback URL.
 * @param string $alt     Alt text, used for URL fallback and when the attachment has none.
 * @param string $size    Image size slug.
 * @param string $loading 'lazy' or 'eager'.
 * @param string $class   Extra class on the img.
 * @return void
 */
function lc_bot2026_image( $id, $url = '', $alt = '', $size = 'large', $loading = 'lazy', $class = '' ) {
	$attrs = array(
		'loading' => $loading,
		'class'   => $class,
	);
	if ( $id ) {
		if ( '' !== $alt ) {
			$attrs['alt'] = $alt;
		}
		echo wp_get_attachment_image( (int) $id, $size, false, $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped.
		return;
	}
	if ( $url ) {
		printf(
			'<img src="%s" alt="%s" loading="%s" class="%s">',
			esc_url( $url ),
			esc_attr( $alt ),
			esc_attr( $loading ),
			esc_attr( $class )
		);
	}
}

/**
 * Print a link, or nothing if there is no URL or text.
 *
 * @param string $text  Link text.
 * @param string $url   Link URL.
 * @param string $class CSS classes.
 * @return void
 */
function lc_bot2026_link( $text, $url, $class = 'btn' ) {
	if ( ! $url || ! $text ) {
		return;
	}
	printf( '<a class="%s" href="%s">%s</a>', esc_attr( $class ), esc_url( $url ), esc_html( $text ) );
}

/**
 * Whitelist a block surface value.
 *
 * @param string $value   Saved attribute.
 * @param string $default Fallback.
 * @return string
 */
function lc_bot2026_surface( $value, $default = 'surface' ) {
	if ( 'soft' === $value ) {
		return 'sand'; // Soft accent was replaced by Sand; pages saved with it now show Sand.
	}
	if ( in_array( $value, array( 'brandmid', 'olive' ), true ) ) {
		return 'brand'; // the same dark surface with white text; lc_bot2026_section_extras() adds surface-mid or surface-olive.
	}
	return in_array( $value, array( 'surface', 'white', 'tint', 'sand', 'brand' ), true ) ? $value : $default;
}

/**
 * Whether this install is the Fitness site. Hiking and Fitness are separate
 * WordPress sites sharing this theme; the Site-Wide Settings "Site type" picks
 * the colour scheme for the whole site.
 *
 * @return bool
 */
function lc_bot2026_is_fitness_site() {
	return 'fitness' === lc_bot2026_get_setting( 'site_mode', 'hiking' );
}

/**
 * Fitness colour scheme for every page of the Fitness site.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function lc_bot2026_fitness_body_class( $classes ) {
	if ( lc_bot2026_is_fitness_site() ) {
		$classes[] = 'theme-fitness';
	}
	return $classes;
}
add_filter( 'body_class', 'lc_bot2026_fitness_body_class' );

/**
 * Category slugs that are never shown to visitors as a topic: the two site terms,
 * and Hiking guides, which only groups the self-guided walks for the Hikes page.
 *
 * @return string[]
 */
function lc_bot2026_non_topic_slugs() {
	return array( 'hiking', 'fitness', 'hiking-guides' );
}

/**
 * The site term (hiking or fitness) a post belongs to. Hiking wins when a
 * post has both, since the hiking site is the main one.
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function lc_bot2026_post_site_term( $post_id ) {
	foreach ( array( 'hiking', 'fitness' ) as $slug ) {
		if ( has_term( $slug, 'category', $post_id ) ) {
			return get_term_by( 'slug', $slug, 'category' );
		}
	}
	return null;
}

/**
 * Posts that only belong to Fitness use the fitness colours.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function lc_bot2026_fitness_post_body_class( $classes ) {
	if ( is_singular( 'post' ) ) {
		$term = lc_bot2026_post_site_term( get_the_ID() );
		if ( $term && 'fitness' === $term->slug ) {
			$classes[] = 'theme-fitness';
		}
	}
	return $classes;
}
add_filter( 'body_class', 'lc_bot2026_fitness_post_body_class' );

/**
 * The topic term for a post card label (Running, Nutrition, Seasons ...).
 * Hiking and Fitness are the site terms, not topics, so they never show here.
 * Each post carries one topic.
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function lc_bot2026_card_term( $post_id ) {
	foreach ( get_the_category( $post_id ) as $t ) {
		if ( ! in_array( $t->slug, lc_bot2026_non_topic_slugs(), true ) ) {
			return $t;
		}
	}
	return null;
}

/**
 * Extra classes for a content block: the brush top edge and the spacing
 * choices. "none" and "small" trim the block's own top or bottom padding, for
 * back-to-back sections that share a background colour.
 *
 * @param array $attributes Block attributes.
 * @return string Leading-space class string.
 */
function lc_bot2026_section_extras( $attributes ) {
	$out = ! empty( $attributes['brushTop'] ) ? ' brush-top' : '';
	if ( 'brandmid' === ( $attributes['surface'] ?? '' ) ) {
		$out .= ' surface-mid';
	}
	if ( 'olive' === ( $attributes['surface'] ?? '' ) ) {
		$out .= ' surface-olive';
	}
	foreach ( array( 'spaceTop' => 'space-top', 'spaceBottom' => 'space-bottom' ) as $key => $class ) {
		$v = $attributes[ $key ] ?? 'normal';
		if ( in_array( $v, array( 'none', 'small' ), true ) ) {
			$out .= ' ' . $class . '-' . $v;
		}
	}
	return $out;
}

/**
 * Breadcrumb trail for the current page, without the page itself (the hero
 * heading already says where you are): Home, then the ancestors.
 *
 * Pages follow their parents. A hike follows Hikes and its category page, a blog
 * post follows Hiking Tips and Blogs and News (or Hiking Guides).
 *
 * @return array<int,array{label:string,url:string}> Empty on the home page.
 */
function lc_bot2026_breadcrumbs() {
	if ( is_front_page() ) {
		return array();
	}
	$crumbs = array( array( 'label' => 'Home', 'url' => home_url( '/' ) ) );
	$add    = static function ( $page ) use ( &$crumbs ) {
		if ( $page ) {
			$crumbs[] = array( 'label' => get_the_title( $page ), 'url' => get_permalink( $page ) );
		}
	};

	if ( is_singular( 'product' ) ) {
		$add( get_page_by_path( 'hikes' ) );
		$cats = get_the_terms( get_the_ID(), 'product_cat' );
		$cat  = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0] : null;
		if ( $cat && 'uncategorized' !== $cat->slug ) {
			$add( get_page_by_path( 'hikes/' . $cat->slug ) );
		}
	} elseif ( is_singular( 'post' ) ) {
		$add( get_page_by_path( 'hiking-tips' ) );
		$guide = has_term( 'hiking-guides', 'category' );
		$add( get_page_by_path( 'hiking-tips/' . ( $guide ? 'hiking-guides' : 'blogs-news' ) ) );
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $ancestor ) {
			$add( get_post( $ancestor ) );
		}
	}

	return count( $crumbs ) > 1 || is_page() || is_singular() ? $crumbs : array();
}

/**
 * Links between the fitness pages: the Fitness overview and its child pages. Shown
 * in the hero of each of them, since they are not in the main menu. Empty for
 * every other page.
 *
 * @return array<int,array{label:string,url:string,current:bool}>
 */
function lc_bot2026_fitness_subnav() {
	$root = get_page_by_path( 'fitness' );
	if ( ! $root || ! is_page() ) {
		return array();
	}
	$here = get_queried_object_id();
	if ( $here !== $root->ID && ! in_array( $root->ID, get_post_ancestors( $here ), true ) ) {
		return array();
	}
	$links = array( array( 'label' => 'Fitness', 'url' => get_permalink( $root ), 'current' => $here === $root->ID ) );
	$kids  = get_pages( array( 'parent' => $root->ID, 'sort_column' => 'menu_order,post_title' ) );
	foreach ( $kids as $kid ) {
		$links[] = array( 'label' => get_the_title( $kid ), 'url' => get_permalink( $kid ), 'current' => $here === $kid->ID );
	}
	return count( $links ) > 1 ? $links : array();
}
