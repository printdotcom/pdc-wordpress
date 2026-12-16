=== Print.com Print on Demand ===
Contributors: printdotcom
Donate link: https://print.com
Tags: woocommerce
Requires at least: 3.4
Tested up to: 7.2
Stable tag: 1.7.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html


Grow your business with Print.com! This plug-in will make it easy for you to connect your WooCommerce store
to Print.com.

== Description ==

Start or grow your print-on-demand business with Print.com. This plug-in will make it easy for you to connect your WooCommerce store.

Key Features:
1. Easily set-up your Print.com account.
2. Connect your Products with a Print.com Product.

== Installation ==

To allow this plug-in to work, you only need an account with Print.com.
Start by entering your account and password in the admin section of this plug-in.

**Don't have an account yet?**
You can request an account by contacting Print.com at +31 (0)88 751 11 11 or mailing to info@print.com.

== Frequently Asked Questions ==

=== What price does my preset have? ===

Unfortunately we cannot store prices as they change every week. This might be a feature that will be implemented.

=== Where can I find more information? ===

We have a more information in our knowledge base at https://knowledge.print.com/nl/helpcenter/solutions#print-on-demand-plugin-woocommerce.

== Changelog ==

= 1.7.0 =

* feat: setting to approve designs automatically or manually at Print.com, with an override per product
* fix: shipment webhook no longer fails with a server error, the order note with the track & trace code is added again
* fix: a webhook for an unknown order item is logged and ignored instead of failing with a server error
* fix: a webhook body that is not an event is rejected
* fix: the track & trace code in the order note is escaped, and only becomes a link when it is a web address

= 1.6.0 =

* support for WordPress 7.2
* fix: house number is sent to Print.com in its own field instead of inside the street
* fix: second address line is sent to Print.com as extra address line

= 1.5.0 =

* new settings UI
* feat: automatically purchase an order when it reaches configured status
* feat: show last Print.com API error on the order item
* fix: a timed out purchase is no longer reported as failed
* fix: an order item cannot be purchased twice while a purchase is in flight
* feat: preset accessories will purchased

= 1.4.0 =

* added ability to purchase all items in a single order
* added the customers' email address to the shipping address

= 1.3.0 =

* add support settings section
* added log to file capability

= 1.2.0 =

* feat: added filter to override the pdf url on an order
* feat: added compatibility with [Print.app](https://wordpress.org/plugins/printapp/)

= 1.1.1 =

* fix: sort presets alphabetically

= 1.1.0 =

* feat: able to select a different sku within a variation
* added woocommerce as required plugin

= 1.0.1 =

* feat: added basic translations for Dutch, French and German.
* fix: request source was not sent, simplified header parsing.

= 1.0.0 =
* Initial version of the plug-in.

== About Print.com ==

Print.com is pure print passion, only for pros. A specialised crew, access to the latest technology, and a selection of over 1000 premium printed products. So tell us: what does your ideal print journey look like? Book a free test flight and discover what first-class service is all about.



