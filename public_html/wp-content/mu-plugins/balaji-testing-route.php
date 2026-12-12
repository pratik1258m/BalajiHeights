<?php
/**
 * Balaji Heights - Testing Route & Codebase Updates
 *
 * Routes /testing (and /testing/) to the updated homepage preview without
 * modifying the live homepage (/) or requiring database edits.
 * To promote these updates to the homepage later, set
 * BALAJI_APPLY_UPDATES_TO_HOME to true.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'BALAJI_HOME_PAGE_ID' ) ) {
	define( 'BALAJI_HOME_PAGE_ID', 1233 );
}

if ( ! defined( 'BALAJI_TESTING_SLUG' ) ) {
	define( 'BALAJI_TESTING_SLUG', 'testing' );
}

if ( ! defined( 'BALAJI_APPLY_UPDATES_TO_HOME' ) ) {
	define( 'BALAJI_APPLY_UPDATES_TO_HOME', false );
}

/**
 * Determine whether the current HTTP request targets the /testing/ route.
 */
function balaji_is_testing_route() {
	static $is_testing = null;
	if ( null !== $is_testing ) {
		return $is_testing;
	}

	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		$is_testing = false;
		return false;
	}

	$req_uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	$req_path = (string) parse_url( $req_uri, PHP_URL_PATH );

	$home_path = (string) parse_url( home_url( '/' ), PHP_URL_PATH );
	$home_path = '/' . trim( $home_path, '/' );
	if ( '/' !== $home_path && 0 === strpos( $req_path, $home_path ) ) {
		$req_path = substr( $req_path, strlen( $home_path ) );
	}

	$normalized = trim( $req_path, '/' );
	$is_testing = ( BALAJI_TESTING_SLUG === strtolower( $normalized ) );
	return $is_testing;
}

/**
 * Determine whether the PDF updates should render for the current request.
 */
function balaji_should_render_updates() {
	if ( balaji_is_testing_route() ) {
		return true;
	}
	if ( BALAJI_APPLY_UPDATES_TO_HOME && is_front_page() ) {
		return true;
	}
	return false;
}

/**
 * Route /testing/ to the main page cleanly with HTTP 200 and no caching.
 */
add_filter(
	'request',
	function ( $query_vars ) {
		if ( ! balaji_is_testing_route() ) {
			return $query_vars;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		return array(
			'page_id' => BALAJI_HOME_PAGE_ID,
		);
	},
	99
);

/**
 * Prevent WordPress from canonical-redirecting /testing/ back to /.
 */
add_filter(
	'redirect_canonical',
	function ( $redirect_url ) {
		if ( balaji_is_testing_route() ) {
			return false;
		}
		return $redirect_url;
	},
	10
);

/**
 * Send no-cache and noindex headers on the /testing/ route.
 */
add_action(
	'send_headers',
	function () {
		if ( ! balaji_is_testing_route() ) {
			return;
		}
		status_header( 200 );
		nocache_headers();
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'X-Robots-Tag: noindex, nofollow' );
	}
);

add_action(
	'wp_head',
	function () {
		if ( balaji_is_testing_route() ) {
			echo "<meta name=\"robots\" content=\"noindex, nofollow\" />\n";
		}
	},
	1
);

/**
 * Replace outdated SEO/social share metadata ("Shree Uma Heights" description and
 * old "RCC SUPERSTRUCTURE" og:image) when rendering updates.
 */
function balaji_get_updated_meta_desc() {
	return 'Balaji Heights, Borivali East — Spacious 1 & 2 BHK residences. OC application submitted; ready-to-move-in homes coming soon. Enquire now for pricing and possession updates.';
}

function balaji_get_updated_share_image_url() {
	return content_url( 'uploads/2024/05/Elevation-01-Compress-1.png' );
}

add_filter(
	'wpseo_metadesc',
	function ( $desc ) {
		return balaji_should_render_updates() ? balaji_get_updated_meta_desc() : $desc;
	},
	99
);

add_filter(
	'wpseo_opengraph_desc',
	function ( $desc ) {
		return balaji_should_render_updates() ? balaji_get_updated_meta_desc() : $desc;
	},
	99
);

