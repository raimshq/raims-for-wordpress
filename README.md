# Raims for WordPress

Adicione botões de pagamento de valor fixo a páginas e posts do WordPress usando um bloco ou shortcode. O botão abre o checkout da Raims, onde o pagador informa o CPF ou CNPJ e paga com Pix ou boleto.

[Baixar o ZIP de instalação](https://github.com/raimshq/raims-for-wordpress/releases/latest)

Para lojas WooCommerce, instale [Raims para WooCommerce](https://github.com/raimshq/raims-for-woocommerce).

## Requisitos

- WordPress 6.9 ou superior e PHP 8.2 ou superior.
- Extensão Sodium do PHP para salvar a chave no painel.
- Conta Raims com acesso a Pix ou boleto e uma chave da API para consultar o contexto da conta e criar links de pagamento.

## Instalação e uso

1. Baixe o arquivo `raims-payments-*.zip` na seção **Assets** da versão mais recente. No painel do WordPress, acesse **Plugins → Adicionar plugin → Enviar plugin**, envie o ZIP e ative **Raims Pagamentos**.
2. Na lista de plugins, clique em **Configurações** abaixo de **Raims Pagamentos**. Na aba **Conta**, selecione **Sandbox**, informe a chave, salve e clique em **Testar conexão**.
3. Na aba **Checkout**, selecione **Pix**, **Boleto** ou os dois. Por padrão, apenas Pix vem ativo.
4. Em **Raims Pagamentos → Botões de pagamento**, crie um botão com o título da cobrança e o valor em reais. Publique o botão.
5. Na página ou post, adicione o bloco **Botão de pagamento da Raims** e informe o ID mostrado ao editar o botão. Também é possível colar o shortcode, por exemplo `[raims_payment id="123"]`.
6. Abra a página e use o botão para testar. O checkout da Raims oferece os meios selecionados que estiverem disponíveis e informa a confirmação do pagamento. Acompanhe as cobranças no Dashboard da Raims.

Chaves de Sandbox e Produção são armazenadas separadamente. Instalações com `WP_ENVIRONMENT_TYPE=local` usam Sandbox. Para configurar a chave no servidor, use `RAIMS_WP_SANDBOX_API_KEY` ou `RAIMS_WP_PRODUCTION_API_KEY`. Uma chave salva no painel tem precedência no mesmo ambiente.

## Checkout e aparência

Em **Checkout**, escolha uma página de agradecimento publicada, no mesmo domínio HTTPS do site. O checkout redireciona o comprador após acompanhar a confirmação do pagamento. Com **Mostrar o comprovante na Raims**, o comprador termina no recibo hospedado. Você também pode indicar outra página para o link **Voltar ao site** antes do pagamento. Esse link mantém a cobrança disponível até o vencimento.

Quando o site não tem um domínio HTTPS aceito pela Raims, o pagamento continua no checkout hospedado sem retorno automático. O retorno é uma etapa de navegação. Consulte a cobrança na Raims antes de entregar um produto ou liberar um acesso.

Em **Aparência**, personalize o texto do botão ou escolha entre acompanhar o tema do site e usar o estilo Raims. A configuração vale para o bloco e o shortcode.

## Dados enviados à Raims

Ao solicitar um checkout, o plugin usa `POST /v1/payment_links` da API Pública da Raims. Envia o título, o valor, o vencimento, os meios de pagamento selecionados, a referência da tentativa e as URLs de retorno configuradas. Repetir a tentativa reutiliza a mesma chave de idempotência. A credencial permanece no servidor, criptografada quando salva no painel.

O CPF ou CNPJ é informado uma vez, no checkout da Raims. A Raims vincula o cliente e a cobrança ao link após a confirmação dos dados. Acompanhe o resultado financeiro pelo Dashboard da Raims.

[Raims](https://raims.com/br/) · [Checkout](https://docs.raims.com/br/checkout) · [Termos da Raims](https://raims.com/en/terms) · [Privacidade](https://raims.com/en/privacy)

## Desenvolvimento

Execute `composer install --no-dev --optimize-autoloader`. Para distribuir a instalação, inclua `vendor`, `assets`, `includes`, `languages`, `composer.json`, `composer.lock`, `block.json`, `raims-payments.php`, `readme.txt`, `README.md` e `LICENSE.txt` na pasta `raims-payments` do ZIP. Use um WordPress isolado com credenciais de Sandbox ou um simulador.

Licença GPL-3.0-or-later.
