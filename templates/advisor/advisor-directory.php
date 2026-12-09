<?php
/**
 * Full Advisor Directory Archive Template (Without Header or Footer)
 * Renders Breadcrumb + Sort List By bar, Left Sticky Filters Sidebar,
 * Stacked Single Pro User Cards (via archive-card.php), and Load More pagination.
 *
 * Expects optional $tpd_adv_dir_args array.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dargs           = isset( $tpd_adv_dir_args ) && is_array( $tpd_adv_dir_args ) ? $tpd_adv_dir_args : array();
$per_page        = ! empty( $dargs['per_page'] ) ? max( 1, absint( $dargs['per_page'] ) ) : 10;
$show_breadcrumb = ! isset( $dargs['show_breadcrumb'] ) || 'no' !== $dargs['show_breadcrumb'];
$show_sort       = ! isset( $dargs['show_sort'] ) || 'no' !== $dargs['show_sort'];
$show_filters    = ! isset( $dargs['show_filters'] ) || 'no' !== $dargs['show_filters'];
$location_mode   = ! empty( $dargs['location_mode'] ) ? sanitize_key( $dargs['location_mode'] ) : 'city_country';
$profile_base    = ! empty( $dargs['profile_base_url'] ) ? trim( (string) $dargs['profile_base_url'] ) : '';
$excerpt_words   = isset( $dargs['excerpt_words'] ) ? max( 8, absint( $dargs['excerpt_words'] ) ) : 24;
$show_socials    = ! isset( $dargs['show_socials'] ) || 'no' !== $dargs['show_socials'];
$accent_color    = ! empty( $dargs['accent_color'] ) ? sanitize_hex_color( $dargs['accent_color'] ) : '#00808d';
$accent_color    = $accent_color ?: '#00808d';

// Fetch all published travel_advisor CPT posts and sort Premium -> Standard -> Basic -> Name
$advisor_posts = get_posts( array(
	'post_type'      => 'travel_advisor',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
) );

usort( $advisor_posts, function( $a, $b ) {
	$weights = array( 'premium' => 3, 'standard' => 2, 'basic' => 1 );
	$auid    = (int) get_post_meta( $a->ID, 'tpd_assigned_user', true ) ?: (int) $a->post_author;
	$buid    = (int) get_post_meta( $b->ID, 'tpd_assigned_user', true ) ?: (int) $b->post_author;
	$atier   = ( $auid && function_exists( 'tpd_get_user_tier' ) ) ? tpd_get_user_tier( $auid ) : 'basic';
	$btier   = ( $buid && function_exists( 'tpd_get_user_tier' ) ) ? tpd_get_user_tier( $buid ) : 'basic';
	$aw      = $weights[ $atier ] ?? 1;
	$bw      = $weights[ $btier ] ?? 1;
	if ( $aw === $bw ) {
		return strcasecmp( $a->post_title, $b->post_title );
	}
	return ( $aw > $bw ) ? -1 : 1;
} );

// Build curated filter dropdown options
$form_cfg    = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_form_config() : array();
$countries   = ! empty( $form_cfg['countries'] ) && is_array( $form_cfg['countries'] ) ? $form_cfg['countries'] : array( 'United States', 'Canada', 'United Kingdom', 'Australia' );
$dest_opts   = ( class_exists( 'TPD_Tool_Settings' ) && method_exists( 'TPD_Tool_Settings', 'get_all_destinations_flat' ) ) ? TPD_Tool_Settings::get_all_destinations_flat() : array();
$style_opts  = ( class_exists( 'TPD_Tool_Settings' ) && method_exists( 'TPD_Tool_Settings', 'get_travel_styles_list' ) ) ? TPD_Tool_Settings::get_travel_styles_list() : array();

$supp_posts  = get_posts( array(
	'post_type'      => 'supplier_listing',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
	'orderby'        => 'title',
	'order'          => 'ASC',
	'fields'         => 'ids',
) );
$supp_names  = array();
foreach ( $supp_posts as $sp_id ) {
	$supp_names[] = get_the_title( $sp_id );
}
foreach ( $advisor_posts as $ap ) {
	$c_val = (string) get_post_meta( $ap->ID, 'tpd_country', true );
	if ( $c_val && ! in_array( $c_val, $countries, true ) ) {
		$countries[] = $c_val;
	}
	$ps = (string) get_post_meta( $ap->ID, 'tpd_preferred_suppliers', true );
	foreach ( array_filter( array_map( 'trim', explode( ',', $ps ) ) ) as $sn ) {
		if ( ! in_array( $sn, $supp_names, true ) ) {
			$supp_names[] = $sn;
		}
	}
}
sort( $supp_names, SORT_NATURAL | SORT_FLAG_CASE );

// Pre-populate filters from URL query args or current Taxonomy Archive term (Elementor Theme Builder)
$q_country = isset( $_GET['country'] ) ? sanitize_text_field( wp_unslash( $_GET['country'] ) ) : '';
$q_loc     = isset( $_GET['location'] ) ? sanitize_text_field( wp_unslash( $_GET['location'] ) ) : '';
$q_dest    = isset( $_GET['destination'] ) ? sanitize_text_field( wp_unslash( $_GET['destination'] ) ) : '';
$q_style   = isset( $_GET['style'] ) ? sanitize_text_field( wp_unslash( $_GET['style'] ) ) : '';
$q_supp    = isset( $_GET['supplier'] ) ? sanitize_text_field( wp_unslash( $_GET['supplier'] ) ) : '';
$q_search  = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';

if ( is_tax( array( 'travel_destination', 'travel_style', 'advisor_country' ) ) ) {
	$queried_term = get_queried_object();
	if ( $queried_term && ! is_wp_error( $queried_term ) && ! empty( $queried_term->name ) ) {
		$term_label = wp_specialchars_decode( $queried_term->name, ENT_QUOTES );
		if ( 'travel_destination' === $queried_term->taxonomy && '' === $q_dest ) {
			$q_dest = $term_label;
		} elseif ( 'travel_style' === $queried_term->taxonomy && '' === $q_style ) {
			$q_style = $term_label;
		} elseif ( 'advisor_country' === $queried_term->taxonomy && '' === $q_country ) {
			$q_country = $term_label;
		}
	}
}

$dir_id = wp_unique_id( 'tpd-dir-' );

// Track active URL search query terms (supports both exact dropdown matches and partial typed Hero Search Bar terms).
$has_url_search = ( '' !== $q_country || '' !== $q_loc || '' !== $q_dest || '' !== $q_style || '' !== $q_supp || '' !== $q_search );
?>
<div id="<?php echo esc_attr( $dir_id ); ?>"
     class="tpd-dir-root"
     data-per-page="<?php echo esc_attr( $per_page ); ?>"
     data-url-country="<?php echo esc_attr( strtolower( $q_country ) ); ?>"
     data-url-dest="<?php echo esc_attr( strtolower( $q_dest ) ); ?>"
     data-url-style="<?php echo esc_attr( strtolower( $q_style ) ); ?>"
     data-url-supp="<?php echo esc_attr( strtolower( $q_supp ) ); ?>"
     style="--tpd-dir-accent: <?php echo esc_attr( $accent_color ); ?>;">

	<style>
		.tpd-dir-root, .tpd-dir-root * { box-sizing: border-box; }
		.tpd-dir-root {
			width: 100%;
			background: #ffffff;
			color: #1f2937;
			font-family: 'Poppins', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
			padding: 26px clamp(20px, 6vw, 104px) 52px;
		}
		.tpd-dir-topbar {
			display: flex;
			align-items: center;
			justify-content: space-between;
			flex-wrap: wrap;
			gap: 14px;
			margin-bottom: 24px;
		}
		.tpd-dir-breadcrumb {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			font-size: 12px;
			color: #4b5563;
		}
		.tpd-dir-breadcrumb a {
			color: #374151;
			text-decoration: none;
			display: inline-flex;
			align-items: center;
			gap: 5px;
		}
		.tpd-dir-breadcrumb a:hover { color: var(--tpd-dir-accent); }
		.tpd-dir-breadcrumb .is-current {
			color: var(--tpd-dir-accent);
			font-weight: 600;
		}
		.tpd-dir-sort-select {
			min-width: 240px;
			padding: 9px 14px;
			border: 1px solid #e2e8f0;
			border-radius: 6px;
			background: #ffffff;
			font-size: 12.5px;
			font-family: inherit;
			color: #374151;
		}
		.tpd-dir-active-search {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 8px;
			margin-bottom: 16px;
			padding: 10px 14px;
			background: #f0f9fa;
			border: 1px solid #cce3e6;
			border-radius: 8px;
			font-size: 12.5px;
			color: #1f2937;
		}
		.tpd-dir-active-chip {
			display: inline-flex;
			align-items: center;
			gap: 5px;
			background: #ffffff;
			border: 1px solid #cce3e6;
			border-radius: 999px;
			padding: 3px 10px;
			font-size: 12px;
			color: #00808d;
			font-weight: 600;
		}
		.tpd-dir-clear-url {
			margin-left: auto;
			background: transparent;
			border: none;
			color: var(--tpd-dir-accent);
			font-weight: 700;
			font-size: 12px;
			cursor: pointer;
			text-decoration: underline;
			font-family: inherit;
		}
		.tpd-dir-layout {
			display: grid;
			grid-template-columns: <?php echo $show_filters ? '265px minmax(0, 1fr)' : 'minmax(0, 1fr)'; ?>;
			gap: 32px;
			align-items: start;
		}
		.tpd-dir-sidebar {
			border: 1px solid #e5e7eb;
			border-radius: 10px;
			padding: 18px;
			background: #ffffff;
			box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
			position: sticky;
			top: 20px;
		}
		.tpd-dir-filter-title {
			margin: 0 0 14px;
			font-size: 14px;
			font-weight: 700;
			color: #1f2937;
		}
		.tpd-dir-field {
			width: 100%;
			padding: 9px 12px;
			background: #f1f2f4;
			border: 1px solid #e5e7eb;
			border-radius: 6px;
			font-size: 12px;
			font-family: inherit;
			color: #374151;
			margin-bottom: 10px;
		}
		.tpd-dir-field:focus {
			outline: none;
			border-color: var(--tpd-dir-accent);
			background: #ffffff;
		}
		.tpd-dir-filter-btn {
			width: 100%;
			padding: 8px 12px;
			border: 1px solid var(--tpd-dir-accent);
			border-radius: 4px;
			background: #ffffff;
			color: #1f2937;
			font-size: 11px;
			font-weight: 600;
			letter-spacing: 0.06em;
			text-transform: uppercase;
			cursor: pointer;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 6px;
			margin-top: 6px;
			transition: background-color 0.15s ease, color 0.15s ease;
		}
		.tpd-dir-filter-btn:hover {
			background: var(--tpd-dir-accent);
			color: #ffffff;
		}
		.tpd-dir-results-col .tpd-ac-card:first-child { padding-top: 0; }
		.tpd-dir-empty {
			display: none;
			text-align: center;
			padding: 44px 20px;
			border: 1.5px dashed #cbd5e1;
			border-radius: 10px;
			background: #f8fafc;
			color: #64748b;
			font-size: 13.5px;
		}
		.tpd-dir-loadmore-wrap {
			text-align: center;
			margin-top: 28px;
		}
		.tpd-dir-loadmore-btn {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			padding: 9px 22px;
			border: 1px solid var(--tpd-dir-accent);
			border-radius: 4px;
			background: #ffffff;
			color: #1f2937;
			font-size: 12px;
			font-weight: 600;
			cursor: pointer;
			transition: background-color 0.15s ease, color 0.15s ease;
		}
		.tpd-dir-loadmore-btn:hover {
			background: var(--tpd-dir-accent);
			color: #ffffff;
		}
		@media (max-width: 900px) {
			.tpd-dir-layout { grid-template-columns: 1fr; }
			.tpd-dir-sidebar { position: static; }
		}
	</style>

	<?php if ( $show_breadcrumb || $show_sort ) : ?>
		<div class="tpd-dir-topbar">
			<?php if ( $show_breadcrumb ) : ?>
				<nav class="tpd-dir-breadcrumb" aria-label="Breadcrumb">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">
						<i class="fa-solid fa-house" aria-hidden="true"></i>
						<span><?php esc_html_e( 'Home', 'tpd-tool' ); ?></span>
					</a>
					<span aria-hidden="true">&gt;</span>
					<span class="is-current"><?php esc_html_e( 'Travel Pro Directory', 'tpd-tool' ); ?></span>
				</nav>
			<?php else : ?>
				<div></div>
			<?php endif; ?>

			<?php if ( $show_sort ) : ?>
				<select class="tpd-dir-sort-select" data-dir-sort aria-label="<?php esc_attr_e( 'Sort List By', 'tpd-tool' ); ?>">
					<option value="featured"><?php esc_html_e( 'Sort List By', 'tpd-tool' ); ?></option>
					<option value="name_asc"><?php esc_html_e( 'Name (A - Z)', 'tpd-tool' ); ?></option>
					<option value="name_desc"><?php esc_html_e( 'Name (Z - A)', 'tpd-tool' ); ?></option>
					<option value="rating_desc"><?php esc_html_e( 'Highest Rated', 'tpd-tool' ); ?></option>
					<option value="reviews_desc"><?php esc_html_e( 'Most Reviewed', 'tpd-tool' ); ?></option>
					<option value="newest"><?php esc_html_e( 'Newest Profiles', 'tpd-tool' ); ?></option>
				</select>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="tpd-dir-layout">
		<?php if ( $show_filters ) : ?>
			<aside class="tpd-dir-sidebar">
				<h3 class="tpd-dir-filter-title"><?php esc_html_e( 'Filters', 'tpd-tool' ); ?></h3>

				<select class="tpd-dir-field" data-filter="country">
					<option value=""><?php esc_html_e( 'Pro Country', 'tpd-tool' ); ?></option>
					<?php foreach ( $countries as $cty ) : ?>
						<option value="<?php echo esc_attr( strtolower( $cty ) ); ?>" <?php selected( strtolower( $q_country ), strtolower( $cty ) ); ?>><?php echo esc_html( $cty ); ?></option>
					<?php endforeach; ?>
				</select>

				<input type="text" class="tpd-dir-field" data-filter="loc" value="<?php echo esc_attr( $q_loc ); ?>" placeholder="<?php esc_attr_e( 'Pro Location', 'tpd-tool' ); ?>">

				<select class="tpd-dir-field" data-filter="dest">
					<option value=""><?php esc_html_e( 'Travel Destinations', 'tpd-tool' ); ?></option>
					<?php foreach ( $dest_opts as $dst ) : ?>
						<option value="<?php echo esc_attr( strtolower( $dst ) ); ?>" <?php selected( strtolower( $q_dest ), strtolower( $dst ) ); ?>><?php echo esc_html( $dst ); ?></option>
					<?php endforeach; ?>
				</select>

				<select class="tpd-dir-field" data-filter="style">
					<option value=""><?php esc_html_e( 'Travel Style', 'tpd-tool' ); ?></option>
					<?php foreach ( $style_opts as $sty ) : ?>
						<option value="<?php echo esc_attr( strtolower( $sty ) ); ?>" <?php selected( strtolower( $q_style ), strtolower( $sty ) ); ?>><?php echo esc_html( $sty ); ?></option>
					<?php endforeach; ?>
				</select>

				<select class="tpd-dir-field" data-filter="supp">
					<option value=""><?php esc_html_e( 'Travel Suppliers', 'tpd-tool' ); ?></option>
					<?php foreach ( $supp_names as $snm ) : ?>
						<option value="<?php echo esc_attr( strtolower( $snm ) ); ?>" <?php selected( strtolower( $q_supp ), strtolower( $snm ) ); ?>><?php echo esc_html( $snm ); ?></option>
					<?php endforeach; ?>
				</select>

				<select class="tpd-dir-field" data-filter="rating">
					<option value=""><?php esc_html_e( 'Star Rating', 'tpd-tool' ); ?></option>
					<option value="5"><?php esc_html_e( '5 Stars', 'tpd-tool' ); ?></option>
					<option value="4"><?php esc_html_e( '4+ Stars', 'tpd-tool' ); ?></option>
					<option value="3"><?php esc_html_e( '3+ Stars', 'tpd-tool' ); ?></option>
				</select>

				<input type="text" class="tpd-dir-field" data-filter="name" value="<?php echo esc_attr( $q_search ); ?>" placeholder="<?php esc_attr_e( 'Search by Pro Name', 'tpd-tool' ); ?>">

				<button type="button" class="tpd-dir-filter-btn" data-dir-reset><?php esc_html_e( 'Reset Filter', 'tpd-tool' ); ?></button>
				<button type="button" class="tpd-dir-filter-btn" data-dir-apply>
					<span><?php esc_html_e( 'Search Filter', 'tpd-tool' ); ?></span>
					<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
				</button>
			</aside>
		<?php endif; ?>

		<div class="tpd-dir-results-col">
			<?php if ( $has_url_search ) : ?>
				<div class="tpd-dir-active-search" data-dir-url-banner>
					<span style="font-weight:600;color:#475569;"><?php esc_html_e( 'Active Search:', 'tpd-tool' ); ?></span>
					<?php if ( '' !== $q_loc ) : ?>
						<span class="tpd-dir-active-chip"><?php esc_html_e( 'Location:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_loc ); ?>&rdquo;</span>
					<?php endif; ?>
					<?php if ( '' !== $q_style ) : ?>
						<span class="tpd-dir-active-chip"><?php esc_html_e( 'Style:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_style ); ?>&rdquo;</span>
					<?php endif; ?>
					<?php if ( '' !== $q_dest ) : ?>
						<span class="tpd-dir-active-chip"><?php esc_html_e( 'Destination:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_dest ); ?>&rdquo;</span>
					<?php endif; ?>
					<?php if ( '' !== $q_country ) : ?>
						<span class="tpd-dir-active-chip"><?php esc_html_e( 'Country:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_country ); ?>&rdquo;</span>
					<?php endif; ?>
					<?php if ( '' !== $q_supp ) : ?>
						<span class="tpd-dir-active-chip"><?php esc_html_e( 'Supplier:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_supp ); ?>&rdquo;</span>
					<?php endif; ?>
					<?php if ( '' !== $q_search ) : ?>
						<span class="tpd-dir-active-chip"><?php esc_html_e( 'Keyword:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_search ); ?>&rdquo;</span>
					<?php endif; ?>
					<button type="button" class="tpd-dir-clear-url" data-dir-clear-url><?php esc_html_e( 'Clear Search', 'tpd-tool' ); ?></button>
				</div>
			<?php endif; ?>
			<div class="tpd-dir-cards-list" data-dir-list>
				<?php
				foreach ( $advisor_posts as $ap ) {
					$tpd_adv_card_args = array(
						'post_id'          => $ap->ID,
						'location_mode'    => $location_mode,
						'profile_base_url' => $profile_base,
						'excerpt_words'    => $excerpt_words,
						'show_socials'     => $show_socials ? 'yes' : 'no',
						'accent_color'     => $accent_color,
					);
					include TPD_TOOL_DIR . 'templates/advisor/archive-card.php';
				}
				?>
			</div>

			<div class="tpd-dir-empty" data-dir-empty>
				<strong><?php esc_html_e( 'No matching travel advisors found.', 'tpd-tool' ); ?></strong>
				<p style="margin:6px 0 0;"><?php esc_html_e( 'Try clearing or broadening your search filters.', 'tpd-tool' ); ?></p>
			</div>

			<div class="tpd-dir-loadmore-wrap" data-dir-loadmore-wrap style="display:none;">
				<button type="button" class="tpd-dir-loadmore-btn" data-dir-loadmore>
					<i class="fa-solid fa-rotate" aria-hidden="true"></i>
					<span><?php esc_html_e( 'Load More', 'tpd-tool' ); ?></span>
				</button>
			</div>
		</div>
	</div>

	<script>
	(function() {
		var root = document.getElementById('<?php echo esc_js( $dir_id ); ?>');
		if (!root) return;

		var perPage  = parseInt(root.getAttribute('data-per-page') || '10', 10);
		var visibleLimit = perPage;
		var listEl   = root.querySelector('[data-dir-list]');
		var emptyEl  = root.querySelector('[data-dir-empty]');
		var lmWrap   = root.querySelector('[data-dir-loadmore-wrap]');
		var lmBtn    = root.querySelector('[data-dir-loadmore]');
		var sortEl   = root.querySelector('[data-dir-sort]');
		var urlBanner = root.querySelector('[data-dir-url-banner]');
		var urlFilters = {
			country: String(root.getAttribute('data-url-country') || '').trim().toLowerCase(),
			dest:    String(root.getAttribute('data-url-dest') || '').trim().toLowerCase(),
			style:   String(root.getAttribute('data-url-style') || '').trim().toLowerCase(),
			supp:    String(root.getAttribute('data-url-supp') || '').trim().toLowerCase()
		};

		function val(sel) {
			var el = root.querySelector('[data-filter="' + sel + '"]');
			return el ? String(el.value || '').trim().toLowerCase() : '';
		}

		function matchesAnyWord(haystack, needle) {
			if (!needle) return true;
			haystack = String(haystack || '').toLowerCase().replace(/[-_]+/g, ' ');
			needle   = String(needle || '').toLowerCase().replace(/[-_]+/g, ' ').trim();
			if (!needle) return true;
			if (haystack.indexOf(needle) !== -1) return true;
			var parts = needle.split(/\s+/).filter(Boolean);
			if (parts.length <= 1) return false;
			return parts.every(function(w) { return haystack.indexOf(w) !== -1; });
		}

		function applySort() {
			if (!listEl || !sortEl) return;
			var mode  = sortEl.value || 'featured';
			var cards = Array.prototype.slice.call(listEl.querySelectorAll('.tpd-ac-card'));
			cards.sort(function(a, b) {
				if (mode === 'name_asc') {
					return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
				}
				if (mode === 'name_desc') {
					return (b.getAttribute('data-name') || '').localeCompare(a.getAttribute('data-name') || '');
				}
				if (mode === 'rating_desc') {
					return parseFloat(b.getAttribute('data-rating') || '0') - parseFloat(a.getAttribute('data-rating') || '0');
				}
				if (mode === 'reviews_desc') {
					return parseInt(b.getAttribute('data-reviews') || '0', 10) - parseInt(a.getAttribute('data-reviews') || '0', 10);
				}
				if (mode === 'newest') {
					return parseInt(b.getAttribute('data-date') || '0', 10) - parseInt(a.getAttribute('data-date') || '0', 10);
				}
				var ta = parseInt(a.getAttribute('data-tier') || '1', 10);
				var tb = parseInt(b.getAttribute('data-tier') || '1', 10);
				if (ta !== tb) return tb - ta;
				return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
			});
			cards.forEach(function(c) { listEl.appendChild(c); });
		}

		function filterAndPaginate() {
			if (!listEl) return;
			applySort();

			var fCountry = val('country') || urlFilters.country;
			var fLoc     = val('loc');
			var fDest    = val('dest') || urlFilters.dest;
			var fStyle   = val('style') || urlFilters.style;
			var fSupp    = val('supp') || urlFilters.supp;
			var fRating  = parseFloat(val('rating') || '0');
			var fName    = val('name');

			var cards   = Array.prototype.slice.call(listEl.querySelectorAll('.tpd-ac-card'));
			var matched = [];

			cards.forEach(function(card) {
				var ok = true;
				if (fCountry && !matchesAnyWord(card.getAttribute('data-country'), fCountry)) ok = false;
				if (ok && fLoc && !matchesAnyWord(card.getAttribute('data-loc'), fLoc)) ok = false;
				if (ok && fDest && !matchesAnyWord(card.getAttribute('data-dest'), fDest)) ok = false;
				if (ok && fStyle && !matchesAnyWord(card.getAttribute('data-style'), fStyle)) ok = false;
				if (ok && fSupp && !matchesAnyWord(card.getAttribute('data-supp'), fSupp)) ok = false;
				if (ok && fRating > 0 && parseFloat(card.getAttribute('data-rating') || '0') < fRating) ok = false;
				if (ok && fName) {
					var hay = (card.getAttribute('data-name') || '') + ' ' + (card.textContent || '').toLowerCase();
					if (!matchesAnyWord(hay, fName)) ok = false;
				}
				if (ok) {
					matched.push(card);
				} else {
					card.style.display = 'none';
				}
			});

			matched.forEach(function(card, idx) {
				card.style.display = (idx < visibleLimit) ? 'flex' : 'none';
			});

			if (emptyEl) emptyEl.style.display = matched.length ? 'none' : 'block';
			if (lmWrap) lmWrap.style.display = (matched.length > visibleLimit) ? 'block' : 'none';
		}

		root.querySelectorAll('[data-filter]').forEach(function(el) {
			el.addEventListener('change', function() {
				var fk = el.getAttribute('data-filter');
				if (fk && Object.prototype.hasOwnProperty.call(urlFilters, fk)) {
					urlFilters[fk] = '';
				}
				visibleLimit = perPage;
				filterAndPaginate();
			});
			if (el.tagName === 'INPUT') {
				el.addEventListener('input', function() { visibleLimit = perPage; filterAndPaginate(); });
			}
		});
		if (sortEl) {
			sortEl.addEventListener('change', function() { visibleLimit = perPage; filterAndPaginate(); });
		}

		var applyBtn = root.querySelector('[data-dir-apply]');
		if (applyBtn) {
			applyBtn.addEventListener('click', function() { visibleLimit = perPage; filterAndPaginate(); });
		}

		function resetAllFilters() {
			root.querySelectorAll('[data-filter]').forEach(function(el) { el.value = ''; });
			urlFilters = { country: '', dest: '', style: '', supp: '' };
			if (urlBanner) urlBanner.style.display = 'none';
			if (sortEl) sortEl.value = 'featured';
			visibleLimit = perPage;
			filterAndPaginate();
		}

		var resetBtn = root.querySelector('[data-dir-reset]');
		if (resetBtn) {
			resetBtn.addEventListener('click', resetAllFilters);
		}
		var clearUrlBtn = root.querySelector('[data-dir-clear-url]');
		if (clearUrlBtn) {
			clearUrlBtn.addEventListener('click', resetAllFilters);
		}

		if (lmBtn) {
			lmBtn.addEventListener('click', function() {
				visibleLimit += perPage;
				filterAndPaginate();
			});
		}

		filterAndPaginate();
	})();
	</script>
</div>
