<?php
/**
 * Balaji Heights - Updated Section Builders & DOM Transformer
 *
 * Matches the luxury Balaji Heights aesthetic (#B42226 / #6D1014 royal crimson,
 * #C19E55 champagne gold, #FFFFFF / #C19E550F surfaces, Rubik & Poppins fonts)
 * while preserving the existing carousel and Configuration table.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build an HTML fragment node cleanly into the target DOMDocument.
 */
function balaji_import_html( DOMDocument $doc, $html ) {
	$fragment = $doc->createDocumentFragment();
	$tmp      = new DOMDocument( '1.0', 'UTF-8' );
	$prev     = libxml_use_internal_errors( true );
	$tmp->loadHTML( '<?xml encoding="utf-8" ?><div id="bh-frag-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );

	$root = $tmp->getElementById( 'bh-frag-root' );
	if ( $root ) {
		foreach ( $root->childNodes as $child ) {
			$fragment->appendChild( $doc->importNode( $child, true ) );
		}
	}
	return $fragment;
}

/**
 * Return current dated progress media items from wp-content/uploads/project-progress/ if present.
 */
function balaji_get_progress_media_items() {
	$upload_dir = wp_upload_dir();
	$dir        = trailingslashit( $upload_dir['basedir'] ) . 'project-progress';
	$url_base   = trailingslashit( $upload_dir['baseurl'] ) . 'project-progress';

	$items = array();
	if ( ! is_dir( $dir ) ) {
		return $items;
	}

	$captions = array();
	$cap_file = $dir . '/captions.json';
	if ( file_exists( $cap_file ) ) {
		$decoded = json_decode( (string) file_get_contents( $cap_file ), true );
		if ( is_array( $decoded ) ) {
			$captions = $decoded;
		}
	}

	$allowed_img = array( 'jpg', 'jpeg', 'png', 'webp' );
	$allowed_vid = array( 'mp4', 'mov', 'webm' );

	$files = scandir( $dir );
	if ( ! is_array( $files ) ) {
		return $items;
	}

	foreach ( $files as $file ) {
		if ( '.' === $file || '..' === $file || 'captions.json' === $file || 0 === strpos( $file, '.' ) ) {
			continue;
		}
		$full = $dir . '/' . $file;
		if ( ! is_file( $full ) ) {
			continue;
		}
		$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
		if ( in_array( $ext, $allowed_img, true ) ) {
			$type = 'image';
		} elseif ( in_array( $ext, $allowed_vid, true ) ) {
			$type = 'video';
		} else {
			continue;
		}

		$meta  = isset( $captions[ $file ] ) && is_array( $captions[ $file ] ) ? $captions[ $file ] : array();
		$label = ! empty( $meta['title'] ) ? $meta['title'] : ucwords( str_replace( array( '-', '_' ), ' ', pathinfo( $file, PATHINFO_FILENAME ) ) );
		$date  = ! empty( $meta['date'] ) ? $meta['date'] : gmdate( 'd M Y', (int) filemtime( $full ) );

		$items[] = array(
			'type' => $type,
			'url'  => $url_base . '/' . rawurlencode( $file ),
			'alt'  => $label,
			'date' => $date,
		);
	}

	return $items;
}

/**
 * 1. Fallback Hero Slide (used when inserting a hero banner if not already in DOM)
 */
function balaji_render_plain_hero_slide_html( $image_url, $alt = 'Balaji Heights - 1 & 2 BHK Apartments', $extra_class = 'bh-hero-plain-slide' ) {
	$slide_classes = trim( 'swiper-slide ' . $extra_class );
	ob_start();
	?>
	<div class="<?php echo esc_attr( $slide_classes ); ?>" role="group" aria-roledescription="slide" aria-label="1">
		<figure class="swiper-slide-inner">
			<img decoding="async" fetchpriority="high" class="swiper-slide-image" src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $alt ); ?>" />
		</figure>
	</div>
	<?php
	return trim( (string) ob_get_clean() );
}

/**
 * 1a. OC Application Submitted Hero Slide (kept available if promoted/restored later)
 */
