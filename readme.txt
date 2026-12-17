=== Tributia Canarias, Ceuta y Melilla for WooCommerce ===
Contributors: dozish16
Tags: igic, ipsi, canarias, iva, spain
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

IGIC, IPSI or VAT exemption for sales between the Spanish peninsula, the Canary Islands, Ceuta and Melilla.

== Description ==

Part of **Tributia**, a family of free tax plugins for Spanish WooCommerce stores.

The Canary Islands, Ceuta and Melilla are outside the Spanish VAT territory. The Canary Islands use **IGIC** and Ceuta and Melilla use **IPSI**. Selling goods between these territories and the peninsula works like an export: no VAT on the invoice, and the buyer pays the local import taxes at customs. This plugin applies all of that inside WooCommerce, automatically.

= Features =

* **Store tax address**: automatic from your WooCommerce store address, or chosen in the settings (peninsula and Balearic Islands, Canary Islands, Ceuta or Melilla).
* **Destination detected** from the province and the postcode (35xxx and 38xxx Canary Islands, 51xxx Ceuta, 52xxx Melilla). If they do not match, the order is not accepted until the address is fixed.
* **Configurable origin → destination rules** with sensible defaults:
  * Peninsula store: VAT in the peninsula; exempt to the Canary Islands, Ceuta and Melilla.
  * Canary Islands store: IGIC in the Canary Islands; exempt elsewhere.
  * Ceuta or Melilla store: IPSI of the city locally; exempt elsewhere.
* **IGIC rates** by tax class, with editable defaults (7 % general, 3 %, 0 %, 20 % tobacco).
* **IPSI rates** of Ceuta and Melilla by tax class (no defaults: each city sets them).
* The plugin **creates and manages its own tax rates**: you do not have to configure them by hand in WooCommerce. Separate tax lines in cart, checkout, orders and e-mails ("IGIC 7 %"). Shipping is taxed (or exempt) like the goods.
* **Customs notice** in the cart and checkout (classic and block) when the goods leave the store territory, with your own text.
* **Shipping limits** per destination: maximum order amount and product categories that are not shipped.
* **Tax classes not handled**: e-books, services or any other class can keep your WooCommerce tax rates in every destination.
* Works with **prices with or without VAT** and with **order recalculation** in the admin.
* Compatible with **Tributia Recargo de Equivalencia for WooCommerce**: the surcharge is never applied in these territories or by stores based in them.
* Compatible with **HPOS** (high-performance order storage).
* **In every language of Spain**: Spanish, Catalan, Valencian, Galician, Basque, Aranese and Aragonese. Each user sees the admin in the language of their profile (Users → Profile → Language); customers see the language of the site.

= What it does not do =

* It handles **sales of goods**. Services follow different rules: you can leave their tax classes out (see the FAQ).
* It does not generate customs documents (DUA) or proof of export, and it does not apply low-value import thresholds.
* IGIC categories do not match VAT categories product by product: review each tax class.

= Legal notice =

This tool helps you apply taxes in WooCommerce, but it does not replace the advice of a tax adviser. Review the settings with your adviser.

= Privacy =

* The plugin **does not send data to third parties**: no external services, no telemetry, no usage tracking.
* It only reads the customer address that WooCommerce already has.

= Other Tributia plugins (free) =

* Tributia Datos fiscales: NIF, CIF y NIE for WooCommerce.
* Tributia Recargo de Equivalencia for WooCommerce.
* Tributia Exportación para la gestoría for WooCommerce (sales invoice book and tax summary).

== Installation ==

1. Install and activate WooCommerce (8.0 or later) and enable taxes.
2. Keep your Spanish VAT rates in WooCommerce → Settings → Tax as usual (the plugin uses them to detect the VAT rate of each tax class).
3. Install and activate this plugin.
4. Review WooCommerce → Settings → Canarias, Ceuta y Melilla: store tax address, rules, IGIC and IPSI rates.

== Frequently Asked Questions ==

= Where can I get help? =

Use the support forum of the plugin on WordPress.org or write to soporte.plugins.online@gmail.com.

= My store is in the peninsula. What happens with a customer in Tenerife? =

By default the order has no VAT (it is like an export) and the customer sees a customs notice: the import taxes (IGIC) are paid at destination. You can change the rule in the settings.

= My store is in the Canary Islands. What do I charge? =

IGIC to customers in the Canary Islands, with the rate of each tax class. Sales to the peninsula, Ceuta and Melilla are exempt by default.

= My store is in the Canary Islands and my IGIC rates are already in WooCommerce → Tax. =

