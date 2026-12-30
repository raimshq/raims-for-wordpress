<?php

declare(strict_types=1);

namespace Raims\WordPress;

defined( 'ABSPATH' ) || exit;

final class Credentials {
	public const SETTINGS = 'raims_payments_environment';
	public const ENVIRONMENTS = array( 'sandbox', 'production' );

	public static function environment(): string {
		$environment = get_option( self::SETTINGS, 'sandbox' );
		return is_string( $environment ) && in_array( $environment, self::ENVIRONMENTS, true ) ? $environment : 'sandbox';
	}

	public static function allows( string $environment ): bool {
		return in_array( $environment, self::ENVIRONMENTS, true )
			&& ( 'production' !== $environment || 'local' !== wp_get_environment_type() );
	}

	public static function valid( #[\SensitiveParameter] string $key ): bool {
		return 1 === preg_match( '/\A[\x21-\x7e]{1,512}\z/', $key );
	}

	public static function get( string $environment ): string {
		if ( ! self::allows( $environment ) ) {
			return '';
		}

		$stored = get_option( self::option( $environment ), null );
		if ( null === $stored ) {
			$name = 'RAIMS_WP_' . strtoupper( $environment ) . '_API_KEY';
			$key  = defined( $name ) ? constant( $name ) : getenv( $name );
			return is_string( $key ) && self::valid( $key ) ? $key : '';
		}

		if ( ! is_string( $stored ) || ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
			return '';
		}

		$bytes = base64_decode( $stored, true );
		$size  = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
		if ( false === $bytes || strlen( $bytes ) < $size + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
			return '';
		}

		$key = sodium_crypto_secretbox_open( substr( $bytes, $size ), substr( $bytes, 0, $size ), self::secret( $environment ) );
		return is_string( $key ) && self::valid( $key ) ? $key : '';
	}

	public static function save( string $environment, #[\SensitiveParameter] string $key ): bool {
		if ( ! self::allows( $environment ) || ! self::valid( $key ) || ! function_exists( 'sodium_crypto_secretbox' ) ) {
			return false;
		}
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		return update_option(
			self::option( $environment ),
			base64_encode( $nonce . sodium_crypto_secretbox( $key, $nonce, self::secret( $environment ) ) ),
			false
		);
	}

	public static function clear( string $environment ): void {
		delete_option( self::option( $environment ) );
	}

	private static function option( string $environment ): string {
		return 'raims_payments_key_' . $environment;
	}

	private static function secret( string $environment ): string {
		return hash_hmac( 'sha256', 'raims-payments:credentials:v1:' . $environment, wp_salt( 'auth' ), true );
	}
}
