<?php
/**
 * Elementor Widget: TPD Featured Travel Pros Grid
 * Renders a configurable multi-column grid of Featured Travel Pro cards (with Hover Reveal: Email, Call, Inquire).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

class TPD_Elementor_Featured_Advisors extends Widget_Base {

	public function get_name() {
		return 'tpd_featured_advisors';
	}

	public function get_title() {
		return __( 'TPD Featured Travel Pros (Hover Cards Grid)', 'tpd-tool' );
	}

	public function get_icon() {
		return 'eicon-posts-grid';
	}

	public function get_categories() {
		return array( 'tpd-elements' );
	}

	public function get_keywords() {
		return array( 'tpd', 'featured', 'advisor', 'travel pro', 'cards', 'grid', 'hover', 'email', 'call', 'inquire' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Featured Pros Settings', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'count',
			array(
				'label'   => __( 'Number of Advisors', 'tpd-tool' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 24,
				'default' => 4,
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Desktop Columns', 'tpd-tool' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '4',
				'options' => array(
					'4' => __( '4 Columns', 'tpd-tool' ),
					'3' => __( '3 Columns', 'tpd-tool' ),
					'2' => __( '2 Columns', 'tpd-tool' ),
				),
			)
		);

		$this->add_control(
			'tier_mode',
			array(
				'label'   => __( 'Selection Priority', 'tpd-tool' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'paid_first',
				'options' => array(
					'paid_first'   => __( 'Featured / Paid Tiers First (Fallback to All)', 'tpd-tool' ),
					'premium_only' => __( 'Premium / Standard Paid Tiers Only', 'tpd-tool' ),
					'newest'       => __( 'Newest Profiles First', 'tpd-tool' ),
				),
			)
		);

		$this->add_control(
			'profile_base_url',
			array(
				'label'       => __( 'Custom Profile Page URL (Optional)', 'tpd-tool' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => home_url( '/advisor-profile/' ),
				'description' => __( 'Optional page using TPD Advisor Profile widget. Appends ?advisor_id=ID; leave empty to use the post permalink.', 'tpd-tool' ),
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
			'excerpt_words',
			array(
				'label'   => __( 'Bio Excerpt Word Count', 'tpd-tool' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 8,
				'max'     => 40,
				'default' => 16,
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Card Colors', 'tpd-tool' ),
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

		$this->add_control(
			'gold_color',
			array(
				'label'   => __( 'Gold Badge & Hover Border Color', 'tpd-tool' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#d4a017',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$atts = array(
			'count'            => ! empty( $s['count'] ) ? absint( $s['count'] ) : 4,
			'columns'          => ! empty( $s['columns'] ) ? absint( $s['columns'] ) : 4,
			'tier_mode'        => ! empty( $s['tier_mode'] ) ? sanitize_key( $s['tier_mode'] ) : 'paid_first',
			'profile_base_url' => ! empty( $s['profile_base_url'] ) ? esc_url_raw( $s['profile_base_url'] ) : '',
			'location_mode'    => ! empty( $s['location_mode'] ) ? sanitize_key( $s['location_mode'] ) : 'city_country',
			'excerpt_words'    => ! empty( $s['excerpt_words'] ) ? absint( $s['excerpt_words'] ) : 16,
			'accent_color'     => ! empty( $s['accent_color'] ) ? $s['accent_color'] : '#00808d',
			'gold_color'       => ! empty( $s['gold_color'] ) ? $s['gold_color'] : '#d4a017',
		);

		if ( class_exists( 'TPD_Tool_Shortcodes' ) ) {
			echo TPD_Tool_Shortcodes::render_featured_advisors( $atts );
		}
	}
}
