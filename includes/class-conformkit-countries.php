<?php
/**
 * ACSD - Country of the shop: what each EU country asks a web shop to show about consumer disputes.
 * Base: Directive 2013/11/EU, Article 13 (duty of the country where the trader is established).
 * Only the admin screen uses the rules; the front end reads one autoloaded option.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Countries {

	const OPTION = 'conformkit_country';

	// ACSD - "My shop is outside the EU".
	const OUTSIDE = 'XX';

	// ACSD - Official list of dispute bodies, per country (European Commission).
	const BODIES_URL = 'https://consumer-redress.ec.europa.eu/dispute-resolution-bodies';

	const DIRECTIVE = 'Directive 2013/11/EU, Article 13';

	// ACSD - Belgium: from this day every business must take part before the Consumer Ombudsman Service (law of 30 October 2026, Art. 24 and 33).
	const BE_FROM = '2027-01-01';

	/**
	 * ACSD - Country code => flag code of ConformKit_Admin_UI::flag().
	 */
	const FLAGS = array(
		'AT' => 'at',
		'BE' => 'be',
		'BG' => 'bg',
		'CY' => 'cy',
		'CZ' => 'cs',
		'DE' => 'de',
		'DK' => 'da',
		'EE' => 'et',
		'ES' => 'es',
		'FI' => 'fi',
		'FR' => 'fr',
		'GR' => 'el',
		'HR' => 'hr',
		'HU' => 'hu',
		'IE' => 'ga',
		'IT' => 'it',
		'LT' => 'lt',
		'LU' => 'lu',
		'LV' => 'lv',
		'MT' => 'mt',
		'NL' => 'nl',
		'PL' => 'pl',
		'PT' => 'pt',
		'RO' => 'ro',
		'SE' => 'sv',
		'SI' => 'sl',
		'SK' => 'sk',
	);

	/**
	 * ACSD - Names of the 27 EU countries, sorted for the select.
	 *
	 * @return array<string,string>
	 */
	public static function names() {
		$names = array(
			'AT' => __( 'Austria', 'conformkit' ),
			'BE' => __( 'Belgium', 'conformkit' ),
			'BG' => __( 'Bulgaria', 'conformkit' ),
			'HR' => __( 'Croatia', 'conformkit' ),
			'CY' => __( 'Cyprus', 'conformkit' ),
			'CZ' => __( 'Czechia', 'conformkit' ),
			'DK' => __( 'Denmark', 'conformkit' ),
			'EE' => __( 'Estonia', 'conformkit' ),
			'FI' => __( 'Finland', 'conformkit' ),
			'FR' => __( 'France', 'conformkit' ),
			'DE' => __( 'Germany', 'conformkit' ),
			'GR' => __( 'Greece', 'conformkit' ),
			'HU' => __( 'Hungary', 'conformkit' ),
			'IE' => __( 'Ireland', 'conformkit' ),
			'IT' => __( 'Italy', 'conformkit' ),
			'LV' => __( 'Latvia', 'conformkit' ),
			'LT' => __( 'Lithuania', 'conformkit' ),
			'LU' => __( 'Luxembourg', 'conformkit' ),
			'MT' => __( 'Malta', 'conformkit' ),
			'NL' => __( 'Netherlands', 'conformkit' ),
			'PL' => __( 'Poland', 'conformkit' ),
			'PT' => __( 'Portugal', 'conformkit' ),
			'RO' => __( 'Romania', 'conformkit' ),
			'SK' => __( 'Slovakia', 'conformkit' ),
			'SI' => __( 'Slovenia', 'conformkit' ),
			'ES' => __( 'Spain', 'conformkit' ),
			'SE' => __( 'Sweden', 'conformkit' ),
		);
		asort( $names );
		return $names;
	}

	/**
	 * ACSD - Rule of a country for the dispute body block.
	 * duty: all = shops in general, if = only when joined or obliged, size = Germany, choice = Slovenia, extra = Romania (optional block), soon = Belgium until BE_FROM.
	 * need = without these nothing is shown; advise = shown without them, with a warning.
	 *
	 * @param string $code  Country code ('' = not chosen).
	 * @param string $today Y-m-d, '' = today.
	 * @return array{duty:string,law:string,need:array<int,string>,advise:array<int,string>,usual:string}
	 */
	public static function rule( $code, $today = '' ) {
		$rules = array(
			'AT' => array( 'law' => 'Alternative-Streitbeilegung-Gesetz (AStG), § 19' ),
			'BE' => array(
				'duty'   => ( '' === $today ? gmdate( 'Y-m-d' ) : $today ) >= self::BE_FROM ? 'all' : 'soon',
				'law'    => 'Wetboek van economisch recht / Code de droit économique, art. XVI.4, XVI.16/1',
				'advise' => array( 'address' ),
				'usual'  => 'Consumentenombudsdienst / Service de médiation pour le consommateur',
			),
			'BG' => array(
				'duty' => 'all',
				'law'  => 'Закон за защита на потребителите, чл. 181н',
			),
			'CY' => array( 'law' => 'Ν. 85(Ι)/2017, άρθρο 14' ),
			'CZ' => array(
				'duty'  => 'all',
				'law'   => 'Zákon č. 634/1992 Sb., § 14',
				'usual' => 'Česká obchodní inspekce (ČOI)',
			),
			'DE' => array(
				'duty'   => 'size',
				'law'    => 'Verbraucherstreitbeilegungsgesetz (VSBG), § 36',
				'advise' => array( 'address' ),
			),
			'DK' => array(
				'duty'  => 'all',
				'law'   => 'Forbrugerklageloven (lov nr. 524/2015)',
				'need'  => array( 'name', 'address', 'url' ),
				'usual' => 'Mæglingsteamet for Forbrugerklager, Nævnenes Hus',
			),
			'EE' => array(
				'duty'   => 'all',
				'law'    => 'Tarbijakaitseseadus, § 26',
				'advise' => array( 'email' ),
				'usual'  => 'Tarbijavaidluste komisjon',
			),
			'ES' => array( 'law' => 'Ley 7/2017, artículo 40' ),
			'FI' => array(
				'duty'  => 'all',
				'law'   => 'Kuluttajansuojalaki 38/1978, 2 luku 8 b §',
				'usual' => 'Kuluttajariitalautakunta',
			),
			'FR' => array(
				'duty'   => 'all',
				'law'    => 'Code de la consommation, articles L.616-1 et R.616-1',
				'advise' => array( 'address' ),
			),
			'GR' => array( 'law' => 'ΚΥΑ 70330/2015, άρθρο 12' ),
			'HR' => array(
				'law'  => 'Zakon o alternativnom rješavanju potrošačkih sporova, članak 22.',
				'need' => array( 'name', 'address', 'url' ),
			),
			'HU' => array(
				'duty'   => 'all',
				'law'    => '45/2014. (II. 26.) Korm. rendelet, 11. § (1) w)',
				'need'   => array( 'name', 'address' ),
				'advise' => array( 'url' ),
			),
			'IE' => array( 'law' => 'S.I. No. 343/2015, Regulation 18' ),
			'IT' => array( 'law' => 'Codice del consumo, articolo 141-sexies' ),
			'LT' => array(
				'duty'  => 'all',
				'law'   => 'Vartotojų teisių apsaugos įstatymas, 5 straipsnis',
				'need'  => array( 'name', 'address', 'url' ),
				'usual' => 'Valstybinė vartotojų teisių apsaugos tarnyba (VVTAT)',
			),
			'LU' => array(
				'law'   => 'Code de la consommation, livre 4',
				'usual' => 'Médiateur de la consommation',
			),
			'LV' => array(
				'duty' => 'all',
				'law'  => 'Patērētāju tiesību aizsardzības likums, 19.1 pants',
			),
			'MT' => array( 'law' => 'S.L. 378.18, regulation 14' ),
			'NL' => array( 'law' => 'Implementatiewet buitengerechtelijke geschillenbeslechting consumenten, artikel 12' ),
			'PL' => array( 'law' => 'Ustawa z 23 września 2016 r. o pozasądowym rozwiązywaniu sporów konsumenckich, art. 31' ),
			'PT' => array( 'law' => 'Lei n.º 144/2015, artigo 18.º' ),
			'RO' => array( 'duty' => 'extra' ),
			'SE' => array( 'law' => 'Lag (2015:671), 10 §' ),
			'SI' => array(
				'duty'   => 'choice',
				'law'    => 'ZIsRPS, 32. člen',
				'need'   => array( 'name', 'email', 'phone' ),
				'advise' => array( 'url' ),
			),
			'SK' => array(
				'duty' => 'all',
				'law'  => 'Zákon č. 108/2024 Z. z., § 5 ods. 1 písm. q)',
			),
		);
		return array_merge(
			array(
				'duty'   => 'if',
				'law'    => self::DIRECTIVE,
				'need'   => array( 'name', 'url' ),
				'advise' => array(),
				'usual'  => '',
			),
			isset( $rules[ $code ] ) ? $rules[ $code ] : array()
		);
	}

	/**
	 * ACSD - May the shop show its own statement instead of a body (Germany, Slovenia)?
	 *
	 * @param string $code Country code.
	 * @return bool
	 */
	public static function allows_statement( $code ) {
		return in_array( self::rule( $code )['duty'], array( 'size', 'choice' ), true );
	}

	/**
	 * @param string $group Settings group.
	 * @return void
	 */
	public static function register( $group ) {
		register_setting(
			$group,
			self::OPTION,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * @param mixed $value Posted value.
	 * @return string EU code, XX or ''.
	 */
	public static function sanitize( $value ) {
		$value = is_string( $value ) ? strtoupper( trim( $value ) ) : '';
		return isset( self::FLAGS[ $value ] ) || self::OUTSIDE === $value ? $value : '';
	}

	/**
	 * ACSD - The saved country ('' = never chosen). Autoloaded, no query.
	 *
	 * @return string
	 */
	public static function saved() {
		return self::sanitize( get_option( self::OPTION, '' ) );
	}

	/**
	 * ACSD - Country for the settings screen: saved, else guessed from what is already on, else the shop address.
	 *
	 * @return string
	 */
	public static function current() {
		$saved = self::saved();
		if ( '' !== $saved ) {
			return $saved;
		}
		if ( 'footer' === get_option( ConformKit_Anpc::MODE, 'off' ) ) {
			return 'RO';
		}
		$base = explode( ':', (string) get_option( 'woocommerce_default_country', '' ) );
		$base = class_exists( 'WooCommerce' ) && isset( self::FLAGS[ $base[0] ] ) ? $base[0] : '';
		// ACSD - Before 0.8 the mediator block was for France only.
		if ( '' === $base && 'off' !== ConformKit_Mediator::get()['mode'] ) {
			return 'FR';
		}
		return $base;
	}

	/**
	 * ACSD - Attributes of a part shown only for some countries, plus "hidden" when it starts hidden.
	 *
	 * @param array<int,string> $codes   Country codes.
	 * @param string            $keep_id Switch that keeps the part visible while it is on.
	 * @param bool              $keep    Is that switch on now?
	 * @return void
	 */
	public static function attrs( $codes, $keep_id = '', $keep = false ) {
		echo ' data-ck-country="' . esc_attr( implode( ' ', $codes ) ) . '"';
		if ( '' !== $keep_id ) {
			echo ' data-ck-keep="' . esc_attr( $keep_id ) . '"';
		}
		if ( ! $keep && ! in_array( self::current(), $codes, true ) ) {
			echo ' hidden';
		}
	}

	/**
	 * ACSD - First card of the Country rules tab.
	 *
	 * @return void
	 */
	public static function card() {
		$current = self::current();
		?>
		<div class="ck-card ck-card--row">
			<div class="ck-card__half">
				<h3><label for="conformkit_country"><?php esc_html_e( 'In which country is your shop?', 'conformkit' ); ?></label></h3>
				<p class="ck-muted"><?php esc_html_e( 'The country where your business is registered. You then see what that country asks you to show.', 'conformkit' ); ?></p>
			</div>
			<div class="ck-card__half">
				<select name="<?php echo esc_attr( self::OPTION ); ?>" id="conformkit_country" data-ck-country-select>
					<option value=""><?php esc_html_e( 'Choose the country', 'conformkit' ); ?></option>
					<?php foreach ( self::names() as $code => $name ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $current, $code ); ?>><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
					<option value="<?php echo esc_attr( self::OUTSIDE ); ?>" <?php selected( $current, self::OUTSIDE ); ?>><?php esc_html_e( 'Outside the European Union', 'conformkit' ); ?></option>
				</select>
				<?php if ( '' === self::saved() && '' !== $current ) : ?>
					<p class="ck-note"><?php esc_html_e( 'Suggested from your settings. Save to confirm.', 'conformkit' ); ?></p>
				<?php endif; ?>
				<p class="ck-note"<?php self::attrs( array( self::OUTSIDE ) ); ?>><?php esc_html_e( 'These rules are for shops registered in the European Union, so there is nothing to set here.', 'conformkit' ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * ACSD - Flag next to a country name (decorative).
	 *
	 * @param string $code Country code.
	 * @return void
	 */
	public static function flag( $code ) {
		if ( isset( self::FLAGS[ $code ] ) ) {
			echo '<span aria-hidden="true">';
			ConformKit_Admin_UI::flag( self::FLAGS[ $code ] );
			echo '</span> ';
		}
	}
}
