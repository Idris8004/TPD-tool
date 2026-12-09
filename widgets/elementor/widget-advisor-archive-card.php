<?php
/**
 * Elementor Widget: TPD Advisor Archive Card (Single Pro User Profile Card for Loop Grid / Archive Pages)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

class TPD_Elementor_Advisor_Archive_Card extends Widget_Base {

	public function get_name() {
		return 'tpd_advisor_archive_card';
	}

	public function get_title() {
		return __( 'TPD Advisor Archive Card', 'tpd-tool' );
	}

	public function get_icon() {
		return 'eicon-info-box';
	}

	public function get_categories() {
		return array( 'tpd-elements' );
	}

	public function get_keywords() {
		return array( 'tpd', 'advisor', 'card', 'loop', 'archive', 'directory', 'pro' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Card Settings', 'tpd-tool' ),
			)
		);

		$this->add_control(
			'card_style',
			array(
				'label'   => __( 'Card Layout Style', 'tpd-tool' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'directory_row',
				'options' => array(
					'directory_row' => __( 'Archive Row Card (Full Width Directory Row)', 'tpd-tool' ),
					'featured_card' => __( 'Featured Grid Card (Hover: Email / Call / Inquire)', 'tpd-tool' ),
				),
			)
		);

		$this->add_control(
			'advisor_id',
			array(
				'label'       => __( 'Advisor Post ID / User ID (Optional)', 'tpd-tool' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Leave blank inside an Elementor Loop Grid or Archive item to render the current Travel Advisor post automatically.', 'tpd-tool' ),
				'default'     => '',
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
				'max'     => 60,
				'default' => 24,
			)
		);

		$this->add_control(
			'show_socials',
			array(
				'label'        => __( 'Show Top-Right Social Icons', 'tpd-tool' ),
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

		$this->add_control(
			'gold_color',
			array(
				'label'     => __( 'Gold Badge / Hover Border Color', 'tpd-tool' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#d4a017',
				'condition' => array(
					'card_style' => 'featured_card',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$atts = array(
			'id'               => ! empty( $s['advisor_id'] ) ? sanitize_text_field( $s['advisor_id'] ) : '',
			'card_style'       => ! empty( $s['card_style'] ) ? sanitize_key( $s['card_style'] ) : 'directory_row',
			'location_mode'    => ! empty( $s['location_mode'] ) ? sanitize_key( $s['location_mode'] ) : 'city_country',
			'profile_base_url' => ! empty( $s['profile_base_url'] ) ? esc_url_raw( $s['profile_base_url'] ) : '',
			'excerpt_words'    => ! empty( $s['excerpt_words'] ) ? absint( $s['excerpt_words'] ) : 24,
			'show_socials'     => ( isset( $s['show_socials'] ) && 'yes' === $s['show_socials'] ) ? 'yes' : 'no',
			'accent_color'     => ! empty( $s['accent_color'] ) ? $s['accent_color'] : '#00808d',
			'gold_color'       => ! empty( $s['gold_color'] ) ? $s['gold_color'] : '#d4a017',
			'fallback'         => 'yes',
		);

		if ( class_exists( 'TPD_Tool_Shortcodes' ) ) {
			echo TPD_Tool_Shortcodes::render_advisor_card( $atts );
		}
	}
}
