<?php
/**
 * Stelt op basis van een sjabloon een concept-acquisitiemail per lead op.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class YLA_Email_Drafter {

	/**
	 * Vult de placeholders in een sjabloon met leadgegevens.
	 *
	 * @param string $template Tekst met {placeholders}.
	 * @param array  $lead     Leadgegevens (name, location, website).
	 * @param array  $settings Plugin-instellingen.
	 * @return string
	 */
	private static function fill( $template, array $lead, array $settings ) {
		$company  = $lead['name'] ? $lead['name'] : __( 'het bedrijf', 'youi-lead-agent' );
		$location = $lead['location'] ? $lead['location'] : ( $lead['address'] ?? '' );

		$replacements = array(
			'{company}'     => $company,
			'{location}'    => $location,
			'{website}'     => $lead['website'] ?? '',
			'{my_company}'  => $settings['my_company'] ?? '',
			'{sender_name}' => $settings['sender_name'] ?? '',
		);

		return strtr( $template, $replacements );
	}

	/**
	 * Bouwt het onderwerp van de concept-mail.
	 *
	 * @param array $lead     Leadgegevens.
	 * @param array $settings Instellingen.
	 * @return string
	 */
	public static function subject( array $lead, array $settings ) {
		return self::fill( $settings['email_subject'] ?? '', $lead, $settings );
	}

	/**
	 * Bouwt de body van de concept-mail.
	 *
	 * @param array $lead     Leadgegevens.
	 * @param array $settings Instellingen.
	 * @return string
	 */
	public static function body( array $lead, array $settings ) {
		return self::fill( $settings['email_body'] ?? '', $lead, $settings );
	}
}
