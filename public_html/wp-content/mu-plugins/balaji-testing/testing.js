(function () {
	'use strict';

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
			return true;
		}
		var legacyTrigger = document.querySelector('#checkprice, #brochure, #plan');
		if (legacyTrigger) {
			legacyTrigger.click();
			return true;
		}
		var contact = document.getElementById('contact');
		if (contact) {
			contact.scrollIntoView({ behavior: 'smooth' });
		}
		return false;
	}

	var ocModal = document.getElementById('bh-oc-modal');
	function setModalOpen(open) {
		if (!ocModal) return;
		if (open) {
			ocModal.removeAttribute('hidden');
			document.body.style.overflow = 'hidden';
		} else {
			ocModal.setAttribute('hidden', '');
			document.body.style.overflow = '';
		}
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
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && ocModal && !ocModal.hasAttribute('hidden')) {
			setModalOpen(false);
		}
	});
})();
