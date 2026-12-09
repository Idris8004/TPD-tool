<?php
/**
 * Full Supplier Directory Archive Template (Without Header or Footer)
 * Renders Breadcrumb + Sort List By bar, Left Sticky Filters Sidebar,
 * Stacked Supplier Archive Cards (via templates/supplier/archive-card.php),
 * and Load More pagination. Supports Hero Search Bar query params (?location=, ?style=, ?destination=, ?type=, ?q=).
 *
 * Expects optional $tpd_supp_dir_args array.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dargs           = isset( $tpd_supp_dir_args ) && is_array( $tpd_supp_dir_args ) ? $tpd_supp_dir_args : array();
$per_page        = ! empty( $dargs['per_page'] ) ? max( 1, absint( $dargs['per_page'] ) ) : 10;
$show_breadcrumb = ! isset( $dargs['show_breadcrumb'] ) || 'no' !== $dargs['show_breadcrumb'];
$show_sort       = ! isset( $dargs['show_sort'] ) || 'no' !== $dargs['show_sort'];
$show_filters    = ! isset( $dargs['show_filters'] ) || 'no' !== $dargs['show_filters'];
$profile_base    = ! empty( $dargs['profile_base_url'] ) ? trim( (string) $dargs['profile_base_url'] ) : '';
$excerpt_words   = isset( $dargs['excerpt_words'] ) ? max( 8, absint( $dargs['excerpt_words'] ) ) : 24;
$show_socials    = ! isset( $dargs['show_socials'] ) || 'no' !== $dargs['show_socials'];
$accent_color    = ! empty( $dargs['accent_color'] ) ? sanitize_hex_color( $dargs['accent_color'] ) : '#00808d';
$accent_color    = $accent_color ?: '#00808d';

// Fetch all published supplier_listing CPT posts and sort Premium -> Standard -> Basic -> Title
$supplier_posts = get_posts( array(
	'post_type'      => 'supplier_listing',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
) );

usort( $supplier_posts, function( $a, $b ) {
	$weights = array( 'premium' => 3, 'standard' => 2, 'basic' => 1 );
	$atier   = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_listing_tier( $a->ID ) : 'basic';
	$btier   = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_listing_tier( $b->ID ) : 'basic';
	$aw      = $weights[ $atier ] ?? 1;
	$bw      = $weights[ $btier ] ?? 1;
	if ( $aw === $bw ) {
		return strcasecmp( $a->post_title, $b->post_title );
	}
	return ( $aw > $bw ) ? -1 : 1;
} );

// Build curated filter dropdown options
$type_opts  = ( class_exists( 'TPD_Tool_Settings' ) && method_exists( 'TPD_Tool_Settings', 'get_supplier_types_list' ) ) ? TPD_Tool_Settings::get_supplier_types_list() : array();
$dest_opts  = ( class_exists( 'TPD_Tool_Settings' ) && method_exists( 'TPD_Tool_Settings', 'get_all_destinations_flat' ) ) ? TPD_Tool_Settings::get_all_destinations_flat() : array();
$style_opts = ( class_exists( 'TPD_Tool_Settings' ) && method_exists( 'TPD_Tool_Settings', 'get_travel_styles_list' ) ) ? TPD_Tool_Settings::get_travel_styles_list() : array();

foreach ( $supplier_posts as $sp ) {
	$st = wp_get_object_terms( $sp->ID, 'supplier_type', array( 'fields' => 'names' ) );
	if ( ! is_wp_error( $st ) && is_array( $st ) ) {
		foreach ( $st as $tn ) {
			if ( $tn && ! in_array( $tn, $type_opts, true ) ) {
				$type_opts[] = $tn;
			}
		}
	}
}
sort( $type_opts, SORT_NATURAL | SORT_FLAG_CASE );

// Pre-populate filters from URL query args or current Taxonomy Archive term (Elementor Theme Builder)
$q_type   = isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : ( isset( $_GET['supplier_type'] ) ? sanitize_text_field( wp_unslash( $_GET['supplier_type'] ) ) : '' );
$q_loc    = isset( $_GET['location'] ) ? sanitize_text_field( wp_unslash( $_GET['location'] ) ) : ( isset( $_GET['country'] ) ? sanitize_text_field( wp_unslash( $_GET['country'] ) ) : '' );
$q_dest   = isset( $_GET['destination'] ) ? sanitize_text_field( wp_unslash( $_GET['destination'] ) ) : '';
$q_style  = isset( $_GET['style'] ) ? sanitize_text_field( wp_unslash( $_GET['style'] ) ) : '';
$q_search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';

if ( is_tax( array( 'supplier_type', 'travel_destination', 'travel_style', 'advisor_country' ) ) ) {
	$queried_term = get_queried_object();
	if ( $queried_term && ! is_wp_error( $queried_term ) && ! empty( $queried_term->name ) ) {
		$term_label = wp_specialchars_decode( $queried_term->name, ENT_QUOTES );
		if ( 'supplier_type' === $queried_term->taxonomy && '' === $q_type ) {
			$q_type = $term_label;
		} elseif ( 'travel_destination' === $queried_term->taxonomy && '' === $q_dest ) {
			$q_dest = $term_label;
		} elseif ( 'travel_style' === $queried_term->taxonomy && '' === $q_style ) {
			$q_style = $term_label;
		} elseif ( 'advisor_country' === $queried_term->taxonomy && '' === $q_loc ) {
			$q_loc = $term_label;
		}
	}
}

$has_url_search = ( '' !== $q_type || '' !== $q_loc || '' !== $q_dest || '' !== $q_style || '' !== $q_search );
$dir_id         = wp_unique_id( 'tpd-supp-dir-' );
?>
<div id="<?php echo esc_attr( $dir_id ); ?>"
     class="tpd-sdir-root"
     data-per-page="<?php echo esc_attr( $per_page ); ?>"
     data-url-type="<?php echo esc_attr( strtolower( $q_type ) ); ?>"
     data-url-dest="<?php echo esc_attr( strtolower( $q_dest ) ); ?>"
     data-url-style="<?php echo esc_attr( strtolower( $q_style ) ); ?>"
     style="--tpd-sdir-accent: <?php echo esc_attr( $accent_color ); ?>;">

	<style>
		.tpd-sdir-root, .tpd-sdir-root * { box-sizing: border-box; }
		.tpd-sdir-root {
			width: 100%;
			background: #ffffff;
			color: #1f2937;
			font-family: 'Poppins', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
			padding: 26px clamp(20px, 6vw, 104px) 52px;
		}
		.tpd-sdir-topbar {
			display: flex;
			align-items: center;
			justify-content: space-between;
			flex-wrap: wrap;
			gap: 14px;
			margin-bottom: 24px;
		}
		.tpd-sdir-breadcrumb {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			font-size: 12px;
			color: #4b5563;
		}
		.tpd-sdir-breadcrumb a {
			color: #374151;
			text-decoration: none;
			display: inline-flex;
			align-items: center;
			gap: 5px;
		}
		.tpd-sdir-breadcrumb a:hover { color: var(--tpd-sdir-accent); }
		.tpd-sdir-breadcrumb .is-current {
			color: var(--tpd-sdir-accent);
			font-weight: 600;
		}
		.tpd-sdir-sort-select {
			min-width: 240px;
			padding: 9px 14px;
			border: 1px solid #e2e8f0;
			border-radius: 6px;
			background: #ffffff;
			font-size: 12.5px;
			font-family: inherit;
			color: #374151;
		}
		.tpd-sdir-active-search {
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
		.tpd-sdir-active-chip {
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
		.tpd-sdir-clear-url {
			margin-left: auto;
			background: transparent;
			border: none;
			color: var(--tpd-sdir-accent);
			font-weight: 700;
			font-size: 12px;
			cursor: pointer;
			text-decoration: underline;
			font-family: inherit;
		}
		.tpd-sdir-layout {
			display: flex;
			align-items: flex-start;
			gap: 36px;
		}
		.tpd-sdir-sidebar {
			width: 240px;
			flex-shrink: 0;
			background: #eef4f5;
			border-radius: 10px;
			padding: 18px 14px;
			position: sticky;
			top: 24px;
		}
		.tpd-sdir-filter-title {
			margin: 0 0 14px;
			font-size: 16px;
			font-weight: 700;
			color: #1f2937;
		}
		.tpd-sdir-field {
			width: 100%;
			margin-bottom: 10px;
			padding: 10px 12px;
			border: 1px solid #e2e8f0;
			border-radius: 6px;
			background: #ffffff;
			font-size: 12.5px;
			font-family: inherit;
			color: #374151;
			outline: none;
		}
		.tpd-sdir-field:focus { border-color: var(--tpd-sdir-accent); }
		.tpd-sdir-filter-btn {
			width: 100%;
			padding: 11px 14px;
			border: 1.5px solid var(--tpd-sdir-accent);
			border-radius: 6px;
			background: #ffffff;
			color: var(--tpd-sdir-accent);
			font-size: 13px;
			font-weight: 700;
			font-family: inherit;
			cursor: pointer;
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 8px;
			margin-top: 4px;
			transition: background 0.16s, color 0.16s;
		}
		.tpd-sdir-filter-btn + .tpd-sdir-filter-btn { margin-top: 8px; }
		.tpd-sdir-filter-btn:hover {
			background: var(--tpd-sdir-accent);
			color: #ffffff;
		}
		.tpd-sdir-results-col {
			flex: 1;
			min-width: 0;
		}
		.tpd-sdir-cards-list {
			border-top: 1px solid #e5e7eb;
		}
		.tpd-sdir-cards-list .tpd-sc-card:first-child { padding-top: 18px; }
		.tpd-sdir-loadmore-wrap {
			text-align: center;
			padding: 28px 0 8px;
		}
		.tpd-sdir-loadmore-btn {
			padding: 11px 42px;
			border: 1.5px solid var(--tpd-sdir-accent);
			border-radius: 6px;
			background: #ffffff;
			color: var(--tpd-sdir-accent);
			font-size: 13.5px;
			font-weight: 700;
			font-family: inherit;
			cursor: pointer;
			transition: background 0.16s, color 0.16s;
		}
		.tpd-sdir-loadmore-btn:hover {
			background: var(--tpd-sdir-accent);
			color: #ffffff;
		}
		.tpd-sdir-empty {
			display: none;
			text-align: center;
			padding: 46px 24px;
			background: #f8fafc;
			border: 1px dashed #cbd5e1;
			border-radius: 12px;
			color: #64748b;
			font-size: 14px;
			margin-top: 16px;
		}
		@media (max-width: 900px) {
			.tpd-sdir-layout { flex-direction: column; }
			.tpd-sdir-sidebar {
				width: 100%;
				position: static;
			}
		}
	</style>

	<?php if ( $show_breadcrumb || $show_sort ) : ?>
		<div class="tpd-sdir-topbar">
			<?php if ( $show_breadcrumb ) : ?>
				<nav class="tpd-sdir-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'tpd-tool' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">
						<i class="fa-solid fa-house" aria-hidden="true"></i>
						<span><?php esc_html_e( 'Home', 'tpd-tool' ); ?></span>
					</a>
					<span aria-hidden="true">&gt;</span>
					<span class="is-current"><?php esc_html_e( 'Supplier Directory', 'tpd-tool' ); ?></span>
				</nav>
			<?php else : ?>
				<div></div>
			<?php endif; ?>

			<?php if ( $show_sort ) : ?>
				<select class="tpd-sdir-sort-select" data-sdir-sort aria-label="<?php esc_attr_e( 'Sort List By', 'tpd-tool' ); ?>">
					<option value="featured"><?php esc_html_e( 'Sort List By (Featured First)', 'tpd-tool' ); ?></option>
					<option value="name_asc"><?php esc_html_e( 'Company Name (A - Z)', 'tpd-tool' ); ?></option>
					<option value="name_desc"><?php esc_html_e( 'Company Name (Z - A)', 'tpd-tool' ); ?></option>
					<option value="newest"><?php esc_html_e( 'Newest Partners', 'tpd-tool' ); ?></option>
				</select>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="tpd-sdir-layout">
		<?php if ( $show_filters ) : ?>
			<aside class="tpd-sdir-sidebar">
				<h3 class="tpd-sdir-filter-title"><?php esc_html_e( 'Filters', 'tpd-tool' ); ?></h3>

				<select class="tpd-sdir-field" data-sfilter="type">
					<option value=""><?php esc_html_e( 'Supplier Type', 'tpd-tool' ); ?></option>
					<?php foreach ( $type_opts as $tp ) : ?>
						<option value="<?php echo esc_attr( strtolower( $tp ) ); ?>" <?php selected( strtolower( $q_type ), strtolower( $tp ) ); ?>><?php echo esc_html( $tp ); ?></option>
					<?php endforeach; ?>
				</select>

				<input type="text" class="tpd-sdir-field" data-sfilter="loc" value="<?php echo esc_attr( $q_loc ); ?>" placeholder="<?php esc_attr_e( 'Location / HQ', 'tpd-tool' ); ?>">

				<select class="tpd-sdir-field" data-sfilter="dest">
					<option value=""><?php esc_html_e( 'Travel Destinations', 'tpd-tool' ); ?></option>
					<?php foreach ( $dest_opts as $dst ) : ?>
						<option value="<?php echo esc_attr( strtolower( $dst ) ); ?>" <?php selected( strtolower( $q_dest ), strtolower( $dst ) ); ?>><?php echo esc_html( $dst ); ?></option>
					<?php endforeach; ?>
				</select>

				<select class="tpd-sdir-field" data-sfilter="style">
					<option value=""><?php esc_html_e( 'Travel Style', 'tpd-tool' ); ?></option>
					<?php foreach ( $style_opts as $sty ) : ?>
						<option value="<?php echo esc_attr( strtolower( $sty ) ); ?>" <?php selected( strtolower( $q_style ), strtolower( $sty ) ); ?>><?php echo esc_html( $sty ); ?></option>
					<?php endforeach; ?>
				</select>

				<input type="text" class="tpd-sdir-field" data-sfilter="name" value="<?php echo esc_attr( $q_search ); ?>" placeholder="<?php esc_attr_e( 'Search by Company Name', 'tpd-tool' ); ?>">

				<button type="button" class="tpd-sdir-filter-btn" data-sdir-reset><?php esc_html_e( 'Reset Filter', 'tpd-tool' ); ?></button>
				<button type="button" class="tpd-sdir-filter-btn" data-sdir-apply>
					<span><?php esc_html_e( 'Search Filter', 'tpd-tool' ); ?></span>
					<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
				</button>
			</aside>
		<?php endif; ?>

		<div class="tpd-sdir-results-col">
			<?php if ( $has_url_search ) : ?>
				<div class="tpd-sdir-active-search" data-sdir-url-banner>
					<span style="font-weight:600;color:#475569;"><?php esc_html_e( 'Active Search:', 'tpd-tool' ); ?></span>
					<?php if ( '' !== $q_loc ) : ?>
						<span class="tpd-sdir-active-chip"><?php esc_html_e( 'Location:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_loc ); ?>&rdquo;</span>
					<?php endif; ?>
					<?php if ( '' !== $q_style ) : ?>
						<span class="tpd-sdir-active-chip"><?php esc_html_e( 'Style:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_style ); ?>&rdquo;</span>
					<?php endif; ?>
					<?php if ( '' !== $q_dest ) : ?>
						<span class="tpd-sdir-active-chip"><?php esc_html_e( 'Destination:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_dest ); ?>&rdquo;</span>
					<?php endif; ?>
					<?php if ( '' !== $q_type ) : ?>
						<span class="tpd-sdir-active-chip"><?php esc_html_e( 'Type:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_type ); ?>&rdquo;</span>
					<?php endif; ?>
					<?php if ( '' !== $q_search ) : ?>
						<span class="tpd-sdir-active-chip"><?php esc_html_e( 'Keyword:', 'tpd-tool' ); ?> &ldquo;<?php echo esc_html( $q_search ); ?>&rdquo;</span>
					<?php endif; ?>
					<button type="button" class="tpd-sdir-clear-url" data-sdir-clear-url><?php esc_html_e( 'Clear Search', 'tpd-tool' ); ?></button>
				</div>
			<?php endif; ?>

			<div class="tpd-sdir-cards-list" data-sdir-list>
				<?php
				foreach ( $supplier_posts as $sp ) {
					$tpd_supp_card_args = array(
						'post_id'          => $sp->ID,
						'profile_base_url' => $profile_base,
						'excerpt_words'    => $excerpt_words,
						'show_socials'     => $show_socials ? 'yes' : 'no',
						'accent_color'     => $accent_color,
					);
					include TPD_TOOL_DIR . 'templates/supplier/archive-card.php';
				}
				?>
			</div>

			<div class="tpd-sdir-empty" data-sdir-empty>
				<?php esc_html_e( 'No Supplier Partners match your selected filters. Try clicking Reset Filter to view all partners.', 'tpd-tool' ); ?>
			</div>

			<div class="tpd-sdir-loadmore-wrap" data-sdir-loadmore-wrap>
				<button type="button" class="tpd-sdir-loadmore-btn" data-sdir-loadmore><?php esc_html_e( 'Load More', 'tpd-tool' ); ?></button>
			</div>
		</div>
	</div>

	<script>
	(function() {
		var root = document.getElementById('<?php echo esc_js( $dir_id ); ?>');
		if (!root) return;

		var perPage      = parseInt(root.getAttribute('data-per-page') || '10', 10);
		var visibleLimit = perPage;
		var listEl       = root.querySelector('[data-sdir-list]');
		var emptyEl      = root.querySelector('[data-sdir-empty]');
		var lmWrap       = root.querySelector('[data-sdir-loadmore-wrap]');
		var lmBtn        = root.querySelector('[data-sdir-loadmore]');
		var sortEl       = root.querySelector('[data-sdir-sort]');
		var urlBanner    = root.querySelector('[data-sdir-url-banner]');
		var urlFilters   = {
			type:  String(root.getAttribute('data-url-type') || '').trim().toLowerCase(),
			dest:  String(root.getAttribute('data-url-dest') || '').trim().toLowerCase(),
			style: String(root.getAttribute('data-url-style') || '').trim().toLowerCase()
		};

		function val(sel) {
			var el = root.querySelector('[data-sfilter="' + sel + '"]');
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
			var cards = Array.prototype.slice.call(listEl.querySelectorAll('.tpd-sc-card'));
			cards.sort(function(a, b) {
				if (mode === 'name_asc') {
					return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
				}
				if (mode === 'name_desc') {
					return (b.getAttribute('data-name') || '').localeCompare(a.getAttribute('data-name') || '');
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

			var fType  = val('type') || urlFilters.type;
			var fLoc   = val('loc');
			var fDest  = val('dest') || urlFilters.dest;
			var fStyle = val('style') || urlFilters.style;
			var fName  = val('name');

			var cards   = Array.prototype.slice.call(listEl.querySelectorAll('.tpd-sc-card'));
			var matched = [];

			cards.forEach(function(card) {
				var ok = true;
				if (fType && !matchesAnyWord(card.getAttribute('data-type'), fType)) ok = false;
				if (ok && fLoc && !matchesAnyWord(card.getAttribute('data-loc'), fLoc)) ok = false;
				if (ok && fDest && !matchesAnyWord(card.getAttribute('data-dest'), fDest)) ok = false;
				if (ok && fStyle && !matchesAnyWord(card.getAttribute('data-style'), fStyle)) ok = false;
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

		root.querySelectorAll('[data-sfilter]').forEach(function(el) {
			el.addEventListener('change', function() {
				var fk = el.getAttribute('data-sfilter');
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

		var applyBtn = root.querySelector('[data-sdir-apply]');
		if (applyBtn) {
			applyBtn.addEventListener('click', function() { visibleLimit = perPage; filterAndPaginate(); });
		}

		function resetAllFilters() {
			root.querySelectorAll('[data-sfilter]').forEach(function(el) { el.value = ''; });
			urlFilters = { type: '', dest: '', style: '' };
			if (urlBanner) urlBanner.style.display = 'none';
			if (sortEl) sortEl.value = 'featured';
			visibleLimit = perPage;
			filterAndPaginate();
		}

		var resetBtn = root.querySelector('[data-sdir-reset]');
		if (resetBtn) {
			resetBtn.addEventListener('click', resetAllFilters);
		}
		var clearUrlBtn = root.querySelector('[data-sdir-clear-url]');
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
<?php
