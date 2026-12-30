<?php

declare(strict_types=1);

namespace Raims\WordPress;

use Raims\Exception\ApiConnectionException;
use Raims\HttpClient\HttpClientInterface;
use Raims\HttpClient\HttpResponse;

defined( 'ABSPATH' ) || exit;

final class WpHttpClient implements HttpClientInterface {

	public function request(
		string $method,
		#[\SensitiveParameter] string $url,
		#[\SensitiveParameter] array $headers,
		#[\SensitiveParameter] ?string $body,
		float $timeout,
		float $connectTimeout,
	): HttpResponse {
		$options = array(
			'method'              => $method,
			'headers'             => $headers,
			'timeout'             => $timeout,
			'redirection'         => 0,
			'sslverify'           => true,
			'limit_response_size' => 2 * MB_IN_BYTES,
		);
		if ( null !== $body ) {
			$options['body'] = $body;
		}

		$response = wp_safe_remote_request( $url, $options );
		$status   = (int) wp_remote_retrieve_response_code( $response );
		if ( is_wp_error( $response ) || $status < 100 || $status > 599 ) {
			throw new ApiConnectionException( 'A resposta da Raims não foi recebida.' );
		}

		$response_headers = array();
		foreach ( array( 'content-type', 'request-id', 'retry-after', 'location', 'idempotency-replayed' ) as $name ) {
			$value = wp_remote_retrieve_header( $response, $name );
			if ( is_string( $value ) && '' !== $value ) {
				$response_headers[ $name ] = $value;
			}
		}

		return new HttpResponse( $status, $response_headers, wp_remote_retrieve_body( $response ) );
	}
}
