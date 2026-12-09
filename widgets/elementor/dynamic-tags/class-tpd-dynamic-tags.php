<?php
/**
 * Native Elementor Pro / Free Dynamic Tags for TPD Tool
 * Populates the Elementor Dynamic Tags dropdown menu (stacked coins icon) on Headings,
 * Text Editors, Images, Backgrounds, Buttons, and Links with:
 *   - TPD — Travel Advisor (Full Name, Agency Name, Phone, Email, Location, Bio, Consortia, Certifications, Specialties, Headshot, Logo, Banner, Social URLs, etc.)
 *   - TPD — Supplier Partner (Company Name, Tagline, Description, Headquarters, Rep Info, Phone, Promo, Badges, Brand Logo, Showcase Banner, Booking Portal URL, Video URL, etc.)
 *   - TPD — Custom & ACF Fields (Any Advisor, Supplier, Event, or Admin Custom Field)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper to build field dropdown options without depending on Widget_Base
 */
function tpd_get_elementor_dynamic_field_options( $group = 'all' ) {
	$options = array();
	if ( class_exists( 'TPD_Tool_CPT' ) ) {
		$catalog = TPD_Tool_CPT::get_master_field_catalog();
		if ( 'all' === $group || 'advisor' === $group ) {
			foreach ( $catalog['advisor'] as $k => $info ) {
				$prefix = ( 'all' === $group ) ? 'Advisor: ' : '';
				$options[ $k ] = $prefix . $info['label'];
			}
		}
		if ( 'all' === $group || 'supplier' === $group ) {
			foreach ( $catalog['supplier'] as $k => $info ) {
				$prefix = ( 'all' === $group ) ? 'Supplier: ' : '';
				$options[ $k ] = $prefix . $info['label'];
			}
		}
		if ( 'all' === $group || 'event' === $group ) {
			foreach ( $catalog['event'] as $k => $info ) {
				$prefix = ( 'all' === $group ) ? 'Event: ' : '';
				$options[ $k ] = $prefix . $info['label'];
			}
		}
	}
	$options['permalink']   = 'Public Directory Profile URL';
	$options['custom_meta'] = 'Custom ACF / Meta Key...';
	return $options;
}

/**
 * Helper to populate Elementor select options from a registered TPD taxonomy
 */
function tpd_get_elementor_taxonomy_term_options( $taxonomy ) {
	$opts = array( '' => __( '— Select Term —', 'tpd-tool' ) );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return $opts;
	}
	$terms = get_terms( array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	) );
	if ( ! is_wp_error( $terms ) && is_array( $terms ) ) {
		foreach ( $terms as $term ) {
			$label                = wp_specialchars_decode( $term->name, ENT_QUOTES );
			$opts[ $term->slug ] = $label;
		}
	}
	return $opts;
}

