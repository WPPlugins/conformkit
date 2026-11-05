<?php
/**
 * ACSD - PDF minimal, fără bibliotecă: A4, text cu rânduri de completat.
 * Fontul (subset DejaVu Sans, assets/fonts) e încorporat, deci diacriticele
 * din toate limbile UE (ă ș ț, ő, ł, ą, greacă, chirilică) apar la fel peste tot.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Pdf {

	const W      = 595.28;
	const H      = 841.89;
	const MARGIN = 56.0;

	/**
	 * ACSD - Metricile fonturilor, din includes/conformkit-font-metrics.php.
	 *
	 * @var array<mixed>|null
	 */
	protected static $fonts = null;

	/**
	 * ACSD - Codurile 128-255 alocate în documentul curent: punct Unicode => cod.
	 *
	 * @var array<mixed>
	 */
	protected static $codes = array();

	/**
	 * @return mixed
	 */
	protected static function fonts() {
		if ( null === self::$fonts ) {
			self::$fonts = require CONFORMKIT_PATH . 'includes/conformkit-font-metrics.php';
		}
		return self::$fonts;
	}

	/**
	 * ACSD - Construiește PDF-ul.
	 *
	 * @param array<mixed> $blocks Fiecare: [text, mărime, bold, rând de completat după].
	 * @return string
	 */
	public static function build( $blocks ) {
		self::$codes = array();
		$width       = self::W - 2 * self::MARGIN;
		$pages       = array();
		$ops         = '';
		$y           = self::H - self::MARGIN;

		foreach ( $blocks as $block ) {
			$size = (float) $block[1];
			$bold = ! empty( $block[2] );
			$fill = ! empty( $block[3] );
			$lead = $size * 1.45;

			foreach ( self::wrap( (string) $block[0], $size, $bold, $width ) as $line ) {
				if ( $y - $lead < self::MARGIN ) {
					$pages[] = $ops;
					$ops     = '';
					$y       = self::H - self::MARGIN;
				}
				$y   -= $lead;
				$ops .= sprintf( "BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, self::MARGIN, $y, self::encode( $line ) );
			}

			if ( $fill ) {
				$y   -= 22;
				$ops .= sprintf( "0.6 G 0.5 w %.2F %.2F m %.2F %.2F l S 0 G\n", self::MARGIN, $y, self::W - self::MARGIN, $y );
			}
			$y -= $size * 0.8;
		}
		$pages[] = $ops;

		return self::assemble( $pages );
	}

	/**
	 * ACSD - Punctul Unicode al unui caracter UTF-8.
	 *
	 * @param string $char Caracterul.
	 * @return int
	 */
	protected static function cp( $char ) {
		$u = function_exists( 'mb_ord' ) ? mb_ord( $char, 'UTF-8' ) : false;
		if ( false === $u ) {
			$u = unpack( 'N', mb_convert_encoding( $char, 'UCS-4BE', 'UTF-8' ) );
			$u = $u ? (int) $u[1] : 63;
		}
		return (int) $u;
	}

	/**
	 * ACSD - Lățimea unui caracter, în puncte.
	 *
	 * @param string $char Caracterul.
	 * @param float  $size Mărimea fontului.
	 * @param bool   $bold Bold.
	 * @return float
	 */
	protected static function char_width( $char, $size, $bold ) {
		$fonts  = self::fonts();
		$widths = $fonts[ $bold ? 'bold' : 'regular' ]['widths'];
		$cp     = self::cp( $char );
		$w      = isset( $widths[ $cp ] ) ? $widths[ $cp ] : $widths[63];
		return $w * $size / 1000;
	}

	/**
	 * ACSD - Împarte textul în rânduri care încap în lățime.
	 *
	 * @param string $text  Textul UTF-8.
	 * @param float  $size  Mărimea.
	 * @param bool   $bold  Bold.
	 * @param float  $width Lățimea disponibilă.
	 * @return array<mixed>
	 */
	protected static function wrap( $text, $size, $bold, $width ) {
		$lines = array();
		$line  = '';
		$len   = 0.0;
		$space = self::char_width( ' ', $size, $bold );

		foreach ( preg_split( '/\s+/u', trim( $text ) ) as $word ) {
			$w = 0.0;
			foreach ( preg_split( '//u', $word, -1, PREG_SPLIT_NO_EMPTY ) as $char ) {
				$w += self::char_width( $char, $size, $bold );
			}
			if ( '' === $line ) {
				$line = $word;
				$len  = $w;
			} elseif ( $len + $space + $w > $width ) {
				$lines[] = $line;
				$line    = $word;
				$len     = $w;
			} else {
				$line .= ' ' . $word;
				$len  += $space + $w;
			}
		}
		if ( '' !== $line ) {
			$lines[] = $line;
		}
		return $lines;
	}

	/**
	 * ACSD - UTF-8 => octeți: ASCII direct, restul pe coduri 128-255 alocate la cerere.
	 *
	 * @param string $text Textul.
	 * @return string
	 */
	protected static function encode( $text ) {
		$fonts = self::fonts();
		$known = $fonts['regular']['widths'];
		$out   = '';
		foreach ( preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $char ) {
			$cp = self::cp( $char );
			if ( 0xA0 === $cp ) {
				$cp = 32;
			}
			if ( $cp >= 32 && $cp <= 126 ) {
				$c    = chr( $cp );
				$out .= in_array( $c, array( '\\', '(', ')' ), true ) ? '\\' . $c : $c;
				continue;
			}
			if ( ! isset( $known[ $cp ] ) || ( ! isset( self::$codes[ $cp ] ) && count( self::$codes ) >= 128 ) ) {
				$out .= '?';
				continue;
			}
			if ( ! isset( self::$codes[ $cp ] ) ) {
				self::$codes[ $cp ] = 128 + count( self::$codes );
			}
			$out .= sprintf( '\\%03o', self::$codes[ $cp ] );
		}
		return $out;
	}

	/**
	 * ACSD - Obiectul font: TrueType încorporat, codificare WinAnsi + /Differences cu nume uniXXXX.
	 *
	 * @param array<mixed> $font   Metricile.
	 * @param int   $desc   ID-ul descriptorului.
	 * @return string
	 */
	protected static function font_dict( $font, $desc ) {
		$last   = self::$codes ? max( self::$codes ) : 126;
		$widths = array();
		$map    = array_flip( self::$codes );
		for ( $c = 32; $c <= $last; $c++ ) {
			$cp       = $c < 128 ? $c : ( isset( $map[ $c ] ) ? $map[ $c ] : 63 );
			$widths[] = isset( $font['widths'][ $cp ] ) ? $font['widths'][ $cp ] : $font['widths'][63];
		}
		return '<< /Type /Font /Subtype /TrueType /BaseFont /' . $font['name'] . ' /FirstChar 32 /LastChar ' . $last
			. ' /Widths [' . implode( ' ', $widths ) . '] /Encoding 3 0 R /FontDescriptor ' . $desc . ' 0 R >>';
	}

	/**
	 * ACSD - Obiectele PDF și tabelul xref.
	 *
	 * @param array<mixed> $pages Conținutul fiecărei pagini.
	 * @return string
	 */
	protected static function assemble( $pages ) {
		$fonts = self::fonts();
		$diff  = '';
		foreach ( self::$codes as $cp => $code ) {
			$diff .= $code . ' /uni' . sprintf( '%04X', $cp ) . ' ';
		}

		$objects    = array();
		$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
		$objects[3] = '<< /Type /Encoding /BaseEncoding /WinAnsiEncoding /Differences [ ' . $diff . '] >>';

		// ACSD - 4-5 fonturi, 6-7 descriptori, 8-9 fișierele de font.
		$n = 4;
		foreach ( array( 'regular', 'bold' ) as $i => $key ) {
			$font              = $fonts[ $key ];
			$objects[ 4 + $i ] = self::font_dict( $font, 6 + $i );
			$objects[ 6 + $i ] = sprintf(
				'<< /Type /FontDescriptor /FontName /%s /Flags 32 /FontBBox [%s] /ItalicAngle 0 /Ascent %d /Descent %d /CapHeight %d /StemV %d /FontFile2 %d 0 R >>',
				$font['name'],
				implode( ' ', $font['bbox'] ),
				$font['ascent'],
				$font['descent'],
				$font['cap'],
				'bold' === $key ? 120 : 80,
				8 + $i
			);
			$raw               = (string) file_get_contents( CONFORMKIT_PATH . 'assets/fonts/' . $font['file'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fișier local al pluginului.
			$zip               = function_exists( 'gzcompress' ) ? gzcompress( $raw, 9 ) : false;
			$objects[ 8 + $i ] = '<< /Length ' . strlen( false !== $zip ? $zip : $raw ) . ' /Length1 ' . strlen( $raw ) . ( false !== $zip ? ' /Filter /FlateDecode' : '' ) . " >>\nstream\n" . ( false !== $zip ? $zip : $raw ) . "\nendstream";
		}

		$kids = array();
		$n    = 10;
		foreach ( $pages as $ops ) {
			$page                = $n;
			$content             = $n + 1;
			$kids[]              = $page . ' 0 R';
			$objects[ $page ]    = sprintf( '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents %d 0 R >>', self::W, self::H, $content );
			$objects[ $content ] = '<< /Length ' . strlen( $ops ) . " >>\nstream\n" . $ops . "\nendstream";
			$n                  += 2;
		}
		$objects[2] = '<< /Type /Pages /Kids [' . implode( ' ', $kids ) . '] /Count ' . count( $kids ) . ' >>';
		ksort( $objects );

		$pdf     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
		$offsets = array();
		foreach ( $objects as $id => $body ) {
			$offsets[ $id ] = strlen( $pdf );
			$pdf           .= $id . " 0 obj\n" . $body . "\nendobj\n";
		}

		$xref = strlen( $pdf );
		$pdf .= "xref\n0 " . ( count( $objects ) + 1 ) . "\n0000000000 65535 f \n";
		foreach ( $offsets as $offset ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offset );
		}
		$pdf .= 'trailer << /Size ' . ( count( $objects ) + 1 ) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";

		return $pdf;
	}
}
