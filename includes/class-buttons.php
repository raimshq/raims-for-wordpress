<?php

declare(strict_types=1);

namespace Raims\WordPress;

defined( 'ABSPATH' ) || exit;

final class Buttons {
	public const TYPE = 'raims_payment_button';
	private const PRICE = '_raims_amount_cents';

	public static function register(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels' => array(
					'name'           => __( 'Botões de pagamento', 'raims-payments' ),
					'singular_name'  => __( 'Botão de pagamento', 'raims-payments' ),
					'add_new_item'   => __( 'Adicionar botão de pagamento', 'raims-payments' ),
					'edit_item'      => __( 'Editar botão de pagamento', 'raims-payments' ),
					'new_item'       => __( 'Novo botão de pagamento', 'raims-payments' ),
					'all_items'      => __( 'Botões de pagamento', 'raims-payments' ),
					'item_published' => __( 'Botão de pagamento publicado.', 'raims-payments' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => Admin::MENU,
				'supports'     => array( 'title' ),
				'capabilities' => array_fill_keys(
					array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts',
						'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts',
						'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ),
					'manage_options'
				),
				'rewrite'   => false,
				'query_var' => false,
			)
		);

		add_action( 'add_meta_boxes_' . self::TYPE, array( self::class, 'metaBox' ) );
		add_action( 'save_post_' . self::TYPE, array( self::class, 'save' ) );
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
	}

	public static function columns( array $columns ): array {
		$columns['raims_amount'] = __( 'Valor', 'raims-payments' );
		$columns['raims_shortcode'] = __( 'Shortcode', 'raims-payments' );
		return $columns;
	}

	public static function column( string $column, int $id ): void {
		if ( 'raims_amount' === $column ) {
			$amount = (int) get_post_meta( $id, self::PRICE, true );
			echo esc_html( $amount > 0 ? self::formattedAmount( $amount ) : '—' );
		} elseif ( 'raims_shortcode' === $column && null !== self::get( $id ) ) {
			echo '<code>' . esc_html( self::shortcode( $id ) ) . '</code>';
		}
	}

	public static function formattedAmount( int $amount ): string {
		return 'R$ ' . number_format( $amount / 100, 2, ',', '.' );
	}

	private static function shortcode( int $id ): string {
		return '[raims_payment id="' . $id . '"]';
	}

	public static function metaBox(): void {
		add_meta_box(
			'raims-payment-button',
			__( 'Configuração do botão', 'raims-payments' ),
			array( self::class, 'fields' ),
			self::TYPE,
			'normal'
		);
	}

	public static function fields( \WP_Post $post ): void {
		$cents  = (int) get_post_meta( $post->ID, self::PRICE, true );
		$amount = $cents > 0 ? sprintf( '%d,%02d', intdiv( $cents, 100 ), $cents % 100 ) : '';
		wp_nonce_field( 'raims_payment_button_' . $post->ID, 'raims_payment_button_nonce' );
		?>
		<p>
			<label for="raims-payment-amount"><?php esc_html_e( 'Valor em reais', 'raims-payments' ); ?></label>
			<input type="text" id="raims-payment-amount" name="raims_payment_amount" inputmode="decimal"
				value="<?php echo esc_attr( $amount ); ?>" pattern="[0-9]{1,10}([.,][0-9]{1,2})?" maxlength="13" required>
		</p>
		<p><?php esc_html_e( 'O título do botão aparece na cobrança. Use um valor a partir de R$ 1,00.', 'raims-payments' ); ?></p>
		<p><?php esc_html_e( 'Depois de publicar o botão, informe este ID no bloco Raims ou cole o shortcode na página.', 'raims-payments' ); ?></p>
		<p><code><?php echo esc_html( self::shortcode( $post->ID ) ); ?></code></p>
		<?php
	}

	public static function save( int $id ): void {
		if ( ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) || wp_is_post_revision( $id )
			|| ! isset( $_POST['raims_payment_button_nonce'], $_POST['raims_payment_amount'] )
			|| ! is_string( $_POST['raims_payment_button_nonce'] ) || ! is_string( $_POST['raims_payment_amount'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['raims_payment_button_nonce'] ) ), 'raims_payment_button_' . $id ) ) {
			return;
		}

		$input = sanitize_text_field( wp_unslash( $_POST['raims_payment_amount'] ) );
		$cents = 0;
		if ( preg_match( '/\A([0-9]{1,10})(?:[.,]([0-9]{1,2}))?\z/', $input, $match ) ) {
			$cents = (int) $match[1] * 100 + (int) str_pad( $match[2] ?? '', 2, '0' );
		}

		// An invalid price must not leave the previously published price payable.
		update_post_meta( $id, self::PRICE, $cents >= 100 && $cents <= 999999999999 ? $cents : 0 );
	}

	/** @return array{title:string,amount:int,methods:list<int>,revision:string}|null */
	public static function get( int $id ): ?array {
		$post = $id > 0 ? get_post( $id ) : null;
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return null;
		}

		$amount = (int) get_post_meta( $id, self::PRICE, true );
		$title  = sanitize_text_field( $post->post_title );
		$methods = Settings::paymentMethods();
		if ( $amount < 100 || $amount > 999999999999 || '' === $title || ! $methods ) {
			return null;
		}

		$title = wp_html_excerpt( $title, 512, '' );
		return array(
			'title'    => $title,
			'amount'   => $amount,
			'methods'  => $methods,
			'revision' => hash( 'sha256', implode( ',', $methods ) . ':' . $amount . ':' . $title ),
		);
	}
}
