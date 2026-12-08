/**
 * TPD Tool - Super Admin Control Hub Controller
 * Synchronized with templates/admin/super-admin-dashboard.php and includes/class-tpd-settings.php
 */

(function($) {
	'use strict';

	$(document).ready(function() {
		var ajaxUrl = (typeof tpd_data !== 'undefined' && tpd_data.ajax_url) ? tpd_data.ajax_url : '/wp-admin/admin-ajax.php';
		var adminNonce = (typeof tpd_data !== 'undefined' && tpd_data.admin_nonce) ? tpd_data.admin_nonce : $('#tpd_sa_admin_nonce').val() || '';

		// Helper to switch Super Admin panes reliably
		window.tpdSwitchAdminPane = function(paneId) {
			if (!paneId) return;
			paneId = String(paneId).replace(/^#/, '');

			$('.tpd-sa-nav li').removeClass('active');
			$('.tpd-sa-nav-link').removeClass('active');
			var $link = $('.tpd-sa-nav-link[data-pane="' + paneId + '"]');
			$link.addClass('active');
			$link.closest('li').addClass('active');

			$('.tpd-sa-pane').removeClass('active').hide();
			var $target = $('#' + paneId);
			if (!$target.length) {
				$target = $('#tpd-sa-pane-' + paneId);
			}
			$target.addClass('active').show();
		};

		// 1. Super Admin Sidebar Navigation
		$(document).on('click', '.tpd-sa-nav-link[data-pane], .tpd-sa-jump-pane[data-pane]', function(e) {
			e.preventDefault();
			var paneId = $(this).attr('data-pane');
			window.tpdSwitchAdminPane(paneId);
		});

		// Handle URL hash on initial load
		if (window.location.hash && $(window.location.hash).hasClass('tpd-sa-pane')) {
			window.tpdSwitchAdminPane(window.location.hash.substring(1));
		}

		// 2. Live Table Search for Advisors & Suppliers
		$(document).on('keyup input', '#tpd-sa-search-advisors', function() {
			var q = $(this).val().toLowerCase().trim();
			$('#tpd-sa-advisors-table tbody tr').each(function() {
				var txt = $(this).text().toLowerCase();
				$(this).toggle(txt.indexOf(q) !== -1 || q === '');
			});
		});

		$(document).on('keyup input', '#tpd-sa-search-suppliers', function() {
			var q = $(this).val().toLowerCase().trim();
			$('#tpd-sa-suppliers-table tbody tr').each(function() {
				var txt = $(this).text().toLowerCase();
				$(this).toggle(txt.indexOf(q) !== -1 || q === '');
			});
		});

		// 3. Instant Plan Promote / Demote Switcher
		$(document).on('change', '.tpd-tier-select', function() {
			var $select = $(this);
			var userId = $select.data('user-id');
			var targetTier = $select.val();

			$select.prop('disabled', true);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_update_user_tier',
					user_id: userId,
					tier: targetTier,
					nonce: adminNonce
				},
				success: function(res) {
					$select.prop('disabled', false);
					if (res && res.success) {
						showAdminToast('User plan updated to ' + res.data.label);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to update tier.');
					}
				},
				error: function() {
					$select.prop('disabled', false);
					showAdminError('Connection error. Please try again.');
				}
			});
		});

		// 3b. Supplier Listing plans (plan + expiry per listing; admin-set plans are free)
		function saveListingPlan($row, listingId) {
			var $sel = $row.find('.tpd-listing-plan-select');
			var $exp = $row.find('.tpd-listing-plan-expires');
			var prevTier = $sel.data('current');
			var prevExp = $exp.data('saved') !== undefined ? $exp.data('saved') : $exp.attr('value');
			var tier = $sel.val();
			$sel.prop('disabled', true);
			$exp.prop('disabled', true);
			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_set_listing_plan',
					listing_id: listingId,
					tier: tier,
					// Moving from Basic to a paid plan uses the default (1 year); otherwise keep the date shown.
					expires: (prevTier === 'basic' && tier !== 'basic') ? '' : ($exp.val() || ''),
					nonce: adminNonce
				},
				success: function(res) {
					$sel.prop('disabled', false);
					$exp.prop('disabled', false);
					if (res && res.success) {
						var d = res.data;
						$sel.data('current', d.tier).val(d.tier);
						$exp.val(d.expires || '').data('saved', d.expires || '');
						$exp.toggle(d.tier !== 'basic');
						$row.find('.tpd-listing-plan-noexp').toggle(d.tier === 'basic');
						showAdminToast(d.tier === 'basic' ? 'Listing moved to Basic' : ('Listing plan: ' + d.label + ' until ' + d.expires));
					} else {
						$sel.val(prevTier);
						$exp.val(prevExp || '');
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to update listing plan.');
					}
				},
				error: function() {
					$sel.prop('disabled', false).val(prevTier);
					$exp.prop('disabled', false).val(prevExp || '');
					showAdminError('Connection error. Please try again.');
				}
			});
		}
		$(document).on('change', '.tpd-listing-plan-select, .tpd-listing-plan-expires', function() {
			saveListingPlan($(this).closest('tr'), $(this).data('listing-id'));
		});

		// 4. Toggle User Active / Inactive Status
		$(document).on('click', '.tpd-toggle-user-status', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var userId = $btn.data('user-id');

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_toggle_user_status',
					user_id: userId,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						$btn.removeClass('active inactive tpd-badge-active tpd-badge-suspended')
							.addClass(res.data.status)
							.text(res.data.label || (res.data.status === 'active' ? 'Active' : 'Inactive'));
						showAdminToast('Account status changed to ' + (res.data.label || res.data.status));
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to toggle status.');
					}
				}
			});
		});

		// 5. View User Details Modal (Eye Icon)
		$(document).on('click', '.tpd-btn-view-user', function(e) {
			e.preventDefault();
			var userId = $(this).data('user-id');
			$('#tpd-view-modal-body').html('<p style="text-align:center; padding:24px;"><i class="fa-solid fa-spinner fa-spin"></i> Loading user profile...</p>');
			$('#tpd-sa-view-user-modal').addClass('open').css('display', 'flex');

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_get_user',
					user_id: userId,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						var d = res.data;
						var isSupplier = (d.role === 'supplier');
						var html = '<div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; font-size:13.5px;">' +
							'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Full Name:</strong><br>' + (d.display_name || (d.first_name + ' ' + d.last_name)) + '</div>' +
							'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Username:</strong><br>@' + (d.username || '—') + '</div>' +
							'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Email Address:</strong><br>' + (d.email || '—') + '</div>' +
							'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Phone Number:</strong><br>' + (d.phone || '—') + '</div>';

						if (isSupplier) {
							html += '<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Supplier / Company Name:</strong><br>' + (d.company_name || '—') + '</div>' +
								'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Position / Title:</strong><br>' + (d.position_title || '—') + '</div>' +
								'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Country:</strong><br>' + (d.country || '—') + '</div>';
						} else {
							html += '<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Agency Name:</strong><br>' + (d.agency_name || '—') + '</div>' +
								'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Location:</strong><br>' + (d.location || '—') + '</div>' +
								'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Consortia / Host Agency:</strong><br>' + ((d.consortia || '—') + ' / ' + (d.host_agency || '—')) + '</div>' +
								'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Certifications (CLIA / IATA):</strong><br>' + ((d.clia_num || '—') + ' / ' + (d.iata_num || '—')) + '</div>';
						}

						html += (isSupplier ? '' : '<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Membership Plan:</strong><br><span style="text-transform:uppercase; font-weight:800; color:#236a7f;">' + (d.tier || 'basic') + '</span> (' + (d.status || 'active') + ')</div>') +
							'<div style="background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db;"><strong>Registered Date:</strong><br>' + (d.registered || '—') + '</div>' +
						'</div>';
						if (isSupplier) {
							// Supplier accounts have no plan of their own: show their listings (owned and team).
							var escH = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
							var roleLabel = { owner: 'Owner', admin: 'Team admin', member: 'Team member' };
							var rows = (d.listings || []).map(function (l) {
								return '<tr><td style="padding:6px 8px;">' + escH(l.title) + ' <span style="color:#9ca3af;">#' + l.id + '</span></td>' +
									'<td style="padding:6px 8px;">' + escH(roleLabel[l.role] || l.role) + '</td>' +
									'<td style="padding:6px 8px; text-transform:uppercase; font-weight:700; color:#236a7f;">' + escH(l.tier) + '</td>' +
									'<td style="padding:6px 8px;">' + escH(l.expires || '—') + '</td></tr>';
							}).join('');
							html += '<div style="margin-top:14px; background:#f3f4ee; padding:12px; border-radius:8px; border:1px solid #e7e3db; font-size:13.5px;"><strong>Listings (' + (d.status || 'active') + ' account)</strong>' +
								(rows ? '<table style="width:100%; border-collapse:collapse; margin-top:6px; font-size:13px;"><thead><tr style="text-align:left; color:#6b7280;"><th style="padding:6px 8px;">Listing</th><th style="padding:6px 8px;">Role</th><th style="padding:6px 8px;">Plan</th><th style="padding:6px 8px;">Plan ends</th></tr></thead><tbody>' + rows + '</tbody></table>'
									: '<p style="margin:6px 0 0; color:#6b7280;">Not linked to any listing yet.</p>') + '</div>';
						}

						if (d.post_id) {
							html += '<div style="margin-top:16px; padding-top:12px; border-top:1px solid #e7e3db; display:flex; justify-content:space-between; align-items:center;">' +
								'<span style="font-size:12.5px; color:#6b7280;">Paired Directory CPT Post ID: <strong>#' + d.post_id + '</strong></span>' +
								'<a href="/wp-admin/post.php?post=' + d.post_id + '&action=edit" target="_blank" class="tpd-btn tpd-btn-xs tpd-btn-darkblue" style="background:#236a7f; color:#fff; text-decoration:none;"><i class="fa-solid fa-arrow-up-right-from-square"></i> Edit Full Post in WP Admin</a>' +
							'</div>';
						}
						$('#tpd-view-modal-body').html(html);
					} else {
						$('#tpd-view-modal-body').html('<p style="color:#dc2626;">Failed to load user details.</p>');
					}
				}
			});
		});

		// 6. Add / Edit User Modal (Pencil Icon & + Add Advisor / Supplier Buttons)
		$(document).on('click', '#tpd-btn-open-add-advisor', function(e) {
			e.preventDefault();
			var form = $('#tpd-sa-save-user-form')[0];
			if (form) form.reset();
			$('#eu_user_id').val(0);
			$('#eu_role').val('travel_advisor');
			$('#eu-advisor-fields').show();
			$('#eu-supplier-fields').hide();
			$('#tpd-edit-modal-title').text('Add New Travel Advisor (Pro User)');
			$('#tpd-sa-edit-user-modal').addClass('open').css('display', 'flex');
		});

		$(document).on('click', '#tpd-btn-open-add-supplier', function(e) {
			e.preventDefault();
			var form = $('#tpd-sa-save-user-form')[0];
			if (form) form.reset();
			$('#eu_user_id').val(0);
			$('#eu_role').val('supplier');
			$('#eu-advisor-fields').hide();
			$('#eu-supplier-fields').show();
			$('#tpd-edit-modal-title').text('Add New Supplier User');
			$('#tpd-sa-edit-user-modal').addClass('open').css('display', 'flex');
		});

		$(document).on('click', '.tpd-btn-edit-user', function(e) {
			e.preventDefault();
			var userId = $(this).data('user-id');
			var form = $('#tpd-sa-save-user-form')[0];
			if (form) form.reset();
			$('#tpd-edit-modal-title').text('Edit User Account #' + userId);
			$('#tpd-sa-edit-user-modal').addClass('open').css('display', 'flex');

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_get_user',
					user_id: userId,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						var d = res.data;
						$('#eu_user_id').val(d.user_id);
						$('#eu_role').val(d.role);
						$('#eu_first_name').val(d.first_name);
						$('#eu_last_name').val(d.last_name);
						$('#eu_email').val(d.email);
						$('#eu_username').val(d.username);
						$('#eu_phone').val(d.phone);
						$('#eu_tier').val(d.tier);
						$('#eu_status').val(d.status);
						$('#eu_agency_name').val(d.agency_name);
						$('#eu_location').val(d.location);
						$('#eu_company_name').val(d.company_name);
						$('#eu_position_title').val(d.position_title);
						$('#eu_country').val(d.country);

						if (d.role === 'supplier') {
							$('#eu-advisor-fields').hide();
							$('#eu-supplier-fields').show();
							// Supplier accounts have no plan; plans are set per listing in Supplier Listings.
							$('#eu-tier-group').hide();
						} else {
							$('#eu-advisor-fields').show();
							$('#eu-supplier-fields').hide();
							$('#eu-tier-group').show();
						}
					}
				}
			});
		});

		$(document).on('submit', '#tpd-sa-save-user-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			$btn.prop('disabled', true).text('Saving...');

			var payload = $form.serialize() + '&action=tpd_admin_save_user&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(res) {
					$btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk"></i> Save User Account');
					if (res && res.success) {
						$('#tpd-sa-edit-user-modal').removeClass('open').fadeOut(150);
						showAdminToast(res.data.message);
						setTimeout(function() {
							window.location.reload();
						}, 700);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to save user.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk"></i> Save User Account');
					showAdminError('Connection error.');
				}
			});
		});

		// 7. Delete User & Paired Custom Post Type (Trash Icon)
		$(document).on('click', '.tpd-btn-delete-user', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var userId = $btn.data('user-id');
			var $row = $('#sa-user-row-' + userId);
			var userName = $row.find('td:nth-child(2)').text().trim() || ('User #' + userId);

			if (!confirm('Are you sure you want to permanently delete "' + userName + '" and their paired directory profile? This action cannot be undone.')) {
				return;
			}

			$btn.prop('disabled', true);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_delete_user',
					user_id: userId,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						$row.fadeOut(250, function() { $(this).remove(); });
						showAdminToast(res.data.message);
					} else {
						$btn.prop('disabled', false);
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to delete user.');
					}
				},
				error: function() {
					$btn.prop('disabled', false);
					showAdminError('Connection error.');
				}
			});
		});

		// 8. Membership Plan Builder (Save / Edit / Delete Plan)
		$(document).on('click', '.tpd-edit-plan-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			$('#pb_plan_slug').val($btn.data('slug') || '');
			$('#pb_plan_name').val($btn.data('name') || '');
			$('#pb_plan_badge').val($btn.data('badge') || '');
			$('#pb_monthly_price').val($btn.data('monthly') !== undefined ? $btn.data('monthly') : 0);
			$('#pb_yearly_price').val($btn.data('yearly') !== undefined ? $btn.data('yearly') : 0);
			$('#pb_plan_role').val($btn.data('role') || 'all');
			$('#pb_max_specialties').val($btn.data('specialties') || 5);
			$('#pb_max_pdfs').val($btn.data('pdfs') || 5);
			$('#pb_features_list').val($btn.data('features') || '');
			showAdminToast('Loaded "' + ($btn.data('name') || 'Plan') + '" into editor below.');
			$('html, body').animate({
				scrollTop: $('#tpd-sa-plan-builder-form').offset().top - 80
			}, 300);
		});

		$(document).on('submit', '#tpd-sa-plan-builder-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			$btn.prop('disabled', true).text('Saving Plan...');

			var payload = $form.serialize() + '&action=tpd_admin_save_plan&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(res) {
					$btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk"></i> Save Membership Plan');
					if (res && res.success) {
						showAdminToast(res.data.message);
						setTimeout(function() { window.location.reload(); }, 700);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to save plan.');
					}
				}
			});
		});

		$(document).on('click', '.tpd-delete-plan-btn', function(e) {
			e.preventDefault();
			var slug = $(this).data('slug');
			if (!confirm('Delete membership plan "' + slug + '"?')) return;

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_delete_plan',
					plan_slug: slug,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						showAdminToast(res.data.message);
						setTimeout(function() { window.location.reload(); }, 700);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Cannot delete this plan.');
					}
				}
			});
		});

		// 9. Payment Gateways Configuration Save
		$(document).on('submit', '#tpd-sa-payment-settings-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			$btn.prop('disabled', true).text('Saving Gateways...');

			var payload = $form.serialize() + '&action=tpd_admin_save_payment_settings&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(res) {
					$btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk"></i> Save Payment Gateway Configuration');
					if (res && res.success) {
						showAdminToast(res.data.message);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to save payment settings.');
					}
				}
			});
		});

		// 10. Registration Wizard & Dropdown Configurator Save
		$(document).on('submit', '#tpd-sa-form-config-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			$btn.prop('disabled', true).text('Saving...');

			var payload = $form.serialize() + '&action=tpd_admin_save_form_config&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(res) {
					$btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk"></i> Save Form Settings & Dropdown Options');
					if (res && res.success) {
						showAdminToast(res.data.message);
					}
				}
			});
		});

		// 11. Dynamic Custom Fields Builder (Add & Delete)
		$(document).on('submit', '#tpd-sa-custom-field-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			$btn.prop('disabled', true).text('Adding Field...');

			var payload = $form.serialize() + '&action=tpd_admin_save_custom_field&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(res) {
					$btn.prop('disabled', false).html('<i class="fa-solid fa-plus"></i> Add Custom Field');
					if (res && res.success) {
						showAdminToast(res.data.message);
						setTimeout(function() { window.location.reload(); }, 700);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to add custom field.');
					}
				}
			});
		});

		$(document).on('click', '.tpd-delete-cf-btn', function(e) {
			e.preventDefault();
			var key = $(this).data('key');
			if (!confirm('Remove custom field "' + key + '"?')) return;

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_delete_custom_field',
					field_key: key,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						showAdminToast(res.data.message);
						setTimeout(function() { window.location.reload(); }, 600);
					}
				}
			});
		});

		// 12. Featured Supplier Toggle & Pending Brand Claim Approval
		$(document).on('click', '.tpd-toggle-featured-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var postId = $btn.data('post-id') || $btn.data('id');

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_toggle_featured_listing',
					post_id: postId,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						if (res.data.featured === 'yes') {
							$btn.css({ background: '#f6e3d6', color: '#9a5b3a' }).html('<i class="fa-solid fa-star"></i> Featured Spotlight');
						} else {
							$btn.css({ background: '#eeece4', color: '#6b7280' }).html('<i class="fa-solid fa-star"></i> Standard');
						}
						showAdminToast(res.data.message);
					}
				}
			});
		});

		$(document).on('click', '.tpd-claim-action-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var listingId = $btn.data('id');
			var decision = $btn.data('decision');
			var $row = $('#claim-row-' + listingId);
			var $statusBadge = $('#claim-status-' + listingId);

			if (!confirm('Are you sure you want to ' + decision + ' this listing claim?')) {
				return;
			}

			$btn.prop('disabled', true);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_review_claim',
					listing_id: listingId,
					decision: decision,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						$statusBadge.text(decision + 'd');
						$row.find('.tpd-claim-action-btn').parent().html('<span style="font-size:12px; color:#6b7280;">Reviewed</span>');
						showAdminToast(res.data.message);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to process claim.');
						$btn.prop('disabled', false);
					}
				}
			});
		});

		// 13. Quick Publish Blogs / Events / FAQs & Delete Post
		$(document).on('submit', '.tpd-sa-quick-content-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var origText = $btn.text();
			$btn.prop('disabled', true).text('Publishing...');

			var payload = $form.serialize() + '&action=tpd_admin_quick_create_content&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(res) {
					$btn.prop('disabled', false).text(origText);
					if (res && res.success) {
						showAdminToast(res.data.message);
						setTimeout(function() { window.location.reload(); }, 700);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to publish.');
					}
				}
			});
		});

		$(document).on('click', '.tpd-edit-event-url-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var postId = $btn.data('post-id');
			var $row = $('#sa-post-row-' + postId);
			var eventUrl = $row.find('.tpd-sa-event-url-input').val().trim();
			$btn.prop('disabled', true);
			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_update_event_url',
					post_id: postId,
					event_url: eventUrl,
					nonce: adminNonce
				},
				success: function(res) {
					$btn.prop('disabled', false);
					if (res && res.success) {
						showAdminToast(res.data.message || 'Event URL updated.');
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Could not update URL.');
					}
				},
				error: function() {
					$btn.prop('disabled', false);
					showAdminError('Connection error while saving event URL.');
				}
			});
		});

		$(document).on('click', '.tpd-delete-post-btn', function(e) {
			e.preventDefault();
			var postId = $(this).data('post-id') || $(this).data('id');
			if (!confirm('Delete this item permanently?')) return;

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_delete_post',
					post_id: postId,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						$('#sa-post-row-' + postId + ', #tpd-post-row-' + postId).fadeOut(250, function() { $(this).remove(); });
						showAdminToast(res.data.message);
					}
				}
			});
		});

		// 14. WordPress Media Library Picker for Ad Images & Banners
		$(document).on('click', '.tpd-choose-media-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var targetSelector = $btn.data('target');
			var $input, $previewImg, $placeholder;

			if (targetSelector) {
				$input = $(targetSelector);
			} else {
				var $card = $btn.closest('.tpd-ad-repeater-card');
				$input = $card.find('.tpd-ad-field-image');
				$previewImg = $card.find('.tpd-ad-preview-img');
				$placeholder = $card.find('.tpd-ad-placeholder');
			}

			if (typeof wp === 'undefined' || !wp.media) {
				showAdminError('WordPress Media Library is unavailable. Please verify admin privileges.');
				return;
			}

			var mediaFrame = wp.media({
				title: 'Select Ad Banner Image',
				button: { text: 'Use This Image' },
				multiple: false,
				library: { type: 'image' }
			});

			mediaFrame.on('select', function() {
				var attachment = mediaFrame.state().get('selection').first().toJSON();
				if (attachment && attachment.url) {
					if ($input) {
						$input.val(attachment.url).trigger('change');
					}
					if ($previewImg) {
						$previewImg.attr('src', attachment.url).show();
						if ($placeholder) $placeholder.hide();
					}
				}
			});

			mediaFrame.open();
		});

		// Live preview update on image URL change/input
		$(document).on('input change', '.tpd-ad-field-image', function() {
			var url = $(this).val().trim();
			var $card = $(this).closest('.tpd-ad-repeater-card');
			var $preview = $card.find('.tpd-ad-preview-img');
			var $placeholder = $card.find('.tpd-ad-placeholder');
			if (url) {
				$preview.attr('src', url).show();
				$placeholder.hide();
			} else {
				$preview.hide();
				$placeholder.show();
			}
		});

		// Add New Left Sidebar Ad Row
		$(document).on('click', '#tpd-add-left-ad-btn', function(e) {
			e.preventDefault();
			var tmpl = document.getElementById('tpd-left-ad-template');
			if (tmpl) {
				var clone = tmpl.content.cloneNode(true);
				$('#tpd-left-ads-list').append(clone);
				showAdminToast('New Left Sidebar Ad row added.');
			}
		});

		// Add New Bottom Strip Banner Ad Row
		$(document).on('click', '#tpd-add-bottom-ad-btn', function(e) {
			e.preventDefault();
			var tmpl = document.getElementById('tpd-bottom-ad-template');
			if (tmpl) {
				var clone = tmpl.content.cloneNode(true);
				$('#tpd-bottom-ads-list').append(clone);
				showAdminToast('New Bottom Banner Ad row added.');
			}
		});

		// Remove Ad Row
		$(document).on('click', '.tpd-remove-ad-btn', function(e) {
			e.preventDefault();
			var $card = $(this).closest('.tpd-ad-repeater-card');
			$card.fadeOut(200, function() {
				$(this).remove();
			});
		});

		// Save Ad Banners & Dynamic Repeater Configuration (WP Bannerize Style)
		$(document).on('submit', '#tpd-sa-ad-banners-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var origHtml = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Saving All Ads...');

			var leftAds = [];
			$('#tpd-left-ads-list .tpd-left-ad-row').each(function(i) {
				var $row = $(this);
				var img = $row.find('.tpd-ad-field-image').val().trim();
				if (!img) return;
				leftAds.push({
					id: 'left_' + (i + 1),
					image_url: img,
					link_url: $row.find('.tpd-ad-field-link').val().trim() || '#tpd-view-suppliers',
					alt_text: $row.find('.tpd-ad-field-alt').val().trim() || 'Partner Sponsor',
					target: $row.find('.tpd-ad-field-target').val() || '_blank',
					status: $row.find('.tpd-ad-field-status').val() || 'active'
				});
			});

			var bottomAds = [];
			$('#tpd-bottom-ads-list .tpd-bottom-ad-row').each(function(i) {
				var $row = $(this);
				var img = $row.find('.tpd-ad-field-image').val().trim();
				if (!img) return;
				bottomAds.push({
					id: 'bottom_' + (i + 1),
					image_url: img,
					link_url: $row.find('.tpd-ad-field-link').val().trim() || '#tpd-view-suppliers',
					alt_text: $row.find('.tpd-ad-field-alt').val().trim() || 'Partner Offer',
					target: $row.find('.tpd-ad-field-target').val() || '_blank',
					status: $row.find('.tpd-ad-field-status').val() || 'active'
				});
			});

			var formData = $form.serializeArray();
			formData.push({ name: 'action', value: 'tpd_admin_save_ad_banners' });
			formData.push({ name: 'nonce', value: adminNonce });
			formData.push({ name: 'left_sidebar_ads_json', value: JSON.stringify(leftAds) });
			formData.push({ name: 'bottom_strip_ads_json', value: JSON.stringify(bottomAds) });

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: formData,
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res && res.success) {
						showAdminToast(res.data.message || 'Ad banners successfully saved and published!');
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to save ad banners.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showAdminError('Network error while saving ad banners.');
				}
			});
		});

		// ---------------------------------------------------------------------
		// 15. Super Admin Account Creation & Credential Management
		// ---------------------------------------------------------------------
		function generateSecurePassword(length) {
			length = length || 14;
			var charset = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$%&*';
			var retVal = '';
			for (var i = 0, n = charset.length; i < length; ++i) {
				retVal += charset.charAt(Math.floor(Math.random() * n));
			}
			return retVal;
		}

		// Open Create Super Admin Modal
		$(document).on('click', '#tpd-btn-open-create-admin', function(e) {
			e.preventDefault();
			var $form = $('#tpd-sa-create-admin-form');
			if ($form.length) {
				$form[0].reset();
			}
			$('#tpd-sa-create-admin-modal').addClass('open').fadeIn(150);
		});

		// Generate Password inside Create Admin Form
		$(document).on('click', '#csa_btn_gen_pass', function(e) {
			e.preventDefault();
			var pass = generateSecurePassword(14);
			$('#csa_password').attr('type', 'text').val(pass);
		});

		// Submit Create Super Admin Form
		$(document).on('submit', '#tpd-sa-create-admin-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var origHtml = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Creating...');

			var formData = $form.serialize();
			formData += '&action=tpd_admin_create_super_admin&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: formData,
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res && res.success) {
						$('#tpd-sa-create-admin-modal').removeClass('open').fadeOut(150);
						showAdminToast(res.data.message || 'Super Admin account created successfully!');
						setTimeout(function() {
							window.location.reload();
						}, 1200);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to create Super Admin account.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showAdminError('Network error while creating Super Admin account.');
				}
			});
		});

		// Open Change Admin Password Modal
		$(document).on('click', '.tpd-btn-admin-change-pass', function(e) {
			e.preventDefault();
			var uid = $(this).attr('data-user-id');
			var uname = $(this).attr('data-username');
			$('#cap_user_id').val(uid);
			$('#cap_target_username').text(uname);
			$('#cap_new_password').attr('type', 'password').val('');
			$('#tpd-sa-admin-pass-modal').addClass('open').fadeIn(150);
		});

		// Generate Password inside Admin Password Modal
		$(document).on('click', '#cap_btn_gen_pass', function(e) {
			e.preventDefault();
			var pass = generateSecurePassword(14);
			$('#cap_new_password').attr('type', 'text').val(pass);
		});

		// Submit Change Admin Password Form
		$(document).on('submit', '#tpd-sa-admin-pass-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var origHtml = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Updating...');

			var formData = $form.serialize();
			formData += '&action=tpd_admin_update_admin_password&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: formData,
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res && res.success) {
						$('#tpd-sa-admin-pass-modal').removeClass('open').fadeOut(150);
						showAdminToast(res.data.message || 'Password updated successfully!');
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to update password.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showAdminError('Network error while updating password.');
				}
			});
		});

		// Delete Super Admin
		$(document).on('click', '.tpd-btn-admin-del', function(e) {
			e.preventDefault();
			var uid = $(this).attr('data-user-id');
			var uname = $(this).attr('data-username');
			if (!confirm('Are you sure you want to permanently delete Super Admin account "' + uname + '"? This action cannot be undone.')) {
				return;
			}

			var $row = $('#sa-admin-row-' + uid);
			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_delete_super_admin',
					user_id: uid,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						$row.fadeOut(300, function() { $(this).remove(); });
						showAdminToast(res.data.message || 'Super Admin deleted.');
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to delete administrator.');
					}
				},
				error: function() {
					showAdminError('Network error while deleting administrator.');
				}
			});
		});

		// Helper to resolve front/user nonce alongside adminNonce
		var userNonce = (typeof tpd_data !== 'undefined' && tpd_data.nonce) ? tpd_data.nonce : '';

		// ---------------------------------------------------------------------
		// 16. Financial Ledger Filtering & Transaction Actions
		// ---------------------------------------------------------------------
		function filterFinancialTable() {
			var q = ($('#tpd-fin-search').val() || '').toLowerCase().trim();
			var itemType = $('#tpd-fin-type-filter').val() || 'all';
			var status = $('#tpd-fin-status-filter').val() || 'all';

			$('#tpd-fin-table tbody tr').each(function() {
				var $tr = $(this);
				if (!$tr.attr('data-item-type')) return;
				var rType = $tr.attr('data-item-type') || '';
				var rStatus = $tr.attr('data-status') || '';
				var txt = $tr.text().toLowerCase();

				var okQ = (q === '' || txt.indexOf(q) !== -1);
				var okType = (itemType === 'all' || rType === itemType);
				var okStatus = (status === 'all' || rStatus === status);

				$tr.toggle(okQ && okType && okStatus);
			});
		}

		$(document).on('keyup input', '#tpd-fin-search', filterFinancialTable);
		$(document).on('change', '#tpd-fin-type-filter, #tpd-fin-status-filter', filterFinancialTable);

		$(document).on('click', '.tpd-tx-status-btn', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var txId = $btn.data('id');
			var nextStatus = $btn.data('status');
			var confirmMsg = (nextStatus === 'paid')
				? 'Mark this transaction as PAID and run automatic plan/LMS fulfillment?'
				: 'Mark this transaction as REFUNDED?';
			if (!confirm(confirmMsg)) return;

			var origHtml = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_update_tx_status',
					tx_id: txId,
					status: nextStatus,
					nonce: adminNonce
				},
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res && res.success) {
						showAdminToast(res.data.message || 'Transaction updated.');
						window.location.hash = 'sa-financial';
						setTimeout(function() { window.location.reload(); }, 700);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to update transaction.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showAdminError('Network error updating transaction.');
				}
			});
		});

		// ---------------------------------------------------------------------
		// 17. TPD Sales Toolkits & Resources (Super Admin -> LMS Studio)
		// ---------------------------------------------------------------------
		$(document).on('submit', '#tpd-sa-resource-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var origHtml = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Saving...');

			var payload = $form.serialize() + '&action=tpd_admin_save_custom_resource&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res && res.success) {
						showAdminToast(res.data.message || 'TPD Resource published!');
						window.location.hash = 'sa-lms-studio';
						setTimeout(function() { window.location.reload(); }, 700);
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to save resource.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showAdminError('Network error saving resource.');
				}
			});
		});

		$(document).on('click', '.tpd-sa-delete-resource-btn', function(e) {
			e.preventDefault();
			var resId = $(this).data('id');
			if (!confirm('Delete this TPD resource/toolkit?')) return;

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_delete_custom_resource',
					resource_id: resId,
					nonce: adminNonce
				},
				success: function(res) {
					if (res && res.success) {
						$('#sa-res-row-' + resId).fadeOut(250, function() { $(this).remove(); });
						showAdminToast(res.data.message || 'Resource deleted.');
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to delete resource.');
					}
				},
				error: function() {
					showAdminError('Network error deleting resource.');
				}
			});
		});

		// Error/notice toast (replaces browser showAdminError() pop-ups). Text only, stacks bottom-right, click to dismiss.
		function showAdminError(message) {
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

		// 14. GitHub Auto-Updater (Save Token & Check Updates)
		$(document).on('submit', '#tpd-sa-github-updater-form', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var origHtml = $btn.html();
			$btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Saving...');

			var payload = $form.serialize() + '&action=tpd_admin_save_github_updater&nonce=' + encodeURIComponent(adminNonce);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: payload,
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					if (res && res.success) {
						showAdminToast(res.data.message || 'GitHub token saved!');
						$('#tpd-sa-gh-token-inp').val('');
						if (res.data.remote_version) {
							var rv = String(res.data.remote_version);
							var label = /^\d/.test(rv) ? ('Remote Version: v' + rv) : rv;
							$('#tpd-updater-remote-status').empty().append($('<span style="color:#236a7f; font-weight:700;"></span>').text(label));
						}
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Failed to save token.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					showAdminError('Connection error saving GitHub token.');
				}
			});
		});

		$(document).on('click', '#tpd-btn-check-gh-update', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var origHtml = $btn.html();
			$btn.prop('disabled', true);
			$('#tpd-gh-check-spinner').show();
			$('#tpd-gh-check-result').hide();

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					action: 'tpd_admin_check_github_update',
					nonce: adminNonce
				},
				success: function(res) {
					$btn.prop('disabled', false).html(origHtml);
					$('#tpd-gh-check-spinner').hide();
					if (res && res.success && res.data) {
						var isUpdate = res.data.has_update;
						var bg = isUpdate ? '#fef2f2' : '#f0fdf4';
						var border = isUpdate ? '#fecaca' : '#bbf7d0';
						var color = isUpdate ? '#991b1b' : '#166534';
						var icon = isUpdate ? 'fa-arrow-up' : 'fa-circle-check';

						var html = '<div style="background:' + bg + '; border:1px solid ' + border + '; color:' + color + '; padding:12px 14px; border-radius:8px;">';
						html += '<i class="fa-solid ' + icon + '" style="margin-right:8px;"></i><strong>' + res.data.message + '</strong>';
						if (isUpdate) {
							html += '<div style="margin-top:8px;"><a href="' + (typeof tpd_data !== 'undefined' && tpd_data.plugins_url ? tpd_data.plugins_url : '/wp-admin/plugins.php') + '" class="tpd-btn tpd-btn-xs" style="background:#b91c1c; color:#fff; text-decoration:none; display:inline-block; padding:6px 12px; border-radius:6px; font-weight:700;">Go to Plugins to Update</a></div>';
						}
						html += '</div>';

						$('#tpd-gh-check-result').html(html).fadeIn(150);
						var rv2 = String(res.data.remote_version || '');
						var label2 = /^\d/.test(rv2) ? ('Remote: v' + rv2) : rv2;
						$('#tpd-updater-remote-status').empty().append($('<span style="font-weight:700;"></span>').css('color', isUpdate ? '#b91c1c' : '#166534').text(label2));
					} else {
						showAdminError((res && res.data && res.data.message) ? res.data.message : 'Error checking GitHub updates.');
					}
				},
				error: function() {
					$btn.prop('disabled', false).html(origHtml);
					$('#tpd-gh-check-spinner').hide();
					showAdminError('Connection error checking GitHub updates.');
				}
			});
		});
		// Shortcode copy buttons in the Super Admin template use these.
		window.tpdAdminToast = function(m) { showAdminToast($('<span>').text(m).html()); };

		function showAdminToast(msg) {
			var $toast = $('<div class="tpd-admin-toast"><i class="fa-solid fa-circle-check" style="color:#4ade80;"></i> ' + msg + '</div>');
			$('body').append($toast);
			$toast.css({
				position: 'fixed',
				bottom: '24px',
				right: '24px',
				background: '#1e5d6f',
				color: '#ffffff',
				padding: '12px 20px',
				borderRadius: '10px',
				boxShadow: '0 10px 25px rgba(0,0,0,0.25)',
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
	});

})(jQuery);
