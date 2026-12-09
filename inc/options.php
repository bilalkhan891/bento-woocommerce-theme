<?php
/**
 * Store settings (Appearance → Customize → MDHL Store) and colour tokens.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings schema: section => [ key => [label, type, default] ].
 */
function mdhl_options_schema() {
	return array(
		'mdhl_brand'    => array(
			'title'  => __( 'Brand colours', 'mdhl' ),
			'fields' => array(
				'color_accent' => array( __( 'MDHL orange: logo, Buy now, badges, sale prices', 'mdhl' ), 'color', '#fe5200' ),
				'color_brand'  => array( __( 'Dark colour: announcement bar, footer, main buttons', 'mdhl' ), 'color', '#1a1a1a' ),
				'color_bg'     => array( __( 'Page background', 'mdhl' ), 'color', '#ffffff' ),
			),
		),
		'mdhl_header'   => array(
			'title'  => __( 'Header & announcement', 'mdhl' ),
			'fields' => array(
				'announcement'      => array( __( 'Announcement bar text (blank hides it)', 'mdhl' ), 'text', __( 'Cash on delivery all over Pakistan', 'mdhl' ) ),
				'announcement_link' => array( __( 'Announcement link (optional)', 'mdhl' ), 'url', '' ),
			),
		),
		'mdhl_ordering' => array(
			'title'  => __( 'Promises & WhatsApp', 'mdhl' ),
			'fields' => array(
				'whatsapp_number' => array( __( 'WhatsApp number, international format without + (e.g. 923001234567). Shown only in the footer and via the [mdhl_whatsapp] shortcode on the Contact page.', 'mdhl' ), 'text', '' ),
				'promise_1'       => array( __( 'Promise 1', 'mdhl' ), 'text', __( 'Cash on delivery all over Pakistan', 'mdhl' ) ),
				'promise_2'       => array( __( 'Promise 2', 'mdhl' ), 'text', __( 'Delivery in 2–5 working days', 'mdhl' ) ),
				'promise_3'       => array( __( 'Promise 3', 'mdhl' ), 'text', __( '7-day easy returns', 'mdhl' ) ),
				'promise_4'       => array( __( 'Promise 4', 'mdhl' ), 'text', __( '100% original MDHL products', 'mdhl' ) ),
				'promise_1_sub'   => array( __( 'Promise 1, small text (product page)', 'mdhl' ), 'text', __( 'Pay when your order arrives', 'mdhl' ) ),
				'promise_2_sub'   => array( __( 'Promise 2, small text (product page)', 'mdhl' ), 'text', __( 'Anywhere in Pakistan', 'mdhl' ) ),
				'promise_3_sub'   => array( __( 'Promise 3, small text (product page)', 'mdhl' ), 'text', __( 'Unused, in the original box', 'mdhl' ) ),
				'promise_4_sub'   => array( __( 'Promise 4, small text (product page)', 'mdhl' ), 'text', __( 'Sealed original packaging', 'mdhl' ) ),
				'delivery_returns' => array( __( 'Product page "Delivery & returns" tab (blank hides the tab)', 'mdhl' ), 'textarea', __( "We deliver anywhere in Pakistan in 2–5 working days. Pay cash when your order arrives.\n\nIf something isn't right, contact us within 7 days of delivery. Items must be unused and in their original box.", 'mdhl' ) ),
			),
		),
		'mdhl_home'     => array(
			'title'  => __( 'Home page', 'mdhl' ),
			'fields' => array(
				'hero_eyebrow' => array( __( 'Hero small text', 'mdhl' ), 'text', __( 'Official MDHL store', 'mdhl' ) ),
				'hero_title'   => array( __( 'Hero heading', 'mdhl' ), 'text', __( 'Genuine MDHL products, delivered to your door', 'mdhl' ) ),
				'hero_text'    => array( __( 'Hero text', 'mdhl' ), 'textarea', __( 'Shop the full MDHL range with cash on delivery anywhere in Pakistan.', 'mdhl' ) ),
				'hero_button'  => array( __( 'Hero button label', 'mdhl' ), 'text', __( 'Shop now', 'mdhl' ) ),
				'hero_image'   => array( __( 'Hero image', 'mdhl' ), 'image', 0 ),
			),
		),
		'mdhl_footer'   => array(
			'title'  => __( 'Footer & contact', 'mdhl' ),
			'fields' => array(
				'footer_about' => array( __( 'About text', 'mdhl' ), 'textarea', __( 'The official online store for MDHL products in Pakistan.', 'mdhl' ) ),
				'phone'        => array( __( 'Phone', 'mdhl' ), 'text', '' ),
				'email'        => array( __( 'Email', 'mdhl' ), 'text', '' ),
				'address'      => array( __( 'Address', 'mdhl' ), 'textarea', '' ),
				'hours'        => array( __( 'Opening hours', 'mdhl' ), 'text', '' ),
				'facebook'     => array( __( 'Facebook URL', 'mdhl' ), 'url', '' ),
				'instagram'    => array( __( 'Instagram URL', 'mdhl' ), 'url', '' ),
				'tiktok'       => array( __( 'TikTok URL', 'mdhl' ), 'url', '' ),
				'youtube'      => array( __( 'YouTube URL', 'mdhl' ), 'url', '' ),
				'payment_text' => array( __( 'Payment methods line', 'mdhl' ), 'text', __( 'Cash on delivery · Bank transfer · JazzCash · Easypaisa', 'mdhl' ) ),
				'credit'       => array( __( 'Footer credit (optional)', 'mdhl' ), 'text', '' ),
			),
		),
	);
}

