<?php
/**
 * Elementor Widget: TPD Hero Search Bar
 * Frosted glass 3-input plain text search bar (Pro Location, Travel Style, Travel Destination + SEARCH)
 * redirecting users to the configurable Advisor or Supplier Archive page with URL filter params.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

class TPD_Elementor_Hero_Search extends Widget_Base {

	public function get_name() {
		return 'tpd_hero_search';
	}

	public function get_title() {
		return __( 'TPD Hero Search Bar', 'tpd-tool' );
	}

	public function get_icon() {
		return 'eicon-search';
	}

	public function get_categories() {
		return array( 'tpd-elements' );
	}

	public function get_keywords() {
		return array( 'tpd', 'hero', 'search', 'filter', 'directory', 'location', 'destination', 'style' );
	}

	protected function register_controls() {
		$default_archive = get_post_type_archive_link( 'travel_advisor' ) ?: home_url( '/advisors/' );

		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Search & Archive Target', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'target_url',
			array(
				'label'       => __( 'Target Archive Page URL', 'tpd-tool' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => $default_archive,
				'default'     => array(
					'url' => $default_archive,
				),
				'description' => __( 'Page containing TPD Advisor Directory or TPD Supplier Directory widget. Query parameters are automatically appended on submit.', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'placeholder_location',
			array(
				'label'   => __( 'Input 1 Placeholder', 'tpd-tool' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Pro Location', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'placeholder_style',
			array(
				'label'   => __( 'Input 2 Placeholder', 'tpd-tool' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Travel Style', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'placeholder_destination',
			array(
				'label'   => __( 'Input 3 Placeholder', 'tpd-tool' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Travel Destination', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Search Button Label', 'tpd-tool' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'SEARCH', 'tpd-tool' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_query_params',
			array(
				'label' => __( 'URL Query Parameters (Advanced)', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'param_location',
			array(
				'label'   => __( 'Input 1 Query Parameter', 'tpd-tool' ),
				'type'    => Controls_Manager::TEXT,
				'default' => 'location',
			)
		);

		$this->add_control(
			'param_style',
			array(
				'label'   => __( 'Input 2 Query Parameter', 'tpd-tool' ),
				'type'    => Controls_Manager::TEXT,
				'default' => 'style',
			)
		);

		$this->add_control(
			'param_destination',
			array(
				'label'   => __( 'Input 3 Query Parameter', 'tpd-tool' ),
				'type'    => Controls_Manager::TEXT,
				'default' => 'destination',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Search Bar Style', 'tpd-tool' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'accent_color',
			array(
				'label'   => __( 'Button Border & Text Color', 'tpd-tool' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#00808d',
			)
		);

		$this->add_control(
			'bar_bg',
			array(
				'label'   => __( 'Outer Frosted Container Color', 'tpd-tool' ),
				'type'    => Controls_Manager::COLOR,
				'default' => 'rgba(164, 180, 196, 0.56)',
			)
		);

		$this->add_control(
			'max_width',
			array(
				'label'   => __( 'Max Container Width (px)', 'tpd-tool' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 480,
				'max'     => 1600,
				'default' => 1080,
			)
		);

		$this->add_control(
			'input_height',
			array(
				'label'   => __( 'Input & Button Height (px)', 'tpd-tool' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 36,
				'max'     => 72,
				'default' => 44,
			)
		);

		$this->add_control(
			'border_radius',
			array(
				'label'   => __( 'Container Border Radius (px)', 'tpd-tool' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 32,
				'default' => 6,
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s          = $this->get_settings_for_display();
		$target_url = ! empty( $s['target_url']['url'] ) ? $s['target_url']['url'] : '';

		$atts = array(
			'target_url'              => $target_url,
			'placeholder_location'    => isset( $s['placeholder_location'] ) ? $s['placeholder_location'] : __( 'Pro Location', 'tpd-tool' ),
			'placeholder_style'       => isset( $s['placeholder_style'] ) ? $s['placeholder_style'] : __( 'Travel Style', 'tpd-tool' ),
			'placeholder_destination' => isset( $s['placeholder_destination'] ) ? $s['placeholder_destination'] : __( 'Travel Destination', 'tpd-tool' ),
			'param_location'          => ! empty( $s['param_location'] ) ? $s['param_location'] : 'location',
			'param_style'             => ! empty( $s['param_style'] ) ? $s['param_style'] : 'style',
			'param_destination'       => ! empty( $s['param_destination'] ) ? $s['param_destination'] : 'destination',
			'button_text'             => ! empty( $s['button_text'] ) ? $s['button_text'] : __( 'SEARCH', 'tpd-tool' ),
			'accent_color'            => ! empty( $s['accent_color'] ) ? $s['accent_color'] : '#00808d',
			'bar_bg'                  => ! empty( $s['bar_bg'] ) ? $s['bar_bg'] : 'rgba(164, 180, 196, 0.56)',
			'max_width'               => ! empty( $s['max_width'] ) ? absint( $s['max_width'] ) : 1080,
			'input_height'            => ! empty( $s['input_height'] ) ? absint( $s['input_height'] ) : 44,
			'border_radius'           => isset( $s['border_radius'] ) && '' !== $s['border_radius'] ? absint( $s['border_radius'] ) : 6,
		);

		if ( class_exists( 'TPD_Tool_Shortcodes' ) ) {
			echo TPD_Tool_Shortcodes::render_hero_search( $atts );
		}
	}
}
