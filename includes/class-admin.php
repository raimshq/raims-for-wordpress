<?php

declare(strict_types=1);

namespace Raims\WordPress;

use Raims\Exception\ExceptionInterface;

defined( 'ABSPATH' ) || exit;

final class Admin {
	public const MENU = 'raims-payments';
	private const SAVE = 'raims_payments_save';
	private const TEST = 'raims_payments_test';
	private const TABS = array( 'account', 'checkout', 'appearance' );

	public static function register( string $main ): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_' . self::SAVE, array( self::class, 'save' ) );
		add_action( 'admin_post_' . self::TEST, array( self::class, 'test' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( $main ), array( self::class, 'pluginLinks' ) );
		add_action(
			'admin_enqueue_scripts',
			static function ( string $hook ) use ( $main ): void {
				if ( 'toplevel_page_' . self::MENU === $hook ) {
					wp_enqueue_style( 'raims-payments-admin', plugin_dir_url( $main ) . 'assets/css/admin.css', array(), VERSION );
				}
			}
		);
	}

	public static function menu(): void {
		$title = __( 'Raims Payments', 'raims-payments' );
		add_menu_page( $title, $title, 'manage_options', self::MENU, array( self::class, 'render' ), 'dashicons-money-alt' );
		add_submenu_page( self::MENU, __( 'Configurações', 'raims-payments' ), __( 'Configurações', 'raims-payments' ), 'manage_options', self::MENU, array( self::class, 'render' ), 0 );
	}

	public static function pluginLinks( array $links ): array {
		if ( current_user_can( 'manage_options' ) ) {
			array_unshift( $links, '<a href="' . esc_url( self::settingsUrl() ) . '">' . esc_html__( 'Configurações', 'raims-payments' ) . '</a>' );
		}
		return $links;
	}

	private static function settingsUrl( string $tab = 'account' ): string {
		return add_query_arg( array( 'page' => self::MENU, 'raims_tab' => $tab ), admin_url( 'admin.php' ) );
	}

	public static function render(): void {
		self::requireAdmin();

		$tabs = array(
			'account'    => __( 'Conta', 'raims-payments' ),
			'checkout'   => __( 'Checkout', 'raims-payments' ),
			'appearance' => __( 'Aparência', 'raims-payments' ),
		);
		$messages = array(
			'saved'   => __( 'Configurações salvas.', 'raims-payments' ),
			'tested'  => __( 'Conexão com a Raims confirmada para este ambiente.', 'raims-payments' ),
			'invalid' => __( 'Confira o ambiente e a chave de API. Para salvar a chave no painel, habilite a extensão Sodium do PHP.', 'raims-payments' ),
			'failed'  => __( 'Não foi possível confirmar a conexão. Confira a chave de API, o ambiente e as permissões da conta.', 'raims-payments' ),
			'page'    => __( 'Escolha uma página publicada e sem senha para o retorno.', 'raims-payments' ),
			'methods' => __( 'Selecione Pix, boleto ou os dois para salvar.', 'raims-payments' ),
			'style'   => __( 'Escolha um estilo de botão válido.', 'raims-payments' ),
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only settings tab.
		$tab = isset( $_GET['raims_tab'] ) && is_string( $_GET['raims_tab'] ) ? sanitize_key( wp_unslash( $_GET['raims_tab'] ) ) : 'account';
		$tab = isset( $tabs[ $tab ] ) ? $tab : 'account';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only status chosen from the fixed messages above.
		$status = isset( $_GET['raims_status'] ) && is_string( $_GET['raims_status'] ) ? sanitize_key( wp_unslash( $_GET['raims_status'] ) ) : '';
		?>
		<div class="wrap raims-payments-settings">
			<h1><?php esc_html_e( 'Raims Payments', 'raims-payments' ); ?></h1>
			<?php if ( isset( $messages[ $status ] ) ) : ?>
				<div class="notice <?php echo esc_attr( in_array( $status, array( 'saved', 'tested' ), true ) ? 'notice-success' : 'notice-error' ); ?>">
					<p><?php echo esc_html( $messages[ $status ] ); ?></p>
				</div>
			<?php endif; ?>
			<div class="raims-payments-actions">
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Buttons::TYPE ) ); ?>"><?php esc_html_e( 'Adicionar botão de pagamento', 'raims-payments' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Buttons::TYPE ) ); ?>"><?php esc_html_e( 'Botões de pagamento', 'raims-payments' ); ?></a>
			</div>
			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Configurações', 'raims-payments' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( self::settingsUrl( $key ) ); ?>" class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<section class="raims-payments-settings-card" aria-labelledby="raims-payments-settings-heading">
				<h2 id="raims-payments-settings-heading"><?php echo esc_html( $tabs[ $tab ] ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::SAVE ); ?>">
					<input type="hidden" name="raims_tab" value="<?php echo esc_attr( $tab ); ?>">
					<?php
					wp_nonce_field( self::SAVE );
					match ( $tab ) {
						'checkout'   => self::checkoutFields(),
						'appearance' => self::appearanceFields(),
						default      => self::accountFields(),
					};
					submit_button( __( 'Salvar configurações', 'raims-payments' ) );
					?>
				</form>
				<?php if ( 'account' === $tab ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( self::TEST ); ?>">
						<?php wp_nonce_field( self::TEST ); ?>
						<?php submit_button( __( 'Testar conexão', 'raims-payments' ), 'secondary', 'test_connection', false ); ?>
					</form>
				<?php endif; ?>
			</section>
		</div>
		<?php
	}

