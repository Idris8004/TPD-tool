<?php
/**
 * Elementor Widget: TPD Advisor Directory (Full Archive With Sidebar Filters & Sort — No Header / No Footer)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

class TPD_Elementor_Advisor_Directory extends Widget_Base {

	public function get_name() {
		return 'tpd_advisor_directory';
	}

	public function get_title() {
		return __( 'TPD Advisor Directory (With Filters)', 'tpd-tool' );
	}

	public function get_icon() {
		return 'eicon-archive-posts';
	}

	public function get_categories() {
		return array( 'tpd-elements' );
	}

	public function get_keywords() {
		return array( 'tpd', 'advisor', 'directory', 'archive', 'filter', 'search', 'list' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Directory Settings', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'per_page',
			array(
				'label'   => __( 'Advisors Per Load', 'tpd-tool' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 2,
				'max'     => 50,
				'default' => 10,
			)
		);

		$this->add_control(
			'profile_base_url',
			array(
				'label'       => __( 'Custom Profile Page URL (Optional)', 'tpd-tool' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => home_url( '/advisor-profile/' ),
				'description' => __( 'Optional page using the TPD Advisor Profile widget. Appends ?advisor_id=ID; leave empty to use the post permalink.', 'tpd-tool' ),
				'default'     => '',
			)
		);

		$this->add_control(
			'show_breadcrumb',
			array(
				'label'        => __( 'Show Breadcrumb (Home > Travel Pro Directory)', 'tpd-tool' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'tpd-tool' ),
				'label_off'    => __( 'Hide', 'tpd-tool' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_sort',
			array(
				'label'        => __( 'Show Sort List By Dropdown', 'tpd-tool' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'tpd-tool' ),
				'label_off'    => __( 'Hide', 'tpd-tool' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_filters',
			array(
				'label'        => __( 'Show Left Filter Sidebar', 'tpd-tool' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'tpd-tool' ),
				'label_off'    => __( 'Hide', 'tpd-tool' ),
				'return_value' => 'yes',
				'default'      => 'yes',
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
			'show_socials',
			array(
				'label'        => __( 'Show Card Social Icons', 'tpd-tool' ),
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
				'label' => __( 'Style', 'tpd-tool' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'accent_color',
			array(
				'label'   => __( 'Teal Accent Color', 'tpd-tool' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#00808d',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$atts = array(
			'per_page'         => ! empty( $s['per_page'] ) ? absint( $s['per_page'] ) : 10,
			'profile_base_url' => ! empty( $s['profile_base_url'] ) ? esc_url_raw( $s['profile_base_url'] ) : '',
			'show_breadcrumb'  => ( isset( $s['show_breadcrumb'] ) && 'yes' === $s['show_breadcrumb'] ) ? 'yes' : 'no',
			'show_sort'        => ( isset( $s['show_sort'] ) && 'yes' === $s['show_sort'] ) ? 'yes' : 'no',
			'show_filters'     => ( isset( $s['show_filters'] ) && 'yes' === $s['show_filters'] ) ? 'yes' : 'no',
			'location_mode'    => ! empty( $s['location_mode'] ) ? sanitize_key( $s['location_mode'] ) : 'city_country',
			'show_socials'     => ( isset( $s['show_socials'] ) && 'yes' === $s['show_socials'] ) ? 'yes' : 'no',
			'accent_color'     => ! empty( $s['accent_color'] ) ? $s['accent_color'] : '#00808d',
		);

		if ( class_exists( 'TPD_Tool_Shortcodes' ) ) {
			echo TPD_Tool_Shortcodes::render_advisor_directory( $atts );
		}
	}
}