/**
 * Read one setting (falls back to the schema default).
 */
function mdhl_opt( $key ) {
	static $defaults = null;
	if ( null === $defaults ) {
		$defaults = array();
		foreach ( mdhl_options_schema() as $section ) {
			foreach ( $section['fields'] as $id => $field ) {
				$defaults[ $id ] = $field[2];
			}
		}
	}
	return get_theme_mod( 'mdhl_' . $key, $defaults[ $key ] ?? '' );
}

function mdhl_customize_register( $wp_customize ) {
	$wp_customize->add_panel( 'mdhl', array( 'title' => __( 'MDHL Store', 'mdhl' ), 'priority' => 30 ) );

	$sanitizers = array(
		'color'    => 'sanitize_hex_color',
		'text'     => 'sanitize_text_field',
		'textarea' => 'sanitize_textarea_field',
		'url'      => 'esc_url_raw',
		'image'    => 'absint',
		'checkbox' => 'rest_sanitize_boolean',
	);

	foreach ( mdhl_options_schema() as $section_id => $section ) {
		$wp_customize->add_section( $section_id, array( 'title' => $section['title'], 'panel' => 'mdhl' ) );
		foreach ( $section['fields'] as $id => $field ) {
			list( $label, $type, $default ) = $field;
			$setting = 'mdhl_' . $id;
			$wp_customize->add_setting(
				$setting,
				array(
					'default'           => $default,
					'sanitize_callback' => $sanitizers[ $type ],
				)
			);
			if ( 'color' === $type ) {
				$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $setting, array( 'label' => $label, 'section' => $section_id ) ) );
			} elseif ( 'image' === $type ) {
				$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $setting, array( 'label' => $label, 'section' => $section_id, 'mime_type' => 'image' ) ) );
			} else {
				$wp_customize->add_control( $setting, array( 'label' => $label, 'section' => $section_id, 'type' => $type ) );
			}
		}
	}
}
add_action( 'customize_register', 'mdhl_customize_register' );

/**
 * Print the colour tokens chosen in the Customizer.
 */
function mdhl_color_tokens() {
	$brand  = sanitize_hex_color( mdhl_opt( 'color_brand' ) ) ?: '#1a1a1a';
	$accent = sanitize_hex_color( mdhl_opt( 'color_accent' ) ) ?: '#fe5200';
	$bg     = sanitize_hex_color( mdhl_opt( 'color_bg' ) ) ?: '#ffffff';
	printf( "<style id=\"mdhl-tokens\">:root{--brand:%s;--accent:%s;--bg:%s}</style>\n", esc_html( $brand ), esc_html( $accent ), esc_html( $bg ) );
}
add_action( 'wp_head', 'mdhl_color_tokens', 20 );

/**
 * On theme activation, give WooCommerce's order emails the MDHL orange
 * (only if the store still uses WooCommerce's default email colour).
 */
function mdhl_sync_wc_email_color() {
	$current  = strtolower( (string) get_option( 'woocommerce_email_base_color', '' ) );
	$defaults = array( '', '#720eec', '#7f54b3', '#96588a', '#8526ff' );
	if ( in_array( $current, $defaults, true ) ) {
		update_option( 'woocommerce_email_base_color', sanitize_hex_color( mdhl_opt( 'color_accent' ) ) ?: '#fe5200' );
	}
}
add_action( 'after_switch_theme', 'mdhl_sync_wc_email_color' );
