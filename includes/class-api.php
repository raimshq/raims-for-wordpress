<?php

declare(strict_types=1);

namespace Raims\WordPress;

use Raims\Exception\ExceptionInterface;
use Raims\RaimsClient;

defined( 'ABSPATH' ) || exit;

final class Api {
	private readonly RaimsClient $client;
	private ?string $company = null;

	public function __construct( private readonly string $environment ) {
		$key = Credentials::get( $environment );
		if ( '' === $key ) {
			throw new \RuntimeException( 'Raims API key unavailable.' );
		}

		$this->client = new RaimsClient(
			array(
				'api_key'             => $key,
				'http_client'         => new WpHttpClient(),
				'timeout'             => 10.0,
				'max_network_retries' => 0,
			)
		);
	}

	public function company(): string {
		if ( null === $this->company ) {
			$context = $this->client->accounts->retrieveContext();
			if ( $this->environment !== $context->data_environment || 'BRL' !== $context->currency
				|| ! is_string( $context->company_id ) || ! preg_match( '/\Aco_[A-Za-z0-9]+\z/', $context->company_id ) ) {
				throw new \RuntimeException( 'Raims account context mismatch.' );
			}
			$this->company = $context->company_id;
		}
		return $this->company;
	}

	/**
	 * @param array{title:string,amount:int,methods:list<int>,revision:string} $button
	 * @param array{success_redirect_url?:string, cancel_redirect_url?:string} $destinations
	 */
	public function createCheckout( array $button, string $attempt, int $due, array $destinations ): string {
		$this->company();
		if ( 'production' === $this->environment && array( Settings::BOLETO ) === $button['methods'] && $this->isBoletoQuotaExhausted() ) {
			throw new BoletoQuotaExhausted();
		}
		$link = $this->client->paymentLinks->create(
			array(
				'amount_cents'         => $button['amount'],
				'title'                => $button['title'],
				'due_date'             => $due,
				'payment_method_types' => $button['methods'],
				'external_reference'   => 'wp-' . $attempt,
			) + $destinations,
			array( 'idempotency_key' => 'wp-link-' . $attempt )
		);

		$url   = $link->url;
		$parts = is_string( $url ) ? wp_parse_url( $url ) : false;
		if ( ! is_array( $parts ) || 'https' !== ( $parts['scheme'] ?? '' ) || 'checkout.raims.com' !== ( $parts['host'] ?? '' )
			|| empty( $parts['path'] ) || isset( $parts['user'] ) || isset( $parts['pass'] )
			|| ( isset( $parts['port'] ) && 443 !== $parts['port'] ) ) {
			throw new \RuntimeException( 'Raims checkout URL unavailable.' );
		}

		return $url;
	}

	private function isBoletoQuotaExhausted(): bool {
		try {
			return 0 === $this->client->charges->retrieveBoletoLimits( array( 'timeout' => 2.0 ) )->limits?->remaining;
		} catch ( ExceptionInterface ) {
			return false;
		}
	}
}

final class BoletoQuotaExhausted extends \RuntimeException {}
