<?php
/**
 * Elementor Widget: TPD Supplier Profile Showcase (Without Header & Footer)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

class TPD_Elementor_Supplier_Profile extends Widget_Base {

	public function get_name() {
		return 'tpd_supplier_profile';
	}

	public function get_title() {
		return __( 'TPD Supplier Profile Showcase', 'tpd-tool' );
	}

	public function get_icon() {
		return 'eicon-single-product';
	}

	public function get_categories() {
		return array( 'tpd-elements' );
	}

	public function get_keywords() {
		return array( 'tpd', 'supplier', 'profile', 'showcase', 'partner', 'single' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Supplier Showcase Setup', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'supplier_id',
			array(
				'label'       => __( 'Supplier Post ID / Slug / User ID (Optional)', 'tpd-tool' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Leave blank to auto-detect from current Supplier Listing single page, ?supplier_id= query param, or logged-in supplier.', 'tpd-tool' ),
				'default'     => '',
			)
		);

		$this->add_control(
			'fallback',
			array(
				'label'        => __( 'Preview Sample Supplier if None Found', 'tpd-tool' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'tpd-tool' ),
				'label_off'    => __( 'No', 'tpd-tool' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$atts = array(
			'id'       => ! empty( $s['supplier_id'] ) ? sanitize_text_field( $s['supplier_id'] ) : '',
			'fallback' => ( isset( $s['fallback'] ) && 'yes' === $s['fallback'] ) ? 'yes' : 'no',
		);

		if ( class_exists( 'TPD_Tool_Shortcodes' ) ) {
			echo TPD_Tool_Shortcodes::render_supplier_profile( $atts );
		}
	}
}
