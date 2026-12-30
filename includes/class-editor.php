<?php

declare(strict_types=1);

namespace Raims\WordPress;

defined( 'ABSPATH' ) || exit;

final class Editor {
	public static function register( string $main ): void {
		$url = plugin_dir_url( $main ) . 'assets/';
		wp_register_script( 'raims-payments-editor', $url . 'js/editor.js', array( 'wp-blocks', 'wp-components', 'wp-element', 'wp-block-editor' ), VERSION, true );
		wp_localize_script(
			'raims-payments-editor',
			'raimsPaymentsEditor',
			array(
				'title' => __( 'Botão de pagamento da Raims', 'raims-payments' ),
				'label' => __( 'ID do botão', 'raims-payments' ),
				'help'  => __( 'Use o ID mostrado ao editar um botão de pagamento publicado.', 'raims-payments' ),
			)
		);
		wp_register_script( 'raims-payments-checkout', $url . 'js/checkout.js', array(), VERSION, true );
		wp_register_style( 'raims-payments-front', $url . 'css/checkout.css', array(), VERSION );

		register_block_type(
			dirname( $main ) . '/block.json',
			array( 'render_callback' => static fn( array $attributes ): string => self::render( (int) ( $attributes['buttonId'] ?? 0 ) ) )
		);
		$shortcode = static function ( array|string $attributes, ?string $content, string $tag ): string {
			$settings = shortcode_atts( array( 'id' => 0 ), (array) $attributes, $tag );
			return self::render( (int) $settings['id'] );
		};
		add_shortcode( 'raims_payment', $shortcode );
		add_shortcode( 'raims_pix', $shortcode );
	}

	private static function render( int $id ): string {
		$button = Buttons::get( $id );
		if ( null === $button || '' === Credentials::get( Credentials::environment() ) ) {
			return '<p>' . esc_html__( 'Pagamento temporariamente indisponível.', 'raims-payments' ) . '</p>';
		}

		wp_enqueue_script( 'raims-payments-checkout' );
		wp_enqueue_style( 'raims-payments-front' );
		$appearance = Settings::appearance();
		$label = '' !== $appearance['label'] ? $appearance['label'] : Settings::defaultButtonLabel( $button['methods'] );
		ob_start();
		?>
		<div class="raims-payments raims-payments--<?php echo esc_attr( $appearance['style'] ); ?>">
			<form method="post" class="raims-payments-form" hidden data-raims-payments
				data-button="<?php echo esc_attr( (string) $id ); ?>"
				data-revision="<?php echo esc_attr( $button['revision'] ); ?>"
				data-attempt-url="<?php echo esc_url( rest_url( Checkout::ROUTE . '/attempt' ) ); ?>"
				data-checkout-url="<?php echo esc_url( rest_url( Checkout::ROUTE . '/checkout' ) ); ?>"
				data-loading="<?php esc_attr_e( 'Abrindo checkout…', 'raims-payments' ); ?>"
				data-error="<?php esc_attr_e( 'Não foi possível abrir o checkout da Raims. Tente novamente.', 'raims-payments' ); ?>">
				<p>
					<strong><?php echo esc_html( $button['title'] ); ?></strong>
					<span><?php echo esc_html( Buttons::formattedAmount( $button['amount'] ) ); ?></span>
				</p>
				<?php if ( 'sandbox' === Credentials::environment() ) : ?>
					<p><?php esc_html_e( 'Modo de teste da Raims.', 'raims-payments' ); ?></p>
				<?php endif; ?>
				<button type="submit" class="wp-element-button wp-block-button__link raims-payments-action">
					<span class="raims-payments-label"><?php echo esc_html( $label ); ?></span>
					<svg class="raims-payments-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true" focusable="false">
						<circle cx="12" cy="12" r="8.5" opacity=".2" />
						<path d="M3.5 12a8.5 8.5 0 0 1 8.5-8.5" />
					</svg>
				</button>
				<p class="raims-payments-status" role="status" aria-live="polite"></p>
			</form>
			<noscript><p><?php esc_html_e( 'Ative o JavaScript no navegador para abrir o checkout.', 'raims-payments' ); ?></p></noscript>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
