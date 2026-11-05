<?php
/**
 * ACSD - Fișierele oficiale ale Comisiei Europene.
 *
 * Anunțul din Anexa I nu are niciun element editabil. Plugin-ul nu îl
 * redesenează și nu îl traduce: servește fișierul publicat de Comisie pentru
 * limba cerută. Dacă limba lipsește, cade pe engleză, niciodată pe un fișier
 * inventat.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Assets {

	/**
	 * ACSD - Limbile oficiale UE pentru care Comisia publică anunțul.
	 */
	const LOCALES = array(
		'bg',
		'cs',
		'da',
		'de',
		'el',
		'en',
		'es',
		'et',
		'fi',
		'fr',
		'ga',
		'hr',
		'hu',
		'it',
		'lt',
		'lv',
		'mt',
		'nl',
		'pl',
		'pt',
		'ro',
		'sk',
		'sl',
		'sv',
	);

	const FALLBACK = 'en';

	/**
	 * ACSD - Numele fiecărei limbi, în limba ei.
	 */
	const NAMES = array(
		'bg' => 'Български',
		'cs' => 'Čeština',
		'da' => 'Dansk',
		'de' => 'Deutsch',
		'el' => 'Ελληνικά',
		'en' => 'English',
		'es' => 'Español',
		'et' => 'Eesti',
		'fi' => 'Suomi',
		'fr' => 'Français',
		'ga' => 'Gaeilge',
		'hr' => 'Hrvatski',
		'hu' => 'Magyar',
		'it' => 'Italiano',
		'lt' => 'Lietuvių',
		'lv' => 'Latviešu',
		'mt' => 'Malti',
		'nl' => 'Nederlands',
		'pl' => 'Polski',
		'pt' => 'Português',
		'ro' => 'Română',
		'sk' => 'Slovenčina',
		'sl' => 'Slovenščina',
		'sv' => 'Svenska',
	);

	/**
	 * ACSD - Codurile ELI (trei litere) folosite de EUR-Lex, pe limbă.
	 */
	const ELI = array(
		'bg' => 'bul',
		'cs' => 'ces',
		'da' => 'dan',
		'de' => 'deu',
		'el' => 'ell',
		'en' => 'eng',
		'es' => 'spa',
		'et' => 'est',
		'fi' => 'fin',
		'fr' => 'fra',
		'ga' => 'gle',
		'hr' => 'hrv',
		'hu' => 'hun',
		'it' => 'ita',
		'lt' => 'lit',
		'lv' => 'lav',
		'mt' => 'mlt',
		'nl' => 'nld',
		'pl' => 'pol',
		'pt' => 'por',
		'ro' => 'ron',
		'sk' => 'slk',
		'sl' => 'slv',
		'sv' => 'swe',
	);

	/**
	 * ACSD - Regulamentul pe EUR-Lex, în limba cerută. Sursa oficială a anunțului.
	 *
	 * @param string $language Cod de limbă.
	 * @return string
	 */
	public static function source_url( $language = '' ) {
		$language = $language ? $language : self::current_language();
		$eli      = isset( self::ELI[ $language ] ) ? self::ELI[ $language ] : 'eng';

		return 'https://eur-lex.europa.eu/eli/reg_impl/2025/1960/oj/' . $eli;
	}

	/**
	 * ACSD - Codul de limbă din locale-ul WordPress sau din plugin-ul multilingv.
	 *
	 * @return string Cod de două litere, dintre LOCALES.
	 */
	public static function current_language() {
		$override = get_option( 'conformkit_language', '' );
		if ( $override && in_array( $override, self::LOCALES, true ) ) {
			return $override;
		}

		$locale = '';

		// ACSD - WPML și Polylang expun limba activă prin filtre proprii.
		if ( defined( 'ICL_LANGUAGE_CODE' ) && ICL_LANGUAGE_CODE ) {
			$locale = (string) ICL_LANGUAGE_CODE;
		} elseif ( function_exists( 'pll_current_language' ) ) {
			$locale = (string) pll_current_language();
		}

		if ( ! $locale ) {
			$locale = determine_locale();
		}

		$code = strtolower( substr( $locale, 0, 2 ) );
		$code = in_array( $code, self::LOCALES, true ) ? $code : self::FALLBACK;

		// ACSD - Extensiile (de ex. limba după țara clientului) pot schimba limba; doar una oficială.
		$filtered = sanitize_key( (string) apply_filters( 'conformkit_language', $code ) );

		return in_array( $filtered, self::LOCALES, true ) ? $filtered : $code;
	}

	/**
	 * ACSD - Calea pe disc a unui fișier oficial.
	 *
	 * @param string $type     'notice' sau 'notice-bw'.
	 * @param string $language Cod de limbă.
	 * @param string $ext      Extensia, fără punct.
	 * @return string|false Calea absolută, sau false dacă fișierul lipsește.
	 */
	public static function path( $type, $language, $ext = 'jpg' ) {
		$type     = in_array( $type, array( 'notice', 'notice-bw' ), true ) ? $type : 'notice';
		$language = in_array( $language, self::LOCALES, true ) ? $language : self::FALLBACK;
		$ext      = preg_replace( '/[^a-z0-9]/', '', strtolower( $ext ) );

		// ACSD - O extensie (de ex. actualizarea fișierelor oficiale) poate servi o versiune mai nouă, tot oficială.
		$custom = self::custom_file( $type, $language, $ext );
		if ( $custom ) {
			return $custom['path'];
		}

		$path = CONFORMKIT_PATH . "assets/notices/{$language}/{$type}.{$ext}";

		if ( ! file_exists( $path ) ) {
			return false;
		}

		return $path;
	}

	/**
	 * ACSD - Fișierul dat de filtrul conformkit_notice_file, dacă există pe disc.
	 *
	 * @param string $type     'notice' sau 'notice-bw'.
	 * @param string $language Cod de limbă.
	 * @param string $ext      Extensia.
	 * @return array<string,string>|null path, url.
	 */
	protected static function custom_file( $type, $language, $ext ) {
		if ( ! has_filter( 'conformkit_notice_file' ) ) {
			return null;
		}
		$file = apply_filters( 'conformkit_notice_file', null, $type, $language, $ext );
		if ( ! is_array( $file ) || empty( $file['path'] ) || empty( $file['url'] ) || ! is_file( $file['path'] ) ) {
			return null;
		}
		return array(
			'path' => (string) $file['path'],
			'url'  => (string) $file['url'],
		);
	}

	/**
	 * ACSD - URL-ul public al unui fișier oficial, cu revenire pe engleză.
	 *
	 * @param string $type     'notice' sau 'notice-bw'.
	 * @param string $language Cod de limbă.
	 * @param string $ext      Extensia, fără punct.
	 * @return string URL, sau șir gol dacă nu există nici fișierul englez.
	 */
	public static function url( $type, $language = '', $ext = 'jpg' ) {
		$language = $language ? $language : self::current_language();
		// ACSD - O limbă necunoscută cade pe engleză și în URL, nu doar pe disc.
		$language = in_array( $language, self::LOCALES, true ) ? $language : self::FALLBACK;

		if ( ! self::path( $type, $language, $ext ) ) {
			$language = self::FALLBACK;
			if ( ! self::path( $type, $language, $ext ) ) {
				return '';
			}
		}

		$type = in_array( $type, array( 'notice', 'notice-bw' ), true ) ? $type : 'notice';
		$ext  = preg_replace( '/[^a-z0-9]/', '', strtolower( $ext ) );

		$custom = self::custom_file( $type, $language, $ext );
		if ( $custom ) {
			return $custom['url'];
		}

		return CONFORMKIT_URL . "assets/notices/{$language}/{$type}.{$ext}";
	}

	/**
	 * ACSD - Lățimea și înălțimea fișierului, ca imaginea să nu miște pagina la încărcare.
	 *
	 * @param string $type     'notice' sau 'notice-bw'.
	 * @param string $language Cod de limbă.
	 * @return array<mixed> width, height; goale dacă fișierul lipsește.
	 */
	public static function size( $type, $language = '' ) {
		$language = $language ? $language : self::current_language();
		$path     = self::path( $type, $language, 'jpg' );
		if ( ! $path ) {
			$path = self::path( $type, self::FALLBACK, 'jpg' );
		}
		$size = $path ? wp_getimagesize( $path ) : false;
		return $size ? array( (int) $size[0], (int) $size[1] ) : array( 0, 0 );
	}

	/**
	 * ACSD - Fișierele oficiale sunt instalate?
	 *
	 * @return bool
	 */
	public static function installed() {
		return (bool) self::path( 'notice', self::FALLBACK, 'jpg' );
	}

	/**
	 * ACSD - Limbile pentru care fișierele chiar există pe disc.
	 *
	 * @return array<mixed>
	 */
	public static function available_languages() {
		$found = array();
		foreach ( self::LOCALES as $code ) {
			if ( self::path( 'notice', $code, 'jpg' ) ) {
				$found[] = $code;
			}
		}
		return $found;
	}

	/**
	 * ACSD - Limba pentru care s-a servit efectiv anunțul.
	 *
	 * @param string $language Limba cerută; implicit limba curentă.
	 * @return string Limba cerută, engleza dacă s-a căzut pe ea, sau șir gol dacă nu există nimic.
	 */
	public static function served_language( $language = '' ) {
		$language = $language ? $language : self::current_language();
		$language = in_array( $language, self::LOCALES, true ) ? $language : self::FALLBACK;

		if ( self::path( 'notice', $language, 'jpg' ) ) {
			return $language;
		}

		return self::installed() ? self::FALLBACK : '';
	}

	/**
	 * ACSD - Limba cerută lipsește și anunțul a căzut pe engleză?
	 *
	 * @param string $language Limba cerută; implicit limba curentă.
	 * @return bool
	 */
	public static function is_fallback( $language = '' ) {
		$language = $language ? $language : self::current_language();
		$language = in_array( $language, self::LOCALES, true ) ? $language : self::FALLBACK;
		$served   = self::served_language( $language );

		return '' !== $served && $served !== $language;
	}

	/**
	 * ACSD - Limbile UE în care rulează site-ul: override-ul din setări, toate
	 * limbile active din WPML sau Polylang, altfel limba site-ului. Limbile din
	 * afara UE nu intră, pentru ele regulamentul nu cere nimic.
	 *
	 * @return array<mixed> Coduri de două litere, dintre LOCALES.
	 */
	public static function site_languages() {
		$override = get_option( 'conformkit_language', '' );
		if ( $override && in_array( $override, self::LOCALES, true ) ) {
			return array( $override );
		}

		$locales = array();

		if ( has_filter( 'wpml_active_languages' ) ) {
			// ACSD - Hook-ul e al WPML, îl interogăm, nu îl definim noi.
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			$active = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
			foreach ( (array) $active as $lang ) {
				$locales[] = ! empty( $lang['default_locale'] ) ? $lang['default_locale'] : ( isset( $lang['code'] ) ? $lang['code'] : '' );
			}
		} elseif ( function_exists( 'pll_languages_list' ) ) {
			$locales = (array) pll_languages_list( array( 'fields' => 'locale' ) );
		}

		// ACSD - get_locale(), nu determine_locale(): în admin contează limba site-ului, nu a utilizatorului.
		if ( ! $locales ) {
			$locales = array( get_locale() );
		}

		$codes = array();
		foreach ( $locales as $locale ) {
			$code = strtolower( substr( (string) $locale, 0, 2 ) );
			if ( in_array( $code, self::LOCALES, true ) ) {
				$codes[] = $code;
			}
		}

		return array_values( array_unique( $codes ) );
	}

	/**
	 * ACSD - Limbile site-ului pentru care anunțul cade pe engleză.
	 *
	 * @return array<mixed>
	 */
	public static function missing_languages() {
		return array_values( array_filter( self::site_languages(), array( __CLASS__, 'is_fallback' ) ) );
	}

	/**
	 * ACSD - Numele limbii în limba ei, ca „Français (FR)”. Nu se traduce.
	 *
	 * @param string $code Cod de limbă.
	 * @return string
	 */
	public static function language_name( $code ) {
		$name = isset( self::NAMES[ $code ] ) ? self::NAMES[ $code ] : strtoupper( $code );
		return $name . ' (' . strtoupper( $code ) . ')';
	}
}