function balaji_render_oc_hero_slide_html( $variant = 'desktop' ) {
	$logo_url      = esc_url( content_url( 'uploads/2020/05/Balaji-Heights-Eng-Logo-1536x391.png' ) );
	$elevation_url = esc_url( content_url( 'uploads/2024/05/Elevation-01-Compress-1.png' ) );
	$is_mobile     = ( 'mobile' === $variant );
	$slide_cls     = 'bh-oc-hero bh-oc-hero--' . ( $is_mobile ? 'mobile' : 'desktop' );
	ob_start();
	?>
	<div class="swiper-slide bh-oc-hero-slide" role="group" aria-roledescription="slide" aria-label="2">
		<figure class="swiper-slide-inner bh-oc-hero-slide__inner">
			<div class="<?php echo esc_attr( $slide_cls ); ?>">
				<div class="bh-oc-hero__bg" aria-hidden="true">
					<img src="<?php echo $elevation_url; ?>" alt="" class="bh-oc-hero__tower" />
					<div class="bh-oc-hero__scrim"></div>
				</div>
				<div class="bh-oc-hero__content">
					<div class="bh-oc-hero__brand-row">
						<span class="bh-oc-hero__logo-pill">
							<img src="<?php echo $logo_url; ?>" alt="Balaji Heights" class="bh-oc-hero__logo" />
						</span>
						<span class="bh-oc-hero__rera">MahaRERA: P51800055537</span>
					</div>
					<span class="bh-oc-hero__status-pill">OC Application Submitted</span>
					<h2 class="bh-oc-hero__title">YOUR DREAM HOME IS ALMOST READY.</h2>
					<p class="bh-oc-hero__meta">
						<span>Balaji Heights, Borivali East</span>
						<span class="bh-oc-hero__dot" aria-hidden="true">&bull;</span>
						<span>Spacious 1 &amp; 2 BHK Residences</span>
					</p>
					<p class="bh-oc-hero__copy">
						Ready-to-move-in homes coming soon.<br />
						Final opportunities available. Enquire now for pricing and possession updates.
					</p>
					<div class="bh-oc-hero__actions">
						<a href="#brave_open_popup_1550" class="bh-hero-cta bh-hero-cta--primary" data-bh-enquiry="Get Latest Price - Main Banner">
							Get Latest Price
						</a>
						<a href="#brave_open_popup_1550" class="bh-hero-cta bh-hero-cta--outline" data-bh-enquiry="Book a Site Visit - Main Banner">
							Book a Site Visit
						</a>
					</div>
				</div>
			</div>
		</figure>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * 1a. Hero Slide Buttons Overlay (positioned per slide on remaining generic image slides)
 */
function balaji_render_hero_buttons_overlay_html( $variant = 'desktop', $slide_num = 1 ) {
	$classes = sprintf(
		'bh-hero-btn-overlay bh-hero-btn-overlay--%s bh-hero-btn-overlay--slide-%d',
		esc_attr( $variant ),
		(int) $slide_num
	);
	ob_start();
	?>
	<div class="<?php echo $classes; ?>">
		<a href="#brave_open_popup_1550" class="bh-hero-cta bh-hero-cta--primary" data-bh-enquiry="Get Latest Price - Main Banner">
			Get Latest Price
		</a>
		<a href="#brave_open_popup_1550" class="bh-hero-cta bh-hero-cta--outline" data-bh-enquiry="Book a Site Visit - Main Banner">
			Book a Site Visit
		</a>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * 1a-bis. Replacement gold banner covering the outdated RERA date text on WhatsApp hero creatives.
 */
function balaji_render_rera_replacement_badge_html( $variant = 'desktop' ) {
	$cls = sprintf( 'bh-rera-replace bh-rera-replace--%s', esc_attr( $variant ) );
	return '<span class="' . $cls . '">OC Application Submitted &bull; Enquire Now</span>';
}

/**
 * 1b. Short OC Update Strip right below the hero banner (#oc-status)
 */
function balaji_render_oc_strip_and_modal_html() {
	$rera_pdf     = esc_url( content_url( 'uploads/2024/12/Balaji-Rera-Certificate-P51800055537.pdf' ) );
	$annexure_pdf = esc_url( content_url( 'uploads/2026/11/Annexure-and-Indexes.pdf' ) );

	ob_start();
	?>
	<section id="oc-status" class="bh-oc-band" aria-labelledby="bh-oc-heading">
		<div class="bh-wrap bh-oc-band__inner">
			<div class="bh-oc-band__copy">
				<div class="bh-oc-band__top">
					<span class="bh-oc-band__tag">OC Application Submitted</span>
					<h2 id="bh-oc-heading" class="bh-oc-band__title">Occupation Certificate (OC) Update</h2>
				</div>
				<p class="bh-oc-band__text">
					Balaji Heights has applied for the Occupation Certificate (OC). The application is currently under process.
					We look forward to welcoming you to your dream home soon. For the latest OC and possession updates, please contact our team.
				</p>
			</div>
			<div class="bh-oc-band__action">
				<div class="bh-oc-band__enquiry">
					<a href="#brave_open_popup_1550" class="bh-btn bh-btn--crimson-rect" data-bh-enquiry="Get Latest Price - Main Banner">
						Get Latest Price
					</a>
					<a href="#brave_open_popup_1550" class="bh-btn bh-btn--crimson-outline-rect" data-bh-enquiry="Book a Site Visit - Main Banner">
						Book a Site Visit
					</a>
				</div>
				<button type="button" class="bh-btn bh-btn--crimson-rect" data-bh-open-oc-modal="true">
					View OC Update
				</button>
			</div>
		</div>
	</section>

	<div id="bh-oc-modal" class="bh-modal" role="dialog" aria-modal="true" aria-labelledby="bh-oc-modal-title" hidden>
		<div class="bh-modal__backdrop" data-bh-close-oc-modal="true"></div>
		<div class="bh-modal__dialog">
			<button type="button" class="bh-modal__close" data-bh-close-oc-modal="true" aria-label="Close OC Update dialog">&times;</button>
			<span class="bh-modal__eyebrow">Official Project Status</span>
			<h3 id="bh-oc-modal-title" class="bh-modal__title">Occupation Certificate (OC) Update</h3>
			<div class="bh-modal__status-box">
				<strong>Current Status:</strong> OC Application Submitted &mdash; Under Process
			</div>
			<p>
				Balaji Heights (Borivali East) has applied for the Occupation Certificate (OC). The application is currently under process.
				Official OC receipt will be announced once formally issued.
			</p>
			<ul class="bh-modal__list">
				<li><strong>MahaRERA Registration:</strong> P51800055537</li>
				<li><strong>Sales Enquiries:</strong> <a href="tel:+918956680120">+91 89566 80120</a> &bull; <a href="mailto:info.balajiheights@gmail.com">info.balajiheights@gmail.com</a></li>
				<li><strong>Customer Assistance Desk:</strong> B Wing, 1st Floor, Gym Area (12 PM &ndash; 6 PM) &bull; WhatsApp <a href="https://wa.me/919082724650" target="_blank" rel="noopener noreferrer">+91 90827 24650</a></li>
			</ul>
			<div class="bh-modal__docs">
				<a href="<?php echo $rera_pdf; ?>" target="_blank" rel="noopener noreferrer" class="bh-link-pill">MahaRERA Certificate (PDF)</a>
				<a href="<?php echo $annexure_pdf; ?>" target="_blank" rel="noopener noreferrer" class="bh-link-pill">Annexures &amp; Index (PDF)</a>
			</div>
			<div class="bh-modal__footer">
				<a href="#brave_open_popup_1550" class="bh-btn bh-btn--crimson-rect" data-bh-close-oc-modal="true" data-bh-enquiry="OC &amp; Possession Updates">
					Get Latest Price
				</a>
				<a href="#possession-assistance" class="bh-btn bh-btn--crimson-outline-rect" data-bh-close-oc-modal="true">
					Possession Assistance
				</a>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * 2b. Inventory Highlight Banner & Terms injected cleanly inside the original #configuration section
 */
function balaji_render_config_highlight_html() {
	ob_start();
	?>
			<div class="bh-config-highlight">
			<div class="bh-config-highlight__row">
				<span class="bh-config-highlight__pill">Only 1 Unit Left</span>
				<div class="bh-config-highlight__text">
					<span class="bh-config-highlight__line"><strong>1 BHK</strong> &nbsp;|&nbsp; 445 sq. ft. &nbsp;|&nbsp; OC Application Submitted</span>
					<span class="bh-config-highlight__price">All-inclusive price starting from &#8377;1.42 Cr*</span>
				</div>
			</div>
		<p class="bh-config-highlight__terms">
			*Terms and conditions apply. Subject to availability. All-inclusive base pricing shown; government taxes, stamp duty, registration, and statutory charges as applicable per cost sheet. Sold-out units have been removed from active availability.
		</p>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * 3. Current Project-Progress Gallery (#project-progress) matching #plans visual richness
 */
function balaji_render_project_progress_html() {
	$media_items   = balaji_get_progress_media_items();
	$elevation_url = esc_url( content_url( 'uploads/2024/05/Elevation-01-Compress-1.png' ) );
	$lobby_url     = esc_url( content_url( 'uploads/2024/05/Amenities_Lobby_Compress.png' ) );
	$lift_url      = esc_url( content_url( 'uploads/2024/05/Amenities_Lift_Compress.png' ) );
	ob_start();
	?>
	<section id="project-progress" class="bh-section-band bh-progress-band" aria-labelledby="bh-progress-heading">
		<div class="bh-wrap">
			<div class="ekit-heading elementskit-section-title-wraper text_center bh-head-block">
				<h2 id="bh-progress-heading" class="ekit-heading--title elementskit-section-title bh-ekit-title">
					Every Detail. One Step Closer to Home.
				</h2>
				<h3 class="ekit-heading--subtitle elementskit-section-subtitle bh-ekit-sub">
					CURRENT PROJECT PROGRESS &bull; OC APPLICATION SUBMITTED
				</h3>
			</div>

			<?php if ( ! empty( $media_items ) ) : ?>
				<div class="bh-progress-grid">
					<?php foreach ( $media_items as $item ) : ?>
						<figure class="bh-progress-card">
							<div class="bh-progress-card__img-wrap">
								<?php if ( 'video' === $item['type'] ) : ?>
									<video controls preload="metadata" playsinline class="bh-progress-card__media">
										<source src="<?php echo esc_url( $item['url'] ); ?>" />
									</video>
								<?php else : ?>
									<img src="<?php echo esc_url( $item['url'] ); ?>" alt="<?php echo esc_attr( $item['alt'] ); ?>" loading="lazy" class="bh-progress-card__media" />
								<?php endif; ?>
							</div>
							<figcaption class="bh-progress-card__cap">
								<strong><?php echo esc_html( $item['alt'] ); ?></strong>
								<span><?php echo esc_html( $item['date'] ); ?></span>
							</figcaption>
						</figure>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="bh-progress-grid">
					<figure class="bh-progress-card">
						<div class="bh-progress-card__img-wrap">
							<img src="<?php echo $elevation_url; ?>" alt="Balaji Heights Tower Elevation Preview" loading="lazy" class="bh-progress-card__media" />
							<span class="bh-progress-card__badge">Architectural Preview</span>
						</div>
						<figcaption class="bh-progress-card__cap">
							<strong>Building Exterior &amp; Facade</strong>
							<span>Representative visual</span>
						</figcaption>
					</figure>
					<figure class="bh-progress-card">
						<div class="bh-progress-card__img-wrap">
							<img src="<?php echo $lobby_url; ?>" alt="Balaji Heights Entrance Lobby Preview" loading="lazy" class="bh-progress-card__media" />
							<span class="bh-progress-card__badge">Design Preview</span>
						</div>
						<figcaption class="bh-progress-card__cap">
							<strong>Grand Entrance Lobby</strong>
							<span>Representative visual</span>
						</figcaption>
					</figure>
					<figure class="bh-progress-card">
						<div class="bh-progress-card__img-wrap">
							<img src="<?php echo $lift_url; ?>" alt="Balaji Heights Lift Lobby Preview" loading="lazy" class="bh-progress-card__media" />
							<span class="bh-progress-card__badge">Common Area Preview</span>
						</div>
						<figcaption class="bh-progress-card__cap">
							<strong>Lift Lobby &amp; Common Areas</strong>
							<span>Representative visual</span>
						</figcaption>
					</figure>
				</div>
				<div class="bh-progress-cta">
					<a href="#brave_open_popup_1550" class="bh-btn bh-btn--crimson-rect" data-bh-enquiry="Book a Site Visit - Project Progress">
						Book a Site Visit
					</a>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * 4. Possession Assistance Section for Existing Customers (#possession-assistance)
 */
function balaji_render_possession_assistance_html() {
	$wa_text = rawurlencode( 'Hello Balaji Heights Possession Team, I am an existing customer requesting possession / flat inspection assistance.' );
	$wa_url  = 'https://wa.me/919082724650?text=' . $wa_text;
	ob_start();
	?>
	<section id="possession-assistance" class="bh-section-band bh-possession-band" aria-labelledby="bh-possession-heading">
		<div class="bh-wrap">
			<div class="bh-possession-box">
				<div class="bh-possession-box__left">
					<span class="bh-possession-box__eyebrow">Existing Customers Only</span>
					<h2 id="bh-possession-heading" class="bh-possession-box__title">ALREADY BOOKED YOUR HOME?</h2>
					<p class="bh-possession-box__lead">
						For possession updates, flat inspections and customer assistance, visit the Customer Assistance Desk:
					</p>
					<div class="bh-possession-desk-row">
						<div class="bh-possession-desk-item">
							<span>Customer Assistance Desk</span>
							<strong>B Wing, 1st Floor, Gym Area</strong>
						</div>
						<div class="bh-possession-desk-item">
							<span>Visiting Hours</span>
							<strong>12 PM &ndash; 6 PM</strong>
						</div>
					</div>
					<p class="bh-possession-box__sub">
						Contact our possession team for assistance. Dedicated existing-customer support channel, separate from new sales enquiries.
					</p>
				</div>
				<div class="bh-possession-box__right">
					<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer" class="bh-btn bh-btn--whatsapp bh-btn--full">
						Possession Assistance
					</a>
					<div class="bh-possession-box__contacts">
						<a href="tel:+919082724650">WhatsApp / Call: +91 90827 24650</a>
						<a href="mailto:crm.balajiheights@gmail.com">Email: crm.balajiheights@gmail.com</a>
					</div>
					<div class="bh-possession-box__divider">
						<span class="bh-possession-box__divider-label">New Home Sales Office</span>
						<a href="tel:+918956680120">+91 89566 80120</a> &bull; <a href="mailto:info.balajiheights@gmail.com">info.balajiheights@gmail.com</a>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * 5. Channel Distinction Block inside #contact
 */
function balaji_render_contact_channels_html() {
	$wa_url = 'https://wa.me/919082724650?text=' . rawurlencode( 'Hello, I need Possession Assistance for my booked flat at Balaji Heights.' );
	ob_start();
	?>
	<div class="bh-contact-channels">
		<div class="bh-channel-box">
			<span class="bh-channel-box__tag">Sales Office (New Bookings)</span>
			<strong><a href="tel:+918956680120">+91 89566 80120</a></strong>
			<span><a href="mailto:info.balajiheights@gmail.com">info.balajiheights@gmail.com</a></span>
			<span>Site Office, Dattapada Road, Borivali (East)</span>
		</div>
		<div class="bh-channel-box bh-channel-box--wa">
			<span class="bh-channel-box__tag">Possession Assistance Desk (Existing Customers)</span>
			<strong><a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer">WhatsApp: +91 90827 24650</a></strong>
			<span><a href="mailto:crm.balajiheights@gmail.com">crm.balajiheights@gmail.com</a></span>
			<span>B Wing, 1st Floor, Gym Area &bull; 12 PM &ndash; 6 PM</span>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Order the hero carousel so the requested primary hero banner displays 1st,
 * remove the custom OC Application Submitted hero slide, keep specified plain slides
 * without CTA overlays, and add CTA overlays to the remaining desktop slides.
 */
function balaji_update_hero_carousel( DOMDocument $doc, DOMXPath $xpath, $section_id, $variant, $drop_images = array(), $first_image = '', $first_fallback_url = '', $first_has_cta = false, $plain_images = array() ) {
	$section = $xpath->query( '//*[@data-id="' . $section_id . '"]' )->item( 0 );
	if ( ! $section ) {
		return null;
	}

	$wrapper = $xpath->query( './/*[contains(concat(" ", @class, " "), " swiper-wrapper ")]', $section )->item( 0 );

	// Remove outdated slides if specified before reordering so pagination matches.
	if ( ! empty( $drop_images ) ) {
		$slides = $xpath->query( './/*[contains(concat(" ", @class, " "), " swiper-slide ")]', $section );
		$remove = array();
		foreach ( $slides as $slide ) {
			$img      = $xpath->query( './/img[contains(@class, "swiper-slide-image")]', $slide )->item( 0 );
			$haystack = $img ? ( $img->getAttribute( 'src' ) . ' ' . $img->getAttribute( 'alt' ) ) : '';
			foreach ( $drop_images as $needle ) {
				if ( '' !== $needle && false !== stripos( $haystack, $needle ) ) {
					$remove[] = $slide;
					break;
				}
			}
		}
		foreach ( $remove as $slide ) {
			if ( $slide->parentNode ) {
				$slide->parentNode->removeChild( $slide );
			}
		}
	}

	if ( $wrapper ) {
		$first_slide = null;

		// Locate the requested 1st hero image slide if it already exists in the carousel.
		if ( '' !== $first_image ) {
			$slides = $xpath->query( './/*[contains(concat(" ", @class, " "), " swiper-slide ")]', $wrapper );
			foreach ( $slides as $slide ) {
				$img      = $xpath->query( './/img[contains(@class, "swiper-slide-image")]', $slide )->item( 0 );
				$haystack = $img ? ( $img->getAttribute( 'src' ) . ' ' . $img->getAttribute( 'alt' ) ) : '';
				if ( false !== stripos( $haystack, $first_image ) ) {
					$first_slide = $slide;
					break;
				}
			}
		}

		if ( $first_slide ) {
			if ( ! $first_has_cta ) {
				$cls = (string) $first_slide->getAttribute( 'class' );
				if ( false === strpos( $cls, 'bh-hero-plain-slide' ) ) {
					$first_slide->setAttribute( 'class', trim( $cls . ' bh-hero-plain-slide' ) );
				}
			}
			$img = $xpath->query( './/img[contains(@class, "swiper-slide-image")]', $first_slide )->item( 0 );
			if ( $img ) {
				$img->setAttribute( 'loading', 'eager' );
				$img->setAttribute( 'fetchpriority', 'high' );
			}
			if ( $first_slide->parentNode ) {
				$first_slide->parentNode->removeChild( $first_slide );
			}
			if ( $wrapper->firstChild ) {
				$wrapper->insertBefore( $first_slide, $wrapper->firstChild );
			} else {
				$wrapper->appendChild( $first_slide );
			}
		} elseif ( '' !== $first_fallback_url ) {
			$extra_cls  = $first_has_cta ? 'bh-hero-primary-slide' : 'bh-hero-plain-slide';
			$first_frag = balaji_import_html(
				$doc,
				balaji_render_plain_hero_slide_html( $first_fallback_url, 'Balaji Heights - 1 & 2 BHK Apartments', $extra_cls )
			);
			if ( $wrapper->firstChild ) {
				$wrapper->insertBefore( $first_frag, $wrapper->firstChild );
			} else {
				$wrapper->appendChild( $first_frag );
			}
		}

		// Mark any slides that should remain plain without CTA button overlays.
		if ( ! empty( $plain_images ) ) {
			$slides = $xpath->query( './/*[contains(concat(" ", @class, " "), " swiper-slide ")]', $wrapper );
			foreach ( $slides as $slide ) {
				$img      = $xpath->query( './/img[contains(@class, "swiper-slide-image")]', $slide )->item( 0 );
				$haystack = $img ? ( $img->getAttribute( 'src' ) . ' ' . $img->getAttribute( 'alt' ) ) : '';
				foreach ( $plain_images as $needle ) {
					if ( '' !== $needle && false !== stripos( $haystack, $needle ) ) {
						$cls = (string) $slide->getAttribute( 'class' );
						if ( false === strpos( $cls, 'bh-hero-plain-slide' ) ) {
							$slide->setAttribute( 'class', trim( $cls . ' bh-hero-plain-slide' ) );
						}
						break;
					}
				}
			}
		}
	}

	$slides_remaining  = $xpath->query( './/*[contains(concat(" ", @class, " "), " swiper-slide ")]', $section );
	$total_slides      = $slides_remaining ? $slides_remaining->length : 0;
	$slide_index       = 0;
	$generic_overlay_n = 1;
	foreach ( $slides_remaining as $slide ) {
		$slide_index++;
		if ( $total_slides > 0 ) {
			$slide->setAttribute( 'aria-label', $slide_index . ' of ' . $total_slides );
		}

		$inner   = $xpath->query( './/figure[contains(@class, "swiper-slide-inner")]', $slide )->item( 0 );
		$img     = $xpath->query( './/img[contains(@class, "swiper-slide-image")]', $slide )->item( 0 );
		$img_src = $img ? (string) $img->getAttribute( 'src' ) : '';

		// Replace the baked-in RERA date strip with current dateless OC status copy.
		if ( $inner && ( false !== stripos( $img_src, 'WhatsApp-Image-2025-11-21-at-1.31.33-PM' ) || false !== stripos( $img_src, 'WhatsApp-Image-2025-11-21-at-1.31.17-PM' ) ) ) {
			$inner_cls = (string) $inner->getAttribute( 'class' );
			if ( false === strpos( $inner_cls, 'bh-rera-host' ) ) {
				$inner->setAttribute( 'class', trim( $inner_cls . ' bh-rera-host' ) );
			}
			$inner->appendChild( balaji_import_html( $doc, balaji_render_rera_replacement_badge_html( $variant ) ) );
		}

		// Plain slides and the custom OC hero slide do not receive overlay buttons.
		$slide_cls = (string) $slide->getAttribute( 'class' );
		if ( false !== strpos( $slide_cls, 'bh-oc-hero-slide' ) || false !== strpos( $slide_cls, 'bh-hero-plain-slide' ) ) {
			continue;
		}

		if ( ! $inner ) {
			continue;
		}
		if ( 'mobile' === $variant ) {
			continue;
		}

		if ( false !== stripos( $img_src, 'Web-Slider-04' ) ) {
			$overlay_pos = 4;
		} elseif ( false !== stripos( $img_src, 'Web-Slider-03' ) ) {
			$overlay_pos = 3;
		} elseif ( false !== stripos( $img_src, 'WhatsApp-Image-2025-11-21-at-1.31.33-PM' ) ) {
			$overlay_pos = 1;
		} else {
			$generic_overlay_n++;
			$overlay_pos = $generic_overlay_n;
		}

		$cls = (string) $inner->getAttribute( 'class' );
		$inner->setAttribute( 'class', trim( $cls . ' bh-slide-has-cta' ) );
		$inner->appendChild( balaji_import_html( $doc, balaji_render_hero_buttons_overlay_html( $variant, $overlay_pos ) ) );
	}

	return $section;
}

/**
 * Transform rendered Elementor HTML of Page 1233 using DOMDocument + DOMXPath.
 */
function balaji_transform_homepage_html( $html ) {
	if ( empty( $html ) || false === strpos( $html, 'elementor' ) ) {
		return $html;
	}

	$doc  = new DOMDocument( '1.0', 'UTF-8' );
	$prev = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8" ?><div id="bh-doc-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );

	$xpath = new DOMXPath( $doc );

	// 1. Display the red "FULL CC RECEIVED" banner (Web-Slider-04) 1st on desktop with CTA buttons,
	//    remove the custom "OC Application Submitted" hero slide, and add properly positioned
	//    CTA buttons on all 4 desktop hero banners (including WhatsApp-Image-2025-11-21-at-1.31.33-PM).
	balaji_update_hero_carousel(
		$doc,
		$xpath,
		'28b88fc8',
		'desktop',
		array(),
		'Web-Slider-04',
		content_url( 'uploads/2024/12/Web-Slider-04-scaled.jpg' ),
		true,
		array()
	);
	$hero_mobile = balaji_update_hero_carousel(
		$doc,
		$xpath,
		'7acf6017',
		'mobile',
		array(),
		'WhatsApp-Image-2025-11-21-at-1.31.17-PM',
		content_url( 'uploads/2025/11/WhatsApp-Image-2025-11-21-at-1.31.17-PM.jpeg' ),
		false,
		array( 'WhatsApp-Image-2025-11-21-at-1.31.17-PM' )
	);

	// Insert OC Update Strip + Modal right after the mobile hero section.
	$anchor_after_hero = $hero_mobile ? $hero_mobile : $xpath->query( '//*[@data-id="28b88fc8"]' )->item( 0 );
	if ( $anchor_after_hero && $anchor_after_hero->parentNode ) {
		$oc_frag = balaji_import_html( $doc, balaji_render_oc_strip_and_modal_html() );
		if ( $anchor_after_hero->nextSibling ) {
			$anchor_after_hero->parentNode->insertBefore( $oc_frag, $anchor_after_hero->nextSibling );
		} else {
			$anchor_after_hero->parentNode->appendChild( $oc_frag );
		}
	}

	// 2. Preserve original #configuration (61017a21), ensure mobile visibility, remove sold-out rows & B Wing,
	//    rename "Check Price" -> "Get Latest Price", and append highlight + terms notice.
	$config_node = $xpath->query( '//*[@data-id="61017a21"]' )->item( 0 );
	if ( $config_node ) {
		$cls = (string) $config_node->getAttribute( 'class' );
		$cls = str_replace( array( 'elementor-hidden-tablet', 'elementor-hidden-mobile' ), '', $cls );
		$config_node->setAttribute( 'class', trim( preg_replace( '/\s+/', ' ', $cls ) ) . ' bh-config-preserved' );

		$b_wing = $xpath->query( './/*[@data-id="182af4e8"]', $config_node )->item( 0 );
		if ( $b_wing && $b_wing->parentNode ) {
			$b_wing->parentNode->removeChild( $b_wing );
		}

		$sold_out_ids = array(
			'3b337eb8', '205809fd', '3955dbee',
			'72c6ab76', '7b6045ab', '385e2340',
			'3016d23f', '57f685f5', '24fb2cbe',
			'5199f20d', '22285386', '749542ae',
		);
		foreach ( $sold_out_ids as $rid ) {
			$row_el = $xpath->query( './/*[@data-id="' . $rid . '"]', $config_node )->item( 0 );
			if ( $row_el && $row_el->parentNode ) {
				$row_el->parentNode->removeChild( $row_el );
			}
		}

		$btn_a1 = $xpath->query( './/*[@data-id="25a202be"]//a', $config_node )->item( 0 );
		if ( $btn_a1 ) {
			$btn_a1->setAttribute( 'data-bh-enquiry', 'Get Latest Price - 1 BHK 445 sq. ft.' );
			foreach ( $btn_a1->childNodes as $child ) {
				if ( XML_TEXT_NODE === $child->nodeType && false !== strpos( $child->nodeValue, 'Check Price' ) ) {
					$child->nodeValue = str_replace( 'Check Price', 'Get Latest Price', $child->nodeValue );
				}
			}
		}

		$a_table = $xpath->query( './/*[@data-id="2ddfc222"]', $config_node )->item( 0 );
		if ( $a_table && $a_table->parentNode ) {
			$hl_frag = balaji_import_html( $doc, balaji_render_config_highlight_html() );
			if ( $a_table->nextSibling ) {
				$a_table->parentNode->insertBefore( $hl_frag, $a_table->nextSibling );
			} else {
				$a_table->parentNode->appendChild( $hl_frag );
			}
		}
	}

	// 3. Fix "Refugee / Play Area" -> "Refuge / Play Area".
	$refuge_nodes = $xpath->query( '//*[contains(text(), "Refugee / Play Area")]' );
	foreach ( $refuge_nodes as $node ) {
		foreach ( $node->childNodes as $child ) {
			if ( XML_TEXT_NODE === $child->nodeType ) {
				$child->nodeValue = str_replace( 'Refugee / Play Area', 'Refuge / Play Area', $child->nodeValue );
			}
		}
	}

	// 4. Remove duplicate "Borivali Railway Station" entry in Connectivity list.
	$station_items = $xpath->query( '//li[.//*[normalize-space(text())="Borivali Railway Station"]]' );
	$station_count = 0;
	foreach ( $station_items as $station_li ) {
		$station_count++;
		if ( $station_count > 1 && $station_li->parentNode ) {
			$station_li->parentNode->removeChild( $station_li );
		}
	}

	// 5. Replace outdated "FULL CC RECEIVED" in #plans with "OC APPLICATION SUBMITTED".
	$cc_nodes = $xpath->query( '//*[@data-id="0135091"]//*[contains(text(), "FULL CC RECEIVED")]' );
	foreach ( $cc_nodes as $node ) {
		foreach ( $node->childNodes as $child ) {
			if ( XML_TEXT_NODE === $child->nodeType ) {
				$child->nodeValue = str_replace( 'FULL CC RECEIVED', 'OC APPLICATION SUBMITTED', $child->nodeValue );
			}
		}
	}

	// 6. Insert Current Project-Progress Gallery right after #plans (e82611d).
	$plans_node = $xpath->query( '//*[@data-id="e82611d"]' )->item( 0 );
	if ( $plans_node && $plans_node->parentNode ) {
		$progress_frag = balaji_import_html( $doc, balaji_render_project_progress_html() );
		if ( $plans_node->nextSibling ) {
			$plans_node->parentNode->insertBefore( $progress_frag, $plans_node->nextSibling );
		} else {
			$plans_node->parentNode->appendChild( $progress_frag );
		}
	}

	// 7. Insert Possession Assistance Section right before #contact (4a251d16),
	//    and add Sales vs Possession channel distinction inside #contact.
	$contact_node = $xpath->query( '//*[@data-id="4a251d16"]' )->item( 0 );
	if ( $contact_node && $contact_node->parentNode ) {
		$poss_frag = balaji_import_html( $doc, balaji_render_possession_assistance_html() );
		$contact_node->parentNode->insertBefore( $poss_frag, $contact_node );

		$contact_col = $xpath->query( './/*[@data-id="38e343cc"]//*[contains(@class, "elementor-widget-wrap")]', $contact_node )->item( 0 );
		if ( $contact_col ) {
			$channels_frag = balaji_import_html( $doc, balaji_render_contact_channels_html() );
			$contact_col->appendChild( $channels_frag );
		}
	}

	$root = $doc->getElementById( 'bh-doc-root' );
	if ( ! $root ) {
		return $html;
	}

	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $doc->saveHTML( $child );
	}
	return $out;
}