if ( class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {

	/**
	 * Base Reusable Text Dynamic Tag for TPD
	 */
	abstract class TPD_Abstract_Text_Tag extends \Elementor\Core\DynamicTags\Tag {

		protected $default_field = 'display_name';
		protected $field_group   = 'all';

		public function get_categories() {
			return array(
				\Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY,
				\Elementor\Modules\DynamicTags\Module::POST_META_CATEGORY,
				\Elementor\Modules\DynamicTags\Module::NUMBER_CATEGORY,
			);
		}

		protected function register_controls() {
			$this->add_control(
				'field_key',
				array(
					'label'   => __( 'Field to Display', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => $this->default_field,
					'options' => tpd_get_elementor_dynamic_field_options( $this->field_group ),
				)
			);

			$this->add_control(
				'custom_meta_key',
				array(
					'label'       => __( 'Custom Meta / ACF Key', 'tpd-tool' ),
					'type'        => \Elementor\Controls_Manager::TEXT,
					'placeholder' => 'tpd_agency_name',
					'condition'   => array(
						'field_key' => 'custom_meta',
					),
				)
			);

			$this->add_control(
				'source_mode',
				array(
					'label'   => __( 'Data Source', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'auto',
					'options' => array(
						'auto'         => __( 'Auto (Current Post or Logged-In User)', 'tpd-tool' ),
						'current_post' => __( 'Current Post / Loop Item', 'tpd-tool' ),
						'current_user' => __( 'Logged-In User', 'tpd-tool' ),
					),
				)
			);
		}

		public function render() {
			$field_key   = $this->get_settings( 'field_key' ) ?: $this->default_field;
			$custom_key  = $this->get_settings( 'custom_meta_key' );
			$source_mode = $this->get_settings( 'source_mode' ) ?: 'auto';

			if ( 'custom_meta' === $field_key && ! empty( $custom_key ) ) {
				$field_key = $custom_key;
			}

			$val = class_exists( 'TPD_Tool_CPT' ) ? TPD_Tool_CPT::resolve_field_value( $field_key, 0, 0, $source_mode ) : '';
			echo wp_kses_post( $val );
		}
	}

	// =========================================================================
	// GROUP 1: TPD — TRAVEL ADVISOR TAGS (Appears directly in Dynamic Tags Menu)
	// =========================================================================

	class TPD_Tag_Advisor_Name extends TPD_Abstract_Text_Tag {
		protected $default_field = 'display_name';
		protected $field_group   = 'advisor';
		public function get_name()  { return 'tpd-advisor-name'; }
		public function get_title() { return __( 'Advisor Full Name', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Agency extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_agency_name';
		protected $field_group   = 'advisor';
		public function get_name()  { return 'tpd-advisor-agency'; }
		public function get_title() { return __( 'Advisor Agency Name', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Contact extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_phone';
		protected $field_group   = 'advisor';
		public function get_name()  { return 'tpd-advisor-contact'; }
		public function get_title() { return __( 'Advisor Phone / Email / Handle', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Location extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_location';
		protected $field_group   = 'advisor';
		public function get_name()  { return 'tpd-advisor-location'; }
		public function get_title() { return __( 'Advisor Location & Country', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Bio extends TPD_Abstract_Text_Tag {
		protected $default_field = 'bio';
		protected $field_group   = 'advisor';
		public function get_name()  { return 'tpd-advisor-bio'; }
		public function get_title() { return __( 'Advisor Biography / About Me', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Affiliation extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_consortia';
		protected $field_group   = 'advisor';
		public function get_name()  { return 'tpd-advisor-affiliation'; }
		public function get_title() { return __( 'Advisor Consortia & Host Agency', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Certifications extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_clia_number';
		protected $field_group   = 'advisor';
		public function get_name()  { return 'tpd-advisor-certifications'; }
		public function get_title() { return __( 'Advisor Certifications (CLIA / IATA / ARC / TRUE)', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Experience extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_years_experience';
		protected $field_group   = 'advisor';
		public function get_name()  { return 'tpd-advisor-experience'; }
		public function get_title() { return __( 'Advisor Experience & Sales Volume', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Specialties extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_travel_types';
		protected $field_group   = 'advisor';
		public function get_name()  { return 'tpd-advisor-specialties'; }
		public function get_title() { return __( 'Advisor Specialties & Destinations', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Any_Field extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_agency_name';
		protected $field_group   = 'all';
		public function get_name()  { return 'tpd-dynamic-text'; }
		public function get_title() { return __( 'All TPD / ACF Advisor & Supplier Fields', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	// =========================================================================
	// GROUP 2: TPD — SUPPLIER PARTNER TAGS (Appears directly in Dynamic Tags Menu)
	// =========================================================================

	class TPD_Tag_Supplier_Company extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_company_name';
		protected $field_group   = 'supplier';
		public function get_name()  { return 'tpd-supplier-company'; }
		public function get_title() { return __( 'Supplier / Company Name', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}

	class TPD_Tag_Supplier_Tagline extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_tagline';
		protected $field_group   = 'supplier';
		public function get_name()  { return 'tpd-supplier-tagline'; }
		public function get_title() { return __( 'Supplier Brand Tagline', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}

	class TPD_Tag_Supplier_Description extends TPD_Abstract_Text_Tag {
		protected $default_field = 'supplier_description';
		protected $field_group   = 'supplier';
		public function get_name()  { return 'tpd-supplier-description'; }
		public function get_title() { return __( 'Supplier Overview / Description', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}

	class TPD_Tag_Supplier_Headquarters extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_headquarters';
		protected $field_group   = 'supplier';
		public function get_name()  { return 'tpd-supplier-headquarters'; }
		public function get_title() { return __( 'Supplier Headquarters & Country', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}

	class TPD_Tag_Supplier_Rep extends TPD_Abstract_Text_Tag {
		protected $default_field = 'rep_full_name';
		protected $field_group   = 'supplier';
		public function get_name()  { return 'tpd-supplier-rep'; }
		public function get_title() { return __( 'Supplier Rep Name, Title & Phone', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}

	class TPD_Tag_Supplier_Promo extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_promo_title';
		protected $field_group   = 'supplier';
		public function get_name()  { return 'tpd-supplier-promo'; }
		public function get_title() { return __( 'Supplier Advisor Promo / Incentive', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}

	class TPD_Tag_Supplier_Programs extends TPD_Abstract_Text_Tag {
		protected $default_field = 'tpd_agent_rewards';
		protected $field_group   = 'supplier';
		public function get_name()  { return 'tpd-supplier-programs'; }
		public function get_title() { return __( 'Supplier Rewards / USTOA / ASTA Status', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}

	/**
	 * Base Reusable Taxonomy Dynamic Tag for Elementor Pro Cards, Loop Grids & Single Templates.
	 * Supports Comma List, Teal Badges/Pills, and Clickable Archive Links for:
	 * travel_destination, travel_style, advisor_country, and supplier_type.
	 */
	abstract class TPD_Abstract_Taxonomy_Tag extends \Elementor\Core\DynamicTags\Tag {

		protected $default_taxonomy = 'travel_destination';

		public function get_categories() {
			return array(
				\Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY,
				\Elementor\Modules\DynamicTags\Module::POST_META_CATEGORY,
			);
		}

		protected function register_controls() {
			$this->add_control(
				'taxonomy',
				array(
					'label'   => __( 'Taxonomy', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => $this->default_taxonomy,
					'options' => array(
						'travel_destination' => __( 'Travel Destinations (travel_destination)', 'tpd-tool' ),
						'travel_style'       => __( 'Travel Styles (travel_style)', 'tpd-tool' ),
						'advisor_country'    => __( 'Countries (advisor_country)', 'tpd-tool' ),
						'supplier_type'      => __( 'Supplier Types (supplier_type)', 'tpd-tool' ),
					),
				)
			);

			$this->add_control(
				'display_format',
				array(
					'label'   => __( 'Display Format', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'comma',
					'options' => array(
						'comma'      => __( 'Plain Text List (Comma Separated)', 'tpd-tool' ),
						'links'      => __( 'Clickable Term Links', 'tpd-tool' ),
						'pills'      => __( 'Styled Badges / Pills', 'tpd-tool' ),
						'pill_links' => __( 'Clickable Badges / Pills', 'tpd-tool' ),
					),
				)
			);

			$this->add_control(
				'separator',
				array(
					'label'     => __( 'List Separator', 'tpd-tool' ),
					'type'      => \Elementor\Controls_Manager::TEXT,
					'default'   => ', ',
					'condition' => array(
						'display_format' => array( 'comma', 'links' ),
					),
				)
			);

			$this->add_control(
				'max_terms',
				array(
					'label'       => __( 'Max Terms (0 = All)', 'tpd-tool' ),
					'type'        => \Elementor\Controls_Manager::NUMBER,
					'min'         => 0,
					'max'         => 50,
					'default'     => 0,
				)
			);

			$this->add_control(
				'source_mode',
				array(
					'label'   => __( 'Data Source', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'auto',
					'options' => array(
						'auto'         => __( 'Auto (Current Post or Logged-In User)', 'tpd-tool' ),
						'current_post' => __( 'Current Post / Loop Item', 'tpd-tool' ),
						'current_user' => __( 'Logged-In User', 'tpd-tool' ),
					),
				)
			);
		}

		public function render() {
			$taxonomy       = $this->get_settings( 'taxonomy' ) ?: $this->default_taxonomy;
			$display_format = $this->get_settings( 'display_format' ) ?: 'comma';
			$separator      = (string) $this->get_settings( 'separator' );
			$max_terms      = absint( $this->get_settings( 'max_terms' ) );
			$source_mode    = $this->get_settings( 'source_mode' ) ?: 'auto';

			if ( '' === $separator ) {
				$separator = ', ';
			}

			$terms = class_exists( 'TPD_Tool_CPT' ) ? TPD_Tool_CPT::resolve_taxonomy_terms( $taxonomy, 0, 0, $source_mode ) : array();
			if ( empty( $terms ) ) {
				return;
			}

			if ( $max_terms > 0 && count( $terms ) > $max_terms ) {
				$terms = array_slice( $terms, 0, $max_terms );
			}

			if ( 'pills' === $display_format || 'pill_links' === $display_format ) {
				$out = '<span class="tpd-tax-pills" style="display:inline-flex;flex-wrap:wrap;gap:6px;align-items:center;">';
				$pill_style = 'display:inline-block;padding:4px 10px;border-radius:999px;background:#eef7f8;border:1px solid #cce3e6;color:#00808d;font-size:12px;font-weight:600;line-height:1.3;text-decoration:none;';
				foreach ( $terms as $term ) {
					if ( 'pill_links' === $display_format ) {
						$link = get_term_link( $term );
						if ( ! is_wp_error( $link ) ) {
							$out .= '<a href="' . esc_url( $link ) . '" style="' . esc_attr( $pill_style ) . '">' . esc_html( $term->name ) . '</a>';
							continue;
						}
					}
					$out .= '<span style="' . esc_attr( $pill_style ) . '">' . esc_html( $term->name ) . '</span>';
				}
				$out .= '</span>';
				echo wp_kses_post( $out );
				return;
			}

			$parts = array();
			foreach ( $terms as $term ) {
				if ( 'links' === $display_format ) {
					$link = get_term_link( $term );
					if ( ! is_wp_error( $link ) ) {
						$parts[] = '<a href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a>';
						continue;
					}
				}
				$parts[] = esc_html( $term->name );
			}

			echo wp_kses_post( implode( esc_html( $separator ), $parts ) );
		}
	}

	class TPD_Dynamic_Tag_Taxonomy extends TPD_Abstract_Taxonomy_Tag {
		protected $default_taxonomy = 'travel_destination';
		public function get_name()  { return 'tpd-dynamic-taxonomy'; }
		public function get_title() { return __( 'TPD Taxonomy Terms (Destinations, Styles, Country, Type)', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Destinations extends TPD_Abstract_Taxonomy_Tag {
		protected $default_taxonomy = 'travel_destination';
		public function get_name()  { return 'tpd-advisor-destinations'; }
		public function get_title() { return __( 'Advisor Travel Destinations (Taxonomy)', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Travel_Styles extends TPD_Abstract_Taxonomy_Tag {
		protected $default_taxonomy = 'travel_style';
		public function get_name()  { return 'tpd-advisor-travel-styles'; }
		public function get_title() { return __( 'Advisor Travel Styles (Taxonomy)', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Advisor_Country extends TPD_Abstract_Taxonomy_Tag {
		protected $default_taxonomy = 'advisor_country';
		public function get_name()  { return 'tpd-advisor-country'; }
		public function get_title() { return __( 'Advisor Country (Taxonomy)', 'tpd-tool' ); }
		public function get_group() { return 'tpd-advisor-tags'; }
	}

	class TPD_Tag_Supplier_Types extends TPD_Abstract_Taxonomy_Tag {
		protected $default_taxonomy = 'supplier_type';
		public function get_name()  { return 'tpd-supplier-types'; }
		public function get_title() { return __( 'Supplier Types / Categories (Taxonomy)', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}

	class TPD_Tag_Supplier_Destinations extends TPD_Abstract_Taxonomy_Tag {
		protected $default_taxonomy = 'travel_destination';
		public function get_name()  { return 'tpd-supplier-destinations'; }
		public function get_title() { return __( 'Supplier Destinations (Taxonomy)', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}

	class TPD_Tag_Supplier_Travel_Styles extends TPD_Abstract_Taxonomy_Tag {
		protected $default_taxonomy = 'travel_style';
		public function get_name()  { return 'tpd-supplier-travel-styles'; }
		public function get_title() { return __( 'Supplier Travel Styles (Taxonomy)', 'tpd-tool' ); }
		public function get_group() { return 'tpd-supplier-tags'; }
	}
}

if ( class_exists( '\Elementor\Core\DynamicTags\Data_Tag' ) ) {

	/**
	 * TPD Dynamic Image Tag (Headshot, Agency/Supplier Logo, Cover Banner)
	 */
	class TPD_Dynamic_Tag_Image extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'tpd-dynamic-image';
		}

		public function get_title() {
			return __( 'TPD Image (Headshot, Logo, Banner)', 'tpd-tool' );
		}

		public function get_group() {
			return 'tpd-advisor-tags';
		}

		public function get_categories() {
			return array(
				\Elementor\Modules\DynamicTags\Module::IMAGE_CATEGORY,
				\Elementor\Modules\DynamicTags\Module::MEDIA_CATEGORY,
			);
		}

		protected function register_controls() {
			$this->add_control(
				'image_field',
				array(
					'label'   => __( 'Image Field', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'tpd_headshot_url',
					'options' => array(
						'tpd_headshot_url' => __( 'Headshot / Avatar Photo (tpd_headshot_url)', 'tpd-tool' ),
						'tpd_logo_url'     => __( 'Agency / Supplier Brand Logo (tpd_logo_url)', 'tpd-tool' ),
						'tpd_banner_url'   => __( 'Profile / Showcase Hero Banner (tpd_banner_url)', 'tpd-tool' ),
						'custom_meta'      => __( 'Custom Image Meta / ACF Key...', 'tpd-tool' ),
					),
				)
			);

			$this->add_control(
				'custom_meta_key',
				array(
					'label'       => __( 'Custom Image Meta Key', 'tpd-tool' ),
					'type'        => \Elementor\Controls_Manager::TEXT,
					'placeholder' => 'my_custom_image_url',
					'condition'   => array(
						'image_field' => 'custom_meta',
					),
				)
			);

			$this->add_control(
				'source_mode',
				array(
					'label'   => __( 'Data Context', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'auto',
					'options' => array(
						'auto'         => __( 'Auto (Current Post or Logged-In User)', 'tpd-tool' ),
						'current_post' => __( 'Current Post / Loop Item', 'tpd-tool' ),
						'current_user' => __( 'Logged-In User', 'tpd-tool' ),
					),
				)
			);

			$this->add_control(
				'fallback_image',
				array(
					'label' => __( 'Fallback Image', 'tpd-tool' ),
					'type'  => \Elementor\Controls_Manager::MEDIA,
				)
			);
		}

		public function get_value( array $options = array() ) {
			$field_key   = $this->get_settings( 'image_field' );
			$custom_key  = $this->get_settings( 'custom_meta_key' );
			$source_mode = $this->get_settings( 'source_mode' ) ?: 'auto';

			if ( 'custom_meta' === $field_key ) {
				$field_key = $custom_key;
			}

			$url = class_exists( 'TPD_Tool_CPT' ) ? TPD_Tool_CPT::resolve_field_value( $field_key, 0, 0, $source_mode ) : '';

			if ( empty( $url ) ) {
				$fallback = $this->get_settings( 'fallback_image' );
				if ( ! empty( $fallback['url'] ) ) {
					return $fallback;
				}
				return array(
					'id'  => 0,
					'url' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80',
				);
			}

			$att_id = attachment_url_to_postid( $url );
			return array(
				'id'  => $att_id ?: 0,
				'url' => $url,
			);
		}
	}

	/**
	 * TPD Dynamic URL / Social / Booking Link Tag
	 */
	class TPD_Dynamic_Tag_URL extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'tpd-dynamic-url';
		}

		public function get_title() {
			return __( 'TPD URL (Website, Booking, Social, Contact)', 'tpd-tool' );
		}

		public function get_group() {
			return 'tpd-advisor-tags';
		}

		public function get_categories() {
			return array(
				\Elementor\Modules\DynamicTags\Module::URL_CATEGORY,
			);
		}

		protected function register_controls() {
			$this->add_control(
				'url_field',
				array(
					'label'   => __( 'Select Link / URL Field', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'permalink',
					'options' => array(
						'permalink'              => __( 'Public Directory Profile Permalink', 'tpd-tool' ),
						'tpd_website'            => __( 'Advisor Website URL (tpd_website)', 'tpd-tool' ),
						'tpd_booking_portal_url' => __( 'Supplier Booking Portal URL (tpd_booking_portal_url)', 'tpd-tool' ),
						'tpd_main_video_url'     => __( 'Supplier Showcase Video URL (tpd_main_video_url)', 'tpd-tool' ),
						'email_mailto'           => __( 'Direct Email Link (mailto:)', 'tpd-tool' ),
						'phone_tel'              => __( 'Direct Phone Call Link (tel:)', 'tpd-tool' ),
						'tpd_social_facebook'    => __( 'Facebook URL (tpd_social_facebook)', 'tpd-tool' ),
						'tpd_social_instagram'   => __( 'Instagram URL (tpd_social_instagram)', 'tpd-tool' ),
						'tpd_social_linkedin'    => __( 'LinkedIn URL (tpd_social_linkedin)', 'tpd-tool' ),
						'tpd_social_youtube'     => __( 'YouTube URL (tpd_social_youtube)', 'tpd-tool' ),
						'tpd_social_tiktok'      => __( 'TikTok URL (tpd_social_tiktok)', 'tpd-tool' ),
						'tpd_social_twitter'     => __( 'X / Twitter URL (tpd_social_twitter)', 'tpd-tool' ),
						'custom_meta'            => __( 'Custom URL Meta / ACF Key...', 'tpd-tool' ),
					),
				)
			);

			$this->add_control(
				'custom_meta_key',
				array(
					'label'       => __( 'Custom URL Meta Key', 'tpd-tool' ),
					'type'        => \Elementor\Controls_Manager::TEXT,
					'placeholder' => 'my_custom_url',
					'condition'   => array(
						'url_field' => 'custom_meta',
					),
				)
			);

			$this->add_control(
				'source_mode',
				array(
					'label'   => __( 'Data Context', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'auto',
					'options' => array(
						'auto'         => __( 'Auto (Current Post or Logged-In User)', 'tpd-tool' ),
						'current_post' => __( 'Current Post / Loop Item', 'tpd-tool' ),
						'current_user' => __( 'Logged-In User', 'tpd-tool' ),
					),
				)
			);
		}

		public function get_value( array $options = array() ) {
			$url_field   = $this->get_settings( 'url_field' );
			$custom_key  = $this->get_settings( 'custom_meta_key' );
			$source_mode = $this->get_settings( 'source_mode' ) ?: 'auto';

			if ( 'custom_meta' === $url_field ) {
				$url_field = $custom_key;
			}

			if ( 'email_mailto' === $url_field ) {
				$email = class_exists( 'TPD_Tool_CPT' ) ? TPD_Tool_CPT::resolve_field_value( 'email', 0, 0, $source_mode ) : '';
				return $email ? 'mailto:' . $email : '#';
			}

			if ( 'phone_tel' === $url_field ) {
				$phone = class_exists( 'TPD_Tool_CPT' ) ? TPD_Tool_CPT::resolve_field_value( 'tpd_phone', 0, 0, $source_mode ) : '';
				if ( ! $phone && class_exists( 'TPD_Tool_CPT' ) ) {
					$phone = TPD_Tool_CPT::resolve_field_value( 'tpd_primary_rep_phone', 0, 0, $source_mode );
				}
				return $phone ? 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) : '#';
			}

			$val = class_exists( 'TPD_Tool_CPT' ) ? TPD_Tool_CPT::resolve_field_value( $url_field, 0, 0, $source_mode ) : '';
			return $val ?: '#';
		}
	}

	/**
	 * TPD Dynamic Gallery Tag (For Elementor Pro Gallery widgets & carousels)
	 */
	class TPD_Dynamic_Tag_Gallery extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'tpd-dynamic-gallery';
		}

		public function get_title() {
			return __( 'TPD Photo Gallery (Advisor & Supplier Albums)', 'tpd-tool' );
		}

		public function get_group() {
			return 'tpd-advisor-tags';
		}

		public function get_categories() {
			$cats = array();
			if ( defined( '\Elementor\Modules\DynamicTags\Module::GALLERY_CATEGORY' ) ) {
				$cats[] = \Elementor\Modules\DynamicTags\Module::GALLERY_CATEGORY;
			}
			$cats[] = 'gallery';
			return array_unique( $cats );
		}

		protected function register_controls() {
			$this->add_control(
				'source_mode',
				array(
					'label'   => __( 'Data Context', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'auto',
					'options' => array(
						'auto'         => __( 'Auto (Current Post or Logged-In User)', 'tpd-tool' ),
						'current_post' => __( 'Current Post / Loop Item', 'tpd-tool' ),
						'current_user' => __( 'Logged-In User', 'tpd-tool' ),
					),
				)
			);
		}

		public function get_value( array $options = array() ) {
			$source_mode = $this->get_settings( 'source_mode' ) ?: 'auto';
			$user_id     = 0;
			$post_id     = 0;

			if ( 'current_user' === $source_mode ) {
				$user_id = get_current_user_id();
			} elseif ( 'current_post' === $source_mode ) {
				$post_id = get_the_ID();
			} else {
				$post_id = get_the_ID();
				if ( ! $post_id || ! in_array( get_post_type( $post_id ), array( 'travel_advisor', 'supplier_listing' ), true ) ) {
					$user_id = get_current_user_id();
				}
			}

			$gallery = class_exists( 'TPD_Tool_Profile_Editor' ) ? TPD_Tool_Profile_Editor::get_user_gallery( $user_id, $post_id ) : array();

			$results = array();
			if ( is_array( $gallery ) ) {
				foreach ( $gallery as $img_url ) {
					if ( empty( $img_url ) ) continue;
					$att_id = attachment_url_to_postid( $img_url );
					$results[] = array(
						'id'  => $att_id ?: 0,
						'url' => $img_url,
					);
				}
			}

			return $results;
		}
	}

	/**
	 * TPD Directory Archive Filter URL Tag
	 * Assigns any Homepage Card / Image Box / Icon Box / Container / Button Link
	 * to redirect directly to the Advisor or Supplier Archive pre-filtered by a Taxonomy Term or Location.
	 */
	class TPD_Dynamic_Tag_Archive_Filter_URL extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'tpd-archive-filter-url';
		}

		public function get_title() {
			return __( 'TPD Archive Filter Link (By Style, Destination, Location, Type)', 'tpd-tool' );
		}

		public function get_group() {
			return 'tpd-advisor-tags';
		}

		public function get_categories() {
			return array(
				\Elementor\Modules\DynamicTags\Module::URL_CATEGORY,
			);
		}

		protected function register_controls() {
			$this->add_control(
				'target_directory',
				array(
					'label'   => __( 'Redirect Target Page', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'advisor',
					'options' => array(
						'advisor'      => __( 'Travel Advisor Archive (/advisors/)', 'tpd-tool' ),
						'supplier'     => __( 'Supplier Partner Archive (/suppliers/)', 'tpd-tool' ),
						'custom'       => __( 'Custom Elementor Archive Page URL', 'tpd-tool' ),
						'term_archive' => __( 'Native WordPress Term Archive Link', 'tpd-tool' ),
					),
				)
			);

			$this->add_control(
				'custom_archive_url',
				array(
					'label'       => __( 'Custom Archive Page URL', 'tpd-tool' ),
					'type'        => \Elementor\Controls_Manager::TEXT,
					'placeholder' => home_url( '/advisors/' ),
					'condition'   => array(
						'target_directory' => 'custom',
					),
				)
			);

			$this->add_control(
				'filter_param',
				array(
					'label'   => __( 'Taxonomy / Filter Type', 'tpd-tool' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'destination',
					'options' => array(
						'destination' => __( 'Travel Destination (travel_destination)', 'tpd-tool' ),
						'style'       => __( 'Travel Style / Type of Travel (travel_style)', 'tpd-tool' ),
						'country'     => __( 'Country (advisor_country)', 'tpd-tool' ),
						'location'    => __( 'City / Location Search (location)', 'tpd-tool' ),
						'type'        => __( 'Supplier Type (supplier_type)', 'tpd-tool' ),
						'q'           => __( 'Keyword Search (q)', 'tpd-tool' ),
						'none'        => __( 'All Results (No Filter)', 'tpd-tool' ),
					),
				)
			);

			$this->add_control(
				'destination_term',
				array(
					'label'     => __( 'Choose Destination Term', 'tpd-tool' ),
					'type'      => \Elementor\Controls_Manager::SELECT,
					'default'   => '',
					'options'   => tpd_get_elementor_taxonomy_term_options( 'travel_destination' ),
					'condition' => array(
						'filter_param' => 'destination',
					),
				)
			);

			$this->add_control(
				'style_term',
				array(
					'label'     => __( 'Choose Travel Style / Type Term', 'tpd-tool' ),
					'type'      => \Elementor\Controls_Manager::SELECT,
					'default'   => '',
					'options'   => tpd_get_elementor_taxonomy_term_options( 'travel_style' ),
					'condition' => array(
						'filter_param' => 'style',
					),
				)
			);

			$this->add_control(
				'country_term',
				array(
					'label'     => __( 'Choose Country Term', 'tpd-tool' ),
					'type'      => \Elementor\Controls_Manager::SELECT,
					'default'   => '',
					'options'   => tpd_get_elementor_taxonomy_term_options( 'advisor_country' ),
					'condition' => array(
						'filter_param' => 'country',
					),
				)
			);

			$this->add_control(
				'supplier_type_term',
				array(
					'label'     => __( 'Choose Supplier Type Term', 'tpd-tool' ),
					'type'      => \Elementor\Controls_Manager::SELECT,
					'default'   => '',
					'options'   => tpd_get_elementor_taxonomy_term_options( 'supplier_type' ),
					'condition' => array(
						'filter_param' => 'type',
					),
				)
			);

			$this->add_control(
				'custom_term_value',
				array(
					'label'       => __( 'Or Custom Term / Location Text', 'tpd-tool' ),
					'type'        => \Elementor\Controls_Manager::TEXT,
					'placeholder' => __( 'e.g. Miami, Rome, All-Inclusive', 'tpd-tool' ),
					'description' => __( 'Overrides the dropdown above when filled; required for City/Location or Keyword.', 'tpd-tool' ),
					'condition'   => array(
						'filter_param!' => 'none',
					),
				)
			);
		}

		public function get_value( array $options = array() ) {
			$target_dir   = $this->get_settings( 'target_directory' ) ?: 'advisor';
			$filter_param = $this->get_settings( 'filter_param' ) ?: 'destination';
			$custom_val   = trim( (string) $this->get_settings( 'custom_term_value' ) );

			$term_slug = '';
			$tax_slug  = '';
			if ( 'destination' === $filter_param ) {
				$tax_slug  = 'travel_destination';
				$term_slug = (string) $this->get_settings( 'destination_term' );
			} elseif ( 'style' === $filter_param ) {
				$tax_slug  = 'travel_style';
				$term_slug = (string) $this->get_settings( 'style_term' );
			} elseif ( 'country' === $filter_param ) {
				$tax_slug  = 'advisor_country';
				$term_slug = (string) $this->get_settings( 'country_term' );
			} elseif ( 'type' === $filter_param ) {
				$tax_slug  = 'supplier_type';
				$term_slug = (string) $this->get_settings( 'supplier_type_term' );
			}

			// If user chose Native WordPress Term Archive Link, resolve get_term_link() directly.
			if ( 'term_archive' === $target_dir && '' !== $tax_slug ) {
				$lookup = '' !== $custom_val ? $custom_val : $term_slug;
				if ( '' !== $lookup ) {
					$term = get_term_by( 'slug', $lookup, $tax_slug );
					if ( ! $term || is_wp_error( $term ) ) {
						$term = get_term_by( 'name', $lookup, $tax_slug );
					}
					if ( $term && ! is_wp_error( $term ) ) {
						$link = get_term_link( $term );
						if ( ! is_wp_error( $link ) ) {
							return $link;
						}
					}
				}
			}

			if ( 'custom' === $target_dir && ! empty( $this->get_settings( 'custom_archive_url' ) ) ) {
				$base_url = esc_url_raw( $this->get_settings( 'custom_archive_url' ) );
			} elseif ( 'supplier' === $target_dir ) {
				$base_url = get_post_type_archive_link( 'supplier_listing' ) ?: home_url( '/suppliers/' );
			} else {
				$base_url = get_post_type_archive_link( 'travel_advisor' ) ?: home_url( '/advisors/' );
			}

			if ( 'none' === $filter_param ) {
				return $base_url;
			}

			$filter_val = $custom_val;
			if ( '' === $filter_val && '' !== $term_slug ) {
				if ( '' !== $tax_slug ) {
					$term = get_term_by( 'slug', $term_slug, $tax_slug );
					$filter_val = ( $term && ! is_wp_error( $term ) ) ? wp_specialchars_decode( $term->name, ENT_QUOTES ) : $term_slug;
				} else {
					$filter_val = $term_slug;
				}
			}

			if ( '' === $filter_val ) {
				return $base_url;
			}

			return add_query_arg( sanitize_key( $filter_param ), $filter_val, $base_url );
		}
	}
}
