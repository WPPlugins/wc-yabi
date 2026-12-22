=== Yabi einvoice for WooCommerce ===
Contributors: kakaroto84
Tags: woocommerce, electronic invoice, factura electronica, colombia, dian, yabi
Donate link: https://www.paypal.com/donate/?hosted_button_id=NY5NTM46C5PS4
Requires at least: 6.4
Tested up to: 7.1.4
Requires PHP: 8.0
Stable tag: 4.1.6
License: GPLv3 or later
License URI: http://www.gnu.org/licenses/gpl-3.0.html

This plugin integrates WordPress with the Yabi electronic invoicing service, allowing the automatic creation and management of DIAN-compliant invoices in Colombia. Includes support for credit notes, invoice sending, DIAN resolution sync, and more.

== Description ==

Yabi Electronic Invoicing allows your WordPress site to generate DIAN-compliant invoices automatically.  
It integrates with external systems and WooCommerce (if present), and adds features such as credit notes, invoice cancellation, DIAN resolution synchronization, personalized invoice data, and extended debugging tools.

**Main Features:**

* Generate DIAN-compliant electronic invoices automatically.
* Choose cash or credit when generating an invoice manually from an order, including a configurable credit term.
* Create and manage credit notes directly from WordPress.
* Cancel invoices through the Yabi platform.
* Sync DIAN resolutions with Yabi.co.
* Configure customer type (natural person or company).
* Add invoice notes and shipping fees.
* Administrator-only diagnostic logs of important Yabi API and operation outcomes.
* Compatible with WooCommerce checkout fields.
* Field validation to avoid formatting errors.
* Compatible with WooCommerce High-Performance Order Storage (HPOS).
* Fully supports the latest versions of WordPress and PHP.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`  
   OR install it directly from the WordPress dashboard.
2. Activate the plugin from **Plugins > Installed Plugins**.
3. Go to **Settings > Yabi Invoicing** to configure:
   * API keys
   * Company information
   * DIAN resolution
   * Optional: credit note settings
4. (Optional) Connect WooCommerce fields for automatic invoice generation.

== Frequently Asked Questions ==

= What is Yabi? =
Yabi is an electronic invoicing platform certified by DIAN (Colombia).  
This plugin allows WordPress to generate DIAN-compliant invoices using your Yabi account.

= Does it work without WooCommerce? =
Yes. The plugin can work independently or integrated with WooCommerce.

= Can I generate credit notes? =
Yes. Credit notes can be created, reviewed, and associated with the original invoice.

= Does it create invoices automatically? =
If WooCommerce is installed, invoices can be generated automatically after checkout.  
You can also create them manually.

= Does it support DIAN resolution updates? =
Yes. The plugin synchronizes DIAN resolutions through the Yabi API.

= Is debugging available? =
Yes. Administrators can open **WooCommerce > Yabi > Logs** to diagnose API and operation results. Retention can be set to 15, 30, or 90 days, a custom number of days, or never delete automatically. Logs exclude credentials, raw requests/responses, and complete customer details.

== Screenshots ==

1. Menu
2. Main configuration screen
3. DIAN resolution settings
4. Invoice creation interface
5. Credit note management panel

== Changelog ==

= 4.1.6 =
* Added configurable diagnostic log retention: 15, 30, or 90 days, a custom period, or no automatic deletion.
* Added cash or credit selection when generating an invoice manually, with preset or custom credit terms; automatic invoicing keeps its existing settings.
* Show an in-progress notice if Yabi returns HTTP 500 while resending an invoice copy; check the email before retrying.

= 4.1.5 =
* Added an optional email recipient for copies of newly generated invoices.
* Added an administrator-only Logs tab with sanitized diagnostics retained for up to 15 days.

= 4.1.4 =
* Added an optional checkbox to copy resent invoices to the original recipient.

= 4.1.3 =
* Resent invoices are sent only to the entered email address; invalid addresses are rejected.

= 4.1.2 =
* Added lazy migration of legacy Yabi order metadata to the active WooCommerce order store.
* Made the order-save AJAX request explicit and show an error when the request fails.

= 4.1.1 =
* Fixed the jQuery global name in the "Save & Generate" order action so invoice generation runs after saving.

= 4.1 =
* Added WooCommerce HPOS compatibility using the order CRUD API for order metadata.
* Updated the order metabox and invoice actions to support HPOS orders.
* Added HPOS order metadata regression coverage and smoke-tested with WordPress 7.1.4, PHP 8.2, and WooCommerce 11.3.0.

= 4.0.2 =
* Tested and confirmed compatible with WordPress 6.9.
* Added YABI_VERSION constant; replaced hardcoded version strings in asset enqueues.
* Applied sanitize_key() to $_GET['tab'] input (WP Coding Standards).
* Applied esc_html__() and wp_kses_post() in admin notices for proper output escaping.

= 4.0.1 =
* Fixed name and surname duplication issue in invoices.
* Improved handling of first and second names/surnames when WooCommerce fields contain multiple words.
* Names and surnames are now properly split to avoid sending duplicate data to the Yabi API.

= 4.0.0 =
* New module to void invoices.
* Added tools to obtain data for integration with other systems.
* New credit note module: create, review, and link with the company.

= 3.2.2 =
* Tested and confirmed compatible with WordPress 6.9.
* Code review for WP 6.9 compatibility.

= 3.2.1 =
* Tested with latest version of WordPress.

= 3.2.0 =
* Added synchronization of DIAN resolutions for Yabi.co.
* Added option to associate a prefix with an organizational unit.

= 3.1.0 =
* Added option to resend email to the registered address or the new one entered on the document.

= 3.0.5 =
* Added validation to the identifier field: it must contain a positive number with at least 5 digits.

= 3.0.4 =
* Fixed display of older versions.

= 3.0.3.1 =
* Updated required PHP version.

= 3.0.3 =
* Fixed PHP notice about undefined array key when installing for the first time.

= 3.0.2 =
* Fixed undefined array key PHP notice.

= 3.0.1 =
* Fixed field positions and names in the interface.

= 3.0.0 =
* Major reimplementation of the plugin; now includes credit note handling and structural improvements.

= 2.0.1 =
* Enabled the field to write the connection URL for Yabi.

= 2.0.0 =
* Updated to Yabi version 2.0.
* Tested with the latest version of WordPress.

= 1.8.0 =
* Improved error reporting and database saving changes for debugging.
* Tested with the latest version of WordPress.

= 1.7.0 =
* Shipping price is now considered in the invoice.

= 1.6.1 =
* Tested with the latest version of WordPress.

= 1.6.0 =
* Added option to configure the account as a natural person or a company; invoices are generated accordingly.

= 1.5.1 =
* Fixed decimal handling issue in discount coupons.

= 1.5.0 =
* Added invoice notes.

= 1.4.0 =
* Discount coupon validation.

= 1.3.1 =
* Removed `taxscheme` field; it is no longer required.

= 1.3.0 =
* Added dropdown to select city code.
* Changed default tax level code for natural persons.

= 1.2.0 =
* Updated to Yabi version 1.8.
* Changed numeric variables to strings to avoid formatting issues.

= 1.1.1 =
* Increased timeout due to delays on Yabi servers.

= 1.1.0 =
* Fixed decimal number issue when purchasing more than one item.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 4.0.0 =
This is a major update. Includes credit note module, invoice voiding, and structural improvements.  
Please back up your site before upgrading.

