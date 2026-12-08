/**
 * TPD Tool - Frontend Dashboard & Multi-Step Wizard Orchestrator
 * Handles tab navigation, multi-step registration wizards, profile editors,
 * plan upgrades, password updates, account deletion, and directory interactions.
 */

(function($) {
	'use strict';

	$(document).ready(function() {
		// 1. Tab Navigation System (Supports Supplier #tpd-supp-*, Advisor #tpd-view-*, and direct panel IDs)
		function switchTab(viewId, subTabId) {
			if (!viewId) return;

			var cleanId = String(viewId).replace(/^#/, '');
			var strippedId = cleanId.replace(/^(tpd-view-|tpd-supp-|tpd-|supp-|view-)/, '');

			// Resolve target panel across all naming conventions
			var $targetPanel = $('#' + cleanId);
			if (!$targetPanel.length) {
				$targetPanel = $('#tpd-' + cleanId);
			}
			if (!$targetPanel.length) {
				$targetPanel = $('#tpd-supp-' + strippedId);
			}
			if (!$targetPanel.length) {
				$targetPanel = $('#tpd-view-' + strippedId);
			}
			if (!$targetPanel.length) {
				$targetPanel = $('#tpd-supp-' + cleanId);
			}
			if (!$targetPanel.length) {
				$targetPanel = $('#tpd-view-' + cleanId);
			}

			// Safety guard: never hide the active panel if the requested panel does not exist on this portal
			if (!$targetPanel.length) {
				return;
			}

			var resolvedPanelId = $targetPanel.attr('id');

			// Remove active state from sidebar nav items
			$('.tpd-sb-nav-list .tpd-nav-item').removeClass('active');

			// Find nav link matching this view or panel ID
			var $activeNav = $(
				'.tpd-sb-nav-list .tpd-tab-link[data-view="' + cleanId + '"], ' +
				'.tpd-sb-nav-list .tpd-tab-link[data-view="supp-' + strippedId + '"], ' +
				'.tpd-sb-nav-list .tpd-tab-link[data-view="' + strippedId + '"], ' +
				'.tpd-sb-nav-list .tpd-tab-link[href="#' + resolvedPanelId + '"], ' +
				'.tpd-sb-nav-list .tpd-tab-link[href="#' + cleanId + '"]'
			).first();
			$activeNav.closest('.tpd-nav-item').addClass('active');

			// Hide all tab panels and reveal the target panel
			$('.tpd-tab-panel').removeClass('active').css('display', 'none');
			$targetPanel.addClass('active').css('display', 'block');

			if (resolvedPanelId === 'tpd-view-saved' && typeof refreshSavedSuppliers === 'function') {
				refreshSavedSuppliers();
			}

			// Optional: activate inner sub-tab (e.g. set-basic, set-media, set-resources, set-team, set-promos)
			if (subTabId) {
				var $subBtn = $('.tpd-tab-btn[data-target="' + subTabId + '"]');
				if ($subBtn.length) {
					$subBtn.trigger('click');
				}
			}

			window.scrollTo({ top: 0, behavior: 'smooth' });
		}

		// Expose globally for inline fallbacks
		window.tpdSwitchTab = switchTab;

		// Tab Link Click Handler
		$(document).on('click', '.tpd-tab-link', function(e) {
			var view = $(this).data('view');
			var href = $(this).attr('href');
			var subtab = $(this).data('subtab') || '';

			if (view) {
				e.preventDefault();
				switchTab(view, subtab);
				if (history.replaceState) {
					history.replaceState(null, null, '#' + view);
				} else {
					window.location.hash = view;
				}
			} else if (href && href.indexOf('#') === 0 && href.length > 1) {
				e.preventDefault();
				var targetHash = href.replace(/^#/, '');
				switchTab(targetHash, subtab);
				if (history.replaceState) {
					history.replaceState(null, null, '#' + targetHash);
				} else {
					window.location.hash = href;
				}
			}
		});

		// Parse URL query parameter or hash on page load
		var urlParams = new URLSearchParams(window.location.search);
		var tabParam = urlParams.get('tab');
		if (tabParam) {
			switchTab(tabParam);
		} else if (window.location.hash && window.location.hash.length > 1) {
			switchTab(window.location.hash.replace(/^#/, ''));
		}


		// 2. Multi-Step Registration Wizard Navigation & Validation
		function goToWizardStep($form, nextStep) {
			$form.find('.tpd-wizard-pane, .tpd-step-pane').removeClass('active');
			$form.find('.tpd-wizard-pane[data-step="' + nextStep + '"], .tpd-step-pane[data-step-pane="' + nextStep + '"]').addClass('active');

			$('.tpd-w-step').each(function() {
				var stepNum = parseInt($(this).data('step'), 10);
				$(this).removeClass('active done completed');
				if (stepNum < nextStep) {
					$(this).addClass('done completed');
				} else if (stepNum === nextStep) {
					$(this).addClass('active');
				}
			});

			var $card = $form.closest('.tpd-reg-card, .tpd-split-card');
			if ($card.length) {
				window.scrollTo({ top: Math.max(0, $card.offset().top - 30), behavior: 'smooth' });
			}
		}

		$(document).on('click', '.tpd-wizard-next-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var $form = $btn.closest('form');
			var $currentPane = $btn.closest('.tpd-wizard-pane, .tpd-step-pane');
			var nextStep = parseInt($btn.data('next'), 10);

			// Validate required fields inside current pane
			var isValid = true;
			var firstInvalid = null;

			$currentPane.find('input[required], select[required], textarea[required]').each(function() {
				var val = $(this).val();
				if (!val || $.trim(val) === '') {
					isValid = false;
					$(this).css({ 'border-color': '#ef4444', 'border-bottom-color': '#ef4444' });
					if (!firstInvalid) firstInvalid = $(this);
				} else {
					$(this).css({ 'border-color': '#d6d1c7', 'border-bottom-color': '#2d3748' });
				}
			});

			if (!isValid) {
				showToast('<i class="fa-solid fa-circle-exclamation"></i> Please complete all required fields (*) in this step.');
				if (firstInvalid) firstInvalid.focus();
				return;
			}

			// Step password complexity check if password fields are inside current pane
			var $pwd = $currentPane.find('input[name="password"]');
			var $confirmPwd = $currentPane.find('input[name="confirm_password"]');
			if ($pwd.length && $confirmPwd.length) {
				var pVal = $pwd.val() || '';
				if (pVal.length < 8 || !/[a-z]/.test(pVal) || !/[A-Z]/.test(pVal) || !/[0-9]/.test(pVal)) {
					$pwd.css({ 'border-color': '#ef4444', 'border-bottom-color': '#ef4444' }).focus();
					showToast('<i class="fa-solid fa-lock"></i> Password must be 8+ chars with uppercase, lowercase, and a number.');
					return;
				}
				if (pVal !== $confirmPwd.val()) {
					$confirmPwd.css({ 'border-color': '#ef4444', 'border-bottom-color': '#ef4444' }).focus();
					showToast('<i class="fa-solid fa-triangle-exclamation"></i> Passwords do not match. Please verify Confirm Password.');
					return;
				}
			}

			goToWizardStep($form, nextStep);
		});

		$(document).on('click', '.tpd-wizard-prev-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var $form = $btn.closest('form');
			var prevStep = parseInt($btn.data('prev'), 10);
			goToWizardStep($form, prevStep);
		});

		// Plan Card Radio Selection & Dynamic Payment Checkout Box
		$(document).on('change', '.tpd-plan-radio', function() {
			var $radio = $(this);
			var $form = $radio.closest('form');
			$form.find('.tpd-plan-card-option').removeClass('selected');
			$radio.closest('.tpd-plan-card-option').addClass('selected');

			var monthlyPrice = parseFloat($radio.data('monthly') || 0);
			var $checkoutBox = $form.find('#tpd-reg-payment-checkout');
			if ($checkoutBox.length) {
				if (monthlyPrice > 0) {
					$checkoutBox.slideDown(200);
				} else {
					$checkoutBox.slideUp(200);
				}
			}
		});

		// Account Info Horizontal Sub-Tab Filtering (Personal Info, About Me, Certification, Specialties, etc.)
		$(document).on('click', '.tpd-acct-nav-item[data-sec]', function(e) {
			e.preventDefault();
			var sec = $(this).data('sec');
			$('.tpd-acct-nav-item').removeClass('active').css({ 'color': '#4b5563', 'border-bottom': 'none', 'font-weight': '600' });
			$(this).addClass('active').css({ 'color': '#236a7f', 'border-bottom': '2.5px solid #236a7f', 'font-weight': '700' });

			if (sec === 'all') {
				$('.tpd-acct-section').show();
			} else {
				$('.tpd-acct-section').hide();
				$('.tpd-acct-section[data-sec-pane="' + sec + '"]').fadeIn(200);
			}
		});

		// Live Update Advisor Profile URL when Profile Handle changes
		$(document).on('input', '#tpd-profile-handle-input', function() {
			var slug = $(this).val().toLowerCase().replace(/[^a-z0-9-_]/g, '');
			var base = (typeof tpd_data !== 'undefined' && tpd_data.site_url) ? tpd_data.site_url : window.location.origin;
			$('#tpd-advisor-url-preview').val(base.replace(/\/$/, '') + '/travel-advisors/' + (slug || 'advisor') + '/');
		});

		// Preset Scenic Banner Image Radio Selection
		$(document).on('change', '.tpd-preset-banner-radio', function() {
			var url = $(this).val();
			if (url) {
				$('#tpd-preview-banner').attr('src', url);
				$('#tpd_banner_url').val(url);
				$('.tpd-preset-banner-tile').css('border-color', 'transparent');
				$(this).closest('.tpd-preset-banner-tile').css('border-color', '#236a7f');
				showToast('<i class="fa-regular fa-image"></i> Preset banner selected! Click Submit to save.');
			}
		});

		// 3. Supplier Directory Filtering & Quick Search System
		function filterSupplierDirectory() {
			var keyword = ($('#tpd-directory-keyword-input').val() || '').toLowerCase().trim();
			var category = ($('#tpd-directory-cat-select').val() || '').toLowerCase().trim();
			var dest = ($('#tpd-directory-dest-select').val() || '').toLowerCase().trim();
			var style = ($('#tpd-directory-style-select').val() || '').toLowerCase().trim();
			var tier = ($('#tpd-directory-tier-select').val() || '').toLowerCase().trim();
			var total = 0;
			var visible = 0;

			$('#tpd-directory-results-grid .tpd-supplier-profile-card').each(function() {
				total++;
				var $card = $(this);
				var title = ($card.attr('data-title') || '').toLowerCase();
				var cat = ($card.attr('data-cat') || '').toLowerCase();
				var cardDest = ($card.attr('data-dest') || '').toLowerCase();
				var cardStyle = ($card.attr('data-style') || '').toLowerCase();
				var cardTier = ($card.attr('data-tier') || 'basic').toLowerCase();
				var fullText = $card.text().toLowerCase();
				var hay = title + ' ' + cat + ' ' + cardDest + ' ' + cardStyle + ' ' + fullText;

				var matchesKeyword = (!keyword || hay.indexOf(keyword) !== -1);
				var matchesCategory = (!category || cat.indexOf(category) !== -1 || hay.indexOf(category) !== -1);
				var matchesDest = (!dest || cardDest.indexOf(dest) !== -1 || hay.indexOf(dest) !== -1);
				var matchesStyle = (!style || cardStyle.indexOf(style) !== -1 || hay.indexOf(style) !== -1);
				var matchesTier = (!tier || cardTier === tier);

				if (matchesKeyword && matchesCategory && matchesDest && matchesStyle && matchesTier) {
					$card.show();
					visible++;
				} else {
					$card.hide();
				}
			});

			if ($('#tpd-dir-count-label').length) {
				$('#tpd-dir-count-label').text(visible + ' of ' + total + ' Partner Brands · Sorted: Preferred (Premium) → Partner (Standard) → Basic');
			}
			if ($('#tpd-dir-empty-state').length) {
				$('#tpd-dir-empty-state').toggle(visible === 0);
			}
		}

		// Filter events in the Supplier Directory tab
		$(document).on('input keyup', '#tpd-directory-keyword-input', function() {
			filterSupplierDirectory();
		});

		$(document).on('change', '#tpd-directory-cat-select, #tpd-directory-dest-select, #tpd-directory-style-select, #tpd-directory-tier-select', function() {
			filterSupplierDirectory();
		});

		$(document).on('click', '#tpd-reset-dir-filters', function(e) {
			e.preventDefault();
			$('#tpd-directory-keyword-input').val('');
			$('#tpd-directory-cat-select').val('');
			$('#tpd-directory-dest-select').val('');
			$('#tpd-directory-style-select').val('');
			$('#tpd-directory-tier-select').val('');
			filterSupplierDirectory();
		});

		function matchSelectOption($select, needle) {
			if (!$select.length || !needle) return '';
			var n = needle.toLowerCase();
			var matched = '';
			$select.find('option').each(function() {
				var v = ($(this).val() || '').trim();
				if (!v) return;
				var vl = v.toLowerCase();
				if (vl === n || vl.indexOf(n) !== -1 || n.indexOf(vl) !== -1) {
					matched = v;
					return false;
				}
			});
			return matched;
		}

		// Overview "Find Your Next Supplier" Search Button (Carries filters to Supplier Directory tab)
		$('#tpd-btn-search-suppliers').on('click', function(e) {
			e.preventDefault();
			var query = ($('#tpd-live-supplier-search').val() || '').trim();
			var dest = ($('#tpd-filter-overview-dest').val() || '').trim();
			var style = ($('#tpd-filter-overview-style').val() || '').trim();
			var type = ($('#tpd-filter-overview-type').val() || '').trim();

			switchTab('suppliers');

			$('#tpd-directory-keyword-input').val(query);
			$('#tpd-directory-tier-select').val('');

			var matchedDest = matchSelectOption($('#tpd-directory-dest-select'), dest);
			$('#tpd-directory-dest-select').val(matchedDest);
			if (dest && !matchedDest) {
				$('#tpd-directory-keyword-input').val(query ? (query + ' ' + dest) : dest);
			}

			var matchedStyle = matchSelectOption($('#tpd-directory-style-select'), style);
			$('#tpd-directory-style-select').val(matchedStyle);

			var matchedType = matchSelectOption($('#tpd-directory-cat-select'), type);
			$('#tpd-directory-cat-select').val(matchedType);
			if (type && !matchedType) {
				var curKw = $('#tpd-directory-keyword-input').val();
				$('#tpd-directory-keyword-input').val(curKw ? (curKw + ' ' + type) : type);
			}

			filterSupplierDirectory();
		});

		$('#tpd-live-supplier-search').on('keypress', function(e) {
			if (e.which === 13) {
				e.preventDefault();
				$('#tpd-btn-search-suppliers').trigger('click');
			}
		});

		// Quick Supplier Search Category Tiles
		$(document).on('click', '.tpd-quick-cat-btn', function(e) {
			e.preventDefault();
			var category = ($(this).data('category') || $(this).text() || '').trim();

			switchTab('suppliers');

			$('#tpd-directory-keyword-input').val('');
			$('#tpd-directory-dest-select').val('');
			$('#tpd-directory-style-select').val('');
			$('#tpd-directory-tier-select').val('');

			var matchedType = matchSelectOption($('#tpd-directory-cat-select'), category);
			if (matchedType) {
				$('#tpd-directory-cat-select').val(matchedType);
			} else {
				$('#tpd-directory-cat-select').val('');
				$('#tpd-directory-keyword-input').val(category);
			}

			filterSupplierDirectory();
		});

		// Lead / Client Inquiry Details Modal
		$(document).on('click', '.tpd-view-inquiry-btn', function(e) {
			e.preventDefault();
			var name = $(this).data('name') || 'Traveler';
			var email = $(this).data('email') || 'N/A';
			var phone = $(this).data('phone') || 'N/A';
			var dest = $(this).data('dest') || 'N/A';
			var dates = $(this).data('dates') || 'Flexible';
			var pax = $(this).data('pax') || '2';
			var budget = $(this).data('budget') || 'N/A';
			var notes = $(this).data('notes') || 'No additional notes provided.';

			var html = '<div style="display:flex; flex-direction:column; gap:14px;">' +
				'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;">' +
					'<h4 style="margin:0 0 4px; color:#1e5d6f; font-size:16px;">' + name + '</h4>' +
					'<div style="font-size:12.5px; color:#4b5563;">' +
						'<div><i class="fa-regular fa-envelope text-blue"></i> ' + email + '</div>' +
						(phone !== 'N/A' ? '<div style="margin-top:2px;"><i class="fa-solid fa-phone text-blue"></i> ' + phone + '</div>' : '') +
					'</div>' +
				'</div>' +
				'<div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; font-size:13px;">' +
					'<div><strong style="color:#1e5d6f; display:block;">Destination:</strong> <span>' + dest + '</span></div>' +
					'<div><strong style="color:#1e5d6f; display:block;">Travel Dates:</strong> <span>' + dates + '</span></div>' +
					'<div><strong style="color:#1e5d6f; display:block;">Passengers:</strong> <span>' + pax + ' Guest(s)</span></div>' +
					'<div><strong style="color:#1e5d6f; display:block;">Estimated Budget:</strong> <span style="color:#236a7f; font-weight:700;">' + budget + '</span></div>' +
				'</div>' +
				'<div>' +
					'<strong style="color:#1e5d6f; display:block; margin-bottom:4px; font-size:13px;">Trip Details & Special Requests:</strong>' +
					'<p style="margin:0; font-size:13px; line-height:1.5; color:#2d3748; background:#eeece4; padding:12px; border-radius:8px; white-space:pre-wrap;">' + notes + '</p>' +
				'</div>' +
				(email !== 'N/A' ? '<div style="margin-top:4px;"><a href="mailto:' + email + '?subject=' + encodeURIComponent('Your Trip Inquiry to ' + dest) + '" class="tpd-btn tpd-btn-sm tpd-btn-primary" style="display:inline-block; text-decoration:none;"><i class="fa-solid fa-reply"></i> Reply via Email</a></div>' : '') +
			'</div>';

			$('#tpd-inq-modal-body').html(html);
			$('#tpd-inquiry-details-modal').css('display', 'flex');
		});

		// Client Inquiry Public Form AJAX Submission
		$(document).on('submit', '.tpd-client-inquiry-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $status = $form.find('.tpd-inquiry-status');
			var $btn = $form.find('button[type="submit"]');
			var origBtnHtml = $btn.html();

			$status.hide().removeClass('tpd-status-error tpd-status-success');
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Submitting...');

			var formData = $form.serialize();
			if (formData.indexOf('action=') === -1) {
				formData += '&action=tpd_submit_client_inquiry';
			}

			var ajaxUrl = (typeof tpd_data !== 'undefined' && tpd_data.ajax_url) ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php';

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: formData,
				success: function(res) {
					$btn.prop('disabled', false).html(origBtnHtml);
					if (res.success) {
						$status.css({
							display: 'block',
							background: '#f0fdf4',
							color: '#166534',
							border: '1px solid #bbf7d0',
							padding: '10px 14px',
							borderRadius: '8px',
							fontSize: '13px',
							marginBottom: '12px'
						}).html('<i class="fa-solid fa-circle-check"></i> ' + (res.data.message || 'Inquiry submitted successfully!'));
						$form[0].reset();
					} else {
						$status.css({
							display: 'block',
							background: '#fef2f2',
							color: '#991b1b',
							border: '1px solid #fecaca',
							padding: '10px 14px',
							borderRadius: '8px',
							fontSize: '13px',
							marginBottom: '12px'
						}).html('<i class="fa-solid fa-circle-exclamation"></i> ' + (res.data.message || 'Failed to submit inquiry.'));
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origBtnHtml);
					$status.css({
						display: 'block',
						background: '#fef2f2',
						color: '#991b1b',
						border: '1px solid #fecaca',
						padding: '10px 14px',
						borderRadius: '8px',
						fontSize: '13px',
						marginBottom: '12px'
					}).html('<i class="fa-solid fa-circle-exclamation"></i> Server connection error. Please try again.');
				}
			});
		});

		function refreshSavedSuppliers() {
			if (!$('#tpd-saved-suppliers-container').length || typeof tpd_data === 'undefined') {
				return;
			}
			$.post(tpd_data.ajax_url, {
				action: 'tpd_get_saved_suppliers',
				nonce: tpd_data.nonce
			}, function(res) {
				if (res && res.success && res.data) {
					if (typeof res.data.html === 'string') {
						$('#tpd-saved-suppliers-container').html(res.data.html);
					}
					if (typeof res.data.overview_html === 'string' && $('#tpd-overview-saved-list').length) {
						$('#tpd-overview-saved-list').html(res.data.overview_html);
					}
				}
			});
		}

		// 4. Event & Webinar Registration (Opens external Super Admin registration URL if configured)
		$(document).on('click', '.tpd-reg-event-btn', function(e) {
			var $btn = $(this);
			var eventId = $btn.data('event-id');
			var extUrl = ($btn.attr('data-ext-url') || '').trim();
			var isAnchor = $btn.is('a') && extUrl && extUrl !== '#';

			if (!isAnchor) {
				e.preventDefault();
				if (extUrl && extUrl !== '#') {
					window.open(extUrl, '_blank', 'noopener,noreferrer');
				}
			}

			if ($btn.hasClass('registered')) {
				return;
			}

			if (!isAnchor) {
				$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');
			}

			$.ajax({
				url: tpd_data.ajax_url,
				type: 'POST',
				data: {
					action: 'tpd_register_event',
					event_id: eventId,
					nonce: tpd_data.nonce
				},
				success: function(res) {
					if (res && res.success) {
						$btn.removeClass('tpd-btn-outline')
							.addClass('tpd-btn-primary registered')
							.html('<i class="fa-solid fa-circle-check"></i> Registered');
						$('.tpd-event-btn-view[data-event-id="' + eventId + '"]').attr('data-registered', '1');
						showToast(res.data.message || 'Successfully registered for event!');
					} else if (!isAnchor) {
						showError((res && res.data && res.data.message) ? res.data.message : 'Registration failed.');
						$btn.prop('disabled', false).text('Register');
					}
				},
				error: function() {
					if (!isAnchor) {
						showError('Connection error. Please try again.');
						$btn.prop('disabled', false).text('Register');
					}
				}
			});
		});

		// 5. Save / Bookmark Supplier Toggle (Live-syncs Directory, Overview & Saved Suppliers tab)
		$(document).on('click', '.tpd-toggle-favorite-btn, .tpd-btn-bookmark', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var supplierId = $btn.data('supplier-id');

			$btn.prop('disabled', true);

			$.ajax({
				url: tpd_data.ajax_url,
				type: 'POST',
				data: {
					action: 'tpd_toggle_favorite_supplier',
					supplier_id: supplierId,
					nonce: tpd_data.nonce
				},
				success: function(res) {
					$btn.prop('disabled', false);
					if (res && res.success) {
						var $matchingBtns = $('.tpd-toggle-favorite-btn[data-supplier-id="' + supplierId + '"], .tpd-btn-bookmark[data-supplier-id="' + supplierId + '"]');
						if (res.data.is_saved) {
							$matchingBtns.addClass('active saved text-gold').each(function() {
								var $b = $(this);
								if ($b.closest('#tpd-directory-results-grid').length) {
									$b.html('<i class="fa-solid fa-bookmark"></i>');
								} else {
									$b.html('<i class="fa-solid fa-bookmark"></i> Saved');
								}
							});
						} else {
							$matchingBtns.removeClass('active saved text-gold').each(function() {
								var $b = $(this);
								if ($b.closest('#tpd-directory-results-grid').length) {
									$b.html('<i class="fa-regular fa-bookmark"></i>');
								} else {
									$b.html('<i class="fa-regular fa-bookmark"></i> Save');
								}
							});
						}

						if (typeof res.data.html === 'string' && $('#tpd-saved-suppliers-container').length) {
							$('#tpd-saved-suppliers-container').html(res.data.html);
						}
						if (typeof res.data.overview_html === 'string' && $('#tpd-overview-saved-list').length) {
							$('#tpd-overview-saved-list').html(res.data.overview_html);
						}
						showToast(res.data.message);
					}
				},
				error: function() {
					$btn.prop('disabled', false);
				}
			});
		});

		// 6. AJAX Registration Form Submission (Travel Advisor & Supplier)
		$('#tpd-advisor-registration-form, #tpd-supplier-registration-form').on('submit', function(e) {
			e.preventDefault();

			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var $status = $form.find('.tpd-reg-status');
			var originalBtnHtml = $btn.html();

			// Verify password match before submitting (when new password fields are visible)
			var isCrossRole = $form.find('input[name="confirm_cross_role"]').val() === '1';
			var credMode = $form.find('input[name="credential_mode"]:checked').val() || 'same';
			var pwd = $form.find('input[name="password"]').val() || '';
			var confirmPwd = $form.find('input[name="confirm_password"]').val() || '';

			if (!isCrossRole || credMode === 'separate') {
				if (pwd.length < 8 || !/[a-z]/.test(pwd) || !/[A-Z]/.test(pwd) || !/[0-9]/.test(pwd)) {
					$status.removeClass('success').addClass('error')
						.html('<i class="fa-solid fa-circle-exclamation"></i> Password must be at least 8 characters with 1 uppercase, 1 lowercase, and 1 number.')
						.fadeIn();
					return;
				}
				if (pwd !== confirmPwd) {
					$status.removeClass('success').addClass('error')
						.html('<i class="fa-solid fa-circle-exclamation"></i> Passwords do not match.')
						.fadeIn();
					return;
				}
			}

			var $captchaAns = $form.find('input[name="tpd_captcha_answer"]');
			if ($captchaAns.length && !$.trim($captchaAns.val() || '')) {
				$status.removeClass('success').addClass('error')
					.html('<i class="fa-solid fa-shield-halved"></i> Please answer the security math verification question.')
					.fadeIn();
				$captchaAns.focus();
				return;
			}

			var $termsChk = $form.find('input[name="accept_terms"]');
			if ($termsChk.length && !$termsChk.is(':checked')) {
				$status.removeClass('success').addClass('error')
					.html('<i class="fa-solid fa-circle-exclamation"></i> Please agree to the Terms & Conditions and Privacy Policy to continue.')
					.fadeIn();
				$termsChk.focus();
				return;
			}

			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Processing Registration...');
			$status.hide().removeClass('error success');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: $form.serialize(),
				success: function(res) {
					if (res.success) {
						// Registration logged the user in, so the page's old (logged-out) nonce is now invalid.
						if (res.data && res.data.nonce) {
							if (typeof tpd_data !== 'undefined') { tpd_data.nonce = res.data.nonce; }
							$('input[name="nonce"]').val(res.data.nonce);
						}

						if (res.data && res.data.requires_payment && res.data.payment_item) {
							$status.addClass('success')
								.html('<i class="fa-solid fa-circle-check"></i> ' + (res.data.message || 'Account created! Opening payment checkout...'))
								.fadeIn();

							if (typeof window.tpdOpenCheckoutModal === 'function' && $('#tpd-checkout-modal').length) {
								$btn.prop('disabled', false).html(originalBtnHtml);
								window.tpdCheckoutSuccessRedirect = res.data.redirect_url || '/advisor-dashboard/';
								window.tpdOpenCheckoutModal(
									res.data.payment_item.item_type || 'plan',
									res.data.payment_item.item_id,
									res.data.payment_item.billing_cycle || 'month',
									res.data.payment_item.gateway || '',
									res.data.redirect_url || ''
								);

								// If user closes or cancels the modal, proceed to their free dashboard
								$('#tpd-close-checkout-modal, #tpd-co-cancel-btn').off('click.tpdRegClose').on('click.tpdRegClose', function() {
									window.location.href = res.data.redirect_url || '/advisor-dashboard/';
								});
								return;
							}
						}

						$status.addClass('success')
							.html('<i class="fa-solid fa-circle-check"></i> ' + (res.data.message || 'Registration successful! Redirecting...'))
							.fadeIn();
						setTimeout(function() {
							window.location.href = res.data.redirect_url || '/advisor-dashboard/';
						}, 1100);
					} else {
						$btn.prop('disabled', false).html(originalBtnHtml);
						if (res.data && res.data.cross_role_prompt) {
							$form.find('input[name="confirm_cross_role"]').val('1');
							$('#tpd-adv-cross-role-banner, #tpd-supp-cross-role-banner').slideDown(200);
							$('#tpd-adv-dual-cred-box, #tpd-supp-dual-cred-box').slideDown(200);
						}
						$status.addClass('error')
							.html('<i class="fa-solid fa-circle-exclamation"></i> ' + ((res.data && res.data.message) ? res.data.message : 'Registration failed. Please check required fields.'))
							.fadeIn();
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(originalBtnHtml);
					$status.addClass('error')
						.html('<i class="fa-solid fa-triangle-exclamation"></i> Connection error. Please try again.')
						.fadeIn();
				}
			});
		});

		// 7. Unified Media Uploading Helper
		function uploadMediaFile(file, successCallback, errorCallback) {
			if (!file) return;

			var nonce = (typeof tpd_data !== 'undefined' && tpd_data.nonce) ? tpd_data.nonce : ($('input[name="nonce"]').val() || '');
			var ajaxUrl = (typeof tpd_data !== 'undefined' && tpd_data.ajax_url) ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php';

			var formData = new FormData();
			formData.append('file', file);
			formData.append('action', 'tpd_upload_media_file');
			formData.append('nonce', nonce);

			showToast('<i class="fa-solid fa-spinner fa-spin"></i> Uploading media file (' + (file.name || 'image') + ')...');

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				success: function(res) {
					if (res.success) {
						if (typeof successCallback === 'function') {
							successCallback(res.data.url, res.data);
						}
					} else {
						var msg = (res.data && res.data.message) ? res.data.message : 'Media upload failed.';
						showError(msg);
						if (typeof errorCallback === 'function') errorCallback(msg);
					}
				},
				error: function(xhr, status, error) {
					showError('Connection error during media upload. Please try again.');
					if (typeof errorCallback === 'function') errorCallback(error);
				}
			});
		}

		// Helper to sequentially upload multiple files (prevents DB lock and server overload)
		function uploadMultipleMediaFiles(files, onEachSuccess, onComplete) {
			if (!files || !files.length) return;
			var fileList = Array.from(files);
			var total = fileList.length;
			var completed = 0;

			function uploadNext(index) {
				if (index >= total) {
					if (typeof onComplete === 'function') onComplete(completed);
					return;
				}
				var curFile = fileList[index];
				uploadMediaFile(curFile, function(url, data) {
					completed++;
					if (typeof onEachSuccess === 'function') {
						onEachSuccess(url, data, index, total);
					}
					uploadNext(index + 1);
				}, function() {
					uploadNext(index + 1);
				});
			}
			uploadNext(0);
		}

		// Media File Triggers: Travel Advisor
		$(document).on('change', '#tpd-file-headshot', function() {
			var file = this.files[0];
			if (!file) return;
			uploadMediaFile(file, function(url) {
				$('#tpd-preview-headshot, #tpd-tab2-preview-headshot').attr('src', url);
				$('#tpd_headshot_url').val(url);
				$('.tpd-user-avatar-sm, .tpd-topbar-avatar img').attr('src', url);
				showToast('<i class="fa-solid fa-camera"></i> Profile photo uploaded! Click Submit & Save Profile to apply.');
			});
		});

		$(document).on('change', '#tpd-file-logo', function() {
			var file = this.files[0];
			if (!file) return;
			uploadMediaFile(file, function(url) {
				$('#tpd-preview-logo').attr('src', url).show();
				$('#tpd-logo-placeholder').hide();
				$('#tpd_logo_url').val(url);
				$('#tpd-remove-logo-btn').show();
				showToast('<i class="fa-solid fa-image"></i> Agency logo uploaded! Click Submit & Save Profile to apply.');
			});
		});

		$(document).on('click', '#tpd-remove-logo-btn', function(e) {
			e.preventDefault();
			$('#tpd_logo_url').val('');
			$('#tpd-preview-logo').attr('src', '').hide();
			$('#tpd-logo-placeholder').show();
			$(this).hide();
			showToast('<i class="fa-solid fa-trash-can"></i> Agency logo removed. Click Submit & Save Profile to apply.');
		});

		$(document).on('change', '#tpd-file-banner', function() {
			var file = this.files[0];
			if (!file) return;
			uploadMediaFile(file, function(url) {
				$('#tpd-preview-banner').attr('src', url);
				$('#tpd_banner_url').val(url);
				$('.tpd-preset-banner-tile').css('border-color', 'transparent');
				$('.tpd-preset-banner-radio').prop('checked', false);
				showToast('<i class="fa-solid fa-panorama"></i> Custom banner uploaded! Click Submit & Save Profile to apply.');
			});
		});

		$(document).on('change', '#tpd-file-advisor-gallery', function() {
			var files = this.files;
			if (!files || !files.length) return;
			var $grid = $('#tpd-advisor-gallery-grid');
			var $empty = $('#tpd-advisor-gallery-empty');

			uploadMultipleMediaFiles(files, function(url) {
				var itemHtml = '<div class="tpd-gallery-item" data-url="' + url + '">' +
					'<img src="' + url + '" class="tpd-gallery-thumb" alt="Gallery Photo">' +
					'<input type="hidden" name="gallery_images[]" value="' + url + '">' +
					'<button type="button" class="tpd-gallery-remove-btn tpd-remove-gallery-item-btn" title="Remove photo">' +
						'<i class="fa-solid fa-xmark"></i>' +
					'</button>' +
				'</div>';
				$grid.append(itemHtml);
				$empty.hide();
			}, function(count) {
				showToast('<i class="fa-solid fa-images"></i> ' + count + ' photo(s) added to gallery! Click Submit & Save Profile to apply.');
			});
			$(this).val('');
		});

		// Media File Triggers: Supplier Partner
		$(document).on('change', '#tpd-file-supp-headshot', function() {
			var file = this.files[0];
			if (!file) return;
			uploadMediaFile(file, function(url) {
				$('#tpd-supp-rep-avatar-preview').attr('src', url);
				$('#tpd_supp_rep_headshot_url').val(url);
				$('.tpd-user-avatar-sm, .tpd-topbar-avatar img').attr('src', url);
				showToast('<i class="fa-solid fa-camera"></i> Representative photo uploaded! Click Save Representative Profile to apply.');
			});
		});

		$(document).on('change', '#tpd-file-supp-logo', function() {
			var file = this.files[0];
			if (!file) return;
			uploadMediaFile(file, function(url) {
				$('#tpd-supp-logo-preview').attr('src', url).show();
				$('#tpd-supp-logo-placeholder').hide();
				$('#tpd_supp_logo_url').val(url);
				$('#tpd-supp-remove-logo-btn').show();
				showToast('<i class="fa-solid fa-image"></i> Brand logo uploaded! Click Save Listing to apply.');
			});
		});

		$(document).on('click', '#tpd-supp-remove-logo-btn', function(e) {
			e.preventDefault();
			$('#tpd_supp_logo_url').val('');
			$('#tpd-supp-logo-preview').attr('src', '').hide();
			$('#tpd-supp-logo-placeholder').show();
			$(this).hide();
			showToast('<i class="fa-solid fa-trash-can"></i> Brand logo removed. Click Save Listing to apply.');
		});

		$(document).on('change', '#tpd-file-supp-banner', function() {
			var file = this.files[0];
			if (!file) return;
			uploadMediaFile(file, function(url) {
				$('#tpd-supp-banner-preview').attr('src', url);
				$('#tpd_supp_banner_url').val(url);
				showToast('<i class="fa-solid fa-panorama"></i> Showcase banner uploaded! Click Save Listing to apply.');
			});
		});

		$(document).on('change', '#tpd-file-supp-gallery', function() {
			var files = this.files;
			if (!files || !files.length) return;
			var $grid = $('#tpd-supp-gallery-grid');
			var $empty = $('#tpd-supp-gallery-empty');

			uploadMultipleMediaFiles(files, function(url) {
				var itemHtml = '<div class="tpd-gallery-item" data-url="' + url + '">' +
					'<img src="' + url + '" class="tpd-gallery-thumb" alt="Showcase Photo">' +
					'<input type="hidden" name="gallery_images[]" value="' + url + '">' +
					'<button type="button" class="tpd-gallery-remove-btn tpd-remove-gallery-item-btn" title="Remove photo">' +
						'<i class="fa-solid fa-xmark"></i>' +
					'</button>' +
				'</div>';
				$grid.append(itemHtml);
				$empty.hide();
			}, function(count) {
				showToast('<i class="fa-solid fa-images"></i> ' + count + ' photo(s) added to showcase gallery! Click Save Listing to apply.');
			});
			$(this).val('');
		});

		// Universal Gallery Item Removal
		$(document).on('click', '.tpd-remove-gallery-item-btn', function(e) {
			e.preventDefault();
			var $item = $(this).closest('.tpd-gallery-item');
			var $grid = $item.closest('.tpd-gallery-grid');
			$item.remove();
			if ($grid.find('.tpd-gallery-item').length === 0) {
				if ($grid.attr('id') === 'tpd-advisor-gallery-grid') {
					$('#tpd-advisor-gallery-empty').show();
				} else if ($grid.attr('id') === 'tpd-supp-gallery-grid') {
					$('#tpd-supp-gallery-empty').show();
				}
			}
			showToast('<i class="fa-solid fa-trash-can"></i> Photo removed from gallery. Click Save to apply changes.');
		});

		$(document).on('change', '#tpd-file-supp-pdf', function() {
			var file = this.files[0];
			if (!file) return;
			uploadMediaFile(file, function(url) {
				showToast('<i class="fa-solid fa-file-pdf"></i> PDF Brochure uploaded successfully! Added to Advisor Resources.');
			});
		});

		// 8. Travel Advisor Profile Editor AJAX Save
		function syncAdvisorRepeaters() {
			if ($('#tpd-advisor-promotions-json').length) {
				var promos = [];
				$('#tpd-adv-promo-list .tpd-adv-promo-row').each(function() {
					var t = $.trim($(this).find('.tpd-adv-promo-title').val() || '');
					if (t) {
						promos.push({
							title: t,
							dates: $.trim($(this).find('.tpd-adv-promo-dates').val() || ''),
							details: $.trim($(this).find('.tpd-adv-promo-details').val() || '')
						});
					}
				});
				$('#tpd-advisor-promotions-json').val(JSON.stringify(promos));
			}
			if ($('#tpd-advisor-blogs-json').length) {
				var blogs = [];
				$('#tpd-adv-blog-list .tpd-adv-blog-row').each(function() {
					var t = $.trim($(this).find('.tpd-adv-blog-title').val() || '');
					if (t) {
						var pStr = $(this).find('.tpd-adv-blog-photos').val() || '';
						var photos = pStr.split(',').map(function(s) { return $.trim(s); }).filter(Boolean);
						blogs.push({
							title: t,
							content: $(this).find('.tpd-adv-blog-content').val() || '',
							photos: photos
						});
					}
				});
				$('#tpd-advisor-blogs-json').val(JSON.stringify(blogs));
			}
			if ($('#tpd-adv-hl-videos-json').length) {
				var vids = [];
				$('#tpd-adv-hl-video-list .tpd-adv-hl-video-row').each(function() {
					var u = $.trim($(this).find('.tpd-hl-vid-url').val() || '');
					if (u) {
						vids.push({
							title: $.trim($(this).find('.tpd-hl-vid-title').val() || ''),
							url: u
						});
					}
				});
				$('#tpd-adv-hl-videos-json').val(JSON.stringify(vids));
			}
			if ($('#tpd-adv-hl-albums-json').length) {
				var albums = [];
				$('#tpd-adv-hl-album-list .tpd-adv-hl-album-row').each(function() {
					var t = $.trim($(this).find('.tpd-hl-album-title').val() || '');
					if (t) {
						var pStr = $(this).find('.tpd-hl-album-photos').val() || '';
						var photos = pStr.split(',').map(function(s) { return $.trim(s); }).filter(Boolean);
						albums.push({ title: t, photos: photos });
					}
				});
				$('#tpd-adv-hl-albums-json').val(JSON.stringify(albums));
			}
			if ($('#tpd-adv-faqs-json').length) {
				var faqs = [];
				$('#tpd-adv-faq-list .tpd-adv-faq-row').each(function() {
					var q = $.trim($(this).find('.tpd-adv-faq-q').val() || '');
					if (q) {
						faqs.push({ question: q, answer: $.trim($(this).find('.tpd-adv-faq-a').val() || '') });
					}
				});
				$('#tpd-adv-faqs-json').val(JSON.stringify(faqs));
			}
			if ($('#tpd-adv-group-pages-json').length) {
				var groups = [];
				$('#tpd-adv-group-list .tpd-adv-group-row').each(function() {
					var t = $.trim($(this).find('.tpd-gp-title').val() || '');
					if (t) {
						groups.push({
							title: t,
							destination: $.trim($(this).find('.tpd-gp-dest').val() || ''),
							dates: $.trim($(this).find('.tpd-gp-dates').val() || ''),
							summary: $.trim($(this).find('.tpd-gp-summary').val() || ''),
							inquiry_form: $(this).find('.tpd-gp-inquiry').is(':checked') ? 1 : 0
						});
					}
				});
				$('#tpd-adv-group-pages-json').val(JSON.stringify(groups));
			}
			if ($('#tpd-adv-custom-links-json').length) {
				var links = [];
				$('#tpd-adv-links-list .tpd-adv-link-row').each(function() {
					var l = $.trim($(this).find('.tpd-cl-label').val() || '');
					var u = $.trim($(this).find('.tpd-cl-url').val() || '');
					if (l && u) {
						links.push({ label: l, url: u });
					}
				});
				$('#tpd-adv-custom-links-json').val(JSON.stringify(links));
			}
		}

		$('#tpd-advisor-profile-editor-form').on('submit', function(e) {
			e.preventDefault();
			syncAdvisorRepeaters();
			var $form = $(this);
			var $btn = $('#tpd-save-advisor-profile-btn');
			var $status = $('#tpd-advisor-profile-status');
			var origHtml = $btn.html();

			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Saving Profile...');
			$status.hide().removeClass('error success');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: $form.serialize(),
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res.success) {
						$status.addClass('success')
							.html('<i class="fa-solid fa-circle-check"></i> ' + (res.data.message || 'Profile saved successfully!'))
							.fadeIn();
						showToast(res.data.message || 'Advisor profile updated & synced with WP Custom Post Type!');
						if (res.data.display_name) {
							$('.tpd-user-name').text(res.data.display_name);
						}
						if (res.data.headshot_url) {
							$('.tpd-user-avatar-sm').attr('src', res.data.headshot_url);
						}
						if (res.data.listing_status && $('#tpd-listing-status-widget').length) {
							var ls = res.data.listing_status;
							var pct = parseInt(ls.percent || 0, 10);
							$('#tpd-listing-status-pct').text(pct + '% Complete');
							$('#tpd-listing-status-bar').css('width', pct + '%');
							if (Array.isArray(ls.items) && $('#tpd-listing-status-list').length) {
								var listHtml = '';
								ls.items.forEach(function(itm) {
									var done = !!itm.done;
									listHtml += '<li style="display:flex; align-items:center; gap:8px; font-size:12px; color:' + (done ? '#10b981' : '#6b7280') + ';">' +
										'<i class="fa-solid ' + (done ? 'fa-circle-check text-green' : 'fa-circle-notch text-muted') + '" style="font-size:13px;"></i>' +
										'<span style="' + (done ? 'text-decoration:line-through; opacity:0.75;' : 'font-weight:600; color:#2d3748;') + '">' + $('<div>').text(itm.label || '').html() + '</span>' +
										(!done ? '<a href="#tpd-view-profile" class="tpd-tab-link" data-view="profile" style="margin-left:auto; font-size:11px; font-weight:700; color:#236a7f; text-decoration:none;">Fill &rarr;</a>' : '') +
									'</li>';
								});
								$('#tpd-listing-status-list').html(listHtml);
							}
							if (pct >= 100) {
								$('#tpd-listing-status-widget').hide();
							} else {
								$('#tpd-listing-status-widget').show();
							}
						}
					} else {
						$status.addClass('error')
							.html('<i class="fa-solid fa-circle-exclamation"></i> ' + (res.data.message || 'Save failed.'))
							.fadeIn();
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					$status.addClass('error')
						.html('<i class="fa-solid fa-triangle-exclamation"></i> Connection error. Please try again.')
						.fadeIn();
				}
			});
		});

		// 9. Supplier Representative Account Profile Save
		$('#tpd-supplier-rep-profile-form').on('submit', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var origHtml = $btn.html();

			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Saving...');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: $form.serialize(),
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res.success) {
						if (res.data && res.data.headshot_url) {
							$('.tpd-user-avatar-sm, .tpd-topbar-avatar img, #tpd-supp-rep-avatar-preview').attr('src', res.data.headshot_url);
						}
						if (res.data && res.data.display_name) {
							$('.tpd-user-name').text(res.data.display_name);
						}
						showToast(res.data.message || 'Supplier profile updated & synced with CPT!');
					} else {
						showError(res.data.message || 'Update failed.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showError('Connection error. Please try again.');
				}
			});
		});

		// Helper functions for 6-Tab Supplier Listing Repeaters
		function syncConferences() {
			var arr = [];
			$('#tpd-conferences-container .tpd-conf-row').each(function() {
				var name  = $(this).find('.conf-name').val() || '';
				var sDate = $(this).find('.conf-start-date').val() || '';
				var eDate = $(this).find('.conf-end-date').val() || '';
				var loc   = $(this).find('.conf-location').val() || '';
				var file  = $(this).find('.conf-file-url').val() || '';
				var url   = $(this).find('.conf-url').val() || '';
				var legacyDate = $(this).find('.conf-date').val() || '';

				var displayDate = legacyDate;
				if (sDate && eDate) {
					displayDate = sDate + ' to ' + eDate;
				} else if (sDate) {
					displayDate = sDate;
				}

				if ($.trim(name)) {
					arr.push({
						name: $.trim(name),
						title: $.trim(name),
						start_date: $.trim(sDate),
						end_date: $.trim(eDate),
						date: $.trim(displayDate),
						location: $.trim(loc),
						file_url: $.trim(file),
						url: $.trim(url)
					});
				}
			});
			$('#tpd-conferences-json').val(JSON.stringify(arr));
		}

		// Conference Single File / Flyer Upload Handler
		var $activeConfFileInput = null;
		$(document).on('click', '.tpd-btn-upload-conf-file', function(e) {
			e.preventDefault();
			$activeConfFileInput = $(this).siblings('.conf-file-url');
			$('#tpd-file-conf-single-upload').click();
		});

		$(document).on('change', '#tpd-file-conf-single-upload', function() {
			var file = this.files[0];
			if (!file || !$activeConfFileInput) return;
			uploadMediaFile(file, function(url) {
				$activeConfFileInput.val(url);
				syncConferences();
				showToast('<i class="fa-solid fa-file-arrow-up"></i> Conference flyer / agenda uploaded successfully!');
			});
			$(this).val('');
		});

		// Destination Tag Pills Handler
		function addDestinationPill(destName) {
			destName = $.trim(destName).replace(/,+$/, '');
			if (!destName) return;
			var exists = false;
			$('#tpd-destinations-pill-container .tpd-dest-pill').each(function() {
				var val = $(this).find('input[name="destinations[]"]').val();
				if (val && val.toLowerCase() === destName.toLowerCase()) {
					exists = true;
				}
			});
			if (!exists) {
				var pillHtml = '<span class="tpd-dest-pill" style="display:inline-flex; align-items:center; gap:6px; background:#236a7f; color:#ffffff; font-size:12px; font-weight:700; padding:4px 10px; border-radius:6px;">' +
					'<span>' + destName + '</span>' +
					'<button type="button" class="tpd-remove-dest-pill" data-dest="' + destName + '" style="background:none; border:none; color:#ffffff; font-size:11px; cursor:pointer; padding:0; line-height:1;" title="Remove">&times;</button>' +
					'<input type="hidden" name="destinations[]" value="' + destName + '">' +
				'</span>';
				$('#tpd-add-dest-input').before(pillHtml);
			}
		}

		$(document).on('keydown', '#tpd-add-dest-input', function(e) {
			if (e.which === 13 || e.which === 188) { // Enter or comma
				e.preventDefault();
				addDestinationPill($(this).val());
				$(this).val('');
			}
		});

		$(document).on('blur', '#tpd-add-dest-input', function() {
			var val = $(this).val();
			if ($.trim(val)) {
				addDestinationPill(val);
				$(this).val('');
			}
		});

		$(document).on('click', '.tpd-remove-dest-pill', function(e) {
			e.preventDefault();
			$(this).closest('.tpd-dest-pill').remove();
		});

		function syncResources() {
			var arr = [];
			$('#tpd-resources-container .tpd-res-row').each(function() {
				var title = $(this).find('.res-title').val() || '';
				var cat   = $(this).find('.res-category').val() || 'Brochure';
				var url   = $(this).find('.res-url').val() || '';
				var desc  = $(this).find('.res-desc').val() || '';
				if ($.trim(title) && $.trim(url)) {
					arr.push({ title: $.trim(title), category: cat, file_url: $.trim(url), description: $.trim(desc) });
				}
			});
			$('#tpd-resources-json').val(JSON.stringify(arr));
		}

		function syncFaqs() {
			var arr = [];
			$('#tpd-faqs-container .tpd-faq-row').each(function() {
				var q = $(this).find('.faq-question').val() || '';
				var a = $(this).find('.faq-answer').val() || '';
				if ($.trim(q)) {
					arr.push({ question: $.trim(q), answer: $.trim(a) });
				}
			});
			$('#tpd-faqs-json').val(JSON.stringify(arr));
		}

		function syncVideos() {
			var arr = [];
			$('#tpd-videos-container .tpd-vid-row').each(function() {
				var title = $(this).find('.vid-title').val() || '';
				var url   = $(this).find('.vid-url').val() || '';
				var desc  = $(this).find('.vid-desc').val() || '';
				if ($.trim(url)) {
					arr.push({ title: $.trim(title), video_url: $.trim(url), description: $.trim(desc) });
				}
			});
			$('#tpd-videos-json').val(JSON.stringify(arr));
		}

		function syncGallery() {
			var arr = [];
			$('#tpd-supp-gallery-grid .tpd-gallery-item').each(function() {
				var url = $(this).data('url') || $(this).find('input[name="gallery_images[]"]').val();
				if (url) arr.push(url);
			});
			$('#tpd-gallery-images-json').val(JSON.stringify(arr));
		}

		function syncExtraContacts() {
			if (!$('#tpd-extra-contacts-json').length) return;
			var arr = [];
			$('#tpd-extra-contacts-list .tpd-extra-contact-row').each(function() {
				var l = $.trim($(this).find('.tpd-ec-label').val() || '');
				var d = $.trim($(this).find('.tpd-ec-detail').val() || '');
				if (l || d) arr.push({ label: l, detail: d });
			});
			$('#tpd-extra-contacts-json').val(JSON.stringify(arr));
		}

		function syncPhotoGalleries() {
			if (!$('#tpd-photo-galleries-json').length) return;
			var arr = [];
			$('#tpd-photo-galleries-list .tpd-pg-row').each(function() {
				var t = $.trim($(this).find('.tpd-pg-title').val() || 'Gallery');
				var pStr = $(this).find('.tpd-pg-photos').val() || '';
				var photos = pStr.split(',').map(function(s) { return $.trim(s); }).filter(Boolean);
				arr.push({ title: t, photos: photos });
			});
			$('#tpd-photo-galleries-json').val(JSON.stringify(arr));
		}

		function syncSupplierNews() {
			if (!$('#tpd-supp-news-json').length) return;
			var arr = [];
			$('#tpd-supp-news-list .tpd-supp-news-row').each(function() {
				var t = $.trim($(this).find('.tpd-sn-title').val() || '');
				if (t) {
					arr.push({
						title: t,
						date: $.trim($(this).find('.tpd-sn-date').val() || ''),
						url: $.trim($(this).find('.tpd-sn-url').val() || ''),
						summary: $.trim($(this).find('.tpd-sn-summary').val() || '')
					});
				}
			});
			$('#tpd-supp-news-json').val(JSON.stringify(arr));
		}

		function syncSupplierEvents() {
			if (!$('#tpd-supp-events-json').length) return;
			var arr = [];
			$('#tpd-supp-events-list .tpd-supp-event-row').each(function() {
				var t = $.trim($(this).find('.tpd-se-title').val() || '');
				if (t) {
					arr.push({
						title: t,
						start_date: $.trim($(this).find('.tpd-se-start').val() || ''),
						end_date: $.trim($(this).find('.tpd-se-end').val() || ''),
						location: $.trim($(this).find('.tpd-se-location').val() || ''),
						url: $.trim($(this).find('.tpd-se-url').val() || ''),
						description: $.trim($(this).find('.tpd-se-desc').val() || '')
					});
				}
			});
			$('#tpd-supp-events-json').val(JSON.stringify(arr));
		}

		function syncSupplierAssociations() {
			if (!$('#tpd-supp-assoc-json').length) return;
			var arr = [];
			$('#tpd-supp-assoc-list .tpd-supp-assoc-row').each(function() {
				var n = $.trim($(this).find('.tpd-sa-name').val() || '');
				if (n) {
					arr.push({ name: n, url: $.trim($(this).find('.tpd-sa-url').val() || '') });
				}
			});
			$('#tpd-supp-assoc-json').val(JSON.stringify(arr));
		}

		function syncSupplierPromotions() {
			if (!$('#tpd-supp-promotions-json').length) return;
			var arr = [];
			$('#tpd-supp-promotions-list .tpd-supp-promo-row').each(function() {
				var t = $.trim($(this).find('.tpd-sp-title-inp').val() || '');
				if (t) {
					arr.push({
						title: t,
						start_date: $.trim($(this).find('.tpd-sp-start').val() || ''),
						end_date: $.trim($(this).find('.tpd-sp-end').val() || ''),
						details: $.trim($(this).find('.tpd-sp-details').val() || '')
					});
				}
			});
			$('#tpd-supp-promotions-json').val(JSON.stringify(arr));
		}

		function syncSupplierBlogs() {
			if (!$('#tpd-supp-blogs-json').length) return;
			var arr = [];
			$('#tpd-supp-blogs-list .tpd-supp-blog-row').each(function() {
				var t = $.trim($(this).find('.tpd-sb-title-inp').val() || '');
				if (t) {
					arr.push({
						title: t,
						content: $(this).find('.tpd-sb-content').val() || '',
						image_url: $.trim($(this).find('.tpd-sb-img').val() || '')
					});
				}
			});
			$('#tpd-supp-blogs-json').val(JSON.stringify(arr));
		}

		function syncAllSupplierRepeaters() {
			syncConferences();
			syncResources();
			syncFaqs();
			syncVideos();
			syncGallery();
			syncExtraContacts();
			syncPhotoGalleries();
			syncSupplierNews();
			syncSupplierEvents();
			syncSupplierAssociations();
			syncSupplierPromotions();
			syncSupplierBlogs();
		}

		// Repeater Add / Remove Events
		$(document).on('click', '#tpd-btn-add-conference', function(e) {
			e.preventDefault();
			var rowHtml = '<div class="tpd-repeater-row tpd-conf-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:10px; padding:14px; display:flex; flex-direction:column; gap:10px;">' +
				'<div style="display:grid; grid-template-columns: 2fr 1fr 1fr auto; gap:10px; align-items:center;">' +
					'<input type="text" class="tpd-input tpd-input-sm conf-name" placeholder="Conference / Event Title *">' +
					'<div style="display:flex; flex-direction:column;">' +
						'<span style="font-size:10.5px; color:#6b7280; font-weight:700; margin-bottom:2px;">Start Date</span>' +
						'<input type="date" class="tpd-input tpd-input-sm conf-start-date" title="Start Date">' +
					'</div>' +
					'<div style="display:flex; flex-direction:column;">' +
						'<span style="font-size:10.5px; color:#6b7280; font-weight:700; margin-bottom:2px;">End Date</span>' +
						'<input type="date" class="tpd-input tpd-input-sm conf-end-date" title="End Date">' +
					'</div>' +
					'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:8px 12px; border-radius:6px; cursor:pointer;" title="Remove conference"><i class="fa-solid fa-trash-can"></i></button>' +
				'</div>' +
				'<div style="display:grid; grid-template-columns: 1.5fr 1.5fr 1.5fr; gap:10px; align-items:center;">' +
					'<input type="text" class="tpd-input tpd-input-sm conf-location" placeholder="Location / Booth # (e.g. Las Vegas, Booth 402)">' +
					'<div style="display:flex; gap:6px; align-items:center;">' +
						'<input type="url" class="tpd-input tpd-input-sm conf-file-url" placeholder="Event Flyer / Agenda File URL">' +
						'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-btn-upload-conf-file" title="Upload Flyer or Schedule PDF">' +
							'<i class="fa-solid fa-file-arrow-up"></i>' +
						'</button>' +
					'</div>' +
					'<input type="url" class="tpd-input tpd-input-sm conf-url" placeholder="Info Link https://">' +
				'</div>' +
			'</div>';
			$('#tpd-conferences-container').append(rowHtml);
			syncConferences();
		});

		$(document).on('click', '#tpd-btn-add-resource', function(e) {
			e.preventDefault();
			var rowHtml = '<div class="tpd-repeater-row tpd-res-row" style="background:#ffffff; border:1px solid #e7e3db; border-radius:10px; padding:14px; display:grid; grid-template-columns: 2fr 1.5fr 2fr 2fr auto; gap:10px; align-items:center;">' +
				'<input type="text" class="tpd-input tpd-input-sm res-title" placeholder="Resource Title (e.g. 2026 Fleet Brochure)">' +
				'<select class="tpd-select tpd-input-sm res-category">' +
					'<option value="Brochure">Brochure</option>' +
					'<option value="Sales Guide">Sales Guide</option>' +
					'<option value="Deck Plan">Deck Plan / Factsheet</option>' +
					'<option value="Commission Sheet">Commission Sheet</option>' +
					'<option value="Advisor Flyer">Advisor Flyer</option>' +
					'<option value="Webinar PDF">Webinar PDF</option>' +
				'</select>' +
				'<input type="url" class="tpd-input tpd-input-sm res-url" placeholder="File URL https://">' +
				'<input type="text" class="tpd-input tpd-input-sm res-desc" placeholder="Brief note for advisors">' +
				'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:6px 10px; border-radius:6px; cursor:pointer;" title="Remove resource"><i class="fa-solid fa-trash-can"></i></button>' +
			'</div>';
			$('#tpd-resources-container').append(rowHtml);
			syncResources();
		});

		$(document).on('change', '#tpd-file-supp-resource-upload', function() {
			var file = this.files[0];
			if (!file) return;
			var fileName = file.name.replace(/\.[^/.]+$/, "");
			uploadMediaFile(file, function(url) {
				var rowHtml = '<div class="tpd-repeater-row tpd-res-row" style="background:#ffffff; border:1px solid #e7e3db; border-radius:10px; padding:14px; display:grid; grid-template-columns: 2fr 1.5fr 2fr 2fr auto; gap:10px; align-items:center;">' +
					'<input type="text" class="tpd-input tpd-input-sm res-title" placeholder="Resource Title" value="' + fileName + '">' +
					'<select class="tpd-select tpd-input-sm res-category">' +
						'<option value="Brochure" selected>Brochure</option>' +
						'<option value="Sales Guide">Sales Guide</option>' +
						'<option value="Deck Plan">Deck Plan / Factsheet</option>' +
						'<option value="Commission Sheet">Commission Sheet</option>' +
						'<option value="Advisor Flyer">Advisor Flyer</option>' +
						'<option value="Webinar PDF">Webinar PDF</option>' +
					'</select>' +
					'<input type="url" class="tpd-input tpd-input-sm res-url" placeholder="File URL https://" value="' + url + '">' +
					'<input type="text" class="tpd-input tpd-input-sm res-desc" placeholder="Brief note for advisors">' +
					'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:6px 10px; border-radius:6px; cursor:pointer;" title="Remove resource"><i class="fa-solid fa-trash-can"></i></button>' +
				'</div>';
				$('#tpd-resources-container').append(rowHtml);
				syncResources();
				showToast('<i class="fa-solid fa-file-pdf"></i> Document uploaded and added to Advisor Resources list!');
			});
			$(this).val('');
		});

		$(document).on('click', '#tpd-btn-add-faq', function(e) {
			e.preventDefault();
			var rowHtml = '<div class="tpd-repeater-row tpd-faq-row" style="background:#ffffff; border:1px solid #e7e3db; border-radius:10px; padding:14px;">' +
				'<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">' +
					'<label style="font-weight:700; font-size:13px; color:#2d3748;"><i class="fa-solid fa-circle-question text-blue"></i> Question:</label>' +
					'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:4px 8px; border-radius:6px; cursor:pointer;" title="Remove FAQ"><i class="fa-solid fa-trash-can"></i> Remove</button>' +
				'</div>' +
				'<input type="text" class="tpd-input tpd-input-sm faq-question mb-2" placeholder="e.g. What is your advisor commission payment schedule?" style="width:100%;">' +
				'<label style="font-weight:700; font-size:12.5px; color:#4b5563; display:block; margin-bottom:4px;">Answer:</label>' +
				'<textarea class="tpd-textarea faq-answer" rows="2" placeholder="e.g. Commissions are paid bi-weekly upon receipt of final client payment..." style="width:100%; font-size:12.5px;"></textarea>' +
			'</div>';
			$('#tpd-faqs-container').append(rowHtml);
			syncFaqs();
		});

		$(document).on('click', '#tpd-btn-add-video', function(e) {
			e.preventDefault();
			var rowHtml = '<div class="tpd-repeater-row tpd-vid-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:12px; display:grid; grid-template-columns: 2fr 3fr 2fr auto; gap:10px; align-items:center;">' +
				'<input type="text" class="tpd-input tpd-input-sm vid-title" placeholder="Video Title (e.g. 2026 Fleet Walkthrough)">' +
				'<input type="url" class="tpd-input tpd-input-sm vid-url" placeholder="YouTube or Vimeo URL">' +
				'<input type="text" class="tpd-input tpd-input-sm vid-desc" placeholder="Brief note / duration">' +
				'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:6px 10px; border-radius:6px; cursor:pointer;" title="Remove video"><i class="fa-solid fa-trash-can"></i></button>' +
			'</div>';
			$('#tpd-videos-container').append(rowHtml);
			syncVideos();
		});

		$(document).on('click', '.tpd-remove-repeater-row', function(e) {
			e.preventDefault();
			var $row = $(this).closest('.tpd-repeater-row');
			$row.fadeOut(150, function() {
				$(this).remove();
				syncAllSupplierRepeaters();
			});
		});

		$(document).on('input change', '#tpd-conferences-container input', syncConferences);
		$(document).on('input change', '#tpd-resources-container input, #tpd-resources-container select', syncResources);
		$(document).on('input change', '#tpd-faqs-container input, #tpd-faqs-container textarea', syncFaqs);
		$(document).on('input change', '#tpd-videos-container input', syncVideos);

		$(document).on('click', '.tpd-btn-trigger-plan-tab', function(e) {
			e.preventDefault();
			$('.tpd-tab-link[data-view="supp-settings"]').trigger('click');
			$('html, body').animate({ scrollTop: $('#tpd-supp-settings').offset().top - 30 }, 350);
		});

		// 10. Supplier Listing Showcase Editor AJAX Save
		$('#tpd-supplier-listing-editor-form').on('submit', function(e) {
			e.preventDefault();
			syncAllSupplierRepeaters();

			var $form = $(this);
			var $btn = $('#tpd-save-supplier-listing-btn');
			var $status = $('#tpd-supplier-listing-status');
			var origHtml = $btn.html();

			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Saving Showcase...');
			$status.hide().removeClass('error success');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: $form.serialize(),
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res.success) {
						$status.addClass('success')
							.html('<i class="fa-solid fa-circle-check"></i> ' + (res.data.message || 'Showcase saved successfully!'))
							.fadeIn();
						showToast(res.data.message || 'Supplier listing updated & synced with WP CPT!');
						setTimeout(function() {
							window.location.reload();
						}, 900);
					} else {
						$status.addClass('error')
							.html('<i class="fa-solid fa-circle-exclamation"></i> ' + (res.data.message || 'Save failed.'))
							.fadeIn();
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					$status.addClass('error')
						.html('<i class="fa-solid fa-triangle-exclamation"></i> Connection error. Please try again.')
						.fadeIn();
				}
			});
		});

		// 10-A. Supplier Listing Management: Open Standalone Create New Basic Listing Drawer
		$(document).on('click', '#tpd-btn-create-new-listing, #tpd-btn-create-first-listing', function(e) {
			e.preventDefault();
			$('#tpd-supp-claim-section').slideUp(200);
			if ($('#tpd-supp-create-basic-section').length) {
				$('#tpd-supp-create-basic-section').slideDown(220);
				$('html, body').animate({ scrollTop: Math.max(0, $('#tpd-supp-create-basic-section').offset().top - 30) }, 350);
			}
		});

		$(document).on('submit', '#tpd-create-basic-listing-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var $status = $('#tpd-create-basic-status');
			var orig = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Creating Basic Listing...');
			$status.hide().removeClass('error success');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: $form.serialize(),
				success: function(res) {
					$btn.prop('disabled', false).html(orig);
					if (res && res.success) {
						$status.addClass('success').html('<i class="fa-solid fa-circle-check"></i> ' + (res.data.message || 'Created!')).fadeIn();
						var targetUrl = window.location.pathname + '?tab=supp-listings&listing_id=' + res.data.listing_id + '#tpd-supp-listings';
						setTimeout(function() { window.location.href = targetUrl; }, 700);
					} else {
						$status.addClass('error').html('<i class="fa-solid fa-circle-exclamation"></i> ' + ((res && res.data && res.data.message) ? res.data.message : 'Unable to create listing.')).fadeIn();
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(orig);
					$status.addClass('error').html('<i class="fa-solid fa-triangle-exclamation"></i> Connection error.').fadeIn();
				}
			});
		});

		// 10-C override for Manage Content switch with per-listing tier rendering
		$(document).on('click', '.tpd-btn-load-listing-edit', function(e) {
			var lid = $(this).data('id');
			if (lid && $('#tpd-supplier-listing-editor-form').length) {
				var curLid = parseInt($('#tpd-supplier-listing-editor-form input[name="listing_id"]').val() || '0', 10);
				if (parseInt(lid, 10) !== curLid) {
					e.preventDefault();
					e.stopImmediatePropagation();
					window.location.href = window.location.pathname + '?tab=supp-listings&listing_id=' + lid + '#tpd-supp-listings';
				}
			}
		});

		// 10-B. Supplier Listing Management: Toggle Claim Section
		$(document).on('click', '#tpd-btn-toggle-claim-box', function(e) {
			e.preventDefault();
			$('#tpd-supp-claim-section').slideToggle(200);
		});

		// 10-C. Supplier Listing Management: Load Listing for Editing
		$(document).on('click', '.tpd-btn-load-listing-edit', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var listingId = $btn.data('id');
			var orig = $btn.html();

			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: {
					action: 'tpd_get_supplier_listing_data',
					listing_id: listingId,
					nonce: (typeof tpd_data !== 'undefined') ? tpd_data.nonce : $('#tpd-supplier-listing-editor-form input[name="nonce"]').val()
				},
				success: function(res) {
					$btn.prop('disabled', false).html(orig);
					if (res.success && res.data) {
						var d = res.data;
						var $f = $('#tpd-supplier-listing-editor-form');

						// Basic Info (Tab 1: About)
						$f.find('input[name="listing_id"]').val(d.listing_id);
						$f.find('input[name="company_name"]').val(d.company_name);
						$f.find('input[name="tagline"]').val(d.tagline);
						$f.find('input[name="phone"]').val(d.phone);
						$f.find('input[name="booking_url"]').val(d.booking_url);
						$f.find('input[name="education_training_url"]').val(d.education_training_url || '');
						$f.find('input[name="additional_website"]').val(d.additional_website || '');
						$f.find('input[name="additional_phone_1"]').val(d.additional_phone_1 || '');
						$f.find('input[name="additional_phone_2"]').val(d.additional_phone_2 || '');
						$f.find('input[name="headquarters"]').val(d.headquarters);
						$f.find('textarea[name="description"]').val(d.description);
						$f.find('input[name="logo_url"]').val(d.logo_url);
						$f.find('input[name="banner_url"]').val(d.banner_url);

						// Radios: Rewards & USTOA
						$f.find('input[name="rewards"][value="' + (d.rewards || 'No') + '"]').prop('checked', true);
						$f.find('input[name="ustoa"][value="' + (d.ustoa || 'No') + '"]').prop('checked', true);

						// Selects: Supplier Type & Travel Style
						if (d.supplier_type) {
							$f.find('#tpd-supp-type-select').val(d.supplier_type);
						}
						if (d.travel_styles && d.travel_styles.length) {
							$f.find('#tpd-supp-style-select').val(d.travel_styles[0]);
						}

						// Social Media Links
						$f.find('input[name="social_facebook"]').val(d.social_facebook || '');
						$f.find('input[name="social_twitter"]').val(d.social_twitter || '');
						$f.find('input[name="social_youtube"]').val(d.social_youtube || '');
						$f.find('input[name="social_instagram"]').val(d.social_instagram || '');
						$f.find('input[name="social_tiktok"]').val(d.social_tiktok || '');
						$f.find('input[name="social_linkedin"]').val(d.social_linkedin || '');

						// Rebuild Destination Pills
						$('#tpd-destinations-pill-container .tpd-dest-pill').remove();
						if (d.destinations && d.destinations.length) {
							$.each(d.destinations, function(i, dst) {
								addDestinationPill(dst);
							});
						}

						// Tab 2: Associations & Conferences
						$f.find('select[name="ustoa"]').val(d.ustoa || 'No');
						$f.find('select[name="asta"]').val(d.asta || 'No');
						$f.find('select[name="clia"]').val(d.clia || 'No');
						$f.find('input[name="associations"]').val(d.associations || '');
						$f.find('select[name="rewards"]').val(d.rewards || 'No');
						$f.find('input[name="promo_title"]').val(d.promo_title || '');
						$f.find('textarea[name="promo_desc"]').val(d.promo_desc || d.rewards_desc || '');

						// Tab 6: Videos
						$f.find('input[name="video_url"]').val(d.video_url || '');

						// Previews
						if (d.logo_url) {
							$('#tpd-supp-logo-preview').attr('src', d.logo_url).show();
							$('#tpd-supp-logo-placeholder').hide();
							$('#tpd-supp-remove-logo-btn').show();
						} else {
							$('#tpd-supp-logo-preview').hide();
							$('#tpd-supp-logo-placeholder').show();
							$('#tpd-supp-remove-logo-btn').hide();
						}
						if (d.banner_url) {
							$('#tpd-supp-banner-preview').attr('src', d.banner_url).show();
						}

						// Rebuild Conferences
						var $confContainer = $('#tpd-conferences-container');
						$confContainer.empty();
						if (d.conferences && d.conferences.length) {
							$.each(d.conferences, function(i, c) {
								var cTitle = c.title || c.name || '';
								var rowHtml = '<div class="tpd-repeater-row tpd-conf-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:10px; padding:14px; display:flex; flex-direction:column; gap:10px;">' +
									'<div style="display:grid; grid-template-columns: 2fr 1fr 1fr auto; gap:10px; align-items:center;">' +
										'<input type="text" class="tpd-input tpd-input-sm conf-name" placeholder="Conference / Event Title *" value="' + cTitle + '">' +
										'<div style="display:flex; flex-direction:column;">' +
											'<span style="font-size:10.5px; color:#6b7280; font-weight:700; margin-bottom:2px;">Start Date</span>' +
											'<input type="date" class="tpd-input tpd-input-sm conf-start-date" value="' + (c.start_date || '') + '" title="Start Date">' +
										'</div>' +
										'<div style="display:flex; flex-direction:column;">' +
											'<span style="font-size:10.5px; color:#6b7280; font-weight:700; margin-bottom:2px;">End Date</span>' +
											'<input type="date" class="tpd-input tpd-input-sm conf-end-date" value="' + (c.end_date || '') + '" title="End Date">' +
										'</div>' +
										'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:8px 12px; border-radius:6px; cursor:pointer;" title="Remove conference"><i class="fa-solid fa-trash-can"></i></button>' +
									'</div>' +
									'<div style="display:grid; grid-template-columns: 1.5fr 1.5fr 1.5fr; gap:10px; align-items:center;">' +
										'<input type="text" class="tpd-input tpd-input-sm conf-location" placeholder="Location / Booth #" value="' + (c.location || '') + '">' +
										'<div style="display:flex; gap:6px; align-items:center;">' +
											'<input type="url" class="tpd-input tpd-input-sm conf-file-url" placeholder="Event Flyer / Agenda File URL" value="' + (c.file_url || '') + '">' +
											'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-btn-upload-conf-file" title="Upload Flyer or Schedule PDF">' +
												'<i class="fa-solid fa-file-arrow-up"></i>' +
											'</button>' +
										'</div>' +
										'<input type="url" class="tpd-input tpd-input-sm conf-url" placeholder="Info Link https://" value="' + (c.url || '') + '">' +
									'</div>' +
								'</div>';
								$confContainer.append(rowHtml);
							});
						}

						// Rebuild Resources
						var $resContainer = $('#tpd-resources-container');
						$resContainer.empty();
						if (d.resources && d.resources.length) {
							$.each(d.resources, function(i, r) {
								var rowHtml = '<div class="tpd-repeater-row tpd-res-row" style="background:#ffffff; border:1px solid #e7e3db; border-radius:10px; padding:14px; display:grid; grid-template-columns: 2fr 1.5fr 2fr 2fr auto; gap:10px; align-items:center;">' +
									'<input type="text" class="tpd-input tpd-input-sm res-title" placeholder="Resource Title" value="' + (r.title || '') + '">' +
									'<select class="tpd-select tpd-input-sm res-category">' +
										'<option value="Brochure"' + (r.category === 'Brochure' ? ' selected' : '') + '>Brochure</option>' +
										'<option value="Sales Guide"' + (r.category === 'Sales Guide' ? ' selected' : '') + '>Sales Guide</option>' +
										'<option value="Deck Plan"' + (r.category === 'Deck Plan' ? ' selected' : '') + '>Deck Plan / Factsheet</option>' +
										'<option value="Commission Sheet"' + (r.category === 'Commission Sheet' ? ' selected' : '') + '>Commission Sheet</option>' +
										'<option value="Advisor Flyer"' + (r.category === 'Advisor Flyer' ? ' selected' : '') + '>Advisor Flyer</option>' +
										'<option value="Webinar PDF"' + (r.category === 'Webinar PDF' ? ' selected' : '') + '>Webinar PDF</option>' +
									'</select>' +
									'<input type="url" class="tpd-input tpd-input-sm res-url" placeholder="File URL https://" value="' + (r.file_url || '') + '">' +
									'<input type="text" class="tpd-input tpd-input-sm res-desc" placeholder="Brief note for advisors" value="' + (r.description || '') + '">' +
									'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:6px 10px; border-radius:6px; cursor:pointer;" title="Remove resource"><i class="fa-solid fa-trash-can"></i></button>' +
								'</div>';
								$resContainer.append(rowHtml);
							});
						}

						// Rebuild FAQs
						var $faqContainer = $('#tpd-faqs-container');
						$faqContainer.empty();
						if (d.faqs && d.faqs.length) {
							$.each(d.faqs, function(i, f) {
								var rowHtml = '<div class="tpd-repeater-row tpd-faq-row" style="background:#ffffff; border:1px solid #e7e3db; border-radius:10px; padding:14px;">' +
									'<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">' +
										'<label style="font-weight:700; font-size:13px; color:#2d3748;"><i class="fa-solid fa-circle-question text-blue"></i> Question:</label>' +
										'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:4px 8px; border-radius:6px; cursor:pointer;" title="Remove FAQ"><i class="fa-solid fa-trash-can"></i> Remove</button>' +
									'</div>' +
									'<input type="text" class="tpd-input tpd-input-sm faq-question mb-2" placeholder="e.g. Question" value="' + (f.question || '') + '" style="width:100%;">' +
									'<label style="font-weight:700; font-size:12.5px; color:#4b5563; display:block; margin-bottom:4px;">Answer:</label>' +
									'<textarea class="tpd-textarea faq-answer" rows="2" placeholder="e.g. Answer" style="width:100%; font-size:12.5px;">' + (f.answer || '') + '</textarea>' +
								'</div>';
								$faqContainer.append(rowHtml);
							});
						}

						// Rebuild Videos
						var $vidContainer = $('#tpd-videos-container');
						$vidContainer.empty();
						if (d.videos && d.videos.length) {
							$.each(d.videos, function(i, v) {
								var rowHtml = '<div class="tpd-repeater-row tpd-vid-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:12px; display:grid; grid-template-columns: 2fr 3fr 2fr auto; gap:10px; align-items:center;">' +
									'<input type="text" class="tpd-input tpd-input-sm vid-title" placeholder="Video Title" value="' + (v.title || '') + '">' +
									'<input type="url" class="tpd-input tpd-input-sm vid-url" placeholder="YouTube or Vimeo URL" value="' + (v.video_url || '') + '">' +
									'<input type="text" class="tpd-input tpd-input-sm vid-desc" placeholder="Brief note / duration" value="' + (v.description || '') + '">' +
									'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:6px 10px; border-radius:6px; cursor:pointer;" title="Remove video"><i class="fa-solid fa-trash-can"></i></button>' +
								'</div>';
								$vidContainer.append(rowHtml);
							});
						}

						// Rebuild Photo Gallery
						var $galleryGrid = $('#tpd-supp-gallery-grid');
						$galleryGrid.empty();
						if (d.gallery && d.gallery.length) {
							$('#tpd-supp-gallery-empty').hide();
							$.each(d.gallery, function(i, gUrl) {
								var itemHtml = '<div class="tpd-gallery-item" data-url="' + gUrl + '">' +
									'<img src="' + gUrl + '" class="tpd-gallery-thumb" alt="Showcase Photo">' +
									'<input type="hidden" name="gallery_images[]" value="' + gUrl + '">' +
									'<button type="button" class="tpd-gallery-remove-btn tpd-remove-gallery-item-btn" title="Remove photo">' +
										'<i class="fa-solid fa-xmark"></i>' +
									'</button>' +
								'</div>';
								$galleryGrid.append(itemHtml);
							});
						} else {
							$('#tpd-supp-gallery-empty').show();
						}

						syncAllSupplierRepeaters();

						// Update headings
						$('#tpd-listing-editor-heading').html('<i class="fa-solid fa-sliders"></i> Manage Listing & Showcase (' + (d.company_name || 'Listing') + ')');
						if (d.public_url) {
							$('#tpd-listing-editor-live-link').attr('href', d.public_url).show();
						}

						// Highlight active row in table
						$('#tpd-supp-listings-tbody tr').css('background', '');
						$('#tpd-listing-row-' + d.listing_id).css('background', '#eef4f6');

						$('#tpd-supp-claim-section').slideUp(200);
						$('#tpd-supp-manage-section').slideDown(250);

						// Switch to Tab 1: About by default
						$('.tpd-editor-tabs-bar .tpd-tab-btn[data-target="set-about"]').trigger('click');

						$('html, body').animate({ scrollTop: $('#tpd-supp-manage-section').offset().top - 30 }, 400);

						showToast('Loaded "' + (d.company_name || 'Listing') + '" into editor.');
					} else {
						showToast(res.data ? res.data.message : 'Error loading listing.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(orig);
					showToast('Connection error loading listing.');
				}
			});
		});

		// 10-D. Supplier Listing Management: Delete Listing
		$(document).on('click', '.tpd-btn-delete-listing', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var listingId = $btn.data('id');
			var title = $btn.data('title') || 'this listing';

			if (!confirm('Are you sure you want to permanently delete "' + title + '"? This action cannot be undone.')) {
				return;
			}

			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: {
					action: 'tpd_delete_supplier_listing',
					listing_id: listingId,
					nonce: (typeof tpd_data !== 'undefined') ? tpd_data.nonce : $('#tpd-supplier-listing-editor-form input[name="nonce"]').val()
				},
				success: function(res) {
					if (res.success) {
						var $row = $('#tpd-listing-row-' + listingId);
						$row.fadeOut(300, function() {
							$(this).remove();
							if (!$('#tpd-supp-listings-tbody tr').length) {
								window.location.reload();
							}
						});

						// If deleted listing was being edited, reset form
						var activeEditId = $('#tpd-supplier-listing-editor-form input[name="listing_id"]').val();
						if (String(activeEditId) === String(listingId)) {
							$('#tpd-btn-create-new-listing').trigger('click');
						}

						showToast(res.data.message || 'Listing deleted successfully.');
					} else {
						$btn.prop('disabled', false).html('<i class="fa-regular fa-trash-can"></i>');
						showToast(res.data ? res.data.message : 'Could not delete listing.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html('<i class="fa-regular fa-trash-can"></i>');
					showToast('Connection error deleting listing.');
				}
			});
		});

		// Dynamic Plan Option Selection in Settings
		$(document).on('change', '#tpd-user-upgrade-plan-form input[name="plan_slug"], #tpd-user-upgrade-plan-form select[name="billing_type"]', function() {
			var $form = $(this).closest('#tpd-user-upgrade-plan-form');
			var currentTier = ($form.data('current-tier') || 'basic').toLowerCase();
			var $selectedRadio = $form.find('input[name="plan_slug"]:checked');
			var $selectedOption = $selectedRadio.closest('.tpd-tier-option');
			var selectedTier = ($selectedRadio.val() || 'basic').toLowerCase();
			var isYearly = ($form.find('select[name="billing_type"]').val() || '').toLowerCase().indexOf('year') !== -1;
			var price = isYearly ? parseFloat($selectedOption.data('yearly') || 0) : parseFloat($selectedOption.data('monthly') || 0);
			var planName = $selectedOption.data('name') || selectedTier.toUpperCase();
			var $btn = $form.find('#tpd-btn-upgrade-plan');

			$form.find('.tpd-tier-option').css({
				'border-color': '#e7e3db',
				'background': '#fff'
			});
			$selectedOption.css({
				'border-color': '#236a7f',
				'background': '#f7f9fa'
			});

			if (selectedTier === currentTier) {
				$btn.prop('disabled', true).css({ 'opacity': '0.75', 'cursor': 'not-allowed' })
					.html('<i class="fa-solid fa-circle-check"></i> ' + (typeof tpd_data !== 'undefined' && tpd_data.str_current_plan ? tpd_data.str_current_plan : 'Current Active Plan'));
			} else if (price > 0) {
				var priceDisplay = '$' + price.toFixed(2) + (isYearly ? '/yr' : '/mo');
				$btn.prop('disabled', false).css({ 'opacity': '1', 'cursor': 'pointer' })
					.html('<i class="fa-solid fa-lock"></i> Upgrade to ' + planName + ' (' + priceDisplay + ') — Checkout');
			} else {
				$btn.prop('disabled', false).css({ 'opacity': '1', 'cursor': 'pointer' })
					.html('<i class="fa-solid fa-arrow-down"></i> Switch to ' + planName + ' (Free)');
			}
		});

		// 11. User Self-Service Plan Upgrade / Change (Routes through Unified TPD Checkout Modal)
		$('#tpd-user-upgrade-plan-form').on('submit', function(e) {
			e.preventDefault();
			var $form = $(this);
			var currentTier = ($form.data('current-tier') || 'basic').toLowerCase();
			var planSlug = ($form.find('input[name="plan_slug"]:checked').val() || 'basic').toLowerCase();
			var billingType = $form.find('select[name="billing_type"]').val() || 'Month';
			var prefGateway = ($form.find('[name="gateway"]').val() || 'stripe').toLowerCase();

			if (planSlug === currentTier) {
				showToast('You are already active on the ' + planSlug.toUpperCase() + ' plan.');
				return;
			}

			if (typeof window.tpdOpenCheckoutModal === 'function') {
				window.tpdOpenCheckoutModal('plan', planSlug, billingType, prefGateway);
				return;
			}

			var $btn = $form.find('button[type="submit"]');
			var origHtml = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Updating Plan...');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: $form.serialize() + '&action=tpd_user_upgrade_plan&nonce=' + encodeURIComponent(typeof tpd_data !== 'undefined' ? tpd_data.nonce : ''),
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res.success) {
						showToast(res.data.message || 'Membership plan updated!');
						setTimeout(function() {
							window.location.reload();
						}, 900);
					} else {
						showError(res.data.message || 'Failed to update plan.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showError('Connection error. Please try again.');
				}
			});
		});

		// 11b. Supplier Listing Plans: each listing has its own plan (Supplier Portal > Plans & Settings)
		var lpRank = { basic: 0, standard: 1, premium: 2 };
		function refreshListingPlanForm() {
			var $form = $('#tpd-listing-plan-form');
			if (!$form.length) return;
			var $opt = $form.find('select[name="listing_id"] option:selected');
			var curTier = ($opt.data('tier') || 'basic').toString().toLowerCase();
			var curExp = $opt.data('expires') || '';
			var isYearly = ($form.find('select[name="billing_type"]').val() || '').toLowerCase().indexOf('year') !== -1;
			var $radio = $form.find('input[name="plan_slug"]:checked');
			var selTier = ($radio.val() || '').toLowerCase();
			var $btn = $form.find('#tpd-btn-listing-plan');

			$form.find('.tpd-lp-current').html('Current plan: <strong>' + curTier.charAt(0).toUpperCase() + curTier.slice(1) + '</strong>' + (curTier !== 'basic' && curExp ? ' · until ' + $('<span>').text(curExp).html() : ''));

			$form.find('.tpd-tier-option').each(function() {
				var $o = $(this);
				var t = ($o.data('tier') || '').toString().toLowerCase();
				var $b = $o.find('.tpd-lp-badge');
				var sel = (t === selTier);
				$o.css({ 'border-color': sel ? '#236a7f' : '#e7e3db', 'background': sel ? '#f7f9fa' : '#fff' });
				if (t === curTier) {
					$b.text('Current Plan').css({ background: '#ecfdf5', color: '#059669' });
				} else if (lpRank[t] < lpRank[curTier]) {
					$b.text('Lower than current').css({ background: '#eeece4', color: '#6b7280' });
				} else {
					$b.text('Upgrade').css({ background: '#e8f0f3', color: '#236a7f' });
				}
			});

			var off = { 'opacity': '0.75', 'cursor': 'not-allowed' };
			var on = { 'opacity': '1', 'cursor': 'pointer' };
			if (!selTier) {
				$btn.prop('disabled', true).css(off).html('<i class="fa-solid fa-crown"></i> Choose a plan');
				return;
			}
			if (lpRank[selTier] < lpRank[curTier]) {
				$btn.prop('disabled', true).css(off).html('<i class="fa-solid fa-circle-info"></i> Contact TARC to lower this listing\'s plan');
				return;
			}
			var $sel = $radio.closest('.tpd-tier-option');
			var price = isYearly ? parseFloat($sel.data('yearly') || 0) : parseFloat($sel.data('monthly') || 0);
			var priceTxt = '$' + price.toFixed(2) + (isYearly ? '/yr' : '/mo');
			var name = $sel.data('name') || selTier;
			var verb = (selTier === curTier) ? 'Renew ' : 'Upgrade to ';
			$btn.prop('disabled', false).css(on).html('<i class="fa-solid fa-lock"></i> ' + verb + $('<span>').text(name).html() + ' (' + priceTxt + ') — Checkout');
		}
		$(document).on('change', '#tpd-listing-plan-form select, #tpd-listing-plan-form input[name="plan_slug"]', refreshListingPlanForm);
		refreshListingPlanForm();

		$(document).on('submit', '#tpd-listing-plan-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var listingId = $form.find('select[name="listing_id"]').val();
			var planSlug = ($form.find('input[name="plan_slug"]:checked').val() || '').toLowerCase();
			if (!listingId || !planSlug) {
				showToast('Choose a listing and a plan first.');
				return;
			}
			if (typeof window.tpdOpenCheckoutModal !== 'function') {
				showError('Checkout is not available right now. Please reload the page.');
				return;
			}
			window.tpdOpenCheckoutModal('listing_plan', planSlug + ':' + listingId, $form.find('select[name="billing_type"]').val() || 'Month', ($form.find('[name="gateway"]').val() || 'stripe').toLowerCase());
		});

		// "Upgrade" / "Renew plan" link in My Partner Listings opens the plan form for that listing
		$(document).on('click', '.tpd-btn-listing-plan', function(e) {
			e.preventDefault();
			var id = String($(this).data('id'));
			$('.tpd-tab-link[data-view="supp-settings"]').first().trigger('click');
			var $form = $('#tpd-listing-plan-form');
			$form.find('select[name="listing_id"]').val(id);
			refreshListingPlanForm();
			setTimeout(function() {
				var card = document.getElementById('tpd-listing-plans-card');
				if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}, 250);
		});

		// 12. User Password Update Form
		$('#tpd-user-password-form').on('submit', function(e) {
			e.preventDefault();
			var $form = $(this);
			var currentPass = $form.find('input[name="current_password"]').val() || '';
			var newPass = $form.find('input[name="new_password"]').val() || '';
			var confirmPass = $form.find('input[name="confirm_password"]').val() || '';

			if (!currentPass) {
				showError('Please enter your current password.');
				$form.find('input[name="current_password"]').focus();
				return;
			}
			if (newPass.length < 8) {
				showError('New password must be at least 8 characters long.');
				$form.find('input[name="new_password"]').focus();
				return;
			}
			if (newPass !== confirmPass) {
				showError('New passwords do not match.');
				$form.find('input[name="confirm_password"]').focus();
				return;
			}
			if (newPass === currentPass) {
				showError('New password must be different from your current password.');
				$form.find('input[name="new_password"]').focus();
				return;
			}

			var $btn = $form.find('button[type="submit"]');
			var origHtml = $btn.html();

			var postData = $form.serialize();
			if (postData.indexOf('action=') === -1) {
				postData += '&action=tpd_user_update_account_security';
			}
			if (postData.indexOf('nonce=') === -1) {
				postData += '&nonce=' + encodeURIComponent(typeof tpd_data !== 'undefined' ? tpd_data.nonce : '');
			}

			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Updating...');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: postData,
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res.success) {
						$form[0].reset();
						showToast(res.data.message || 'Password updated successfully!');
					} else {
						showError(res.data.message || 'Failed to update password.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showError('Connection error. Please try again.');
				}
			});
		});

		// 13. User Self-Service Account Deletion
		$(document).on('click', '#tpd-btn-delete-own-account', function(e) {
			e.preventDefault();
			var confirmText = prompt('WARNING: This will permanently delete your account and remove your directory listing. Type DELETE to confirm:');
			if (confirmText !== 'DELETE') {
				return;
			}

			var $btn = $(this);
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Deleting Account...');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: {
					action: 'tpd_user_delete_own_account',
					confirm_text: confirmText,
					nonce: (typeof tpd_data !== 'undefined' ? tpd_data.nonce : '')
				},
				success: function(res) {
					if (res.success) {
						showToast(res.data.message || 'Account deleted.');
						window.location.href = res.data.redirect_url || '/';
					} else {
						$btn.prop('disabled', false).html('<i class="fa-solid fa-trash-can"></i> Delete My Account Permanently');
						showError(res.data.message || 'Could not delete account.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html('<i class="fa-solid fa-trash-can"></i> Delete My Account Permanently');
					showError('Connection error.');
				}
			});
		});

		// 14. TravPro Connect Showcase Editor Sub-Tab Switching
		$(document).on('click', '.tpd-tab-btn[data-target]', function(e) {
			e.preventDefault();
			var target = $(this).data('target');
			$('.tpd-tab-btn[data-target]').removeClass('active').css({ 'color': '#6b7280', 'border-bottom': 'none', 'font-weight': '600' });
			$(this).addClass('active').css({ 'color': '#1e5d6f', 'border-bottom': '3px solid #236a7f', 'font-weight': '700' });

			$('.tpd-editor-panel').hide();
			$('#' + target).fadeIn(200);
		});

		// 15. Virtual Office Team Member Management
		$('#tpd-btn-save-rep').on('click', function(e) {
			e.preventDefault();
			var listingId = $('input[name="listing_id"]').val();
			var name = $('#tpd_rep_name').val().trim();
			var title = $('#tpd_rep_title').val().trim();
			var email = $('#tpd_rep_email').val().trim();
			var phone = $('#tpd_rep_phone').val().trim();

			if (!name || !email) {
				showError('Please enter both team member name and direct email.');
				return;
			}

			var $btn = $(this);
			$btn.prop('disabled', true).text('Saving...');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: {
					action: 'tpd_manage_team_member',
					listing_id: listingId,
					member_name: name,
					title: title,
					email: email,
					phone: phone,
					nonce: (typeof tpd_data !== 'undefined' ? tpd_data.nonce : '')
				},
				success: function(res) {
					$btn.prop('disabled', false).text('Save Team Member');
					if (res.success) {
						var initial = name.charAt(0).toUpperCase();
						var newRepHtml = '<div class="tpd-team-card" style="display:flex; align-items:center; gap:12px; padding:12px; background:#fff; border:1px solid #e7e3db; border-radius:10px; margin-bottom:10px;">' +
							'<div style="width:40px; height:40px; border-radius:50%; background:#236a7f; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700;">' + initial + '</div>' +
							'<div style="flex:1;">' +
								'<h5 style="margin:0; font-size:13.5px; font-weight:700;">' + name + '</h5>' +
								'<p style="margin:0; font-size:12px; color:#6b7280;">' + (title || 'Sales Representative') + ' · ' + email + (phone ? ' · ' + phone : '') + '</p>' +
							'</div>' +
							'<span class="text-green" style="font-size:12px; font-weight:700;"><i class="fa-solid fa-circle"></i> Active</span>' +
						'</div>';
						$('#tpd-team-members-list').append(newRepHtml);
						$('#tpd_rep_name, #tpd_rep_title, #tpd_rep_email, #tpd_rep_phone').val('');
						$('#tpd-add-rep-modal').slideUp();
						showToast('Team member added to Virtual Office!');
					} else {
						showError(res.data.message || 'Failed to add team member.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).text('Save Team Member');
					showError('Connection error. Please try again.');
				}
			});
		});

		// 16. Claim Listing Search & Modal Submission
		$('#tpd-claim-search-input').on('keyup', function() {
			var q = $(this).val().toLowerCase().trim();
			$('#tpd-supp-claim-section tbody tr').each(function() {
				var rowText = $(this).text().toLowerCase();
				if (rowText.indexOf(q) !== -1 || q === '') {
					$(this).show();
				} else {
					$(this).hide();
				}
			});
		});

		$(document).on('click', '.tpd-btn-claim-modal', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var brandName = $btn.data('title');
			var listingId = $btn.data('id');

			var notes = prompt('Enter your corporate title and email verification notes to claim ownership of "' + brandName + '":', 'Brand Representative requesting official showcase ownership');

			if (notes !== null && notes.trim() !== '') {
				$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Submitting...');

				$.ajax({
					url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
					type: 'POST',
					data: {
						action: 'tpd_submit_claim_listing',
						listing_id: listingId,
						claim_notes: notes,
						nonce: (typeof tpd_data !== 'undefined') ? tpd_data.nonce : ''
					},
					success: function(res) {
						if (res.success) {
							$btn.removeClass('tpd-btn-darkblue').addClass('tpd-btn-outline')
								.html('<i class="fa-solid fa-clock"></i> Claim Pending')
								.prop('disabled', true);
							showToast(res.data.message || 'Claim submitted successfully!');
						} else {
							showError(res.data.message || 'Failed to submit claim.');
							$btn.prop('disabled', false).text('Claim Listing');
						}
					},
					error: function() {
						$btn.prop('disabled', false).text('Claim Listing');
						showError('Connection error. Please try again.');
					}
				});
			}
		});

		// 17. "Same Address as Advisor" Copy Button
		$('#tpd-btn-same-address').on('click', function(e) {
			e.preventDefault();
			var advLoc = $('#tpd_advisor_location_input').val();
			if (advLoc) {
				$('#tpd_agency_address_input').val(advLoc);
				showToast('Copied advisor location to agency address.');
			} else {
				showError('Please enter your Advisor Location first.');
			}
		});

		// 18. Password Show / Hide Toggle
		$(document).on('click', '.tpd-pwd-toggle-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var $input = $btn.closest('div').find('input');
			var currentType = $input.attr('type');

			if (currentType === 'password') {
				$input.attr('type', 'text');
				$btn.html('<i class="fa-solid fa-eye-slash"></i>');
			} else {
				$input.attr('type', 'password');
				$btn.html('<i class="fa-solid fa-eye"></i>');
			}
		});

		// Advisor Meeting Request / 15-Min Discovery Call via Chat
		$(document).on('click', '.tpd-btn-request-meeting', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var supplierId = $btn.data('supplier-id');
			var recipientId = $btn.data('recipient-id');
			var supplierName = $btn.data('supplier-name') || 'Supplier';

			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Requesting...');

			$.ajax({
				url: tpd_data.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'tpd_request_discovery_call',
					nonce: tpd_data.nonce,
					supplier_id: supplierId,
					recipient_id: recipientId,
					supplier_name: supplierName
				},
				success: function(res) {
					if (res && res.success) {
						$btn.removeClass('tpd-btn-darkblue').css({ background: '#059669', color: '#fff' })
							.html('<i class="fa-solid fa-check"></i> Request Sent');
						showToast('<i class="fa-solid fa-calendar-check"></i> ' + (res.data && res.data.message ? res.data.message : 'Discovery call request sent!'));
					} else {
						$btn.prop('disabled', false).html('<i class="fa-regular fa-calendar-check"></i> Request 15-Min Discovery Call');
						showToast((res && res.data && res.data.message) ? res.data.message : 'Could not send request.', true);
					}
				},
				error: function() {
					$btn.prop('disabled', false).html('<i class="fa-regular fa-calendar-check"></i> Request 15-Min Discovery Call');
					showToast('Network error while requesting call.', true);
				}
			});
		});

		// 19. Supplier Meeting Request Actions (Confirm Call / Reschedule)
		$(document).on('click', '.tpd-btn-confirm-meeting', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var $row = $btn.closest('tr');
			var advisorName = $btn.data('advisor') || 'Advisor';

			$btn.prop('disabled', true).html('<i class="fa-solid fa-check"></i> Confirmed');
			$row.find('.tpd-meeting-status-badge')
				.css({ background: '#dcfce7', color: '#166534' })
				.html('<i class="fa-solid fa-circle-check"></i> Confirmed');

			showToast('<i class="fa-solid fa-calendar-check"></i> 1-on-1 Discovery Call confirmed with ' + advisorName + '! Calendar invite sent.');
		});

		$(document).on('click', '.tpd-btn-save-office-hours', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var orig = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Saving...');
			setTimeout(function() {
				$btn.prop('disabled', false).html(orig);
				showToast('<i class="fa-solid fa-clock"></i> Virtual Office Hours & Calendar Link saved!');
			}, 400);
		});

		// 20. TARC Partnership Package Inquiry
		$(document).on('click', '.tpd-btn-request-partnership', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var pkg = $btn.data('package') || 'TARC Partnership';

			$btn.prop('disabled', true)
				.removeClass('tpd-btn-darkblue tpd-btn-primary')
				.addClass('tpd-btn-outline')
				.html('<i class="fa-solid fa-circle-check text-green"></i> Inquiry Sent to TARC');

			showToast('<i class="fa-solid fa-handshake"></i> Your inquiry for "' + pkg + '" has been sent to the TARC Partnerships team!');
		});

		// 21. Supplier Support Ticket Submission
		$(document).on('submit', '#tpd-supplier-support-ticket-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var orig = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Sending...');
			setTimeout(function() {
				$btn.prop('disabled', false).html(orig);
				$form[0].reset();
				showToast('<i class="fa-solid fa-paper-plane"></i> Support request submitted! A TARC Partner Specialist will reply shortly.');
			}, 500);
		});

		// Error/notice toast (replaces browser showError() pop-ups). Text only, stacks bottom-right, click to dismiss.
		function showError(message) {
			var $stack = $('#tpd-toast-stack');
			if (!$stack.length) {
				$stack = $('<div id="tpd-toast-stack" aria-live="assertive"></div>').css({
					position: 'fixed', bottom: '24px', right: '24px', zIndex: 1000000,
					display: 'flex', flexDirection: 'column', gap: '8px', alignItems: 'flex-end', maxWidth: 'calc(100vw - 48px)'
				}).appendTo('body');
			}
			var $toast = $('<div role="alert" class="tpd-error-toast"></div>').css({
				background: '#b91c1c', color: '#ffffff', padding: '12px 16px', borderRadius: '10px',
				boxShadow: '0 10px 25px rgba(0,0,0,0.25)', fontSize: '13.5px', fontWeight: '600',
				display: 'flex', alignItems: 'flex-start', gap: '10px', maxWidth: '420px', cursor: 'pointer', lineHeight: '1.4'
			});
			$toast.append($('<i class="fa-solid fa-circle-exclamation" aria-hidden="true" style="margin-top:2px;"></i>'));
			$toast.append($('<span></span>').text(String(message || 'Something went wrong. Please try again.')));
			$toast.hide().appendTo($stack).fadeIn(160);
			var close = function() { $toast.fadeOut(220, function() { $(this).remove(); }); };
			$toast.on('click', close);
			setTimeout(close, 7000);
		}
		// Helper: Simple In-App Toast
		function showToast(message) {
			var $toast = $('<div class="tpd-app-toast">' + message + '</div>');
			$('body').append($toast);
			$toast.css({
				position: 'fixed',
				bottom: '24px',
				right: '24px',
				background: '#1e5d6f',
				color: '#ffffff',
				padding: '12px 20px',
				borderRadius: '10px',
				boxShadow: '0 10px 25px rgba(0,0,0,0.2)',
				fontSize: '13.5px',
				fontWeight: '600',
				zIndex: 999999,
				display: 'flex',
				alignItems: 'center',
				gap: '8px'
			}).fadeIn(200);

			setTimeout(function() {
				$toast.fadeOut(300, function() { $(this).remove(); });
			}, 3500);
		}

		// 22. Upcoming Events Hub, Interactive Calendar, Event Detail Modal & Add to Calendar (.ics + Google)
		function downloadIcsEvent(title, startIso, endIso, loc, desc) {
			var s = (startIso || '').replace(/-/g, '') || '20261028';
			var e = (endIso || startIso || '').replace(/-/g, '') || s;
			var uid = 'tpd-' + s + '-' + Math.floor(Math.random() * 100000) + '@tarc';
			var clean = function(str) {
				return String(str || '').replace(/\r?\n/g, '\\n').replace(/,/g, '\\,').replace(/;/g, '\\;');
			};
			var ics = [
				'BEGIN:VCALENDAR',
				'VERSION:2.0',
				'PRODID:-//Travel Partner Directory//TPD Events//EN',
				'BEGIN:VEVENT',
				'UID:' + uid,
				'DTSTART;VALUE=DATE:' + s,
				'DTEND;VALUE=DATE:' + e,
				'SUMMARY:' + clean(title),
				'LOCATION:' + clean(loc || 'Virtual'),
				'DESCRIPTION:' + clean(desc),
				'END:VEVENT',
				'END:VCALENDAR'
			].join('\r\n');
			var blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
			var url = URL.createObjectURL(blob);
			var a = document.createElement('a');
			a.href = url;
			a.download = (title || 'tpd-event').toLowerCase().replace(/[^a-z0-9]+/g, '-') + '.ics';
			document.body.appendChild(a);
			a.click();
			document.body.removeChild(a);
			setTimeout(function() { URL.revokeObjectURL(url); }, 1000);
		}

		function escHtml(str) {
			return $('<div>').text(str || '').html();
		}

		function openEventDetailModal(ev) {
			var isReg = String(ev.registered) === '1';
			var extUrl = (ev.link && ev.link !== '#' && ev.link !== ev.permalink) ? ev.link : '';
			var regLabel = isReg ? '<i class="fa-solid fa-check"></i> Registered' : '<i class="fa-solid fa-ticket"></i> Register Now';
			var regBtn = '<button type="button" class="tpd-btn tpd-btn-primary tpd-event-modal-register" data-event-id="' + escHtml(ev.id) + '" data-ext-url="' + escHtml(extUrl) + '" ' + (isReg && !extUrl ? 'disabled' : '') + ' style="background:#236a7f;border-color:#236a7f;color:#fff;padding:9px 18px;border-radius:8px;font-weight:700;cursor:pointer;">' + regLabel + '</button>';
			var gcalBtn = ev.gcal
				? '<a href="' + escHtml(ev.gcal) + '" target="_blank" rel="noopener noreferrer" class="tpd-btn tpd-btn-outline" style="border:1px solid #236a7f;color:#236a7f;background:#fff;padding:8px 14px;border-radius:8px;font-weight:700;text-decoration:none;font-size:12.5px;"><i class="fa-regular fa-calendar-plus"></i> Google Calendar</a>'
				: '';
			var icsBtn = '<button type="button" class="tpd-btn tpd-btn-outline tpd-download-ics-btn" data-title="' + escHtml(ev.title) + '" data-start-iso="' + escHtml(ev.start_iso) + '" data-end-iso="' + escHtml(ev.end_iso) + '" data-loc="' + escHtml(ev.loc) + '" data-desc="' + escHtml(ev.desc) + '" style="border:1px solid #d6d1c7;background:#fff;color:#111827;padding:8px 14px;border-radius:8px;font-weight:700;cursor:pointer;font-size:12.5px;"><i class="fa-solid fa-download"></i> Add (.ICS)</button>';
			var permaLinkBtn = ev.permalink
				? '<a href="' + escHtml(ev.permalink) + '" target="_blank" rel="noopener noreferrer" style="color:#236a7f;font-size:12.5px;font-weight:700;text-decoration:underline;margin-right:auto;"><i class="fa-solid fa-arrow-up-right-from-square"></i> Full Event Page</a>'
				: '';

			var modalHtml =
				'<div class="tpd-event-modal-backdrop" id="tpd-active-event-modal">' +
					'<div class="tpd-event-modal-dialog">' +
						'<button type="button" class="tpd-event-modal-close" aria-label="Close">&times;</button>' +
						'<div class="tpd-event-modal-banner" style="background-image: url(\'' + escHtml(ev.img) + '\');">' +
							'<h3>' + escHtml(ev.title || 'Upcoming Event') + '</h3>' +
						'</div>' +
						'<div class="tpd-event-modal-content">' +
							(ev.series ? '<div style="margin-bottom:10px;"><span style="background:#e8f0f3;color:#236a7f;font-size:11.5px;font-weight:700;padding:3px 10px;border-radius:99px;">' + escHtml(ev.series) + '</span></div>' : '') +
							'<div class="tpd-event-modal-meta-grid">' +
								'<div class="tpd-event-modal-meta-item"><span>Start Date</span><strong>' + escHtml(ev.start || 'TBD') + '</strong></div>' +
								'<div class="tpd-event-modal-meta-item"><span>End Date</span><strong>' + escHtml(ev.end || 'TBD') + '</strong></div>' +
								'<div class="tpd-event-modal-meta-item"><span>Time</span><strong>' + escHtml(ev.time || 'All Day') + '</strong></div>' +
								'<div class="tpd-event-modal-meta-item"><span>Location</span><strong><i class="fa-solid fa-location-dot"></i> ' + escHtml(ev.loc || 'Virtual') + '</strong></div>' +
							'</div>' +
							'<p class="tpd-event-modal-desc-text">' + escHtml(ev.desc || 'Join industry leaders and peers at this premier travel conference.') + '</p>' +
							'<div class="tpd-event-modal-actions" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:flex-end;">' +
								permaLinkBtn +
								icsBtn +
								gcalBtn +
								regBtn +
								'<button type="button" class="tpd-btn tpd-btn-outline tpd-event-modal-close-btn" style="border:1px solid #d6d1c7;background:#fff;padding:8px 14px;border-radius:8px;font-weight:600;cursor:pointer;">Close</button>' +
							'</div>' +
						'</div>' +
					'</div>' +
				'</div>';

			$('#tpd-active-event-modal').remove();
			$('body').append(modalHtml);
		}

		$(document).on('click', '.tpd-event-btn-view', function(e) {
			var $el = $(this);
			var openModal = ($el.attr('data-open-modal') === '1');
			var link = $el.attr('data-link') || $el.attr('href');
			if (!openModal && link && link !== '#' && link !== 'javascript:void(0);') {
				return;
			}
			e.preventDefault();
			openEventDetailModal({
				id: $el.attr('data-event-id') || '',
				title: $el.attr('data-title') || 'Upcoming Event',
				start: $el.attr('data-start') || '',
				end: $el.attr('data-end') || '',
				start_iso: $el.attr('data-start-iso') || '',
				end_iso: $el.attr('data-end-iso') || '',
				time: $el.attr('data-time') || 'All Day',
				series: $el.attr('data-series') || '',
				loc: $el.attr('data-loc') || 'Virtual',
				desc: $el.attr('data-desc') || '',
				img: $el.attr('data-img') || '',
				link: link || '',
				permalink: $el.attr('data-permalink') || '',
				gcal: $el.attr('data-gcal') || '',
				registered: $el.attr('data-registered') || '0'
			});
		});

		$(document).on('click', '.tpd-event-modal-close, .tpd-event-modal-close-btn', function(e) {
			e.preventDefault();
			$('#tpd-active-event-modal').fadeOut(180, function() { $(this).remove(); });
		});

		$(document).on('click', '.tpd-event-modal-backdrop', function(e) {
			if ($(e.target).hasClass('tpd-event-modal-backdrop')) {
				$('#tpd-active-event-modal').fadeOut(180, function() { $(this).remove(); });
			}
		});

		$(document).on('click', '.tpd-download-ics-btn', function(e) {
			e.preventDefault();
			var $b = $(this);
			downloadIcsEvent($b.attr('data-title'), $b.attr('data-start-iso'), $b.attr('data-end-iso'), $b.attr('data-loc'), $b.attr('data-desc'));
			showToast('<i class="fa-solid fa-calendar-check"></i> Calendar (.ics) file downloaded!');
		});

		// Help & Support Contact Us Form Submission
		$(document).on('submit', '#tpd-support-contact-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var $status = $('#tpd-support-form-status');
			var origHtml = $btn.html();

			$status.hide().removeClass('error success');
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Sending...');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: $form.serialize(),
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res && res.success) {
						$status.css({
							display: 'block',
							background: '#f0fdf4',
							color: '#166534',
							border: '1px solid #bbf7d0',
							padding: '10px 14px',
							borderRadius: '8px',
							fontSize: '13px'
						}).html('<i class="fa-solid fa-circle-check"></i> ' + (res.data.message || 'Message sent!'));
						$form.find('input[name="subject"], textarea[name="message"]').val('');
						showToast(res.data.message || 'Support message sent!');
					} else {
						$status.css({
							display: 'block',
							background: '#fef2f2',
							color: '#991b1b',
							border: '1px solid #fecaca',
							padding: '10px 14px',
							borderRadius: '8px',
							fontSize: '13px'
						}).html('<i class="fa-solid fa-circle-exclamation"></i> ' + ((res && res.data && res.data.message) ? res.data.message : 'Failed to send message.'));
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					$status.css({
						display: 'block',
						background: '#fef2f2',
						color: '#991b1b',
						border: '1px solid #fecaca',
						padding: '10px 14px',
						borderRadius: '8px',
						fontSize: '13px'
					}).html('<i class="fa-solid fa-triangle-exclamation"></i> Connection error. Please try again.');
				}
			});
		});

		$(document).on('click', '.tpd-event-modal-register, .tpd-single-event-register-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var evId = $btn.attr('data-event-id');
			var extUrl = ($btn.attr('data-ext-url') || '').trim();
			if (extUrl && extUrl !== '#') {
				window.open(extUrl, '_blank', 'noopener,noreferrer');
			}
			$btn.prop('disabled', true);
			$.post((typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php', {
				action: 'tpd_register_event',
				event_id: evId,
				nonce: (typeof tpd_data !== 'undefined' ? tpd_data.nonce : '')
			}, function(res) {
				if (res && res.success) {
					$btn.html('<i class="fa-solid fa-check"></i> Registered');
					$('.tpd-event-btn-view[data-event-id="' + evId + '"]').attr('data-registered', '1');
					showToast('<i class="fa-solid fa-calendar-check"></i> ' + (res.data.message || 'Registered for event!'));
				} else {
					$btn.prop('disabled', false);
					showError((res && res.data && res.data.message) ? res.data.message : 'Registration failed.');
				}
			});
		});

		// Events Hub Tabs + Monthly Calendar Grid Renderer
		var calDateState = (function() {
			var $hub = $('#tpd-events-hub-root');
			var raw = $hub.attr('data-events');
			if (raw) {
				try {
					var arr = JSON.parse(raw);
					if (arr.length && arr[0].start_iso) {
						var parts = arr[0].start_iso.split('-');
						if (parts.length === 3) {
							return { year: parseInt(parts[0], 10), month: parseInt(parts[1], 10) - 1 };
						}
					}
				} catch (err) {}
			}
			var now = new Date();
			return { year: now.getFullYear(), month: now.getMonth() };
		})();

		function renderEventsCalendar() {
			var $hub = $('#tpd-events-hub-root');
			var $grid = $('#tpd-events-calendar-grid');
			if (!$hub.length || !$grid.length) return;
			var events = [];
			try { events = JSON.parse($hub.attr('data-events') || '[]'); } catch (err) {}
			var monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
			var dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
			$('#tpd-cal-month-title').text(monthNames[calDateState.month] + ' ' + calDateState.year);

			var firstDay = new Date(calDateState.year, calDateState.month, 1).getDay();
			var daysInMonth = new Date(calDateState.year, calDateState.month + 1, 0).getDate();
			var html = '';
			for (var d = 0; d < 7; d++) {
				html += '<div style="background:#1e5d6f;color:#fff;font-size:11.5px;font-weight:700;padding:8px 6px;text-align:center;">' + dayNames[d] + '</div>';
			}
			for (var blank = 0; blank < firstDay; blank++) {
				html += '<div style="min-height:92px;background:#f3f4ee;border-top:1px solid #e7e3db;border-right:1px solid #e7e3db;"></div>';
			}
			for (var day = 1; day <= daysInMonth; day++) {
				var mm = String(calDateState.month + 1).padStart(2, '0');
				var dd = String(day).padStart(2, '0');
				var iso = calDateState.year + '-' + mm + '-' + dd;
				var dayEvents = events.filter(function(ev) {
					return ev.start_iso && ev.end_iso && iso >= ev.start_iso && iso <= ev.end_iso;
				});
				html += '<div style="min-height:92px;padding:6px;border-top:1px solid #e7e3db;border-right:1px solid #e7e3db;background:#fff;vertical-align:top;">';
				html += '<div style="font-size:11.5px;font-weight:700;color:#4b5563;margin-bottom:4px;">' + day + '</div>';
				dayEvents.forEach(function(ev) {
					html += '<button type="button" class="tpd-cal-event-pill" data-event-id="' + escHtml(ev.id) + '" style="display:block;width:100%;text-align:left;background:#e8f0f3;color:#236a7f;border:1px solid #c9dce2;border-radius:4px;padding:3px 5px;font-size:10.5px;font-weight:700;margin-bottom:3px;cursor:pointer;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="' + escHtml(ev.title) + '">' + escHtml(ev.title) + '</button>';
				});
				html += '</div>';
			}
			$grid.html(html);
		}
		renderEventsCalendar();

		$(document).on('click', '.tpd-events-mode-btn', function() {
			var mode = $(this).attr('data-ev-mode');
			$('.tpd-events-mode-btn').removeClass('active').css({ background: '#eeece4', color: '#2d3748', border: '1px solid #d6d1c7' });
			$(this).addClass('active').css({ background: '#236a7f', color: '#fff', border: 'none' });
			$('.tpd-ev-hub-section').hide();
			if (mode === 'all') {
				$('.tpd-ev-hub-section[data-ev-section="featured"], .tpd-ev-hub-section[data-ev-section="popular"], .tpd-ev-hub-section[data-ev-section="all"]').show();
			} else if (mode === 'calendar') {
				renderEventsCalendar();
				$('.tpd-ev-hub-section[data-ev-section="calendar"]').show();
			} else {
				$('.tpd-ev-hub-section[data-ev-section="' + mode + '"]').show();
			}
		});

		$(document).on('click', '#tpd-cal-prev-month', function() {
			calDateState.month--;
			if (calDateState.month < 0) { calDateState.month = 11; calDateState.year--; }
			renderEventsCalendar();
		});
		$(document).on('click', '#tpd-cal-next-month', function() {
			calDateState.month++;
			if (calDateState.month > 11) { calDateState.month = 0; calDateState.year++; }
			renderEventsCalendar();
		});
		$(document).on('click', '#tpd-cal-today-btn', function() {
			var now = new Date();
			calDateState.year = now.getFullYear();
			calDateState.month = now.getMonth();
			renderEventsCalendar();
		});
		$(document).on('click', '.tpd-cal-event-pill', function() {
			var evId = String($(this).attr('data-event-id'));
			var events = [];
			try { events = JSON.parse($('#tpd-events-hub-root').attr('data-events') || '[]'); } catch (err) {}
			var match = events.find(function(x) { return String(x.id) === evId; });
			if (match) openEventDetailModal(match);
		});
		$(document).on('input keyup', '#tpd-events-hub-search', function() {
			var q = ($(this).val() || '').toLowerCase().trim();
			$('#tpd-events-hub-root .tpd-event-card').each(function() {
				var hay = ($(this).attr('data-search') || '') + ' ' + $(this).text().toLowerCase();
				$(this).toggle(!q || hay.indexOf(q) !== -1);
			});
		});

		// 23. Resources & Tools Hub (My Resources / All Resources, Filtering)
		function switchResourcesSubtab(subtab) {
			subtab = (subtab === 'all') ? 'all' : 'my';
			$('.tpd-res-subtab').each(function() {
				var $b = $(this);
				var isMatch = ($b.data('subtab') === subtab);
				$b.toggleClass('active', isMatch);
				if (isMatch) {
					$b.css({ background: '#236a7f', color: '#ffffff', borderColor: '#236a7f' });
					$b.find('.tpd-res-pill-count').css({ background: 'rgba(255,255,255,0.22)', color: '#ffffff' });
				} else {
					$b.css({ background: '#f3f4ee', color: '#2d3748', borderColor: '#d6d1c7' });
					$b.find('.tpd-res-pill-count').css({ background: '#e7e3db', color: '#111827' });
				}
			});
			$('.tpd-res-pane').hide().removeClass('active');
			$('#tpd-res-pane-' + subtab).fadeIn(160).addClass('active');
		}

		$(document).on('click', '.tpd-res-subtab, .tpd-switch-res-subtab', function(e) {
			e.preventDefault();
			switchResourcesSubtab($(this).data('subtab'));
		});

		function filterResourcesCards() {
			var query = ($('#tpd-res-search-input').val() || '').toLowerCase().trim();
			var filterType = $('#tpd-res-type-filter').val() || 'all';

			$('.tpd-res-filter-card').each(function() {
				var $card = $(this);
				var cType = $card.data('type') || '';
				var cPrice = $card.data('price-kind') || '';
				var cSearch = String($card.data('search') || '').toLowerCase();

				var matchesText = (query === '' || cSearch.indexOf(query) !== -1);
				var matchesType = true;
				if (filterType === 'lms_course' || filterType === 'resource') {
					matchesType = (cType === filterType);
				} else if (filterType === 'free') {
					matchesType = (cPrice === 'free' || cPrice === 'owned');
				} else if (filterType === 'paid') {
					matchesType = (cPrice === 'paid');
				}

				$card.toggle(matchesText && matchesType);
			});
		}

		$(document).on('keyup input', '#tpd-res-search-input', filterResourcesCards);
		$(document).on('change', '#tpd-res-type-filter', filterResourcesCards);

		// 24. Unified TPD Checkout Modal Controller (Plans, LMS Courses, Toolkits)
		var tpdCheckoutNeedsReload = false;

		function closeTpdCheckoutModal() {
			$('#tpd-checkout-modal').fadeOut(160);
			if (window.tpdCheckoutSuccessRedirect) {
				var redir = window.tpdCheckoutSuccessRedirect;
				window.tpdCheckoutSuccessRedirect = null;
				window.location.href = redir;
				return;
			}
			if (tpdCheckoutNeedsReload) {
				window.location.href = window.location.href.split('?')[0];
			}
		}

		function showTpdCheckoutStatus(msg, isError) {
			var $box = $('#tpd-co-status-msg');
			$box.css({
				background: isError ? '#fef2f2' : '#f0fdf4',
				color: isError ? '#b91c1c' : '#166534',
				border: '1px solid ' + (isError ? '#fecaca' : '#bbf7d0')
			}).text(msg).show();
		}

		function openTpdCheckoutModal(itemType, itemId, billingCycle, preferredGateway, returnUrl) {
			var $modal = $('#tpd-checkout-modal');
			if (!$modal.length) return;

			tpdCheckoutNeedsReload = false;
			$('#tpd-co-status-msg').hide().text('');
			$('#tpd-checkout-success').hide();
			$('#tpd-checkout-content').hide();
			$('#tpd-checkout-loading').show();
			$modal.css('display', 'flex').hide().fadeIn(160);

			if (returnUrl) {
				$('#tpd_co_return_url').val(returnUrl);
			} else {
				$('#tpd_co_return_url').val('');
			}

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: {
					action: 'tpd_get_checkout_preview',
					item_type: itemType,
					item_id: itemId,
					billing_cycle: billingCycle || 'once',
					nonce: (typeof tpd_data !== 'undefined' ? tpd_data.nonce : '')
				},
				success: function(res) {
					$('#tpd-checkout-loading').hide();
					if (!res || !res.success || !res.data || !res.data.item) {
						$modal.fadeOut(150);
						showError((res && res.data && res.data.message) ? res.data.message : 'Could not load checkout pricing.');
						return;
					}

					var item = res.data.item;
					var sym = $('#tpd-co-item-price').data('symbol') || '$';
					var badgeMap = {
						plan: 'MEMBERSHIP PLAN',
						lms_course: 'LMS TRAINING COURSE',
						resource: 'PARTNER RESOURCE'
					};

					$('#tpd-co-item-badge').text(badgeMap[item.item_type] || 'ORDER ITEM');
					$('#tpd-co-item-title').text(item.item_title);
					$('#tpd-co-item-desc').text(item.description || '');
					$('#tpd-co-item-price').text(item.amount <= 0 ? 'Free' : (sym + parseFloat(item.amount).toFixed(2)));
					// Referral credit: show the price before credit (a coupon's own display handles coupons).
					if (item.credit_note && item.list_amount && !item.coupon_ok) {
						$('#tpd-co-item-price').prepend($('<s>').css({ color: '#9ca3af', 'font-weight': 500, 'margin-right': '6px' }).text(sym + parseFloat(item.list_amount).toFixed(2)));
					}

					$('#tpd_co_item_type').val(item.item_type);
					$('#tpd_co_item_id').val(item.item_id);
					$('#tpd_co_billing_cycle').val(item.billing_cycle || 'once');

					if (parseFloat(item.amount) <= 0) {
						$('#tpd-co-gateways-wrap').hide();
						$('#tpd-co-submit-btn').html('<i class="fa-solid fa-bolt"></i> Confirm Free Activation');
					} else {
						$('#tpd-co-gateways-wrap').show();
						$('#tpd-co-submit-btn').html('<i class="fa-solid fa-lock"></i> Confirm & Pay');
						if (preferredGateway) {
							var $prefRadio = $('input[name="tpd_co_gateway"][value="' + preferredGateway + '"]');
							if ($prefRadio.length) {
								$prefRadio.prop('checked', true);
							}
						}
					}

					$('#tpd-checkout-content').fadeIn(140);
				},
				error: function() {
					$('#tpd-checkout-loading').hide();
					$modal.fadeOut(150);
					showError('Connection error fetching checkout summary.');
				}
			});
		}

		window.tpdOpenCheckoutModal = openTpdCheckoutModal;

		$(document).on('click', '.tpd-open-checkout-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			openTpdCheckoutModal(
				$btn.data('item-type'),
				$btn.data('item-id'),
				$btn.data('billing-cycle') || 'once',
				''
			);
		});

		$(document).on('click', '#tpd-close-checkout-modal, #tpd-co-cancel-btn, #tpd-co-done-btn', function(e) {
			e.preventDefault();
			closeTpdCheckoutModal();
		});

		$(document).on('click', '#tpd-co-submit-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var origHtml = $btn.html();
			var gateway = $('input[name="tpd_co_gateway"]:checked').val() || ($('#tpd-co-gateways-wrap').is(':visible') ? 'stripe' : 'free');
			var cleanReturnUrl = $('#tpd_co_return_url').val() || window.location.href.split('#')[0];

			$('#tpd-co-status-msg').hide();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Processing...');

			$.ajax({
				url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
				type: 'POST',
				data: {
					action: 'tpd_initiate_checkout',
					item_type: $('#tpd_co_item_type').val(),
					item_id: $('#tpd_co_item_id').val(),
					billing_cycle: $('#tpd_co_billing_cycle').val(),
					gateway: gateway,
					return_url: cleanReturnUrl,
					nonce: (typeof tpd_data !== 'undefined' ? tpd_data.nonce : '')
				},
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (!res || !res.success || !res.data) {
						showTpdCheckoutStatus((res && res.data && res.data.message) ? res.data.message : 'Checkout failed.', true);
						return;
					}

					if (res.data.status === 'redirect' && res.data.checkout_url) {
						$btn.prop('disabled', true).html('<i class="fa-solid fa-arrow-up-right-from-square"></i> Redirecting...');
						window.location.href = res.data.checkout_url;
						return;
					}

					tpdCheckoutNeedsReload = Boolean(res.data.reload || res.data.refresh_resources);
					$('#tpd-checkout-content').hide();
					$('#tpd-co-success-text').text(res.data.message || 'Purchase confirmed!');
					$('#tpd-checkout-success').fadeIn(180);
					showToast(res.data.message || 'Order completed!');
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showTpdCheckoutStatus('Network error processing checkout.', true);
				}
			});
		});

		// Verify Stripe / PayPal Return Query Parameters on Load
		if (window.location.search) {
			var urlParams = new URLSearchParams(window.location.search);
			if (urlParams.get('tpd_checkout_return') === '1' && urlParams.get('tx_ref')) {
				var txRef = urlParams.get('tx_ref');
				var sessionId = urlParams.get('session_id') || '';
				var ppToken = urlParams.get('token') || '';

				if ($('#tpd-checkout-modal').length) {
					$('#tpd-checkout-content, #tpd-checkout-success').hide();
					$('#tpd-checkout-loading').show().find('p').text('Verifying payment confirmation...');
					$('#tpd-checkout-modal').css('display', 'flex').show();
				}

				$.ajax({
					url: (typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php',
					type: 'POST',
					data: {
						action: 'tpd_verify_checkout_return',
						tx_ref: txRef,
						session_id: sessionId,
						token: ppToken,
						nonce: (typeof tpd_data !== 'undefined' ? tpd_data.nonce : '')
					},
					success: function(res) {
						$('#tpd-checkout-loading').hide();
						if (history.replaceState) {
							history.replaceState(null, '', window.location.pathname + window.location.hash);
						}
						if (res && res.success && res.data) {
							tpdCheckoutNeedsReload = true;
							$('#tpd-co-success-text').text(res.data.message || 'Payment confirmed and unlocked!');
							$('#tpd-checkout-success').fadeIn(180);
							showToast(res.data.message || 'Payment confirmed!');
						} else {
							$('#tpd-checkout-modal').hide();
							showError((res && res.data && res.data.message) ? res.data.message : 'Could not verify payment return.');
						}
					},
					error: function() {
						$('#tpd-checkout-loading').hide();
						$('#tpd-checkout-modal').hide();
						showError('Connection error verifying payment.');
					}
				});
			} else if (urlParams.get('tpd_checkout_cancel') === '1') {
				if (history.replaceState) {
					history.replaceState(null, '', window.location.pathname + window.location.hash);
				}
				showToast('Checkout cancelled.');
			}
		}

		// =========================================================================
		// 16. Client Spec Alignment Handlers (Advisor 12-Tabs & Supplier 8-Sections)
		// =========================================================================

		// Copy Advisor Location -> Agency Location
		$(document).on('click', '#tpd-dash-copy-advisor-addr', function() {
			var advLoc = $('#tpd-dash-advisor-location').val() || '';
			$('#tpd-dash-agency-address').val(advLoc).trigger('change');
			showToast('Copied Advisor Location to Agency Location.');
		});

		// Dynamic Role / Agency Structure / Consortia / Host / Franchise toggles in Advisor Dashboard
		$(document).on('change', '#tpd-dash-role-select', function() {
			if ($(this).val() === 'Other') { $('#tpd-dash-role-other').slideDown(150); } else { $('#tpd-dash-role-other').slideUp(150); }
		});
		$(document).on('change', '#tpd-dash-agstruct-select', function() {
			if ($(this).val() === 'Other') { $('#tpd-dash-agstruct-other').slideDown(150); } else { $('#tpd-dash-agstruct-other').slideUp(150); }
		});
		$(document).on('change', '#tpd-dash-has-consortia', function() {
			$('#tpd-dash-consortia-wrap').toggle(this.checked);
		});
		$(document).on('change', '#tpd-dash-consortia-select', function() {
			if ($(this).val() === 'Other') { $('#tpd-dash-consortia-other').slideDown(150); } else { $('#tpd-dash-consortia-other').slideUp(150); }
		});
		$(document).on('change', '#tpd-dash-has-host', function() {
			$('#tpd-dash-host-wrap').toggle(this.checked);
		});
		$(document).on('change', '#tpd-dash-host-select', function() {
			if ($(this).val() === 'Other') { $('#tpd-dash-host-other').slideDown(150); } else { $('#tpd-dash-host-other').slideUp(150); }
		});
		$(document).on('change', '#tpd-dash-has-franchise', function() {
			$('#tpd-dash-franchise-wrap').toggle(this.checked);
		});
		$(document).on('change', '#tpd-dash-franchise-select', function() {
			if ($(this).val() === 'Other') { $('#tpd-dash-franchise-other').slideDown(150); } else { $('#tpd-dash-franchise-other').slideUp(150); }
		});

		// Advisor Specialties Cap Enforcement (Basic: 5, Standard/Premium: 10)
		$(document).on('change', '.tpd-adv-dest-cb, .tpd-adv-style-cb', function() {
			var $wrap = $('#tpd-adv-specialties-wrap');
			var maxSpecs = parseInt($wrap.attr('data-max-specialties') || '5', 10);
			var isDest = $(this).hasClass('tpd-adv-dest-cb');
			var selector = isDest ? '.tpd-adv-dest-cb:checked' : '.tpd-adv-style-cb:checked';
			var count = $wrap.find(selector).length;
			if (count > maxSpecs) {
				$(this).prop('checked', false);
				showError('Your current membership allows up to ' + maxSpecs + ' selections per category. Upgrade your plan to select more.');
				return;
			}
			$('#tpd-dest-selected-cnt').text($wrap.find('.tpd-adv-dest-cb:checked').length);
			$('#tpd-style-selected-cnt').text($wrap.find('.tpd-adv-style-cb:checked').length);
		});

		// Accreditation Checkboxes Toggle Paired Number Inputs
		$(document).on('change', '.tpd-acc-toggle-cb', function() {
			var target = $(this).attr('data-target');
			if (target) {
				if (this.checked) {
					$(target).slideDown(120).focus();
				} else {
					$(target).slideUp(120).val('');
				}
			}
		});

		// Mutually Exclusive Yes / No Affiliation Checkboxes (Tab 2)
		$(document).on('change', '.tpd-yn-checkbox', function() {
			var $group = $(this).closest('.tpd-yn-group');
			var $all = $group.find('.tpd-yn-checkbox');
			if (this.checked) {
				$all.not(this).prop('checked', false);
			} else {
				$all.not(this).prop('checked', true);
			}
		});

		// Travel Specialties > Suppliers Picker Sync & Cap
		$(document).on('input keyup', '#tpd-adv-supp-picker-search', function() {
			var q = ($(this).val() || '').toLowerCase().trim();
			$('#tpd-adv-supp-picker-list .tpd-adv-supp-opt').each(function() {
				var nm = $(this).attr('data-name') || '';
				$(this).toggle(!q || nm.indexOf(q) !== -1);
			});
		});

		$(document).on('change', '.tpd-adv-supp-cb', function() {
			var $wrap = $('#tpd-adv-specialties-wrap');
			var maxSpecs = parseInt($wrap.attr('data-max-specialties') || '5', 10);
			var checkedVals = $('.tpd-adv-supp-cb:checked').map(function() { return $(this).val(); }).get();
			if (checkedVals.length > maxSpecs) {
				$(this).prop('checked', false);
				showError('Maximum ' + maxSpecs + ' preferred suppliers allowed on your current plan.');
				return;
			}
			$('#tpd-adv-pref-suppliers-input').val(checkedVals.join(', '));
			$('#tpd-supp-selected-cnt').text(checkedVals.length);
		});

		$(document).on('input', '#tpd-adv-pref-suppliers-input', function() {
			var items = ($(this).val() || '').split(',').map(function(s) { return s.trim(); }).filter(Boolean);
			$('#tpd-supp-selected-cnt').text(items.length);
		});

		// Google Places Autocomplete Binding for Advisor Location & Agency Address
		if (window.google && google.maps && google.maps.places) {
			$('.tpd-places-autocomplete').each(function() {
				try {
					new google.maps.places.Autocomplete(this, { types: ['geocode'] });
				} catch (e) {}
			});
		}

		// Advisor 12-Tab Repeaters (Promotions, Blogs, Highlight Videos/Albums, FAQs, Group Pages, Custom Links)
		$(document).on('click', '#tpd-add-adv-promo-btn', function() {
			$('#tpd-adv-promo-list').append(
				'<div class="tpd-adv-promo-row" style="border:1px solid #e7e3db; border-radius:8px; padding:12px; background:#f3f4ee;">' +
					'<div class="tpd-form-grid-2"><input type="text" class="tpd-input tpd-adv-promo-title" placeholder="Promotion Title"><input type="text" class="tpd-input tpd-adv-promo-dates" placeholder="Offer Dates"></div>' +
					'<textarea class="tpd-textarea tpd-adv-promo-details" rows="2" style="margin-top:8px;" placeholder="Offer details..."></textarea>' +
					'<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="margin-top:6px; color:#dc2626;">Remove</button>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-adv-blog-btn', function() {
			var $list = $('#tpd-adv-blog-list');
			var maxB = parseInt($list.attr('data-max-blogs') || '5', 10);
			if ($list.find('.tpd-adv-blog-row').length >= maxB) {
				showError('Maximum ' + maxB + ' Travel Journal entries allowed on your current plan.');
				return;
			}
			$list.append(
				'<div class="tpd-adv-blog-row" style="border:1px solid #e7e3db; border-radius:8px; padding:14px; background:#f3f4ee;">' +
					'<input type="text" class="tpd-input tpd-adv-blog-title" placeholder="Blog Post Title" style="margin-bottom:8px;">' +
					'<textarea class="tpd-textarea tpd-adv-blog-content" rows="3" placeholder="Article content..."></textarea>' +
					'<input type="text" class="tpd-input tpd-adv-blog-photos" placeholder="Photo URLs (comma-separated) or upload below" style="margin-top:8px;">' +
					'<div style="display:flex; gap:10px; align-items:center; margin-top:8px;"><input type="file" class="tpd-adv-blog-photo-upload" accept="image/*" style="font-size:12px;"><button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626; margin-left:auto;">Remove Post</button></div>' +
				'</div>'
			);
		});

		$(document).on('change', '.tpd-adv-blog-photo-upload, .tpd-adv-album-photo-upload, .tpd-pg-upload-input', function() {
			var file = this.files[0];
			if (!file) return;
			var $row = $(this).closest('.tpd-adv-blog-row, .tpd-adv-hl-album-row, .tpd-pg-row');
			var $inp = $row.find('.tpd-adv-blog-photos, .tpd-hl-album-photos, .tpd-pg-photos');
			var inpEl = this;
			uploadMediaFile(file, function(url) {
				var cur = $.trim($inp.val() || '');
				$inp.val(cur ? cur + ', ' + url : url);
				showToast('Image uploaded and added!');
				$(inpEl).val('');
			});
		});

		$(document).on('click', '#tpd-add-hl-video-btn', function() {
			var $list = $('#tpd-adv-hl-video-list');
			var maxV = parseInt($list.attr('data-max-videos') || '1', 10);
			if ($list.find('.tpd-adv-hl-video-row').length >= maxV) {
				showError('Maximum ' + maxV + ' Highlight Videos allowed on your current plan.');
				return;
			}
			$list.append(
				'<div class="tpd-adv-hl-video-row" style="display:flex; gap:8px; align-items:center;">' +
					'<input type="text" class="tpd-input tpd-hl-vid-title" placeholder="Video Title" style="flex:1;">' +
					'<input type="url" class="tpd-input tpd-hl-vid-url" placeholder="YouTube / Vimeo URL" style="flex:1.4;">' +
					'<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;">✕</button>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-hl-album-btn', function() {
			var $list = $('#tpd-adv-hl-album-list');
			var maxA = parseInt($list.attr('data-max-albums') || '5', 10);
			if ($list.find('.tpd-adv-hl-album-row').length >= maxA) {
				showError('Maximum ' + maxA + ' Photo Albums allowed on your current plan.');
				return;
			}
			$list.append(
				'<div class="tpd-adv-hl-album-row" style="border:1px solid #e7e3db; border-radius:8px; padding:12px; background:#f3f4ee;">' +
					'<input type="text" class="tpd-input tpd-hl-album-title" placeholder="Album Title" style="margin-bottom:6px;">' +
					'<input type="text" class="tpd-input tpd-hl-album-photos" placeholder="Image URLs (comma-separated) or upload below">' +
					'<div style="display:flex; gap:10px; align-items:center; margin-top:6px;"><input type="file" class="tpd-adv-album-photo-upload" accept="image/*" style="font-size:12px;"><button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626; margin-left:auto;">Remove Album</button></div>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-adv-faq-btn', function() {
			$('#tpd-adv-faq-list').append(
				'<div class="tpd-adv-faq-row" style="border:1px solid #e7e3db; border-radius:8px; padding:12px; background:#f3f4ee;">' +
					'<input type="text" class="tpd-input tpd-adv-faq-q" placeholder="Question" style="margin-bottom:6px;">' +
					'<textarea class="tpd-textarea tpd-adv-faq-a" rows="2" placeholder="Answer"></textarea>' +
					'<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="margin-top:6px; color:#dc2626;">Remove</button>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-adv-group-btn', function() {
			$('#tpd-adv-group-list').append(
				'<div class="tpd-adv-group-row" style="border:1px solid #e7e3db; border-radius:8px; padding:12px; background:#f3f4ee;">' +
					'<div class="tpd-form-grid-2"><input type="text" class="tpd-input tpd-gp-title" placeholder="Group Trip Title"><input type="text" class="tpd-input tpd-gp-dest" placeholder="Destination"></div>' +
					'<input type="text" class="tpd-input tpd-gp-dates" placeholder="Departure / Return Dates" style="margin-top:8px;">' +
					'<textarea class="tpd-textarea tpd-gp-summary" rows="2" style="margin-top:8px;" placeholder="Itinerary summary..."></textarea>' +
					'<div style="display:flex; justify-content:space-between; align-items:center; margin-top:8px;"><label style="font-size:12.5px; font-weight:600;"><input type="checkbox" class="tpd-gp-inquiry" checked> Include Group Inquiry Form</label><button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;">Remove</button></div>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-adv-link-btn', function() {
			$('#tpd-adv-links-list').append(
				'<div class="tpd-adv-link-row" style="display:flex; gap:8px; align-items:center;">' +
					'<input type="text" class="tpd-input tpd-cl-label" placeholder="Button Label" style="flex:1;">' +
					'<input type="url" class="tpd-input tpd-cl-url" placeholder="https://..." style="flex:1.4;">' +
					'<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;">✕</button>' +
				'</div>'
			);
		});

		// Advisor Reviews Reply / Dispute (Tab 11)
		$(document).on('click', '.tpd-adv-rev-act-btn', function() {
			var $btn = $(this);
			var $box = $btn.closest('div');
			var note = $.trim($box.find('.tpd-rev-note-input').val() || '');
			if (!note) { showError('Please enter a response or dispute reason.'); return; }
			$btn.prop('disabled', true);
			$.post((typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php', {
				action: 'tpd_advisor_review_action',
				review_op: $btn.data('op'),
				review_id: $btn.data('review-id'),
				note: note,
				nonce: (typeof tpd_data !== 'undefined' ? tpd_data.nonce : '')
			}, function(res) {
				$btn.prop('disabled', false);
				if (res && res.success) {
					showToast(res.data.message || 'Submitted!');
					setTimeout(function() { window.location.reload(); }, 700);
				} else {
					showError((res && res.data && res.data.message) ? res.data.message : 'Action failed.');
				}
			});
		});

		// Advisor Delete Public Directory Profile vs Delete Account (with password + confirmation)
		$(document).on('submit', '#tpd-delete-own-profile-form, #tpd-delete-own-account-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var isAccount = ($form.attr('id') === 'tpd-delete-own-account-form');
			var msg = isAccount
				? 'Permanently delete your entire TARC account and login? This cannot be undone.'
				: 'Delete your public directory profile? Your login account will remain active.';
			if (!window.confirm(msg)) return;

			var $btn = $form.find('button[type="submit"]');
			var $st = isAccount ? $('#tpd-delete-account-status') : $('#tpd-delete-profile-status');
			$btn.prop('disabled', true);
			$st.hide().removeClass('error success');

			$.post((typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php', $form.serialize(), function(res) {
				$btn.prop('disabled', false);
				if (res && res.success) {
					$st.addClass('success').text(res.data.message || 'Completed.').fadeIn();
					setTimeout(function() { window.location.href = (res.data && res.data.redirect_url) ? res.data.redirect_url : '/'; }, 800);
				} else {
					$st.addClass('error').text((res && res.data && res.data.message) ? res.data.message : 'Verification failed.').fadeIn();
				}
			});
		});

		// Supplier 8-Section Repeater Buttons
		$(document).on('click', '#tpd-add-extra-contact-btn', function() {
			var max = parseInt($(this).attr('data-max') || '5', 10);
			if ($('#tpd-extra-contacts-list .tpd-extra-contact-row').length >= max) {
				showError('Maximum ' + max + ' custom contact slots allowed on this listing tier.');
				return;
			}
			$('#tpd-extra-contacts-list').append(
				'<div class="tpd-extra-contact-row" style="display:flex; gap:8px; align-items:center;">' +
					'<input type="text" class="tpd-input tpd-input-sm tpd-ec-label" placeholder="Display Label (e.g. Groups Desk)" style="flex:1;">' +
					'<input type="text" class="tpd-input tpd-input-sm tpd-ec-detail" placeholder="Contact Detail (Phone / Email / URL)" style="flex:1.4;">' +
					'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;">✕</button>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-photo-gallery-btn', function() {
			var max = parseInt($(this).attr('data-max') || '1', 10);
			if ($('#tpd-photo-galleries-list .tpd-pg-row').length >= max) {
				showError('Maximum ' + max + ' photo galleries allowed on this listing tier.');
				return;
			}
			$('#tpd-photo-galleries-list').append(
				'<div class="tpd-pg-row" style="border:1px solid #d6d1c7; border-radius:8px; padding:12px; background:#fff;">' +
					'<input type="text" class="tpd-input tpd-input-sm tpd-pg-title" placeholder="Gallery Title" style="margin-bottom:6px;">' +
					'<input type="text" class="tpd-input tpd-input-sm tpd-pg-photos" placeholder="Comma-separated image URLs or upload below">' +
					'<div style="display:flex; gap:8px; align-items:center; margin-top:6px;"><input type="file" class="tpd-pg-upload-input" accept="image/*" style="font-size:12px;"><button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626; margin-left:auto;">Remove Gallery</button></div>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-supp-news-btn', function() {
			var max = parseInt($(this).attr('data-max') || '1', 10);
			if ($('#tpd-supp-news-list .tpd-supp-news-row').length >= max) {
				showError('Maximum ' + max + ' active News entry allowed.');
				return;
			}
			$('#tpd-supp-news-list').append(
				'<div class="tpd-supp-news-row" style="background:#fff; border:1px solid #e7e3db; border-radius:8px; padding:12px;">' +
					'<div class="tpd-form-grid-2"><input type="text" class="tpd-input tpd-input-sm tpd-sn-title" placeholder="Headline *"><input type="date" class="tpd-input tpd-input-sm tpd-sn-date"></div>' +
					'<input type="url" class="tpd-input tpd-input-sm tpd-sn-url mt-2" placeholder="Press Release URL (optional)">' +
					'<textarea class="tpd-textarea tpd-sn-summary mt-2" rows="2" placeholder="News summary..."></textarea>' +
					'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row mt-2" style="color:#dc2626;">Remove</button>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-supp-event-btn', function() {
			var max = parseInt($(this).attr('data-max') || '5', 10);
			if ($('#tpd-supp-events-list .tpd-supp-event-row').length >= max) {
				showError('Maximum ' + max + ' Events allowed.');
				return;
			}
			$('#tpd-supp-events-list').append(
				'<div class="tpd-supp-event-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:12px;">' +
					'<div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:8px;"><input type="text" class="tpd-input tpd-input-sm tpd-se-title" placeholder="Event Title *"><input type="date" class="tpd-input tpd-input-sm tpd-se-start"><input type="date" class="tpd-input tpd-input-sm tpd-se-end"></div>' +
					'<div class="tpd-form-grid-2 mt-2"><input type="text" class="tpd-input tpd-input-sm tpd-se-location" placeholder="Location or Virtual"><input type="url" class="tpd-input tpd-input-sm tpd-se-url" placeholder="Registration URL"></div>' +
					'<textarea class="tpd-textarea tpd-se-desc mt-2" rows="2" placeholder="Event description..."></textarea>' +
					'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row mt-2" style="color:#dc2626;">Remove</button>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-supp-assoc-btn', function() {
			var max = parseInt($(this).attr('data-max') || '3', 10);
			if ($('#tpd-supp-assoc-list .tpd-supp-assoc-row').length >= max) {
				showError('Maximum ' + max + ' named Associations allowed on this tier.');
				return;
			}
			$('#tpd-supp-assoc-list').append(
				'<div class="tpd-supp-assoc-row" style="display:flex; gap:8px;">' +
					'<input type="text" class="tpd-input tpd-input-sm tpd-sa-name" placeholder="Association Name" style="flex:1;">' +
					'<input type="url" class="tpd-input tpd-input-sm tpd-sa-url" placeholder="https://..." style="flex:1.2;">' +
					'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;">✕</button>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-supp-promo-btn', function() {
			var max = parseInt($(this).attr('data-max') || '3', 10);
			if ($('#tpd-supp-promotions-list .tpd-supp-promo-row').length >= max) {
				showError('Maximum ' + max + ' Promotions allowed.');
				return;
			}
			$('#tpd-supp-promotions-list').append(
				'<div class="tpd-supp-promo-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:12px;">' +
					'<div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:8px;"><input type="text" class="tpd-input tpd-input-sm tpd-sp-title-inp" placeholder="Offer Title *"><input type="date" class="tpd-input tpd-input-sm tpd-sp-start"><input type="date" class="tpd-input tpd-input-sm tpd-sp-end"></div>' +
					'<textarea class="tpd-textarea tpd-sp-details mt-2" rows="2" placeholder="Offer details..."></textarea>' +
					'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row mt-2" style="color:#dc2626;">Remove</button>' +
				'</div>'
			);
		});

		$(document).on('click', '#tpd-add-supp-blog-btn', function() {
			var max = parseInt($(this).attr('data-max') || '1', 10);
			if ($('#tpd-supp-blogs-list .tpd-supp-blog-row').length >= max) {
				showError('Maximum ' + max + ' Supplier Blogs allowed on this listing tier.');
				return;
			}
			$('#tpd-supp-blogs-list').append(
				'<div class="tpd-supp-blog-row" style="background:#fff; border:1px solid #e7e3db; border-radius:8px; padding:12px;">' +
					'<input type="text" class="tpd-input tpd-input-sm tpd-sb-title-inp" placeholder="Article Headline *" style="margin-bottom:6px;">' +
					'<textarea class="tpd-textarea tpd-sb-content" rows="3" placeholder="Article body..."></textarea>' +
					'<input type="url" class="tpd-input tpd-input-sm tpd-sb-img mt-2" placeholder="Featured Image URL (optional)">' +
					'<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row mt-2" style="color:#dc2626;">Remove</button>' +
				'</div>'
			);
		});

		// Social Media Pack submission
		$(document).on('click', '#tpd-btn-send-social-pack', function() {
			var $btn = $(this);
			var lid = $('#tpd-supplier-listing-editor-form input[name="listing_id"]').val();
			var title = $.trim($('#tpd-sp-title').val() || '');
			var caption = $.trim($('#tpd-sp-caption').val() || '');
			if (!title || !caption) { $('#tpd-sp-status').css('color', '#dc2626').text('Title and caption are required.'); return; }
			$btn.prop('disabled', true);
			$.post((typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php', {
				action: 'tpd_send_social_pack',
				listing_id: lid,
				pack_title: title,
				pack_caption: caption,
				pack_url: $('#tpd-sp-url').val() || '',
				nonce: $('#tpd-supplier-listing-editor-form input[name="nonce"]').val()
			}, function(res) {
				$btn.prop('disabled', false);
				if (res && res.success) {
					$('#tpd-sp-status').css('color', '#059669').text(res.data.message || 'Sent!');
					$('#tpd-sp-title, #tpd-sp-caption, #tpd-sp-url').val('');
				} else {
					$('#tpd-sp-status').css('color', '#dc2626').text((res && res.data && res.data.message) ? res.data.message : 'Failed.');
				}
			});
		});

		// Team Member Autofill + Add/Remove inside Manage Content Section 5
		$(document).on('change', '#tpd-tm-user-id', function() {
			var $opt = $(this).find('option:selected');
			if ($opt.val() !== '0') {
				if (!$('#tpd-tm-name').val()) $('#tpd-tm-name').val($opt.data('name') || '');
				if (!$('#tpd-tm-email').val()) $('#tpd-tm-email').val($opt.data('email') || '');
			}
		});

		$(document).on('click', '#tpd-btn-add-team-member', function() {
			var $btn = $(this);
			var lid = $('#tpd-supplier-listing-editor-form input[name="listing_id"]').val();
			var name = $.trim($('#tpd-tm-name').val() || '');
			if (!name) { $('#tpd-tm-status').css('color', '#dc2626').text('Representative Name is required.'); return; }
			$btn.prop('disabled', true);
			$.post((typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php', {
				action: 'tpd_manage_team_member',
				listing_id: lid,
				assigned_user_id: $('#tpd-tm-user-id').val() || 0,
				member_name: name,
				title: $.trim($('#tpd-tm-title').val() || ''),
				description: $.trim($('#tpd-tm-desc').val() || ''),
				email: $.trim($('#tpd-tm-email').val() || ''),
				phone: $.trim($('#tpd-tm-phone').val() || ''),
				is_admin: $('#tpd-tm-is-admin').is(':checked') ? 1 : 0,
				nonce: $('#tpd-supplier-listing-editor-form input[name="nonce"]').val()
			}, function(res) {
				$btn.prop('disabled', false);
				if (res && res.success) {
					$('#tpd-tm-status').css('color', '#059669').text(res.data.message || 'Added!');
					setTimeout(function() { window.location.reload(); }, 600);
				} else {
					$('#tpd-tm-status').css('color', '#dc2626').text((res && res.data && res.data.message) ? res.data.message : 'Failed.');
				}
			});
		});

		$(document).on('click', '.tpd-btn-remove-team-member', function() {
			if (!window.confirm('Remove this team member from the listing?')) return;
			var lid = $('#tpd-supplier-listing-editor-form input[name="listing_id"]').val();
			var idx = $(this).data('index');
			$.post((typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php', {
				action: 'tpd_remove_team_member',
				listing_id: lid,
				member_index: idx,
				nonce: $('#tpd-supplier-listing-editor-form input[name="nonce"]').val()
			}, function(res) {
				if (res && res.success) {
					window.location.reload();
				} else {
					showError((res && res.data && res.data.message) ? res.data.message : 'Could not remove.');
				}
			});
		});

		// Listing Team Connections: join requests (supplier) and email invites (Listing Admin)
		function tcPost(action, data, $status, onOk) {
			data = $.extend({ action: 'tpd_team_' + action, nonce: (typeof tpd_data !== 'undefined' ? tpd_data.nonce : '') }, data);
			$.post((typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php', data, function(res) {
				var msg = (res && res.data && res.data.message) ? res.data.message : (res && res.success ? 'Done.' : 'Something went wrong.');
				if ($status && $status.length) {
					$status.css('color', res && res.success ? '#059669' : '#dc2626').text(msg);
				} else if (res && res.success) {
					showToast(msg);
				} else {
					showError(msg);
				}
				if (res && res.success && onOk) onOk(res.data || {});
			}).fail(function() {
				if ($status && $status.length) { $status.css('color', '#dc2626').text('Connection error. Please try again.'); } else { showError('Connection error. Please try again.'); }
			});
		}
		var tcSearchTimer = null;
		$(document).on('input', '#tpd-tc-search', function() {
			var term = $.trim($(this).val() || '');
			clearTimeout(tcSearchTimer);
			if (term.length < 2) { $('#tpd-tc-results').empty(); return; }
			tcSearchTimer = setTimeout(function() {
				$.post((typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php', { action: 'tpd_team_search_listings', term: term, nonce: (typeof tpd_data !== 'undefined' ? tpd_data.nonce : '') }, function(res) {
					var $r = $('#tpd-tc-results').empty();
					var rows = (res && res.success && res.data && res.data.results) ? res.data.results : [];
					if (!rows.length) { $r.append($('<div>').css({ fontSize: '12.5px', color: '#6b7280' }).text('No listings found.')); return; }
					var labels = { admin: 'You manage this listing', connected: 'On the team', requested: 'Request sent', invited: 'Invited: accept above' };
					rows.forEach(function(row) {
						var $row = $('<div class="tpd-tc-row">').css({ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '10px', border: '1px solid #e7e3db', borderRadius: '8px', padding: '6px 12px', marginBottom: '6px', background: '#fff' });
						$row.append($('<span>').css('fontSize', '13px').append($('<strong>').text(row.title)).append(document.createTextNode(' · ' + row.location)));
						if (row.state) {
							$row.append($('<span>').css({ fontSize: '12px', color: '#6b7280', fontWeight: 600 }).text(labels[row.state] || row.state));
						} else {
							$row.append($('<button type="button" class="tpd-btn tpd-btn-xs tpd-tc-request">').attr('data-listing-id', row.id).css({ background: '#236a7f', color: '#fff' }).text('Request to join'));
						}
						$r.append($row);
					});
				});
			}, 300);
		});
		$(document).on('click', '.tpd-tc-request', function() {
			var $b = $(this).prop('disabled', true);
			tcPost('request_join', { listing_id: $b.data('listing-id') }, $('#tpd-tc-join-status'), function() {
				$b.replaceWith($('<span>').css({ fontSize: '12px', color: '#6b7280', fontWeight: 600 }).text('Request sent'));
				setTimeout(function() { window.location.reload(); }, 900);
			});
			setTimeout(function() { $b.prop('disabled', false); }, 1500);
		});
		$(document).on('click', '.tpd-tc-cancel-request', function() {
			var $b = $(this);
			tcPost('cancel_request', { listing_id: $b.data('listing-id') }, $('#tpd-tc-join-status'), function() { $b.closest('.tpd-tc-row').remove(); });
		});
		$(document).on('click', '.tpd-tc-respond-invite', function() {
			var $b = $(this);
			tcPost('respond_invite', { listing_id: $b.data('listing-id'), accept: $b.data('accept') }, $('#tpd-tc-join-status'), function(d) {
				$b.closest('.tpd-tc-row').remove();
				if (d.reload) setTimeout(function() { window.location.reload(); }, 900);
			});
		});
		function tcListingId() { return $('#tpd-team-connections').data('listing-id'); }
		$(document).on('click', '#tpd-tc-invite-btn', function() {
			var email = $.trim($('#tpd-tc-invite-email').val() || '');
			if (!email) { $('#tpd-tc-status').css('color', '#dc2626').text('Enter an email address.'); return; }
			var $b = $(this).prop('disabled', true);
			tcPost('invite', { listing_id: tcListingId(), email: email }, $('#tpd-tc-status'), function() {
				$('#tpd-tc-invite-email').val('');
				setTimeout(function() { window.location.reload(); }, 1400);
			});
			setTimeout(function() { $b.prop('disabled', false); }, 1500);
		});
		$(document).on('click', '.tpd-tc-respond-request', function() {
			var $b = $(this);
			tcPost('respond_request', { listing_id: tcListingId(), user_id: $b.data('user-id'), approve: $b.data('approve') }, $('#tpd-tc-status'), function() {
				setTimeout(function() { window.location.reload(); }, 900);
			});
		});
		$(document).on('click', '.tpd-tc-cancel-invite', function() {
			var $b = $(this);
			tcPost('cancel_invite', { listing_id: tcListingId(), key: $b.data('key') }, $('#tpd-tc-status'), function() { $b.closest('.tpd-tc-row').remove(); });
		});
		$(document).on('click', '.tpd-tc-disconnect', function() {
			if (!window.confirm('Disconnect this person from the listing? They lose access to it.')) return;
			var $b = $(this);
			tcPost('disconnect', { listing_id: tcListingId(), user_id: $b.data('user-id') }, $('#tpd-tc-status'), function() {
				setTimeout(function() { window.location.reload(); }, 700);
			});
		});

		// Supplier Review Reply
		$(document).on('click', '.tpd-supp-rev-reply-btn', function() {
			var $btn = $(this);
			var note = $.trim($btn.closest('div').find('.tpd-supp-rev-note').val() || '');
			if (!note) { showError('Please enter a reply.'); return; }
			$btn.prop('disabled', true);
			$.post((typeof tpd_data !== 'undefined') ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php', {
				action: 'tpd_supplier_review_action',
				listing_id: $('#tpd-supplier-listing-editor-form input[name="listing_id"]').val(),
				review_id: $btn.data('review-id'),
				note: note,
				nonce: $('#tpd-supplier-listing-editor-form input[name="nonce"]').val()
			}, function(res) {
				$btn.prop('disabled', false);
				if (res && res.success) {
					showToast(res.data.message || 'Reply posted!');
				} else {
					showError((res && res.data && res.data.message) ? res.data.message : 'Failed.');
				}
			});
		});
	});

})(jQuery);

