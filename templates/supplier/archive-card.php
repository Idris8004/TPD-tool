<?php
/**
 * Single Supplier Archive Card Template (No Header / No Footer)
 * Used by [tpd_supplier_card], TPD_Elementor_Supplier_Directory,
 * and custom Elementor Supplier Loop / Directory pages.
 *
 * Expects optional $tpd_supp_card_args array.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cargs         = isset( $tpd_supp_card_args ) && is_array( $tpd_supp_card_args ) ? $tpd_supp_card_args : array();
$card_post_id  = ! empty( $cargs['post_id'] ) ? absint( $cargs['post_id'] ) : get_the_ID();
$profile_base  = ! empty( $cargs['profile_base_url'] ) ? trim( (string) $cargs['profile_base_url'] ) : '';
$excerpt_words = isset( $cargs['excerpt_words'] ) ? max( 8, absint( $cargs['excerpt_words'] ) ) : 24;
$show_socials  = ! isset( $cargs['show_socials'] ) || 'no' !== $cargs['show_socials'];
$accent_color  = ! empty( $cargs['accent_color'] ) ? sanitize_hex_color( $cargs['accent_color'] ) : '#00808d';
$accent_color  = $accent_color ?: '#00808d';

$supp_post = $card_post_id ? get_post( $card_post_id ) : null;
if ( ! $supp_post || 'supplier_listing' !== $supp_post->post_type ) {
	return;
}

$supp_uid = (int) get_post_meta( $card_post_id, 'tpd_assigned_user', true ) ?: (int) $supp_post->post_author;
$get_meta = function( $key ) use ( $card_post_id ) {
	$v = get_post_meta( $card_post_id, $key, true );
	return ( '' !== $v && null !== $v ) ? (string) $v : '';
};

$company_name = $get_meta( 'tpd_company_name' ) ?: $supp_post->post_title;
$tagline      = $get_meta( 'tpd_tagline' );
$hq_val       = $get_meta( 'tpd_headquarters' );
$country_val  = $get_meta( 'tpd_country_of_residence' ) ?: $get_meta( 'tpd_country' );
$public_loc   = trim( implode( ', ', array_filter( array_unique( array( $hq_val, $country_val ) ) ) ) );

$logo_url    = $get_meta( 'tpd_logo_url' );
$banner_url  = $get_meta( 'tpd_banner_url' );
$thumb_url   = $logo_url ?: $banner_url;
$is_logo     = '' !== $logo_url;

$booking_url = $get_meta( 'tpd_booking_portal_url' );
$promo_title = $get_meta( 'tpd_promo_title' );

$profile_url = get_permalink( $card_post_id );
if ( '' !== $profile_base ) {
	$profile_url = add_query_arg( 'supplier_id', $card_post_id, esc_url_raw( $profile_base ) );
}

// Taxonomies
$type_term_objs  = wp_get_object_terms( $card_post_id, 'supplier_type' );
$dest_term_objs  = wp_get_object_terms( $card_post_id, 'travel_destination' );
$style_term_objs = wp_get_object_terms( $card_post_id, 'travel_style' );
$type_term_objs  = is_wp_error( $type_term_objs ) ? array() : (array) $type_term_objs;
$dest_term_objs  = is_wp_error( $dest_term_objs ) ? array() : (array) $dest_term_objs;
$style_term_objs = is_wp_error( $style_term_objs ) ? array() : (array) $style_term_objs;

$type_terms       = array_map( function( $t ) { return wp_specialchars_decode( $t->name, ENT_QUOTES ); }, $type_term_objs );
$dest_terms       = array_map( function( $t ) { return wp_specialchars_decode( $t->name, ENT_QUOTES ); }, $dest_term_objs );
$style_terms      = array_map( function( $t ) { return wp_specialchars_decode( $t->name, ENT_QUOTES ); }, $style_term_objs );
$type_filter_str  = implode( ', ', array_merge( $type_terms, wp_list_pluck( $type_term_objs, 'slug' ) ) );
$dest_filter_str  = implode( ', ', array_merge( $dest_terms, wp_list_pluck( $dest_term_objs, 'slug' ) ) );
$style_filter_str = implode( ', ', array_merge( $style_terms, wp_list_pluck( $style_term_objs, 'slug' ) ) );

// Tier & Featured status
$supp_tier = 'basic';
if ( class_exists( 'TPD_Tool_Tiers' ) ) {
	$supp_tier = TPD_Tool_Tiers::get_listing_tier( $card_post_id );
} elseif ( function_exists( 'tpd_is_listing_enhanced' ) && tpd_is_listing_enhanced( $card_post_id ) ) {
	$supp_tier = 'standard';
}
$tier_weights = array( 'premium' => 3, 'standard' => 2, 'basic' => 1 );
$t_weight     = $tier_weights[ $supp_tier ] ?? 1;
$is_featured  = ( 'yes' === strtolower( $get_meta( 'tpd_featured_supplier' ) ) || 'premium' === $supp_tier );

$raw_desc     = wp_strip_all_tags( (string) $supp_post->post_content );
$desc_trimmed = $raw_desc ? wp_trim_words( $raw_desc, $excerpt_words, '' ) : '';

$socials = array(
	'facebook'  => array( 'url' => $get_meta( 'tpd_social_facebook' ),  'icon' => 'fa-brands fa-facebook-f',  'label' => 'Facebook' ),
	'youtube'   => array( 'url' => $get_meta( 'tpd_social_youtube' ),   'icon' => 'fa-brands fa-youtube',     'label' => 'YouTube' ),
	'instagram' => array( 'url' => $get_meta( 'tpd_social_instagram' ), 'icon' => 'fa-brands fa-instagram',   'label' => 'Instagram' ),
	'linkedin'  => array( 'url' => $get_meta( 'tpd_social_linkedin' ),  'icon' => 'fa-brands fa-linkedin-in', 'label' => 'LinkedIn' ),
);

static $tpd_supp_card_assets_printed = false;
if ( ! $tpd_supp_card_assets_printed ) :
	$tpd_supp_card_assets_printed = true;
	?>
	<style>
		.tpd-sc-card, .tpd-sc-card * { box-sizing: border-box; }
		.tpd-sc-card {
			--tpd-sc-accent: <?php echo esc_attr( $accent_color ); ?>;
			display: flex;
			align-items: flex-start;
			gap: 24px;
			padding: 24px 0;
			border-bottom: 1px solid #e5e7eb;
			background: #ffffff;
			font-family: 'Poppins', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
		}
		.tpd-sc-left {
			width: 170px;
			flex-shrink: 0;
			display: flex;
			flex-direction: column;
			align-items: center;
			gap: 8px;
		}
		.tpd-sc-thumb {
			width: 170px;
			height: 132px;
			border-radius: 12px;
			overflow: hidden;
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 10px;
			box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
		}
		.tpd-sc-thumb img {
			width: 100%;
			height: 100%;
			object-fit: cover;
			border-radius: 8px;
			display: block;
		}
		.tpd-sc-thumb.is-logo {
			background: #ffffff;
			padding: 14px;
		}
		.tpd-sc-thumb.is-logo img {
			object-fit: contain;
			border-radius: 0;
		}
		.tpd-sc-thumb-empty {
			color: #cbd5e1;
			font-size: 38px;
		}
		.tpd-sc-tier-badge {
			display: inline-flex;
			align-items: center;
			gap: 5px;
			padding: 3px 10px;
			border-radius: 999px;
			font-size: 11px;
			font-weight: 700;
			letter-spacing: 0.02em;
			background: #f1f5f9;
			color: #475569;
		}
		.tpd-sc-tier-badge.is-premium {
			background: #fef3c7;
			color: #92400e;
		}
		.tpd-sc-tier-badge.is-standard {
			background: #e6f4f5;
			color: var(--tpd-sc-accent);
		}
		.tpd-sc-body {
			flex: 1;
			min-width: 0;
		}
		.tpd-sc-head {
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
			gap: 16px;
			flex-wrap: wrap;
		}
		.tpd-sc-name {
			margin: 0 0 3px;
			font-size: 20px;
			font-weight: 700;
			color: #1f2937;
			line-height: 1.25;
		}
		.tpd-sc-name a {
			color: inherit;
			text-decoration: none;
		}
		.tpd-sc-name a:hover {
			color: var(--tpd-sc-accent);
		}
		.tpd-sc-tagline {
			margin: 0 0 6px;
			font-size: 13.5px;
			font-weight: 600;
			color: #0f766e;
		}
		.tpd-sc-loc {
			margin: 0 0 10px;
			font-size: 13px;
			color: #475569;
			display: flex;
			align-items: center;
			gap: 6px;
		}
		.tpd-sc-loc i {
			color: var(--tpd-sc-accent);
		}
		.tpd-sc-socials {
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.tpd-sc-soc-link {
			width: 30px;
			height: 30px;
			border-radius: 50%;
			border: 1px solid #d1d5db;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			color: #475569;
			font-size: 12px;
			text-decoration: none;
			transition: border-color 0.16s, color 0.16s;
		}
		.tpd-sc-soc-link:hover {
			border-color: var(--tpd-sc-accent);
			color: var(--tpd-sc-accent);
		}
		.tpd-sc-pills {
			display: flex;
			flex-wrap: wrap;
			gap: 6px;
			margin: 0 0 10px;
		}
		.tpd-sc-pill {
			display: inline-block;
			padding: 3px 9px;
			border-radius: 999px;
			font-size: 11.5px;
			font-weight: 600;
			background: #f0f9fa;
			border: 1px solid #cce3e6;
			color: var(--tpd-sc-accent);
		}
		.tpd-sc-pill.is-type {
			background: #eef2ff;
			border-color: #c7d2fe;
			color: #3730a3;
		}
		.tpd-sc-excerpt {
			margin: 0 0 12px;
			font-size: 13.5px;
			color: #4b5563;
			line-height: 1.6;
		}
		.tpd-sc-promo {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			margin-bottom: 12px;
			padding: 6px 12px;
			border-radius: 8px;
			background: #fbf5ef;
			border: 1px solid #ecd6c1;
			color: #8a4f31;
			font-size: 12.5px;
			font-weight: 600;
		}
		.tpd-sc-actions {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 10px;
		}
		.tpd-sc-btn-primary {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			padding: 8px 18px;
			border-radius: 6px;
			background: var(--tpd-sc-accent);
			color: #ffffff;
			font-size: 12.5px;
			font-weight: 700;
			text-decoration: none;
			letter-spacing: 0.02em;
			transition: opacity 0.16s;
		}
		.tpd-sc-btn-primary:hover {
			opacity: 0.9;
			color: #ffffff;
		}
		.tpd-sc-btn-outline {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			padding: 7px 16px;
			border-radius: 6px;
			border: 1.5px solid var(--tpd-sc-accent);
			color: var(--tpd-sc-accent);
			background: #ffffff;
			font-size: 12.5px;
			font-weight: 700;
			text-decoration: none;
		}
		.tpd-sc-btn-outline:hover {
			background: #f0f9fa;
		}
		@media (max-width: 640px) {
			.tpd-sc-card {
				flex-direction: column;
				gap: 14px;
			}
			.tpd-sc-left,
			.tpd-sc-thumb {
				width: 100%;
			}
			.tpd-sc-thumb {
				max-width: 240px;
			}
		}
	</style>
<?php endif; ?>

<article class="tpd-sc-card"
         style="--tpd-sc-accent: <?php echo esc_attr( $accent_color ); ?>;"
         data-post-id="<?php echo esc_attr( $card_post_id ); ?>"
         data-name="<?php echo esc_attr( strtolower( $company_name ) ); ?>"
         data-country="<?php echo esc_attr( strtolower( $country_val ) ); ?>"
         data-loc="<?php echo esc_attr( strtolower( $public_loc ) ); ?>"
         data-type="<?php echo esc_attr( strtolower( $type_filter_str ) ); ?>"
         data-dest="<?php echo esc_attr( strtolower( $dest_filter_str ) ); ?>"
         data-style="<?php echo esc_attr( strtolower( $style_filter_str ) ); ?>"
         data-tier="<?php echo esc_attr( $t_weight ); ?>"
         data-featured="<?php echo $is_featured ? '1' : '0'; ?>"
         data-date="<?php echo esc_attr( strtotime( $supp_post->post_date ) ); ?>">

	<div class="tpd-sc-left">
		<a href="<?php echo esc_url( $profile_url ); ?>" class="tpd-sc-thumb <?php echo $is_logo ? 'is-logo' : ''; ?>">
			<?php if ( $thumb_url ) : ?>
				<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $company_name ); ?>">
			<?php else : ?>
				<i class="fa-regular fa-building tpd-sc-thumb-empty" aria-hidden="true"></i>
			<?php endif; ?>
		</a>
		<?php if ( 'premium' === $supp_tier ) : ?>
			<span class="tpd-sc-tier-badge is-premium"><i class="fa-solid fa-crown" aria-hidden="true"></i> <?php esc_html_e( 'Featured Partner', 'tpd-tool' ); ?></span>
		<?php elseif ( 'standard' === $supp_tier ) : ?>
			<span class="tpd-sc-tier-badge is-standard"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php esc_html_e( 'Enhanced Partner', 'tpd-tool' ); ?></span>
		<?php endif; ?>
	</div>

	<div class="tpd-sc-body">
		<div class="tpd-sc-head">
			<div>
				<h3 class="tpd-sc-name">
					<a href="<?php echo esc_url( $profile_url ); ?>"><?php echo esc_html( $company_name ); ?></a>
				</h3>
				<?php if ( '' !== $tagline ) : ?>
					<p class="tpd-sc-tagline"><?php echo esc_html( $tagline ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $public_loc ) : ?>
					<p class="tpd-sc-loc">
						<i class="fa-solid fa-location-dot" aria-hidden="true"></i>
						<span><?php echo esc_html( $public_loc ); ?></span>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( $show_socials ) : ?>
				<div class="tpd-sc-socials">
					<?php foreach ( $socials as $soc ) : ?>
						<?php if ( ! empty( $soc['url'] ) ) : ?>
							<a href="<?php echo esc_url( $soc['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="tpd-sc-soc-link" aria-label="<?php echo esc_attr( $soc['label'] ); ?>">
								<i class="<?php echo esc_attr( $soc['icon'] ); ?>" aria-hidden="true"></i>
							</a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php
		$display_types  = array_slice( $type_terms, 0, 3 );
		$display_styles = array_slice( $style_terms, 0, 3 );
		$display_dests  = array_slice( $dest_terms, 0, 3 );
		if ( ! empty( $display_types ) || ! empty( $display_styles ) || ! empty( $display_dests ) ) :
			?>
			<div class="tpd-sc-pills">
				<?php foreach ( $display_types as $t_name ) : ?>
					<span class="tpd-sc-pill is-type"><?php echo esc_html( $t_name ); ?></span>
				<?php endforeach; ?>
				<?php foreach ( $display_styles as $s_name ) : ?>
					<span class="tpd-sc-pill"><?php echo esc_html( $s_name ); ?></span>
				<?php endforeach; ?>
				<?php foreach ( $display_dests as $d_name ) : ?>
					<span class="tpd-sc-pill"><?php echo esc_html( $d_name ); ?></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $desc_trimmed ) : ?>
			<p class="tpd-sc-excerpt">
				<?php echo esc_html( $desc_trimmed ); ?>...
				<a href="<?php echo esc_url( $profile_url ); ?>" style="color:var(--tpd-sc-accent);font-weight:600;text-decoration:none;"><?php esc_html_e( 'View Partner', 'tpd-tool' ); ?></a>
			</p>
		<?php endif; ?>

		<?php if ( '' !== $promo_title ) : ?>
			<div>
				<span class="tpd-sc-promo"><i class="fa-solid fa-gift" aria-hidden="true"></i> <?php echo esc_html( $promo_title ); ?></span>
			</div>
		<?php endif; ?>

		<div class="tpd-sc-actions">
			<a href="<?php echo esc_url( $profile_url ); ?>" class="tpd-sc-btn-primary">
				<span><?php esc_html_e( 'View Supplier Showcase', 'tpd-tool' ); ?></span>
				<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
			</a>
			<?php if ( '' !== $booking_url ) : ?>
				<a href="<?php echo esc_url( $booking_url ); ?>" target="_blank" rel="noopener noreferrer" class="tpd-sc-btn-outline">
					<i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
					<span><?php esc_html_e( 'Booking Portal', 'tpd-tool' ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</div>
</article>
<?php