	private static function accountFields(): void {
		$environment = Credentials::environment();
		$keyAvailable = '' !== Credentials::get( $environment );
		?>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="raims-payments-environment"><?php esc_html_e( 'Ambiente', 'raims-payments' ); ?></label></th>
						<td>
							<select name="raims_environment" id="raims-payments-environment">
								<option value="sandbox" <?php selected( 'sandbox', $environment ); ?>>Sandbox</option>
								<?php if ( Credentials::allows( 'production' ) ) : ?>
									<option value="production" <?php selected( 'production', $environment ); ?>><?php esc_html_e( 'Produção', 'raims-payments' ); ?></option>
								<?php endif; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="raims-payments-api-key"><?php esc_html_e( 'Chave de API', 'raims-payments' ); ?></label></th>
						<td>
							<input type="password" class="regular-text" name="raims_api_key" id="raims-payments-api-key" autocomplete="new-password" maxlength="512">
							<p class="description"><?php esc_html_e( 'Use uma chave do ambiente selecionado. Deixe o campo em branco para manter a chave salva.', 'raims-payments' ); ?></p>
							<p><?php echo esc_html( $keyAvailable ? __( 'Chave configurada no ambiente atual.', 'raims-payments' ) : __( 'O ambiente atual precisa de uma chave.', 'raims-payments' ) ); ?></p>
							<label><input type="checkbox" name="raims_clear_key" value="1"> <?php esc_html_e( 'Remover a chave salva no ambiente selecionado', 'raims-payments' ); ?></label>
						</td>
					</tr>
				</table>
		<?php
	}

