<?php
/**
 * Plugin Name: Raims Payments
 * Plugin URI: https://raims.com/
 * Description: Adicione botões de pagamento Pix e boleto a páginas e posts. Para lojas WooCommerce, instale Raims para WooCommerce.
 * Version: 0.3.0
 * Author: Raims
 * Requires at least: 6.9
 * Requires PHP: 8.2
 * License: GPL-3.0-or-later
 * Text Domain: raims-payments
 * Domain Path: /languages
 */

declare(strict_types=1);

namespace Raims\WordPress;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.2.0';

add_action(
	'init',
	static function (): void {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Load the translations included in the standalone installation ZIP.
		load_plugin_textdomain( 'raims-payments', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

		$autoload = __DIR__ . '/vendor/autoload.php';
		if ( ! is_readable( $autoload ) ) {
			add_action(
				'admin_notices',
				static function (): void {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>';
						esc_html_e( 'Raims Payments precisa do pacote de instalação com as dependências incluídas.', 'raims-payments' );
						echo '</p></div>';
					}
				}
			);
			return;
		}

		require_once $autoload;

		Buttons::register();
		Admin::register( __FILE__ );
		Checkout::register();
		Editor::register( __FILE__ );
	}
);