add_filter(
	'wpseo_opengraph_image',
	function ( $image_url ) {
		return balaji_should_render_updates() ? balaji_get_updated_share_image_url() : $image_url;
	},
	99
);

add_filter(
	'wpseo_schema_graph',
	function ( $graph ) {
		if ( ! balaji_should_render_updates() || ! is_array( $graph ) ) {
			return $graph;
		}

		$new_desc = balaji_get_updated_meta_desc();
		$new_img  = balaji_get_updated_share_image_url();

		foreach ( $graph as &$piece ) {
			if ( ! is_array( $piece ) || empty( $piece['@type'] ) ) {
				continue;
			}
			if ( 'WebPage' === $piece['@type'] ) {
				$piece['description']  = $new_desc;
				$piece['thumbnailUrl'] = $new_img;
			} elseif ( 'ImageObject' === $piece['@type'] && isset( $piece['@id'] ) && false !== strpos( (string) $piece['@id'], '#primaryimage' ) ) {
				$piece['url']        = $new_img;
				$piece['contentUrl'] = $new_img;
			}
		}
		unset( $piece );

		return $graph;
	},
	99
);

/**
 * Enqueue dedicated styles and scripts for the updated sections.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! balaji_should_render_updates() ) {
			return;
		}

		$base_dir = __DIR__ . '/balaji-testing';
		$base_url = content_url( 'mu-plugins/balaji-testing' );

		$css_path  = $base_dir . '/testing.css';
		$js_path   = $base_dir . '/testing.js';
		$gsap_path = $base_dir . '/vendor/gsap.min.js';
		$st_path   = $base_dir . '/vendor/ScrollTrigger.min.js';
		$len_path  = $base_dir . '/vendor/lenis.min.js';

		wp_enqueue_style(
			'balaji-testing-updates',
			$base_url . '/testing.css',
			array(),
			file_exists( $css_path ) ? (string) filemtime( $css_path ) : '1.0.0'
		);

		wp_enqueue_script(
			'balaji-gsap',
			$base_url . '/vendor/gsap.min.js',
			array(),
			file_exists( $gsap_path ) ? (string) filemtime( $gsap_path ) : '3.12.5',
			true
		);

		wp_enqueue_script(
			'balaji-gsap-scrolltrigger',
			$base_url . '/vendor/ScrollTrigger.min.js',
			array( 'balaji-gsap' ),
			file_exists( $st_path ) ? (string) filemtime( $st_path ) : '3.12.5',
			true
		);

		wp_enqueue_script(
			'balaji-lenis',
			$base_url . '/vendor/lenis.min.js',
			array(),
			file_exists( $len_path ) ? (string) filemtime( $len_path ) : '1.1.18',
			true
		);

		wp_enqueue_script(
			'balaji-testing-updates',
			$base_url . '/testing.js',
			array( 'balaji-gsap', 'balaji-gsap-scrolltrigger', 'balaji-lenis' ),
			file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.0',
			true
		);
	},
	99
);

/**
 * Apply all content and DOM updates to page 1233 when on /testing/ (or promoted).
 */
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! balaji_should_render_updates() ) {
			return $content;
		}

		if ( ! in_the_loop() || ! is_main_query() || (int) get_the_ID() !== BALAJI_HOME_PAGE_ID ) {
			return $content;
		}

		require_once __DIR__ . '/balaji-testing/sections.php';

		$updated = balaji_transform_homepage_html( $content );

		// When running on a local host (e.g. localhost:8088), rewrite production upload URLs
		// so media loads directly from the local wp-content directory.
		$home_host = (string) parse_url( home_url( '/' ), PHP_URL_HOST );
		if ( $home_host && 'balajiheights.in' !== strtolower( $home_host ) && false === strpos( strtolower( $home_host ), 'balajiheights.in' ) ) {
			$local_content = rtrim( content_url( '/' ), '/' ) . '/';
			$updated       = str_replace(
				array(
					'https://balajiheights.in/wp-content/',
					'http://balajiheights.in/wp-content/',
					'https://balajiheights.in//wp-content/',
				),
				$local_content,
				$updated
			);
		}

		return $updated;
	},
	999
);
