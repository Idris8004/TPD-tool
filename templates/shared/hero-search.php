<?php
/**
 * Hero Directory Search Bar Template (No Header / No Footer)
 * Renders the translucent horizontal 3-input search bar (Pro Location, Travel Style, Travel Destination + SEARCH button)
 * with plain typing text inputs (no dropdowns) that redirect to any configured Archive page via query params.
 *
 * Expects optional $tpd_hero_search_args array.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$hargs = isset( $tpd_hero_search_args ) && is_array( $tpd_hero_search_args ) ? $tpd_hero_search_args : array();

$default_archive = get_post_type_archive_link( 'travel_advisor' );
if ( ! $default_archive ) {
	$default_archive = home_url( '/advisors/' );
}

$target_url  = ! empty( $hargs['target_url'] ) ? trim( (string) $hargs['target_url'] ) : $default_archive;
$ph_location = isset( $hargs['placeholder_location'] ) && '' !== $hargs['placeholder_location'] ? $hargs['placeholder_location'] : __( 'Pro Location', 'tpd-tool' );
$ph_style    = isset( $hargs['placeholder_style'] ) && '' !== $hargs['placeholder_style'] ? $hargs['placeholder_style'] : __( 'Travel Style', 'tpd-tool' );
$ph_dest     = isset( $hargs['placeholder_destination'] ) && '' !== $hargs['placeholder_destination'] ? $hargs['placeholder_destination'] : __( 'Travel Destination', 'tpd-tool' );
$param_loc   = ! empty( $hargs['param_location'] ) ? sanitize_key( $hargs['param_location'] ) : 'location';
$param_style = ! empty( $hargs['param_style'] ) ? sanitize_key( $hargs['param_style'] ) : 'style';
$param_dest  = ! empty( $hargs['param_destination'] ) ? sanitize_key( $hargs['param_destination'] ) : 'destination';
$button_text = isset( $hargs['button_text'] ) && '' !== $hargs['button_text'] ? $hargs['button_text'] : __( 'SEARCH', 'tpd-tool' );

$accent_color  = ! empty( $hargs['accent_color'] ) ? sanitize_hex_color( $hargs['accent_color'] ) : '#00808d';
$accent_color  = $accent_color ?: '#00808d';
$bar_bg        = ! empty( $hargs['bar_bg'] ) ? trim( (string) $hargs['bar_bg'] ) : 'rgba(164, 180, 196, 0.56)';
$max_width     = ! empty( $hargs['max_width'] ) ? absint( $hargs['max_width'] ) : 1080;
$input_height  = ! empty( $hargs['input_height'] ) ? max( 36, min( 72, absint( $hargs['input_height'] ) ) ) : 44;
$border_radius = isset( $hargs['border_radius'] ) && '' !== $hargs['border_radius'] ? max( 0, min( 32, absint( $hargs['border_radius'] ) ) ) : 6;

// Preserve existing query params if already present in target_url, and pre-fill from current URL.
$val_loc   = isset( $_GET[ $param_loc ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param_loc ] ) ) : '';
$val_style = isset( $_GET[ $param_style ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param_style ] ) ) : '';
$val_dest  = isset( $_GET[ $param_dest ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param_dest ] ) ) : '';

$hero_id = wp_unique_id( 'tpd-hero-search-' );
?>
<div id="<?php echo esc_attr( $hero_id ); ?>"
     class="tpd-hs-wrap"
     style="--tpd-hs-accent: <?php echo esc_attr( $accent_color ); ?>; --tpd-hs-bg: <?php echo esc_attr( $bar_bg ); ?>; --tpd-hs-max: <?php echo esc_attr( $max_width ); ?>px; --tpd-hs-h: <?php echo esc_attr( $input_height ); ?>px; --tpd-hs-r: <?php echo esc_attr( $border_radius ); ?>px;">
	<style>
		.tpd-hs-wrap, .tpd-hs-wrap * { box-sizing: border-box; }
		.tpd-hs-wrap {
			width: 100%;
			max-width: var(--tpd-hs-max);
			margin: 0 auto;
			font-family: 'Poppins', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
		}
		.tpd-hs-bar {
			display: flex;
			align-items: center;
			gap: 10px;
			padding: 10px;
			background: var(--tpd-hs-bg);
			backdrop-filter: blur(8px);
			-webkit-backdrop-filter: blur(8px);
			border: 1px solid rgba(255, 255, 255, 0.25);
			border-radius: var(--tpd-hs-r);
			box-shadow: 0 8px 28px rgba(15, 23, 42, 0.14);
		}
		.tpd-hs-field {
			flex: 1 1 0;
			min-width: 0;
		}
		.tpd-hs-input {
			width: 100%;
			height: var(--tpd-hs-h);
			padding: 0 15px;
			border: 1px solid rgba(255, 255, 255, 0.9);
			border-radius: 4px;
			background: #ffffff;
			color: #1e293b;
			font-family: inherit;
			font-size: 13.5px;
			font-weight: 400;
			line-height: 1.2;
			outline: none;
			box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
			transition: border-color 0.18s ease, box-shadow 0.18s ease;
		}
		.tpd-hs-input::placeholder {
			color: #1e293b;
			opacity: 0.92;
		}
		.tpd-hs-input:focus {
			border-color: var(--tpd-hs-accent);
			box-shadow: 0 0 0 2px rgba(0, 128, 141, 0.2);
		}
		.tpd-hs-btn {
			flex: 0 0 auto;
			min-width: 112px;
			height: var(--tpd-hs-h);
			padding: 0 22px;
			border: 1.5px solid var(--tpd-hs-accent);
			border-radius: 4px;
			background: #ffffff;
			color: var(--tpd-hs-accent);
			font-family: inherit;
			font-size: 13px;
			font-weight: 700;
			letter-spacing: 0.06em;
			text-transform: uppercase;
			cursor: pointer;
			transition: background-color 0.18s ease, color 0.18s ease, transform 0.15s ease;
		}
		.tpd-hs-btn:hover {
			background: var(--tpd-hs-accent);
			color: #ffffff;
		}
		.tpd-hs-btn:active {
			transform: translateY(1px);
		}
		@media (max-width: 780px) {
			.tpd-hs-bar {
				flex-direction: column;
				align-items: stretch;
			}
			.tpd-hs-field,
			.tpd-hs-btn {
				width: 100%;
			}
		}
	</style>

	<form class="tpd-hs-bar" method="get" action="<?php echo esc_url( $target_url ); ?>" data-tpd-hero-form>
		<div class="tpd-hs-field">
			<input type="text"
			       class="tpd-hs-input"
			       name="<?php echo esc_attr( $param_loc ); ?>"
			       value="<?php echo esc_attr( $val_loc ); ?>"
			       placeholder="<?php echo esc_attr( $ph_location ); ?>"
			       aria-label="<?php echo esc_attr( $ph_location ); ?>"
			       autocomplete="off">
		</div>

		<div class="tpd-hs-field">
			<input type="text"
			       class="tpd-hs-input"
			       name="<?php echo esc_attr( $param_style ); ?>"
			       value="<?php echo esc_attr( $val_style ); ?>"
			       placeholder="<?php echo esc_attr( $ph_style ); ?>"
			       aria-label="<?php echo esc_attr( $ph_style ); ?>"
			       autocomplete="off">
		</div>

		<div class="tpd-hs-field">
			<input type="text"
			       class="tpd-hs-input"
			       name="<?php echo esc_attr( $param_dest ); ?>"
			       value="<?php echo esc_attr( $val_dest ); ?>"
			       placeholder="<?php echo esc_attr( $ph_dest ); ?>"
			       aria-label="<?php echo esc_attr( $ph_dest ); ?>"
			       autocomplete="off">
		</div>

		<button type="submit" class="tpd-hs-btn"><?php echo esc_html( $button_text ); ?></button>
	</form>

	<script>
	(function() {
		var root = document.getElementById('<?php echo esc_js( $hero_id ); ?>');
		if (!root) return;
		var form = root.querySelector('[data-tpd-hero-form]');
		if (!form) return;

		form.addEventListener('submit', function(e) {
			e.preventDefault();
			var action = form.getAttribute('action') || window.location.href;
			try {
				var target = new URL(action, window.location.origin);
				form.querySelectorAll('input[name]').forEach(function(inp) {
					var v = String(inp.value || '').trim();
					var k = inp.getAttribute('name');
					if (v) {
						target.searchParams.set(k, v);
					} else {
						target.searchParams.delete(k);
					}
				});
				window.location.href = target.toString();
			} catch (err) {
				form.submit();
			}
		});
	})();
	</script>
</div>
<?php
