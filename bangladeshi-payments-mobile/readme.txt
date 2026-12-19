=== Bangladeshi Payments Mobile ===
Contributors: nahian91
Donate link: https://www.supportkori.com/nahian28
Tags: woocommerce, bkash, nagad, rocket, bangladesh
Requires at least: 5.6
Tested up to: 7.2
Stable tag: 1.6.3
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept bKash, Nagad, Rocket, and Upay in WooCommerce with QR code support, advance COD options, 80mm thermal slips, and messaging links.

== Description ==
**Nahian Bangladeshi Payments Mobile** is a payment and checkout utility plugin for WooCommerce stores in Bangladesh, helping merchants manage manual Mobile Financial Services (MFS) collections and order workflows.

Store owners can configure wallet details, apply optional transfer fees, display QR codes for payment instructions, collect advance delivery fees for Cash on Delivery orders, and print order slips.

### Support the Development
If this plugin helps manage your store payments and order slips, you can support ongoing maintenance:

- [Support my work on SupportKori](https://www.supportkori.com/nahian28)
- Leave a review on WordPress.org to share feedback with other store owners.

---

### Key Features & Modules

#### 1. 4-in-1 MFS Gateway Support
- **Multi-Gateway Support**: Accept manual payments via **bKash**, **Nagad**, **Rocket**, and **Upay**.
- **Account Type Configuration**: Configure each gateway as *Personal (Send Money)*, *Agent (Cash Out)*, or *Merchant (Payment)* with custom instructions.
- **Fee Calculation**: Optionally calculate and add transfer or cash-out charges to the cart when a supported gateway is selected.

#### 2. QR Code Payment Display
- **Local Offline SVG QR Codes**: Renders scannable SVG QR codes for payment instructions during checkout or order review when enabled, without external QR image APIs.
- **Reduced Typing Errors**: Helps customers enter payment details accurately in their mobile wallet apps.

#### 3. Advance COD (Delivery Prepayment) Options
- **Delivery Fee Prepayment**: Require customers to pay delivery charges upfront via MFS before order confirmation when enabled.
- **Zone & Threshold Rules**: Automatically apply Inside Dhaka or Outside Dhaka rules based on the selected district, with optional subtotal thresholds.

#### 4. Order & Fraud Checks
- **Duplicate TrxID Check**: Checks submitted Transaction IDs against existing orders to flag or block duplicate entries.
- **Phone & IP Controls**: Block specified phone numbers or IP addresses and limit order frequency per phone number over a set period.

#### 5. Checkout & Address Fields
- **Field Toggles**: Show, hide, rename, or make required fields such as Full Name, Phone, Email, Company Name, Postcode, Address Line 2, and Order Notes.
- **64 Zilla & Upazilla Dropdowns**: Provides dynamic district and upazilla/thana selectors for Bangladesh and supports Bangla-to-English digit normalization.

#### 6. Direct Messaging Links & Tools
- **Order & Product Links**: Add links to open pre-filled messages on the order thank-you page, product pages, or archive pages using placeholders such as `{order_id}`, `{order_total}`, `{trx_id}`, `{payment_method}`, `{product_name}`, `{product_price}`, and `{product_url}`.
- **Floating Contact Link**: Optionally display a floating contact icon on the storefront with position and device visibility options.

#### 7. Thermal POS Invoicing & Order Management
- **Printable Slips & Invoices**: View and print 80mm thermal slips or A4 invoices from WooCommerce orders.
- **Orders Table & Auto-Cancel**: Adds payment metadata in the orders list and supports optional automatic cancellation of unpaid pending orders after a configured number of hours.

== Technical Architecture ==
- **Scoped Stylesheets**: Uses dedicated admin and frontend stylesheets and compatible WooCommerce order handling.
- **HPOS Compatible**: Supports WooCommerce High-Performance Order Storage (HPOS).

== External services ==

This plugin connects to external services when specific features are used:

1. **WhatsApp Web / API (by Meta Platforms, Inc.)**
- **Purpose:** Opens a pre-filled chat link in WhatsApp Web or the WhatsApp app for customer support or order messages.
- **Data Sent:** Store contact phone number and message text (including selected order or product fields such as order ID, total, TrxID, payment method, or product name/price/URL) via URL query parameters.
- **Conditions of Transmission:** Triggered only when a visitor clicks a direct order link, thank-you page link, or floating chat button.
- **Service Provider:** Meta Platforms, Inc.
- **Terms of Service:** https://www.whatsapp.com/legal/terms-of-service
- **Privacy Policy:** https://www.whatsapp.com/legal/privacy-policy

== Screenshots ==
1. **Wallets**: View active bKash, Nagad, Rocket, and Upay gateways, sales summary, and quick setup links.
2. **Payments**: Filter mobile transactions by gateway, date, or keyword, copy TrxID or phone numbers, and export CSV reports.
3. **Security & COD**: Configure duplicate TrxID blocking, phone and IP blacklists, phone order limits, and Inside or Outside Dhaka advance delivery charges.
4. **Checkout & Cart**: Customize 2-column checkout layout, 64 Zilla and Upazilla dropdowns, field visibility or required switches, button text, and cart tools.
5. **WhatsApp & Timer**: Set up WhatsApp direct order buttons, Add to Cart button visibility, floating chat icon, and unpaid order auto-cancel hours.
6. **Invoice & Slip**: View and print 80mm thermal slips or A4 invoices and manage mobile payment columns in orders.
7. **Checkout Payment & QR**: Customers view payment instructions, transfer fees, and scannable QR codes, then submit their sender number and TrxID.

== More Plugins by Abdullah Nahian ==
Other plugins by [nahian91](https://profiles.wordpress.org/nahian91/#content-plugins):

- [Awesome Widgets for Elementor](https://wordpress.org/plugins/awesome-widgets-for-elementor/) – Widgets and layout elements for Elementor.
- [Awesome Car Rental & Booking](https://wordpress.org/plugins/awesome-car-rental-booking/) – Booking and fleet management tools for rental businesses.
- [Awesome Invoice, Delivery Notes & Packing Slips](https://wordpress.org/plugins/awesome-invoice/) – Printable invoices, delivery notes, and packing slips for WooCommerce.
- [Awesome Progress Bar](https://wordpress.org/plugins/awesome-progress-bar/) – Progress bar elements for WordPress sites.
- [Awesome Food Ordering, Delivery & Pickup](https://wordpress.org/plugins/awesome-food-ordering-delivery-pickup-solution/) – Ordering, delivery, and pickup workflows for food businesses.
- [Awesome Team Widgets](https://wordpress.org/plugins/awesome-team-widgets/) – Team showcase widgets for Elementor.
- [Awesome Blocks for Gutenberg](https://wordpress.org/plugins/awesome-block/) – Block elements including accordions and FAQs for the block editor.
- [Awesome Delivery Scheduler for WooCommerce](https://wordpress.org/plugins/awesome-delivery-scheduler/) – Delivery date and time slot selection for WooCommerce.
- [Infinity FAQ Schema & Accordion](https://wordpress.org/plugins/infinity-simple-faq/) – Accordion FAQ blocks with schema markup.
- [Ultimate CF7 Integration with Analytics, Reports & Export](https://wordpress.org/plugins/ultimate-cf7-for-elementor/) – Contact Form 7 submission viewing, reporting, and CSV export.

Visit [https://devnahian.com](https://devnahian.com) for more plugins and documentation.

== Support & Contact ==
For support or bug reports:
- Website: [devnahian.com](https://devnahian.com)
- Email: nahiansylhet@gmail.com
- Phone: +8801686195607

== Installation ==
1. Ensure **WooCommerce** is installed and activated.
2. Upload the plugin files to `/wp-content/plugins/bangladeshi-payments-mobile/` or install through the WordPress plugins screen.
3. Activate the plugin in **Plugins**.
4. Go to **BD Payments** in the WordPress admin to configure gateways, checkout rules, and print options.

== Frequently Asked Questions ==
= Which payment methods are supported? =
Supports **bKash**, **Nagad**, **Rocket**, and **Upay**.

= Is WooCommerce required? =
Yes, WooCommerce must be installed and active before activating this plugin.

= Can I require advance delivery fees for COD? =
Yes, the Advance COD module lets you configure upfront delivery fee collection.

= Are duplicate Transaction IDs prevented? =
Yes, duplicate TrxID checks can block reused Transaction IDs across orders.

= Can I print thermal POS receipts? =
Yes, you can print 80mm thermal slips and A4 invoices from WooCommerce orders.

= Is WooCommerce HPOS supported? =
Yes, the plugin declares compatibility with WooCommerce High-Performance Order Storage.

== Changelog ==
= 1.6.3 =
- Added WooCommerce dependency declaration (`Requires Plugins: woocommerce`) and synced plugin version constants.

= 1.6.1 =
- Updated plugin display name and removed promotional phrasing to follow directory guidelines.
- Added Screenshots section and updated external service disclosures.

= 1.6 =
- Bumped tested compatibility up to WordPress 7.1.
- Enhanced 2-column checkout layout styling and responsiveness.
- Added granular display switches for direct ordering on single and archive pages.
- Refactored TrxID duplicate checks to use cached WooCommerce order queries.
- Full WPCS and Plugin Check compliance overhaul.

= 1.5.1 =
- Refactored stylesheet architecture.
- Introduced Advance COD delivery prepayment module & Fraud Shield.
- Added 64 District dropdowns, thermal POS invoicing, and a 6-tab dashboard.

= 1.0.0 =
- Initial release with QR code support and transaction report features.

== License ==
GPLv2 or later. See [License URI](https://www.gnu.org/licenses/gpl-2.0.html).