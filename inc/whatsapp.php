<?php
/**
 * WhatsApp: shown ONLY in the footer contact list and on the Contact page (owner decision 2026-12-09).
 * Contact page: add the shortcode [mdhl_whatsapp] (optional label="..." message="...").
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

function mdhl_whatsapp_number() {
	return preg_replace( '/\D+/', '', (string) mdhl_opt( 'whatsapp_number' ) );
}

/**
 * wa.me link with an optional pre-filled message. Empty string when no number is set.
 */
function mdhl_whatsapp_url( $message = '' ) {
	$number = mdhl_whatsapp_number();
	if ( ! $number ) {
		return '';
	}
	$url = 'https://wa.me/' . $number;
	return '' === $message ? $url : $url . '?text=' . rawurlencode( $message );
}

/**
 * [mdhl_whatsapp label="Chat with us on WhatsApp" message="Hi, ..."] for the Contact page.
 */
add_shortcode(
	'mdhl_whatsapp',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'label'   => __( 'Chat with us on WhatsApp', 'mdhl' ),
				'message' => '',
			),
			$atts,
			'mdhl_whatsapp'
		);
		$url = mdhl_whatsapp_url( $atts['message'] );
		if ( ! $url ) {
			return '';
		}
		return sprintf(
			'<p><a class="button btn-whatsapp btn-lg" href="%1$s" target="_blank" rel="noopener">%2$s<span>%3$s</span></a></p>',
			esc_url( $url ),
			mdhl_get_icon( 'whatsapp', 20 ),
			esc_html( $atts['label'] )
		);
	}
);
