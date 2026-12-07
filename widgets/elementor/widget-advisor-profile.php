<?php
/**
 * Elementor Widget: TPD Advisor Profile (Full-Width Classic Layout, Without Header & Footer)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

class TPD_Elementor_Advisor_Profile extends Widget_Base {

	public function get_name() {
		return 'tpd_advisor_profile';
	}

	public function get_title() {
		return __( 'TPD Advisor Profile', 'tpd-tool' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_categories() {
		return array( 'tpd-elements' );
	}

	public function get_keywords() {
		return array( 'tpd', 'advisor', 'profile', 'travel', 'reviews', 'certifications', 'specialties' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Advisor Profile Setup', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'advisor_id',
			array(
				'label'       => __( 'Advisor Post ID / User ID (Optional)', 'tpd-tool' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Leave blank to auto-detect from current Travel Advisor page, ?advisor_id= / ?user_id= query parameter, or logged-in advisor.', 'tpd-tool' ),
				'default'     => '',
			)
		);

		$this->add_control(
			'location_mode',
			array(
				'label'   => __( 'Public Location Display', 'tpd-tool' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'city_country',
				'options' => array(
					'city_country'   => __( 'City / Country (Hides street addresses)', 'tpd-tool' ),
					'country_only'   => __( 'Country Only', 'tpd-tool' ),
					'agency_address' => __( 'Full Agency Address', 'tpd-tool' ),
				),
			)
		);

		$this->add_control(
			'show_cover',
			array(
				'label'        => __( 'Show Cover Banner', 'tpd-tool' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'tpd-tool' ),
				'label_off'    => __( 'Hide', 'tpd-tool' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_certifications',
			array(
				'label'        => __( 'Show Certifications & Accreditations', 'tpd-tool' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'tpd-tool' ),
				'label_off'    => __( 'Hide', 'tpd-tool' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_specialties',
			array(
				'label'        => __( 'Show My Travel Specialties', 'tpd-tool' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'tpd-tool' ),
				'label_off'    => __( 'Hide', 'tpd-tool' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_reviews',
			array(
				'label'        => __( 'Show Client Reviews Section', 'tpd-tool' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'tpd-tool' ),
				'label_off'    => __( 'Hide', 'tpd-tool' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Brand Colors', 'tpd-tool' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'accent_color',
			array(
				'label'   => __( 'Teal Accent / Borders', 'tpd-tool' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#00808d',
			)
		);

		$this->add_control(
			'warm_band_bg',
			array(
				'label'   => __( 'Warm Section Background', 'tpd-tool' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#edeae5',
			)
		);

		$this->add_control(
			'cover_bg',
			array(
				'label'   => __( 'Default Cover Fallback Color', 'tpd-tool' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#b4b7b6',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$shortcode_atts = array(
			'id'                  => ! empty( $s['advisor_id'] ) ? sanitize_text_field( $s['advisor_id'] ) : '',
			'location_mode'       => ! empty( $s['location_mode'] ) ? sanitize_key( $s['location_mode'] ) : 'city_country',
			'show_cover'          => ( isset( $s['show_cover'] ) && 'yes' === $s['show_cover'] ) ? 'yes' : 'no',
			'show_certifications' => ( isset( $s['show_certifications'] ) && 'yes' === $s['show_certifications'] ) ? 'yes' : 'no',
			'show_specialties'    => ( isset( $s['show_specialties'] ) && 'yes' === $s['show_specialties'] ) ? 'yes' : 'no',
			'show_reviews'        => ( isset( $s['show_reviews'] ) && 'yes' === $s['show_reviews'] ) ? 'yes' : 'no',
			'accent_color'        => ! empty( $s['accent_color'] ) ? $s['accent_color'] : '#00808d',
			'warm_band_bg'        => ! empty( $s['warm_band_bg'] ) ? $s['warm_band_bg'] : '#edeae5',
			'cover_bg'            => ! empty( $s['cover_bg'] ) ? $s['cover_bg'] : '#b4b7b6',
			'fallback'            => 'yes',
		);

		if ( class_exists( 'TPD_Tool_Shortcodes' ) ) {
			echo TPD_Tool_Shortcodes::render_advisor_profile( $shortcode_atts );
		}
	}
}