	private static function checkoutFields(): void {
		$pages = Settings::returnPages();
		$destinations = Settings::checkoutDestinations();
		$supportsReturn = Settings::supportsReturnUrls();
		$sitePages = get_pages( array( 'post_status' => 'publish', 'sort_column' => 'post_title' ) );
		$methods = Settings::paymentMethods();
		$methodLabels = array(
			Settings::PIX    => 'Pix',
			Settings::BOLETO => __( 'Boleto', 'raims-payments' ),
		);
		$rows = array(
			'success' => array( __( 'Após o pagamento', 'raims-payments' ), __( 'Mostrar o comprovante na Raims', 'raims-payments' ), __( 'Escolha uma página de agradecimento para o comprador voltar ao site após a confirmação.', 'raims-payments' ) ),
			'cancel'  => array( __( 'Ao voltar antes de pagar', 'raims-payments' ), __( 'Ocultar a opção de voltar ao site', 'raims-payments' ), __( 'Escolha a página aberta pelo link Voltar ao site. A cobrança continua disponível até o vencimento.', 'raims-payments' ) ),
		);
		?>
		<?php if ( ! $supportsReturn ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'O retorno ao site exige um domínio HTTPS aceito pela Raims. Neste endereço, o comprador permanece no checkout da Raims.', 'raims-payments' ); ?></p></div>
		<?php endif; ?>
		<table class="form-table"><tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Formas de pagamento', 'raims-payments' ); ?></th>
				<td>
					<fieldset aria-describedby="raims-payment-methods-description">
						<legend class="screen-reader-text"><?php esc_html_e( 'Formas de pagamento', 'raims-payments' ); ?></legend>
						<?php foreach ( $methodLabels as $method => $label ) : ?>
							<div><label>
								<input type="checkbox" name="raims_payment_methods[]" value="<?php echo esc_attr( (string) $method ); ?>" <?php checked( in_array( $method, $methods, true ) ); ?>>
								<?php echo esc_html( $label ); ?>
							</label></div>
						<?php endforeach; ?>
						<p id="raims-payment-methods-description" class="description"><?php esc_html_e( 'Selecione os meios disponíveis nos botões deste site. O comprador paga no checkout da Raims.', 'raims-payments' ); ?></p>
					</fieldset>
				</td>
			</tr>
			<?php foreach ( $rows as $key => $row ) : ?>
				<?php $field = 'raims_return_' . $key; ?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $row[0] ); ?></label></th>
					<td>
						<select name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $field ); ?>">
							<option value="0"><?php echo esc_html( $row[1] ); ?></option>
							<?php foreach ( $sitePages as $page ) : ?>
								<?php if ( '' === $page->post_password ) : ?>
									<option value="<?php echo esc_attr( (string) $page->ID ); ?>" <?php selected( $page->ID, $pages[ $key ] ); ?>><?php echo esc_html( $page->post_title ?: '#' . $page->ID ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php echo esc_html( $row[2] ); ?></p>
						<?php if ( $pages[ $key ] > 0 && $supportsReturn && ! isset( $destinations[ $key . '_redirect_url' ] ) ) : ?>
							<p><?php esc_html_e( 'A página salva está indisponível para retorno. Escolha outra página.', 'raims-payments' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody></table>
		<?php
	}

	private static function appearanceFields(): void {
		$settings = Settings::appearance();
		?>
		<table class="form-table"><tbody>
			<tr>
				<th scope="row"><label for="raims_button_style"><?php esc_html_e( 'Estilo do botão', 'raims-payments' ); ?></label></th>
				<td><select name="raims_button_style" id="raims_button_style">
					<option value="theme" <?php selected( $settings['style'], 'theme' ); ?>><?php esc_html_e( 'Adaptar ao tema do site', 'raims-payments' ); ?></option>
					<option value="raims" <?php selected( $settings['style'], 'raims' ); ?>><?php esc_html_e( 'Estilo Raims', 'raims-payments' ); ?></option>
				</select></td>
			</tr>
			<tr>
				<th scope="row"><label for="raims_button_label"><?php esc_html_e( 'Texto do botão', 'raims-payments' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" name="raims_button_label" id="raims_button_label" maxlength="60" value="<?php echo esc_attr( $settings['label'] ); ?>" placeholder="<?php echo esc_attr( Settings::defaultButtonLabel( Settings::paymentMethods() ) ); ?>">
					<p class="description"><?php esc_html_e( 'Deixe em branco para usar o texto padrão no idioma do site.', 'raims-payments' ); ?></p>
				</td>
			</tr>
		</tbody></table>
		<?php
	}

	public static function save(): void {
		self::requireAdmin();
		check_admin_referer( self::SAVE );
		$tab = isset( $_POST['raims_tab'] ) && is_string( $_POST['raims_tab'] ) ? sanitize_key( wp_unslash( $_POST['raims_tab'] ) ) : 'account';
		if ( ! in_array( $tab, self::TABS, true ) ) {
			self::finish( 'invalid' );
		}
		if ( 'checkout' === $tab ) {
			$submitted = isset( $_POST['raims_payment_methods'] ) && is_array( $_POST['raims_payment_methods'] )
				? map_deep( wp_unslash( $_POST['raims_payment_methods'] ), 'sanitize_text_field' )
				: array();
			$methods = array_values( array_filter( Settings::PAYMENT_METHOD_TYPES, static fn( int $method ): bool => in_array( (string) $method, $submitted, true ) ) );
			if ( ! $methods || count( $methods ) !== count( $submitted ) ) {
				self::finish( 'methods', $tab );
			}
			$pages = array();
			foreach ( array( 'success', 'cancel' ) as $key ) {
				$field = 'raims_return_' . $key;
				$value = isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
				if ( ! ctype_digit( $value ) || ( '0' !== $value && ! Settings::isPublicPage( (int) $value ) ) ) {
					self::finish( 'page', $tab );
				}
				$pages[ $key ] = (int) $value;
			}
			update_option( Settings::RETURN_PAGES, $pages, false );
			update_option( Settings::PAYMENT_METHODS, $methods, false );
			self::finish( 'saved', $tab );
		}
		if ( 'appearance' === $tab ) {
			$style = isset( $_POST['raims_button_style'] ) && is_string( $_POST['raims_button_style'] ) ? sanitize_key( wp_unslash( $_POST['raims_button_style'] ) ) : '';
			$label = isset( $_POST['raims_button_label'] ) && is_string( $_POST['raims_button_label'] ) ? sanitize_text_field( wp_unslash( $_POST['raims_button_label'] ) ) : '';
			if ( ! in_array( $style, Settings::STYLES, true ) ) {
				self::finish( 'style', $tab );
			}
			update_option( Settings::APPEARANCE, array( 'label' => wp_html_excerpt( $label, 60, '' ), 'style' => $style ), false );
			self::finish( 'saved', $tab );
		}

		$environment = isset( $_POST['raims_environment'] ) && is_string( $_POST['raims_environment'] )
			? sanitize_key( wp_unslash( $_POST['raims_environment'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate the exact credential in Credentials without changing its bytes.
		$key = isset( $_POST['raims_api_key'] ) && is_string( $_POST['raims_api_key'] ) ? trim( wp_unslash( $_POST['raims_api_key'] ) ) : '';
		if ( ! Credentials::allows( $environment ) ) {
			self::finish( 'invalid' );
		}

		if ( isset( $_POST['raims_clear_key'] ) ) {
			Credentials::clear( $environment );
		} elseif ( '' !== $key && ! Credentials::save( $environment, $key ) ) {
			self::finish( 'invalid' );
		}

		update_option( Credentials::SETTINGS, $environment, false );
		self::finish( 'saved' );
	}

	public static function test(): void {
		self::requireAdmin();
		check_admin_referer( self::TEST );

		try {
			( new Api( Credentials::environment() ) )->company();
		} catch ( ExceptionInterface | \RuntimeException ) {
			self::finish( 'failed' );
		}

		self::finish( 'tested' );
	}

	private static function requireAdmin(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Você não tem permissão para gerenciar o Raims Payments.', 'raims-payments' ), '', array( 'response' => 403 ) );
		}
	}

	private static function finish( string $status, string $tab = 'account' ): never {
		wp_safe_redirect( add_query_arg( 'raims_status', $status, self::settingsUrl( $tab ) ) );
		exit;
	}
}
