<?php
/**
 * LMS Studio preview: the advisor course player on its own, without the advisor
 * dashboard around it. Shown inside LMS Studio's preview window (an iframe) and
 * in "Open in new tab". Super admins only (TPD_LMS_Admin::render_preview()).
 *
 * The player reads ?lms_course=SLUG&lms_lesson=ID and opens that lesson. Course
 * managers see drafts and skip lesson locks, exactly as in the advisor portal.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_enqueue_style( 'font-awesome-6', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1' );
wp_enqueue_style( 'tpd-fonts', 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap', array(), null );
$tpd_css = TPD_TOOL_DIR . 'assets/css/tpd-tool.css';
wp_enqueue_style( 'tpd-tool-style', TPD_TOOL_URL . 'assets/css/tpd-tool.css', array( 'font-awesome-6', 'tpd-fonts' ), file_exists( $tpd_css ) ? filemtime( $tpd_css ) : TPD_TOOL_VERSION );
TPD_LMS_Student::enqueue_player_assets();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php esc_html_e( 'Course preview', 'tpd-tool' ); ?></title>
	<?php wp_print_styles( array( 'tpd-tool-style', 'tpd-lms' ) ); ?>
</head>
<body class="tpd-lms-preview-page">
	<div class="tpd-lms-preview-wrap">
		<div id="tpd-resources-hub-root">
			<div id="tpd-lms-player" class="tpd-lms-player" hidden></div>
		</div>
	</div>
	<?php wp_print_scripts( array( 'tpd-lms-student' ) ); ?>
</body>
</html>
