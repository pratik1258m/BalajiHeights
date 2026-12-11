(function () {
	'use strict';

	var lenisInstance = null;

	function syncLenisScrollState() {
		if (!lenisInstance) return;
		var ocModal = document.getElementById('bh-oc-modal');
		var ocOpen = ocModal && !ocModal.hasAttribute('hidden');
		var braveOpen = document.querySelector('#brave_popup_1550.brave_popup--open');
		if (ocOpen || braveOpen) {
			lenisInstance.stop();
		} else {
			lenisInstance.start();
		}
	}

	function openEnquiryPopup(contextLabel) {
		if (typeof window.brave_open_popup === 'function') {
			window.brave_open_popup(1550, 0);
			if (contextLabel) {
				var msgFields = document.querySelectorAll('#brave_popup_1550 textarea');
				msgFields.forEach(function (field) {
					if (!field.value || field.value.indexOf('Enquiry: ') === 0) {
						field.value = 'Enquiry: ' + contextLabel;
					}
				});
			}
			setTimeout(syncLenisScrollState, 50);
			return true;
		}
		var legacyTrigger = document.querySelector('#checkprice, #brochure, #plan');
		if (legacyTrigger) {
			legacyTrigger.click();
			return true;
		}
		var contact = document.getElementById('contact');
		if (contact) {
			if (lenisInstance) {
				lenisInstance.scrollTo(contact, { offset: -96 });
			} else {
				contact.scrollIntoView({ behavior: 'smooth' });
			}
		}
		return false;
	}

	var ocModal = document.getElementById('bh-oc-modal');
	if (ocModal) {
		var dialog = ocModal.querySelector('.bh-modal__dialog');
		if (dialog) dialog.setAttribute('data-lenis-prevent', '');
	}

	function setModalOpen(open) {
		if (!ocModal) return;
		if (open) {
			ocModal.removeAttribute('hidden');
			document.body.style.overflow = 'hidden';
		} else {
			ocModal.setAttribute('hidden', '');
			document.body.style.overflow = '';
		}
		syncLenisScrollState();
	}

	document.addEventListener('click', function (e) {
		var enquiryBtn = e.target.closest('[data-bh-enquiry]');
		if (enquiryBtn) {
			e.preventDefault();
			setModalOpen(false);
			openEnquiryPopup(enquiryBtn.getAttribute('data-bh-enquiry') || '');
			return;
		}

		if (e.target.closest('[data-bh-open-oc-modal]')) {
			e.preventDefault();
			setModalOpen(true);
			return;
		}

		if (e.target.closest('[data-bh-close-oc-modal]')) {
			setModalOpen(false);
			return;
		}

		if (e.target.closest('.brave_popup__close__button, .brave_popup__step__overlay')) {
			setTimeout(syncLenisScrollState, 60);
		}

		var anchor = e.target.closest('a[href^="#"]');
		if (anchor && lenisInstance) {
			var href = anchor.getAttribute('href');
			if (href && href.length > 1 && href !== '#brave_open_popup_1550') {
				var targetEl = document.querySelector(href);
				if (targetEl) {
					e.preventDefault();
					setModalOpen(false);
					lenisInstance.scrollTo(targetEl, { offset: -96 });
				}
			}
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && ocModal && !ocModal.hasAttribute('hidden')) {
			setModalOpen(false);
		}
	});

	function scrubParallax(selector, fromVars, toVars, triggerSelector, start, end) {
		var els = document.querySelectorAll(selector);
		if (!els.length) return;
		els.forEach(function (el) {
			el.classList.add('bh-parallax-target');
			var trig = triggerSelector ? (el.closest(triggerSelector) || el) : el;
			window.gsap.fromTo(el, fromVars, Object.assign({}, toVars, {
				ease: 'none',
				scrollTrigger: {
					trigger: trig,
					start: start || 'top bottom',
					end: end || 'bottom top',
					scrub: true,
					invalidateOnRefresh: true
				}
			}));
		});
	}

	function initSiteParallax() {
		if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			return;
		}
		if (typeof window.gsap === 'undefined' || typeof window.ScrollTrigger === 'undefined') {
			return;
		}

		window.gsap.registerPlugin(window.ScrollTrigger);

		if (typeof window.Lenis === 'function') {
			lenisInstance = new window.Lenis({
				lerp: 0.09,
				smoothWheel: true
			});
			lenisInstance.on('scroll', window.ScrollTrigger.update);
			window.gsap.ticker.add(function (time) {
				lenisInstance.raf(time * 1000);
			});
			window.gsap.ticker.lagSmoothing(0);
		}

		// Hero multi-layer parallax (desktop & mobile)
		document.querySelectorAll('.bh-oc-hero').forEach(function (hero) {
			var tower = hero.querySelector('.bh-oc-hero__tower');
			var scrim = hero.querySelector('.bh-oc-hero__scrim');
			var content = hero.querySelector('.bh-oc-hero__content');
			var tl = window.gsap.timeline({
				scrollTrigger: {
					trigger: hero,
					start: 'top top',
					end: 'bottom top',
					scrub: 0.2,
					invalidateOnRefresh: true
				}
			});
			if (tower) {
				tl.fromTo(tower, { yPercent: 0, scale: 1.06 }, { yPercent: 18, scale: 1.0, ease: 'none' }, 0);
			}
			if (scrim) {
				tl.fromTo(scrim, { opacity: 0.95 }, { opacity: 1, ease: 'none' }, 0);
			}
			if (content) {
				tl.fromTo(content, { yPercent: 0 }, { yPercent: -10, ease: 'none' }, 0);
			}
		});

		// Image containers clip cleanly during image-only yPercent parallax
		document.querySelectorAll(
			'#amenities .elementor-widget-image .elementor-widget-container, ' +
			'#connectivity .elementor-widget-image .elementor-widget-container, ' +
			'#plans .elementor-widget-image .elementor-widget-container, ' +
			'[data-id="28b88fc8"] .swiper-slide:not(.bh-oc-hero-slide):not(.bh-hero-plain-slide) .swiper-slide-inner, ' +
			'[data-id="7acf6017"] .swiper-slide:not(.bh-oc-hero-slide):not(.bh-hero-plain-slide) .swiper-slide-inner'
		).forEach(function (wrap) {
			wrap.classList.add('bh-parallax-media-wrap');
		});

		var mm = window.gsap.matchMedia();

		mm.add('(min-width: 768px)', function () {
			// Generic hero image slides
			scrubParallax(
				'[data-id="28b88fc8"] .swiper-slide:not(.bh-hero-plain-slide) .swiper-slide-image',
				{ yPercent: -4, scale: 1.08 },
				{ yPercent: 10, scale: 1.08 },
				'[data-id="28b88fc8"]',
				'top top',
				'bottom top'
			);

			// OC status strip
			scrubParallax('.bh-oc-band__copy', { y: 18 }, { y: -14 }, '#oc-status');
			scrubParallax('.bh-oc-band__action', { y: 26 }, { y: -18 }, '#oc-status');

			// Overview: opposing depth on tower visual vs text card
			scrubParallax('.elementor-element-1b05ca9a > .elementor-widget-container', { y: -42 }, { y: 42 }, '#overview');
			scrubParallax('.elementor-element-5543c550 > .elementor-element-populated', { y: 34 }, { y: -28 }, '#overview');

			// Configuration table & highlight card
			scrubParallax('[data-id="2ddfc222"] > .e-con-inner', { y: 22 }, { y: -16 }, '#configuration');
			scrubParallax('.bh-config-highlight', { y: 32 }, { y: -22 }, '.bh-config-highlight');

			// Amenities map & split floor carousels (Ground, First, Terrace, Refuge)
			scrubParallax('#amenities .elementor-widget-image img', { yPercent: -6, scale: 1.08 }, { yPercent: 6, scale: 1.08 }, '#amenities');
			['9e1b639', 'a5d0c58', '62a32d1', '5e6dfae'].forEach(function (secId) {
				var secSel = '[data-id="' + secId + '"]';
				scrubParallax(secSel + ' .ekit-heading', { y: 28 }, { y: -24 }, secSel);
				scrubParallax(secSel + ' .elementor-widget-image-carousel .elementor-widget-container', { y: -22 }, { y: 22 }, secSel);
			});

			// Nearby & Connectivity illustrations vs lists
			['7970ba8', '9bef100', 'dae6215'].forEach(function (secId) {
				var secSel = '[data-id="' + secId + '"]';
				scrubParallax(secSel + ' .elementor-widget-image img', { yPercent: -8, scale: 1.1 }, { yPercent: 8, scale: 1.1 }, secSel);
				scrubParallax(secSel + ' .aux-widget-icon-list', { y: 20 }, { y: -18 }, secSel);
			});

			// Team section
			scrubParallax('[data-id="5e65d7c"] .elementor-widget-image', { y: -20 }, { y: 20 }, '[data-id="5e65d7c"]');

			// Layout Plans
			scrubParallax('#plans .elementor-widget-image img', { yPercent: -5, scale: 1.07 }, { yPercent: 5, scale: 1.07 }, '#plans');

			// Project Progress Gallery (staggered card lift + inner image scrub)
			document.querySelectorAll('#project-progress .bh-progress-card').forEach(function (card, idx) {
				var offset = (idx % 3) * 10 + 18;
				window.gsap.fromTo(card, { y: offset }, {
					y: -offset * 0.7,
					ease: 'none',
					scrollTrigger: {
						trigger: '#project-progress',
						start: 'top bottom',
						end: 'bottom top',
						scrub: true,
						invalidateOnRefresh: true
					}
				});
			});
			scrubParallax('#project-progress .bh-progress-card__media', { yPercent: -6, scale: 1.1 }, { yPercent: 6, scale: 1.1 }, '#project-progress');

			// Current Project Gallery
			scrubParallax('[data-id="04924db"] .gallery-item', { y: 24 }, { y: -20 }, '[data-id="04924db"]');

			// Location map
			scrubParallax('#location .elementor-custom-embed', { y: 24 }, { y: -18 }, '#location');

			// Possession Assistance card & inner WhatsApp panel
			scrubParallax('.bh-possession-box', { y: 28 }, { y: -18 }, '#possession-assistance');
			scrubParallax('.bh-possession-box__right', { y: 18 }, { y: -16 }, '#possession-assistance');

			// Contact Us opposing column depth
			scrubParallax('[data-id="38e343cc"] > .elementor-element-populated', { y: 22 }, { y: -18 }, '#contact');
			scrubParallax('[data-id="2b9c4899"] > .elementor-element-populated', { y: 38 }, { y: -28 }, '#contact');

			// Footer subtle opacity lift without vertical gap
			window.gsap.fromTo('[data-id="c8691a0"] .elementor-inner-section', { opacity: 0.92 }, {
				opacity: 1,
				ease: 'none',
				scrollTrigger: {
					trigger: '[data-id="c8691a0"]',
					start: 'top bottom',
					end: 'center bottom',
					scrub: true
				}
			});
		});

		mm.add('(max-width: 767px)', function () {
			// Lighter image-only vertical parallax on mobile to preserve narrow layout alignment
			scrubParallax('[data-id="7acf6017"] .swiper-slide:not(.bh-hero-plain-slide) .swiper-slide-image', { yPercent: -3, scale: 1.05 }, { yPercent: 6, scale: 1.05 }, '[data-id="7acf6017"]', 'top top', 'bottom top');
			scrubParallax('#amenities .elementor-widget-image img', { yPercent: -4, scale: 1.06 }, { yPercent: 4, scale: 1.06 }, '#amenities');
			scrubParallax('#plans .elementor-widget-image img', { yPercent: -4, scale: 1.06 }, { yPercent: 4, scale: 1.06 }, '#plans');
			scrubParallax('#project-progress .bh-progress-card__media', { yPercent: -5, scale: 1.08 }, { yPercent: 5, scale: 1.08 }, '#project-progress');
			scrubParallax('.bh-possession-box', { y: 16 }, { y: -10 }, '#possession-assistance');
		});

		window.addEventListener('load', function () {
			window.ScrollTrigger.refresh();
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initSiteParallax);
	} else {
		initSiteParallax();
	}
})();
