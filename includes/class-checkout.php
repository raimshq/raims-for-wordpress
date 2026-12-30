<?php

declare(strict_types=1);

namespace Raims\WordPress;

use Raims\Exception\ExceptionInterface;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Checkout {
	public const ROUTE = 'raims-payments/v1';
	private const ATTEMPT_TTL = 30 * MINUTE_IN_SECONDS;
	private const PAYMENT_TTL = HOUR_IN_SECONDS;

	public static function register(): void {
		add_action(
			'rest_api_init',
			static function (): void {
				register_rest_route(
					self::ROUTE,
					'/attempt',
					array(
						'methods'             => 'POST',
						'callback'            => array( self::class, 'start' ),
						'permission_callback' => '__return_true',
						'args'                => array(
							'button'   => array( 'type' => 'integer', 'minimum' => 1, 'required' => true ),
							'revision' => array( 'type' => 'string', 'maxLength' => 64, 'required' => true ),
						),
					)
				);
				register_rest_route(
					self::ROUTE,
					'/checkout',
					array(
						'methods'             => 'POST',
						'callback'            => array( self::class, 'pay' ),
						'permission_callback' => '__return_true',
						'args'                => array(
							'attempt'  => array( 'type' => 'string', 'maxLength' => 12288, 'required' => true ),
						),
					)
				);
			}
		);
	}

	public static function start( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id     = (int) $request['button'];
		$button = Buttons::get( $id );
		if ( null === $button || ! hash_equals( $button['revision'], (string) $request['revision'] ) ) {
			return self::buttonChanged();
		}

		$environment = Credentials::environment();
		$key         = Credentials::get( $environment );
		if ( '' === $key ) {
			return self::unavailable();
		}

		$attempt = array(
			'nonce'        => wp_generate_uuid4(),
			'button'       => $id,
			'revision'     => $button['revision'],
			'environment'  => $environment,
			'issued'       => time(),
			'destinations' => Settings::checkoutDestinations(),
		);
		$payload = base64_encode( (string) wp_json_encode( $attempt, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		$token   = $payload . '.' . self::sign( $payload, $key );
		return self::noStore( array( 'attempt' => $token ) );
	}

	public static function pay( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$environment = Credentials::environment();
		$key         = Credentials::get( $environment );
		if ( '' === $key ) {
			return self::unavailable();
		}

		$attempt = self::read( (string) $request['attempt'], $key, $environment );
		if ( null === $attempt ) {
			return new WP_Error(
				'raims_attempt_expired',
				__( 'Esta tentativa expirou. Atualize a página para iniciar outro pagamento.', 'raims-payments' ),
				array( 'status' => 409 )
			);
		}

		$button = Buttons::get( $attempt['button'] );
		if ( null === $button || ! hash_equals( $button['revision'], $attempt['revision'] ) ) {
			return self::buttonChanged();
		}

		try {
			$url = ( new Api( $environment ) )->createCheckout(
				$button,
				$attempt['nonce'],
				$attempt['issued'] + self::PAYMENT_TTL,
				$attempt['destinations'] ?? array()
			);
		} catch ( BoletoQuotaExhausted ) {
			return new WP_Error(
				'raims_boleto_quota_exhausted',
				__( 'O boleto está indisponível no momento. Fale com a loja sobre outras formas de pagamento.', 'raims-payments' ),
				array( 'status' => 409 )
			);
		} catch ( ExceptionInterface | \RuntimeException ) {
			return new WP_Error(
				'raims_checkout_unavailable',
				__( 'Não foi possível abrir o checkout da Raims. Tente novamente.', 'raims-payments' ),
				array( 'status' => 503 )
			);
		}

		return self::noStore( array( 'checkout_url' => $url ) );
	}

	private static function sign( string $payload, #[\SensitiveParameter] string $key ): string {
		return hash_hmac( 'sha256', 'raims-payments:attempt:v1:' . $payload, hash_hmac( 'sha256', $key, wp_salt( 'auth' ), true ) );
	}

	private static function read( string $token, #[\SensitiveParameter] string $key, string $environment ): ?array {
		$parts = explode( '.', $token, 2 );
		if ( 2 !== count( $parts ) || ! hash_equals( self::sign( $parts[0], $key ), $parts[1] ) ) {
			return null;
		}

		$payload = base64_decode( $parts[0], true );
		$data    = false === $payload ? null : json_decode( $payload, true );
		if ( ! is_array( $data ) || ! is_int( $data['issued'] ?? null ) || ! is_int( $data['button'] ?? null )
			|| ! is_string( $data['revision'] ?? null ) || ! is_string( $data['nonce'] ?? null )
			|| ! wp_is_uuid( $data['nonce'], 4 ) || $environment !== ( $data['environment'] ?? null )
			|| $data['issued'] > time() || $data['issued'] + self::ATTEMPT_TTL < time() ) {
			return null;
		}

		return $data;
	}

	private static function noStore( array $data ): WP_REST_Response {
		$result = new WP_REST_Response( $data );
		$result->header( 'Cache-Control', 'no-store' );
		return $result;
	}

	private static function buttonChanged(): WP_Error {
		return new WP_Error(
			'raims_button_changed',
			__( 'O botão foi alterado ou está indisponível. Atualize a página.', 'raims-payments' ),
			array( 'status' => 409 )
		);
	}

	private static function unavailable(): WP_Error {
		return new WP_Error( 'raims_unavailable', __( 'Pagamento temporariamente indisponível.', 'raims-payments' ), array( 'status' => 503 ) );
	}
}
