=== Free Shipping Bar: Amount Left for Free Shipping for WooCommerce ===
Contributors: wpcodefactory, omardabbas, karzin, anbinder, kousikmukherjeeli
Tags: free shipping bar, free shipping, progress bar, cart, shipping
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.0.5
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Show shoppers how much more they need for free shipping, in the cart, mini cart, checkout and a sticky bar.

== Description ==

Free shipping is the reason many shoppers add one more item. This plugin shows them how close they are: "Add €20.00 more for free shipping", with a progress bar, everywhere they shop.

[Main Page](https://wpfactory.com/item/amount-left-free-shipping-woocommerce/?utm_source=wporg&utm_medium=organic&utm_campaign=readme "Main Page")

= Works the moment you activate it =

* Reads the minimum of each shipping zone's Free shipping method, the same rule your checkout uses. Nothing to type.
* Starts in the cart and the mini cart with a clean progress bar look.
* A Status screen shows the amount per zone, where the bar shows, and plain warnings when something keeps it hidden.

= Everywhere shoppers look =

* Cart, mini cart and checkout, including the WooCommerce Cart, Checkout and Mini-Cart blocks.
* A sticky bar at the top or bottom of every page (one line on phones, never over the checkout button).
* After "Added to cart", in the shop notices, on product pages, in a widget, with a block or the shortcode `[alg_wc_left_to_free_shipping]`.
* Updates live when the cart changes, also with page cache.

= Honest messages =

* Shoppers in a zone without free shipping never see "free shipping". Hide the bar there or show your own text.
* Free shipping coupons, taxes, discounts and shipping costs are counted the way you choose.
* Separate texts for an empty cart, "almost there", and free shipping reached.

= Your own amounts =

* Set amounts by customer role, currency and shipping zone, for example a higher amount for wholesale customers.
* Hide the bar for some categories, products or roles, or below a cart total.

= Design =

* Ready looks (Line, Pill, Minimal, Text only) that use your theme's font, with colours checked for easy reading.
* Live preview while you choose.

= AI, optional =

* "Suggest an amount with AI" looks at your own order totals per zone and suggests a free shipping amount, with the reason. The numbers it uses (order counts and totals, no customer data) are shown for free even without AI.
* "Write with AI" writes the bar's texts in your tone, in every language of your site.
* AI uses WPFactory AI credits, with free monthly credits. Nothing is sent until you connect.

= Pro =

[Free Shipping Bar Pro](https://wpfactory.com/item/amount-left-free-shipping-woocommerce/) adds:

* Goals after free shipping: a free gift or a discount at higher cart totals, applied for the shopper.
* Products that close the gap: "Add one of these to get free shipping", picked from your best sellers.
* Reports: carts that saw the bar, crossed the goal, and order value before and after.
* Amounts by shipping method and shipping class, WOOCS currency conversion, and PW WooCommerce Exclude Free Shipping support.

== External services ==

This plugin can use WPFactory AI (https://ai.wpfactory.com), a service by WPFactory, for its AI features, paid with WPFactory credits. Nothing is sent until a site administrator connects the site on the AI Credits screen with an email address and a 6-digit code sent to it. When connecting, the site address and that email address are sent. After that, the text of each AI request the plugin makes is sent when a user starts it; WPFactory AI passes it to Anthropic, its AI provider, to produce the answer. WPFactory AI keeps only numbers about each request (tokens, credits, time), never its content. Terms: https://wpfactory.com/terms-conditions/#wpfactory-ai Privacy: https://wpfactory.com/privacy-policy/#wpfactory-ai

== Frequently Asked Questions ==

= Does it work with the Cart and Checkout blocks? =

Yes. The message shows inside the Cart, Checkout and Mini-Cart blocks and updates with every cart change. The classic cart and checkout pages work too.

= Where does the free shipping amount come from? =

From the Free shipping method of the shopper's shipping zone. You can also set your own amounts by role, currency or zone. The Status screen shows which amount applies where.

= What do shoppers see in a country without free shipping? =

Nothing, unless you write a text for that case (for example "Free shipping within Germany only").

= The bar does not show. What should I check? =

Open Free Shipping Bar > Status. It lists the places where the bar is on, the amount per zone, and warnings such as a zone that only offers free shipping with a coupon.

= Does it work with page cache and multi-currency? =

Yes. The blocks read the live cart, and the classic parts refresh after cart changes. Amounts can be set per currency; Pro converts with WOOCS.

= Can I translate the texts? =

Yes. Every text is translatable, and with WPML or Polylang each language can have its own text.

== Installation ==

1. In WordPress go to Plugins > Add New, search for "Free Shipping Bar", install and activate it (WooCommerce must be active).
2. Open WPFactory > Free Shipping Bar. The Status screen shows what shoppers see now.
3. Change places, texts and design on the other screens. Every change saves at once.

== Screenshots ==

1. Status: the amount per shipping zone, where the bar shows, and checks.
2. Where to show: cart, mini cart, checkout, product pages and the sticky bar.
3. Messages: texts for each case, with "Write with AI".
4. Design: ready looks with a live preview.
5. The bar in the Cart block.

== Changelog ==

= 3.0.5 - 28/12/2026 =
* Fix - "You have free delivery!" no longer shows when free shipping still needs a coupon, or when nothing in the shipping zone is free (also on the shop, product and home pages and with an empty cart).
* Fix - "Hide shipping methods" no longer hides paid delivery in a zone where free shipping still needs a coupon.
* Fix - The rules that hide the bar by category, by user role and with an amount of -1 also work when a shipping method in the zone is switched off.
* Fix - Amounts: -1 hides the bar without saving another setting first. If you chose "like any other number", that stays.
* Fix - Coupons are no longer taken off twice when the bar counts "Products after discounts" or "Order total".
* Fix - Live refresh keeps the amounts set in a shortcode, and no longer shows an empty sticky bar.
* Tweak - Admin - Rules: "when free shipping without a minimum already applies" is now called "Look for free shipping without a minimum too". It works as before.

= 3.0.4 - 26/12/2026 =
* Improved - Admin - The plugin's screens have a simpler look that matches WordPress, with the screens as tabs in a white header bar. Settings, features and what shoppers see stay the same.
* Improved - Admin - Messages: the Save button stays in view while you scroll.
* Improved - Admin - Free: settings that need Pro carry a small "Pro" badge.

= 3.0.3 - 20/12/2026 =
* Tweak - Admin - Free: settings that need Pro (goals, product picks, reports, amounts by shipping method and class, currency switcher, PW Exclude Free Shipping) show as disabled fields with a "You will need Pro" note.
* Tested up to: 7.2.
* Dev - WPFactory Cross-Selling - Library updated (to v1.2.4).

= 3.0.2 - 15/12/2026 =
* Fix - Improved the live refresh request validation.
* Thanks to Priyanshu Kumar Thakur for the responsible security disclosure.

= 3.0.1 - 14/12/2026 =
* Fix - Hardened the live refresh message validation.

= 3.0.0 - 29/11/2026 =
* New - One "Free Shipping Bar" screen under WPFactory: Status, Where to show, Messages, Design, Amounts, Rules. Choices save at once.
* New - Status screen: the free shipping amount per shipping zone, where the bar shows, and checks that explain why it would stay hidden.
* New - The message shows inside the WooCommerce Cart, Checkout and Mini-Cart blocks and updates with every cart change.
* New - Ready looks (Line, Pill, Minimal, Text only) with a progress bar that screen readers can read, and colours checked for contrast.
* New - Where to show: a preview of your own cart and checkout marks every place the bar can go; click a mark to move the bar there. Places your theme leaves out are marked in the list.
* New - Messages show amounts as tags ("amount left") instead of codes; the saved texts are unchanged.
* New - Product page placement.
* New - "Almost there" text and a text for shoppers in countries without free shipping.
* New - AI (optional, WPFactory AI credits): suggest a free shipping amount per zone from your own orders, and write the bar texts in your languages.
* New - Free version: mini cart, checkout, "Added to cart" message, shop notice, sticky bar, live refresh, hide by category and role (were Pro).
* New - Pro: goals after free shipping (free gift or discount), products that close the gap (classic cart and Cart block), reports.
* Improved - New installs show the bar right away in the cart and mini cart.
* Improved - The sticky bar never covers the checkout button on phones and can be closed.
* Fix - When the cart reaches the zone's free shipping amount, the cart and checkout now switch to free shipping (WooCommerce kept the paid method while the bar said "You have free delivery!"). Stores with their own amounts are not changed. Can be turned off in Rules.
* Fix - Shoppers in a shipping zone without free shipping are no longer told "You have free delivery!".
* Fix - Zones where free shipping needs a coupon and a minimum amount no longer say "You have free delivery!" before the coupon is applied.
* Fix - PHP warnings with a shortcode that sets its own amount.
* Dev - Declares compatibility with the Cart and Checkout blocks. New hooks for the admin screen and modules. Old settings addresses redirect to the new screen. Option keys unchanged.
* Dev - WPFactory AI - Library updated (to 1.8.0).
* Dev - WPFactory Cross-Selling - Library updated (to v1.2.3).

= 2.5.8 - 25/11/2026 =
* Fix - Security: the live refresh (Pro "AJAX" option) only shows the message the store printed; a changed request can no longer run shortcodes.
* Fix - A malformed live refresh request no longer causes a PHP error.
* Dev - WPFactory Cross-Selling - Library updated (to v1.2.1).

= 2.5.7 - 23/11/2026 =
* WC tested up to: 11.3.
* Dev - WPFactory Admin Menu - Library updated (to v1.1.4).

= 2.5.6 - 12/10/2026 =
* Fix - Corrected the text domain in some strings.
* Fix - Added strict allowlists for settings-controlled function calls in default notice and cart total calculation.
* Dev - Code refactoring.
* Fix - Removed discouraged load_plugin_textdomain() call; translations load automatically since WordPress 4.6.
* Dev - Updated wpfactory-admin-menu library to v1.1.3.
* Dev - Updated wpfactory-cross-selling library to v1.1.7.
* Dev - Updated wpfactory-promoting-notice library to v1.0.7.
* Dev - Updated wpfactory-key-manager library to v1.1.1.

= 2.5.5 - 02/10/2026 =
* Fix - Site-wide notice not showing on page load when AJAX is enabled.
* Fix - Added nonce verification and input sanitization to the AJAX handler.
* Fix - Added escaping to all outputs.
* Fix - Added translators comments to translatable strings with placeholders.
* Dev - Raised minimum required WordPress version to 4.7.
* Fix - Added direct file access protection to `includes/class-alg-wc-alfs.php`.
* Fix - Ordered placeholders in translatable strings.
* Tested up to: 7.1.
* WC tested up to: 11.1.

= 2.5.4 - 22/05/2026 =
* Tested up to: 7.0.
* WC tested up to: 10.7.

= 2.5.3 - 03/03/2026 =
* Fix - Fixed compatibility class naming.

= 2.5.2 - 28/02/2026 =
* Fix - Fixed HTML sanitization from amount left message.
* WC tested up to: 10.5.

= 2.5.1 - 27/01/2026 =
* Dev - Added Compatibility section.
* Dev - Compatibility - Added Compatibility option with PW WooCommerce Exclude Free Shipping plugin to disable Free Shipping check if a product marked as Exclude Free Shipping is in the cart.
* Dev - Compatibility - Added Compatibility option with PW WooCommerce Exclude Free Shipping plugin to display a notice if a product marked as Exclude Free Shipping is in the cart.
* WC tested up to: 10.4.

= 2.5.0 - 10/12/2025 =
* Fix - Fixed security issue.
* WC tested up to: 10.3.
* Tested up to: 6.9.
* Created changelog-older.txt.

= 2.4.9 - 15/10/2025 =
* Removed Algoritmika from contributors.

= 2.4.8 - 24/09/2025 =
* Dev - Admin menu library updated to v1.0.8.
* Dev - Cross-selling library updated to v1.0.6.
* Dev - Key-manager library updated to v1.0.7.
* Dev - Handle minified CSS.
* WC tested up to: 10.2.

= 2.4.7 - 13/05/2025 =
* Fix - Vulnerability in 'alg_wc_left_to_free_shipping_translate' shortcode output.
* Fix - Translation domain loading triggered too early.
* WC tested up to: 9.8.
* Tested up to: 6.8.

[View older changelog entries](https://plugins.svn.wordpress.org/amount-left-free-shipping-woocommerce/trunk/changelog-older.txt)

== Upgrade Notice ==

= 1.0.0 =
* Initial Release.