The plugin deduces the IGIC rate of each tax class from its Spanish VAT rate (21, 10, 4 or 0 %). If a class has your own rate instead (for example "ES 7 %"), it cannot deduce it: for that class it keeps applying your own WooCommerce rates and shows a warning in the admin. You can either type the IGIC rate of each class in the settings (the plugin then adds its own "IGIC 7 %" lines), or choose "VAT (your WooCommerce tax rates)" for sales to the Canary Islands to keep your own rates exactly as they are.

= Why are the IPSI rates empty? =

Ceuta and Melilla set their own IPSI rates by ordinance, and they change. Type the rates of your city; until you do, the plugin warns you in the admin and applies your own WooCommerce tax rates to those sales.

= The IGIC rate of a product is wrong. =

The plugin proposes a rate from the VAT rate of the tax class (VAT 21 % → IGIC 7 %, and so on). Type the right IGIC rate for that tax class in the settings, or create a specific tax class for those products.

= I also sell e-books or services. =

The plugin is designed for goods. Services and electronic services follow other rules. Put those products in their own tax class and add it to "Tax classes not handled": those products keep your WooCommerce tax rates in every destination. Ask your adviser which rates they need.

= Which address decides the destination? Does it work with local pickup? =

The same address WooCommerce uses for taxes (WooCommerce → Settings → Tax → Calculate tax based on). With local pickup WooCommerce uses the store address, so the order is taxed like a local sale, without customs notice or shipping limits. If your taxes are based on the billing address, the plugin uses the billing address too and warns you in its settings.

= Why are there tax rates with the country "ZZ" in WooCommerce → Tax? =

They are the IGIC and IPSI rates of the plugin. "ZZ" never matches a real address, so WooCommerce never applies them on its own. There is one per tax, tax class and percent: when you change a rate, the plugin creates a new one and keeps the old one, so refunds and recalculations of older orders keep their original percent and code. Do not edit or delete them.

= How are the shipping limits checked? =

The maximum amount is compared with the order total, including shipping and taxes. A blocked category also blocks its subcategories. Limits never apply to sales inside the territory where the store is based.

= Does it work with the block checkout? =

Yes. Taxes, customs notice, address check and shipping limits work in the classic and the block cart and checkout.

= What happens if I deactivate the plugin? =

The store goes back to its normal WooCommerce tax rates at once. The plugin's own "ZZ" rates stay (inert) so refunds of older orders keep their IGIC or IPSI code; they are deleted when you delete the plugin. Orders keep their tax lines and are never modified.

= Is there an API for developers? =

Yes, these filters:

* `ccmig_treatment` ( $treatment, $origin, $destination ): treatment of a sale: "vat", "exempt", "igic" or "ipsi". Values that do not fit the destination are ignored.
* `ccmig_rate` ( $rate, $tax, $tax_class, $vat_rate ): IGIC or IPSI percent of a tax class ($tax is "igic", "ipsi_ceuta" or "ipsi_melilla"); null means "not configured".
* `ccmig_store_region`: returns the store region (peninsula, canarias, ceuta or melilla).

Tax lines of the plugin have stable rate codes: ES-IGIC-7, ES-IPSI-CE-10, ES-IPSI-ML-4.

== Screenshots ==

1. Settings: store tax address and rules by destination.
2. Cart of a Canary Islands customer with IGIC lines.
3. Customs notice in the checkout.
4. IGIC rates by tax class.

== Changelog ==

= 1.0.0 =
* The notice about unconfigured IGIC/IPSI rates is shown only on the Plugins screen and WooCommerce settings, and goes away once the rates are configured.
* First release: IGIC, IPSI and VAT exemption by origin and destination, automatic tax rates, customs notice, address check and shipping limits.
* A class whose IGIC or IPSI rate is not configured keeps the store's own WooCommerce rates (never 0 % in silence), with a warning in the admin.
* One tax rate per tax, class and percent: changing a rate or deactivating the plugin no longer changes the code or percent of refunds of older orders. Rates are only deleted on uninstall, and only the plugin's own "ZZ" rates.
* The rules only offer IGIC for the Canary Islands and IPSI for Ceuta and Melilla.
* The customs notice is refreshed in the classic checkout when the address changes.
* The destination is the address WooCommerce uses for taxes (local pickup included).
* "Tax classes not handled" option for e-books and services.
* Postcodes that do not exist in Spain are rejected; blocked categories include their subcategories; the block script only loads with the cart and checkout blocks; one sync per request when tax rates change.
* Names of the IGIC and IPSI tax lines in the settings.
* Filters `ccmig_treatment` and `ccmig_rate` for developers.
