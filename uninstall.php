<?php
/**
 * ACSD - La ștergerea pluginului: doar setările. Tabelele cu retrageri, reclamații
 * și istoricul de prețuri rămân: sunt dovada magazinului față de clienți. Pagina anunțului rămâne a clientului,
 * iar conformkit_page_id rămâne ca o reinstalare să n-o dubleze.
 *
 * @package ConformKit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array(
	'conformkit_language',
	'conformkit_footer_link',
	'conformkit_checkout',
	'conformkit_footer_action',
	'conformkit_checkout_action',
	'conformkit_link_target',
	'conformkit_custom_url',
	'conformkit_product',
	'conformkit_product_action',
	'conformkit_withdrawal_enabled',
	'conformkit_withdrawal_page',
	'conformkit_withdrawal_days',
	'conformkit_withdrawal_footer',
	'conformkit_withdrawal_label',
	'conformkit_withdrawal_notify',
	'conformkit_trader_name',
	'conformkit_trader_cui',
	'conformkit_trader_regcom',
	'conformkit_trader_capital',
	'conformkit_trader_address',
	'conformkit_trader_return',
	'conformkit_trader_phone',
	'conformkit_trader_email',
	'conformkit_company_footer',
	'conformkit_prices_enabled',
	'conformkit_prices_fallback',
	'conformkit_garan_enabled',
	'conformkit_garan_display',
	'conformkit_gpsr_enabled',
	'conformkit_claims_enabled',
	'conformkit_claims_page',
	'conformkit_options_version',
	'conformkit_odr_scan',
	'conformkit_anpc_sal',
	'conformkit_anpc_sal_image',
	'conformkit_anpc_sal_src',
	'conformkit_mediator',
	'conformkit_country',
	'conformkit_complaints_book',
	'conformkit_setup',
) as $conformkit_option ) {
	delete_option( $conformkit_option );
}

// ACSD - Implicitele GPSR vechi se șterg doar după ce ConformKit Product Compliance Fields le-a copiat.
if ( 'done' === get_option( 'ckpcf_migrated' ) ) {
	foreach ( array( 'conformkit_gpsr_manufacturer', 'conformkit_gpsr_responsible', 'conformkit_gpsr_warnings' ) as $conformkit_option ) {
		delete_option( $conformkit_option );
	}
}

delete_transient( 'conformkit_pcf_available' );

// ACSD - PDF-urile modelului de formular păstrate în cache (câte unul pe limbă).
foreach ( array( 'bg', 'cs', 'da', 'de', 'el', 'en', 'es', 'et', 'fi', 'fr', 'ga', 'hr', 'hu', 'it', 'lt', 'lv', 'mt', 'nl', 'pl', 'pt', 'ro', 'sk', 'sl', 'sv' ) as $conformkit_language ) {
	delete_transient( 'conformkit_model_pdf_' . $conformkit_language );
}
