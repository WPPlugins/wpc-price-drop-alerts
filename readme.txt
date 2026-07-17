=== WPC Price Drop Alerts ===
Contributors: wpclever
Donate link: https://wpclever.net/
Tags: woocommerce, price drop, notifications, price alert, price tracker
Tested up to: 7.0
Version: 1.0.1
Stable tag: 1.0.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Automated price drop notifications for WooCommerce customers.

== Description ==

WPC Price Drop Alerts for WooCommerce helps you convert potential customers who are waiting for a better deal. This plugin allows customers to subscribe for email notifications as soon as the products they are interested in drop below their target price.

With a modern interface, powerful features, and high customizability, it is a solution for price-sensitive customer retention and conversion rate optimization for your WooCommerce store.

= Detailed Features =

*   **Automatic Form Visibility**: Automatically detects in-stock products and displays the "Notify Me" subscription form.
*   **Custom Target Price**: Customers can input their expected price, giving you valuable data on price sensitivity.
*   **Minimum Target Price Limit**: Admins can set a minimum percentage (e.g., 50% of current price) to prevent unrealistic price alerts.
*   **Variable Product Support**: The form dynamically appears for variations, allowing customers to track specific sizes or colors.
*   **Flexible Shortcodes**: Use `[wpcpd_form]` to embed the form or `[wpcpd_btn]` to display a "Notify Me" button that opens the form in a beautiful popup modal.
*   **Subscriber List Management**: A centralized management interface for Admins to view, search, and filter the list of customers waiting for price drops.
*   **My Account Integration**: Customers can view and manage all their active price alerts directly in the "Price Drop Alerts" tab on their "My Account" page.
*   **Smart Blacklist System**: Block unwanted emails or IP ranges using wildcards (*). e.g., `*@bad-domain.com` or `123.45.*`.
*   **Customizable Content**: Easily change form titles, button labels, success messages, and notification message templates.

== Installation ==

1.  Upload the `wpc-price-drop-alerts` folder to the `/wp-content/plugins/` directory.
2.  Activate the plugin through the 'Plugins' menu in WordPress.
3.  Go to `Price Drop Alerts (PDA)` to configure options.

== Changelog ==

= 1.0.1 =
* Fixed: Use wp_enqueue commands
* Fixed: Nonces and User Permissions Before Processing Requests
* Fixed: Proper escaping of outputs

= 1.0.0 =
* Initial release.
