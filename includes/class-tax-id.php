<?php

declare(strict_types=1);

namespace Raims\WordPress;

defined( 'ABSPATH' ) || exit;

final class TaxId {
	public static function normalize( string $input ): ?string {
		$value = strtoupper( preg_replace( '~[\p{White_Space}./-]+~u', '', $input ) ?? '' );

		if ( preg_match( '/\A[0-9]{11}\z/', $value ) ) {
			$digits = substr( $value, 0, 9 );
			$valid  = self::digit( $digits, range( 10, 2 ) );
			$valid .= self::digit( $digits . $valid, range( 11, 2 ) );
		} elseif ( preg_match( '/\A[0-9A-Z]{12}[0-9]{2}\z/', $value ) ) {
			$digits = substr( $value, 0, 12 );
			$valid  = self::digit( $digits, array( 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2 ) );
			$valid .= self::digit( $digits . $valid, array( 6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2 ) );
		} else {
			return null;
		}

		if ( strlen( $value ) === strspn( $value, $value[0] ) || substr( $value, -2 ) !== $valid ) {
			return null;
		}

		return $value;
	}

	private static function digit( string $value, array $weights ): string {
		$sum = 0;
		foreach ( $weights as $index => $weight ) {
			$sum += ( ord( $value[ $index ] ) - ord( '0' ) ) * $weight;
		}

		$remainder = $sum % 11;
		return (string) ( $remainder < 2 ? 0 : 11 - $remainder );
	}
}
