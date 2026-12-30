=== Raims Payments ===
Contributors: raims
Tags: pix, boleto, payments, payment buttons, brazil
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.3.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Add a payment button to WordPress pages and accept Pix and boleto through the hosted Raims checkout.

== Description ==

Raims Payments lets you set a title and a fixed amount in Brazilian reais, then insert a payment button using a block or shortcode. The button opens the Raims checkout, where the visitor enters their CPF or CNPJ and pays with Pix or boleto. Track charges in your Raims Dashboard.

The plugin works on WordPress pages and posts. It uses your Raims account and offers separate settings for Sandbox and Production. The interface supports Brazilian Portuguese and US English.

For WooCommerce stores, install **Raims for WooCommerce**.

== Installation ==

1. Install and activate Raims Payments. To use a ZIP, choose **Plugins > Add New Plugin > Upload Plugin**.
2. Choose **Settings** under the plugin name in the Plugins list. In **Account**, select Sandbox, enter a Raims API key, save, and choose **Test connection**. Enable PHP Sodium to save the key from the dashboard.
3. Under **Checkout**, select **Pix**, **Boleto**, or both. Pix is enabled by default.
4. Go to **Raims Payments > Payment Buttons**, set the title and amount in BRL, and publish the button.
5. Add the **Raims Payment Button** block with the button ID, or paste the shortcode shown on the button screen.

Use **Checkout** to choose a published HTTPS page on your site for confirmed payments or for the **Return to site** link. With no eligible return page, buyers stay on Raims. Use **Appearance** to set the button text and choose the site theme or Raims styling.

== Frequently Asked Questions ==

= What permissions does my Raims key need? =

It needs access to the account context and permission to create payment links. Use the Sandbox key to try the flow before enabling payments in Production.

= Where does the customer pay? =

The button opens the hosted Raims checkout. You can follow the charge in the Raims Dashboard.

== External services ==

This plugin uses the Raims API at https://api.raims.com with your configured credentials. Testing the connection retrieves the account context. When a visitor requests a checkout, the server sends the selected payment methods, amount, title, due date, an attempt reference, and the configured return URLs to create a payment link. The buyer submits their CPF or CNPJ directly in the Raims checkout.

The buyer opens the URL returned by Raims at https://checkout.raims.com. A Raims account with access to the selected payment methods is required to process payments.

[Raims](https://raims.com/en/) · [Terms of Use](https://raims.com/en/terms) · [Privacy Policy](https://raims.com/en/privacy)

== Changelog ==

= 0.3.0 =
* Show when the monthly quota has been reached for boleto-only payment buttons. Buttons offering multiple payment methods follow availability in the hosted checkout.

= 0.2.0 =
* Choose Pix, boleto, or both in Checkout settings.
* Rename the plugin to Raims Payments.

= 0.1.6 =
* Dim the Pix button immediately when checkout starts.

= 0.1.5 =
* Dim the disabled Pix button and match the Raims spinner while opening checkout.

= 0.1.4 =
* Show a spinner inside the Pix button while opening checkout.

= 0.1.3 =
* Open the Raims checkout directly from the Pix button and collect the payer document there.

= 0.1.2 =
* Localize the plugin name and clarify its intended use in the Plugins list.

= 0.1.1 =
* Add a Settings shortcut and separate Account, Checkout, and Appearance settings.
* Configure return pages and customize the Pix button text and style.
* Show the amount and shortcode in the Pix button list.

= 0.1.0 =
* Add Pix payment buttons for WordPress pages and posts with a hosted Raims checkout.
