<?php

declare(strict_types=1);

namespace Raims\WordPress;

use Raims\EnumValues;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const RETURN_PAGES = 'raims_payments_return_pages';
	public const APPEARANCE   = 'raims_payments_appearance';
	public const STYLES       = array( 'theme', 'raims' );
	public const PAYMENT_METHODS = 'raims_payments_payment_methods';
	public const PIX = EnumValues::CREATE_PAYMENT_LINK_REQUEST_PAYMENT_METHOD_TYPES_PIX;
	public const BOLETO = EnumValues::CREATE_PAYMENT_LINK_REQUEST_PAYMENT_METHOD_TYPES_BOLETO;
	public const PAYMENT_METHOD_TYPES = array( self::PIX, self::BOLETO );

	/** @return list<int> */
	public static function paymentMethods(): array {
		$stored = get_option( self::PAYMENT_METHODS, array( self::PIX ) );
		if ( ! is_array( $stored ) ) {
			return array();
		}
		return array_values( array_filter( self::PAYMENT_METHOD_TYPES, static fn( int $method ): bool => in_array( $method, $stored, true ) ) );
	}

	/** @param list<int> $methods */
	public static function defaultButtonLabel( array $methods ): string {
		return match ( $methods ) {
			array( self::PIX )    => __( 'Pagar com Pix', 'raims-payments' ),
			array( self::BOLETO ) => __( 'Pagar com boleto', 'raims-payments' ),
			default               => __( 'Pagar com Pix ou boleto', 'raims-payments' ),
		};
	}

	/** @return array{success:int, cancel:int} */
	public static function returnPages(): array {
		$pages = get_option( self::RETURN_PAGES, array() );
		return array( 'success' => (int) ( $pages['success'] ?? 0 ), 'cancel' => (int) ( $pages['cancel'] ?? 0 ) );
	}

	/** @return array{label:string, style:string} */
	public static function appearance(): array {
		$appearance = get_option( self::APPEARANCE, array() );
		$label = $appearance['label'] ?? '';
		$style = $appearance['style'] ?? 'theme';
		return array(
			'label' => is_string( $label ) ? $label : '',
			'style' => in_array( $style, self::STYLES, true ) ? $style : 'theme',
		);
	}

	public static function isPublicPage( int $id ): bool {
		$page = $id > 0 ? get_post( $id ) : null;
		return $page instanceof \WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status && '' === $page->post_password;
	}

	public static function supportsReturnUrls(): bool {
		return null !== self::returnOrigin( home_url() );
	}

	/** @return array{success_redirect_url?:string, cancel_redirect_url?:string} */
	public static function checkoutDestinations(): array {
		$origin = self::returnOrigin( home_url() );
		if ( null === $origin ) {
			return array();
		}

		$destinations = array();
		foreach ( self::returnPages() as $event => $id ) {
			$url = self::isPublicPage( $id ) ? get_permalink( $id ) : false;
			if ( is_string( $url ) && $origin === self::returnOrigin( $url ) ) {
				$destinations[ $event . '_redirect_url' ] = $url;
			}
		}
		return $destinations;
	}

	private static function returnOrigin( string $url ): ?string {
		$parts = wp_parse_url( $url );
		$host  = strtolower( $parts['host'] ?? '' );
		if ( strlen( $url ) > 2048 || preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) || 'https' !== strtolower( $parts['scheme'] ?? '' )
			|| isset( $parts['user'] ) || isset( $parts['pass'] ) || 'raims.com' === $host || str_ends_with( $host, '.raims.com' )
			|| strlen( $host ) > 253 || ! preg_match( '/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/', $host ) ) {
			return null;
		}
		return $host . ':' . ( $parts['port'] ?? 443 );
	}
}
