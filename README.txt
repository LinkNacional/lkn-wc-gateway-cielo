=== CIELO API PIX, credit card, debit payment for WooCommerce ===
Contributors: linknacional
Donate link: https://www.linknacional.com.br/wordpress/woocommerce/cielo/
Tags: pagamento, cielo, pix, woocommerce, creditcard
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 1.39.3
Requires PHP: 8.2
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Payment Gateway for Cielo API for WooCommerce - PIX, Google Pay, Credit Card and Debit Cards.

== Description ==

The **Cielo for WooCommerce** plugin for [WordPress](https://www.linknacional.com.br/wordpress/) is a robust payment gateway designed to seamlessly integrate your [WooCommerce](https://www.linknacional.com.br/wordpress/woocommerce/) store with [Cielo](https://www.linknacional.com.br/wordpress/woocommerce/cielo/), one of Brazil's leading payment processors. With this plugin, you can empower your customers to pay using popular methods like PIX, Google Pay, and securely process both **credit** and **debit cards**, all while leveraging **3DS support** for fast and protected transactions.

Setting up the plugin is straightforward, allowing you to quickly enable the main card brands accepted by Cielo API. It integrates natively with WooCommerce, ensuring a smooth and efficient checkout experience for your customers.

**Key Features:**
* Support for **credit and debit cards**;
* Seamless PIX integration for automatic payment confirmation;
* **3DS support** for enhanced transaction security;
* Integration with Google Pay Wallet;
* Intuitive configuration directly within the WooCommerce dashboard;
* Compatible with all major card brands accepted by Cielo.

**UNLOCK MORE WITH THE PRO VERSION**

Beyond the capabilities of the free version, the [Cielo API PRO for WooCommerce](https://www.linknacional.com.br/wordpress/woocommerce/cielo/) offers an extensive array of advanced features to broaden your store’s payment options and refine your transaction management:

* **Full and partial refunds** managed effortlessly directly from your WooCommerce dashboard.
* **Card tokenization** support via Cielo, allowing logged-in customers to securely save their card details for one-click future purchases and automatic recurring payments.
* Support for **international currency payments**, expanding your global reach.
* **Recurring payments**, perfect for WooCommerce Subscriptions, memberships, and installment plans.
* Advanced **PIX integration** for instant payments with additional controls.
* The flexibility to offer **installments up to 18x**, providing more choices for your customers.
* Precise configuration of the **maximum number of installments** and **minimum installment amount**, giving you greater control over payment terms.
* **One-Click Buy**, allowing users to check out quickly using cards saved to their account.
* **Transaction details** for in-depth analysis and statistics.
* **Boleto Bancário integration**, supporting one of the most popular offline payment methods in Brazil.
* Plus many more features and frequent updates to keep your store at the cutting edge.

With the [CIELO PRO version](https://www.linknacional.com.br/wordpress/woocommerce/cielo/), you gain access to a comprehensive and powerful solution designed to manage all transaction types efficiently, delivering a more convenient and personalized shopping experience for your customers.

[youtube https://www.youtube.com/watch?v=5mYIEC9V254]

**Recommended Plugins**
* [Link Invoice Payment for WooCommerce](https://wordpress.org/plugins/invoice-payment-for-woocommerce/) - Integrate custom payment methods and offer invoice-based payments, discounts, subscriptions in your WooCommerce store.
* [Shipping Calculator for Brazil](https://wordpress.org/plugins/woo-better-shipping-calculator-for-brazil/) - Provide accurate freight calculation and Brazilian Fields directly in your WooCommerce checkout.
* [Fraud and Scam Detection](https://wordpress.org/plugins/fraud-and-scam-detection-for-woocommerce/) - Protect your online store by adding a verification layer to your WooCommerce checkout and block by emails, IPs, telephones numbers.
* [Checkout Brazilian Fields](https://wordpress.org/plugins/woo-better-shipping-calculator-for-brazil/) - Adds essential Brazilian checkout fields to WooCommerce, such as CPF, CNPJ, and others, ensuring better compatibility for issuing fiscal receipts.

**Dependencies**
Payment Gateway for Cielo API on WooCommerce plugin is dependent on WooCommerce plugin, please make sure WooCommerce is installed and properly configured before starting Payment Gateway for Cielo API on WooCommerce installation.

This plugin uses the Cielo API 3.0 to process payments. [terms of service](https://www.cielo.com.br/termos-condicoes-de-uso/) and [privacy policy](https://ri.cielo.com.br/estatuto-social-e-politicas-old/politica-de-privacidade-de-dados/).

JS Libraries used
This plugin uses the [React Credit Cards](https://github.com/amaroteam/react-credit-cards#readme) library to render an animated card in the checkout page.

This plugin requires the following PHP library:
- [helgesverre/toon](https://github.com/HelgeSverre/toon-php) (version ^3.1)

**User instructions**
CIELO API PIX, credit card, debit payment for WooCommerceCIELO API PIX, credit card, debit payment for WooCommerce
1. Go to WooCommerce settings menu;

2. Select the 'Payments' option and search for 'Cielo credit card / Cielo debit card';

3. Enter all necessary credentials for each payment gateway;

4. Enter in the WooCommerce checkout page and select 'Cielo credit card / Cielo debit card' option;

5. Enter your card information;

6. Click in the finish payment button.

== Installation ==

1. Look in the sidebar for the WordPress plugins area;

2. In installed plugins look for the option 'add new';

3. Click on the 'send plugin' option in the page title and upload the lkn-wc-gateway-cielo.zip plugin;

4. Click on the 'install now' button and then activate the installed plugin;

5. Now go to WooCommerce settings menu;

6. Select the 'Payments' option and search for 'Cielo credit card / Cielo debit card';

7. Enter all necessary credentials for each payment gateway;

8. Click on save.

== Frequently Asked Questions ==

= What is the plugin license? =

* This plugin is released under a GPL license.

= What is needed to use this plugin? =

* WooCommerce version 5.0 or latter installed and active;
* Cielo API 3.0 credentials.

== Screenshots ==

1. Payment methods credit and debit card.
2. Debit card configuration page.
3. Debit card configuration page.
4. Credit card configuration page.
5. Credit card configuration page.
6. Credit card front page with payment fields.
7. Debit card front page with payment fields.

== Changelog ==

= 1.39.3 =
** 22/12/2026 **
* New: "Fee or Discount" field on the Card tab (credit and debit) and General tab (PIX and Google Pay) of the Cielo gateway settings, with description and title tip, pointing to the Link Invoice Payment for WooCommerce plugin: when active it opens the fee/discount tab, when installed but inactive it asks to activate, and when missing it shows the install button. Install/activate runs over AJAX with a progress bar, redirects to the fee/discount tab (or login when unavailable), and shows a success/error notice.
* Tweak: removed the fee or discount fields from the Cielo gateways (credit, debit and PIX). The feature now lives in the Link Invoice Payment for WooCommerce plugin, and the gateway settings page points to its installation.

= 1.39.2 =
** 17/12/2026 **
* New: fee or discount fields on each gateway settings page (credit, debit and PIX). On the free plan they appear as a preview with the PRO badge, without effect; the calculation is exclusive to the PRO plugin with an active license and adds up with the one configured in the Invoice plugin.
* Tweak: the fee or discount select keeps its width when opened/closed (no longer shrinks because of the Invoice plugin CSS).
* New: "Changelog" link at the end of the plugin row on the Plugins screen (fixed label "Changelog", not translated), pointing to the plugin changelog on WordPress.org.
* Fix: the fraud-detection recommendation notice now uses its own Cielo AJAX action (the previous one was shared with woo-rede), so dismissing one plugin no longer affects the other.
* Fix: prevents the `Undefined array key "person_type"` warning on the PIX CPF/CNPJ fields when the Brazilian Market settings are empty.

= 1.39.1 =
** 17/12/2026 **
* Fix: the WhatsApp support button sent the gateway credentials (`client_id`, `client_secret`, `establishment_code` and, on the Pix/Boleto PRO gateways, `webhook_key`/`webhook_value`) unmasked in the message. Every credential is now censored with asterisks, keeping only the first and last characters; empty or incomplete fields no longer leak the value.
* Fix: the support message on the transactions screen now reports the free and PRO plugin versions. It used to show `vN/A` and `Plugin dependente: N/A` because the version is no longer stored in the transaction metadata; it now uses the version installed on the site, keeping the version of the time in parentheses when the legacy metadata has it.
* Fix: zeroed shipping and interest/discount values were shown as `N/A` in the transactions support message; zero now prints as zero.
* Tweak: the TID/PaymentId is now sent in full in the transactions support message (it is the transaction identifier support uses to find the transaction at Cielo, not a credential).

= 1.39.0 =
** 25/11/2026 **
* New: "Automatic Refund on Cancellation" option on the credit and debit gateways (PRO). When enabled, cancelling a paid order issues a full refund through Cielo. On the free plan the option is shown with the PRO badge as a preview, without effect.
* Tweak: the refund permission check now goes through the `lkn_wc_cielo_user_can_refund` filter, so the PRO can refund orders outside an admin session (customer-initiated cancellation or cron).

= 1.38.3 =
** 26/10/2026 **
* Fix: the Pix description (and the equivalent field in the PRO plugin) no longer stays frozen in English. The default text is no longer written to the database: it is resolved through the translation on every request, so the language follows the WordPress installation. Custom texts saved with an active PRO license are kept unchanged.
* Tweak: the debit saved-cards look (list and "Add Card" button) moved out of the inline `style` in the templates and in the Blocks component into the plugin CSS, with `!important`, so the theme cannot override background, text color, border, radius and typography.
* Fix: on the shortcode checkout, placing an order with a saved card selected left the button stuck on "Processing..." and never sent the order. The submit button was disabled and then clicked while disabled, which the browser ignores.
* Fix: on the shortcode checkout, the custom "Place order" button locked the submit before starting the 3DS authentication, so no order was sent when placing the order.
* Fix: the saved card charged could differ from the one displayed when an expired card was in the list (the button index stopped matching the stored record). When the selected card was not found, the flow proceeded to charge with an empty token instead of stopping.
* Tweak: the "PRO" badge on PRO-only fields now sits next to the title on every gateway (the PIX fields used to show a red notice below the field). That notice became the badge tooltip.

= 1.38.2 =
** 20/10/2026 **
* Fix: credit, debit and Google Pay payments were not processed when the customer created an account during checkout (guest checkout disabled). WooCommerce logs the customer in mid-request, which invalidated the gateway form nonce and rejected the order with "Nonce verification failed, try reloading the page". The nonce is now accepted in both contexts.

= 1.38.1 =
** 05/10/2026 **
* Fix: infinite redirect loop (ERR_TOO_MANY_REDIRECTS) when another LKN plugin also opens its onboarding screen in the same request.
* Fix: the close button (✕) of the PRO update screen now permanently dismisses the follow-up notice.
* Fix: the "Update PRO plugin" button no longer interferes with another LKN gateway when both are active (JS global and click handler isolated per plugin).

= 1.38.0 =
** 29/09/2026 **
* Fix: Declined payment messages now follow the Cielo/ABECS standard.
* Added: PRO features replicated as demonstration fields (PRO badge) on the free plan, interactive and without saving to the real options.
* Adjustment: BIN validation (whitelist) decides only by the online query, with a retry and block when Cielo does not respond; without the option, uses only the offline query.
* Adjustment: card brand query endpoint separates online and offline flows and shows an alert at checkout when the online query fails.
* Adjustment: whitelist messages now inform the allowed brands/types.
* Added: compact card layout (shortcode and Blocks) and standard/modern/compact style option.
* Added: "Fields" visual editor with checkout preview per type (Blocks/Shortcode) and per-layout label/placeholder editing (PRO).
* Added: BIN query test when enabling the feature, confirming it works with a Cielo configuration link.
* Added: layout images per checkout type, with gallery enlargement (WordPress lightbox).
* Adjustment: standardized fields and finish-order button; gray input placeholders.

= 1.37.2 =
** 08/09/2026 **
* Fix: MPI900 error (network/HTTP failure) handling in the 3DS authentication flow.
* Tweak: Improvements to the 3DS authentication system.

= 1.37.1 =
** 24/08/2026 **
* Fix: Adjusted the 3DS system in shortcode/classic and block (Gutenberg) checkout.
* Fix: Adjusted card brand display in block (Gutenberg) checkout.
* Tweak: Fixes to the finish payment button (default option and centering).
* Tweak: Removed inline CSS.

= 1.37.0 =
** 18/08/2026 **
* Added: Separate 3DS MPI script per environment (production/sandbox).

= 1.36.3 =
** 18/08/2026 **
* Fix: Adjusted 3DS authentication token generation.

= 1.36.2 =
** 13/08/2026 **
* Added: Alert for upfront payment with interest.

= 1.36.1 =
** 12/08/2026 **
* Fix: Adjustment to the interest/installment generation system.

= 1.36.0 =
** 11/08/2026 **
* Fix: Adjusted the card type warning when saving metadata in the credit-only payment gateway.
* New: Option to show or hide the checkout button in the debit/credit payment gateway.
* Fix: Adjusted the loading validation for the debit payment gateway on order-pay.

= 1.35.1 =
** 04/08/2026 **
* Fix: 3DS system correction.

= 1.35.0 =
** 07/07/2026 **
* New: Card token payment system in shortcode/classic checkout.
* New: Metadata on order page.
* Tweak: Removed the save card checkbox outside of block.

= 1.34.0 =
** 02/07/2026 **
* Adjustment: compatibility with WooCommerce Subscription.

= 1.33.6 =
** 25/06/2026 **
* Adjustment: test version in the documentation.

= 1.33.5 =
** 24/06/2026 **
* Adjustment: 3DS validation.

= 1.33.4 =
** 12/06/2026 **
* Fix: Nonce verification.

= 1.33.3 =
** 11/06/2026 **
* Fix: Completion of required fields for 3DS.

= 1.33.2 =
** 01/06/2026 **
* Fix: Nonce verification when placing an order.

= 1.33.1 =
** 27/05/2026 **
* New icons.

= 1.33.0 =
** 13/05/2026 **
* Add tokenized card payments.

= 1.32.1 =
** 07/05/2026 **
* Adjustment to the credit card installment reset process.

= 1.32.0 =
** 05/05/2026 **
* Add of checkbox to save token in 3DS.

= 1.31.0 =
** 10/04/2026 **
* Add compatibility for recurring payments with the invoices plugin.

= 1.30.4 =
** 02/04/2026 **
* Fix installments field ID.

= 1.30.3 =
** 31/03/2026 **
* Fixed Google Pay script loading.

= 1.30.2 =
** 25/03/2026 **
* Script loading fix.

= 1.30.1 =
** 24/03/2026 **
* Adjustments to REST API routes and Ajax.

= 1.30.0 =
** 16/03/2026 **
* Adjustment to order notes.
* Credit and debit card refund adjustment.
* New partial capture system.
* Fix in validation for cards starting with 0.

= 1.29.0 = 
** 04/03/2026 **
* New layout for the shortcode.
* CSS adjustments for both the standard and modern versions.

= 1.28.2 =
** 02/03/2026 **
* Fixed the extras tab in the PRO version.
* Adjusted installment display in the gateway.
* Fixed card display in shortcode version.

= 1.28.1 =
** 19/02/2026 **
* Fix JSON retrieval in the Google Pay payment process.

= 1.28.0 =
** 09/02/2026 **
* Added Cielo plugin transaction system.
* Adjustment in installment calculation with coupon.

= 1.27.4 =
** 09/01/2026 **
* 3DS card type verification adjustment.

= 1.27.3 =
** 29/12/2025 **
* Pix payment verification Cron job adjustment.

= 1.27.2 =
** 03/12/2025 **
* Visual adjustment on the Cielo credit and Cielo debit customer payment screen.

= 1.27.1 =
** 25/11/2025 **
* New custom attributes for settings

= 1.27.0 =
** 10/11/2025 **
* Addition of interest/discount calculations for credit card installments (Block Editor + Shortcode).

= 1.26.0 =
** 17/10/2025 **
* Adjustments to the order summary.
* Added interest percentage to installments.
* Fixed WooCommerce footer in settings.

= 1.25.2 =
** 09/10/2025 ** 
* Changed hooks loading.

= 1.25.1 =
** 06/10/2025 ** 
* Fix in installment variable.
* Fix in PIX payment verification.

= 1.25.0 =
** 12/09/2025 ** 
* Adding of Google Pay payment gateway.
* Adding the gateway name to order notes.
* Adding the plugin icon to the gateways.

= 1.24.1 =
** 03/09/2025**
* Fix in payment metadata return.

= 1.24.0 =
** 02/09/2025**
* Addition of payment information in the

= 1.23.0 =
** 24/07/2025**
* Add PRO configuration to display the "Finalize and Generate PIX" button at checkout.

= 1.22.0 =
** 08/07/2025**
* New layout for credit and debit payment gateways.

= 1.21.5 =
** 23/06/2025**
* Fix Pix display issue.

= 1.21.4 =
** 20/06/2025**
* Fix payment processing logic.

= 1.21.3 =
** 18/06/2025**
* Fix final adjustments.

= 1.21.2 =
** 16/06/2025**
* Addition of new layout for the settings page(new version).

= 1.21.1 =
** 16/06/2025**
* Old version.

= 1.21.0 =
**30/05/2025**
* Addition of new layout for the settings page.

= 1.20.0 =
**23/05/2025**
* Add compatibility with PRO configuration to add discounts on installments.
* Add compatibility with PRO configuration to set the minimum value for interest-free installments.

= 1.19.2 =
**24/04/2025**
* Fix installment submission for payment methods.

= 1.19.1 =
**07/04/2025**
* Update descriptions of payment methods.

= 1.19.0 =
**20/03/2025**
* Add message to inform when credentials are incorrect;
* Duplicate scripts.

= 1.18.0 =
**17/03/2025**
* Payment method Pix.

= 1.17.2 =
**12/03/2025**
* Validation of the online card option at the time of payment;
* Fix currency display in installments.

= 1.17.1 =
**17/02/2025**
* Correction of reference for minimum value of installments;
* Update hooks reference to avoid collisions;
* Correction of nonce validation when configuration is disabled.

= 1.17.0 =
**06/02/2025**
* Added compatibility with retry settings for subscriptions.

= 1.16.0 =
**31/01/2025**
* Added the download notice for the plugin: fraud-detection-for-woocommerce.
* Added the plugin rating message in the footer.

= 1.15.0 =
**20/12/2024**
* Add function to renew token;
* Add configuration to display transaction logs in the order;
* Add animated card in the block editor checkout;
* Add configuration to show and hide animated card;
* Add automatic tab selection when the settings page is reloaded;
* Change credit payment method label;
* Change endpoint URLs.

= 1.14.1 =
**06/12/2024**
* Fix bug on show detailed logs on order.

= 1.14.0 =
**05/12/2024**
* Add compatibility with button to capture order;
* Add settings to include logs in the order;
* Fix layout script.

= 1.13.2 =
**02/12/2024**
* Fix for installment limitation hook;
* Fix for BIN query event in legacy form.

= 1.13.1 =
**29/11/2024**
* Fix order value formatting.

= 1.13.0 =
**25/11/2024**
* Add configuration to allow transactions without 3DS;
* Add filters to change card query URL;
* Change settings layout;
* Fix logger call.

= 1.12.1 =
**06/11/2024**
* Add fixes for 3DS 2.2 authentication.

= 1.12.0 =
**22/10/2024**
* Add compatibility with new WooCommerce Cielo PRO features.

= 1.11.5 =
**10/10/2024**
* Fix nonce validation;
* Change placeholders.

= 1.11.4 =
**04/10/2024**
* Added compatibility mode for nonce validation;
* Fixed error on invalid credit card submission.

= 1.11.3 =
**02/10/2024**
* Added improvements to field validation;
* Adjustments to redirection in case of payment failure;
* Fixed order with installments with interest has a different total value of the product.

= 1.11.2 =
**27/09/2024**
* Fix placeholders on WooCommerce classic checkout;
* Fix of calculation of installment amounts for customers with active Cielo PRO.

= 1.11.1 =
**25/09/2024**
* Fix installment values when changes are made to the cart.

= 1.11.0 =
**02/09/2024**
* Add translations for CPF field for Pix payments;
* Add compatibility with configuration to change status when the order is paid.

= 1.10.0 =
**16/08/2024**
* Add credit payments with 3DS validation;
* Add BIN validation to automatically select card type;
* Fix bug on debit 3DS render;
* Better compatibility with WooCommerce Cielo PRO;
* Add plugin dependence on WooCommerce.

= 1.9.3 =
**18/06/2024**
* Add compatibility with the Orders Auto-Complete functionality of the pro plugin;
* Fixed rendering issue for Cielo Debit 3DS card.

= 1.9.2 =
**05/06/2024**
* Correction of validation in the cardholder name field;

= 1.9.1 =
**23/05/2024**
* Correction of error in the cardholder field;
* Correction of error in validating fields in the new checkout template;
* Adjustments to installment recognition on invoices and non-standard WooCommerce pages.

= 1.9.0 =
**22/05/2024**
* Fixed error on form field inputs;
* Add error treatment for cardholder input field;
* Add cardholder input;
* Add be pro button.

= 1.8.1 =
**16/05/2024**
* Fixed error on the edit form page in blocks;

= 1.8.0 =
**10/05/2024**
* Added support for block-based checkout;
* Addition of hosting banner for Wordpress;
* Addition of mandatory fields for credit and debit card credentials;
* Improvement in error handling;

= 1.7.0 =
**25/03/2024**
* Fixed 3DS script loading bug in the debit card option;
* Added logic to handle API responses when the return code is "GF";
* Adjustment of the security code label;
* Addition of description in debit card settings;
* Addition of validation in the invoice description field;

= 1.6.0 =
**27/11/2023**
* 3DS script loading bug fix;
* Added display of additional card information in order details;
* Correction of mask bug in debit card fields;
* Removal of deprecated functions from JQuery;
* Added 'view logs' button in plugin settings.

= 1.5.0 =
* Implemented loading of global attributes to installment script.

= 1.4.0 =
* Validation compatibility mode implementation;
* Tweaks to settings descriptions;
* Update notice links;
* Storage of the number of installments in the order metadata;
* Added amount of installments in the thank you page and in the new order email.

= 1.3.2 =
* Fixed duplicate validation messages;
* Options loading tweaks;
* Admin area scripts directory change.

= 1.3.1 =
* Script load optimization;
* Removed unnecessary script loading.

= 1.3.0 =
* Field mask library refactor;
* Implemented preparation for interest recognition;
* Implemented warnings area on the front-end.

= 1.2.0 =
* Implemented BIN filter;
* Fixed input bugs on checkout page;
* Optimized script loading;
* Fixed debit card payment bug on checkout page.

= 1.1.0 =
* Installments implementation;
* Documentation update;
* Fixed validation error for expiration date input;
* Fixed 3DS initialization.

= 1.0.0 =
* Plugin launch.

== Upgrade Notice ==

= 1.39.3 =
* New "Fee or Discount" field on the General tab of the Cielo gateway settings pointing to the Link Invoice Payment for WooCommerce plugin (open settings, activate or install).

= 1.39.2 =
* New fee/discount preview fields with PRO badge on the gateways; new "Changelog" link on the Plugins screen; fix to the fraud notice AJAX action and to the PIX `person_type` warning.

= 1.39.1 =
* Fix: credentials are no longer sent unmasked in the WhatsApp support message.

= 1.39.0 =
* New: automatic refund when an order is cancelled (PRO), plus the refund permission filter used by the PRO plugin.

= 1.38.3 =
* Fix: the Pix description no longer stays frozen in English; it now follows the site language.

= 1.38.2 =
* Fix: card and Google Pay payments are no longer rejected with a nonce error when the customer creates an account while placing the order.

= 1.0.0 =
* Plugin launch.
