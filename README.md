# Custom Checkout Fields for WooCommerce

[![CI](https://github.com/FranPalacios2022/wc-checkout-fields/actions/workflows/ci.yml/badge.svg)](https://github.com/FranPalacios2022/wc-checkout-fields/actions/workflows/ci.yml)

A small WooCommerce plugin to add custom fields to the checkout — a company name, a delivery date, a time slot — save them on the order and show them where the store owner needs them.

Adding a checkout field is one of the most common WooCommerce requests. This plugin does it without editing the theme, and works with both the classic and the block checkout.

## Features

- Up to **5 fields**, configured from **WooCommerce → Checkout Fields**: label, key, type (**text**, **dropdown** or **date**), required, and whether to include it in emails.
- **Validation:** required fields are checked by WooCommerce; dropdown values must be one of the options and dates must be real dates.
- Values are saved on the order with the `WC_Order` API, so the plugin is compatible with **High-Performance Order Storage (HPOS)**.
- Values are shown in:
  - the **admin order screen** (below the billing address),
  - **order emails** (only fields marked "Show in emails"),
  - the **thank-you page** and **My account → Orders**.
- **Block checkout** support through WooCommerce's Additional Checkout Fields API (WooCommerce 8.9+). For those orders WooCommerce stores and displays the values itself.
- All output is escaped and all input sanitized.

## Install

1. Download this repository as a ZIP (**Code → Download ZIP**).
2. In wp-admin go to **Plugins → Add New → Upload Plugin**, upload it and activate it.
3. Go to **WooCommerce → Checkout Fields** and add your fields.

Requires WordPress 6.0+, WooCommerce 8.0+ and PHP 7.4+.

## How it works

| Hook | Purpose |
| --- | --- |
| `woocommerce_checkout_fields` | Adds the fields to the `order` section of the classic checkout |
| `woocommerce_after_checkout_validation` | Rejects invalid dropdown values and dates |
| `woocommerce_checkout_create_order` | Saves the values as order meta (`_wccf_{key}`) |
| `woocommerce_admin_order_data_after_billing_address` | Shows them in the admin order screen |
| `woocommerce_email_order_meta_fields` | Adds them to order emails |
| `woocommerce_order_details_after_order_table` | Shows them to the customer |
| `woocommerce_register_additional_checkout_field()` | Registers them in the block checkout |

Read a value in your own code:

```php
$delivery_date = $order->get_meta( '_wccf_delivery_date' );
```

## Structure

```
wc-checkout-fields.php    Plugin header, HPOS/blocks compatibility, bootstrap
src/Fields.php            Field definitions: normalization and keys
src/Checkout.php          Classic checkout: add, validate and save
src/OrderDisplay.php      Admin, emails and customer account
src/BlocksIntegration.php Block checkout (Additional Checkout Fields API)
src/SettingsPage.php      WooCommerce → Checkout Fields screen
uninstall.php             Removes the settings (order values are kept)
tests/                    PHPUnit tests with lightweight WordPress/WooCommerce stubs
```

## Development

```bash
composer install
composer lint   # php -l on every file
composer test   # PHPUnit
```

GitHub Actions runs the lint and tests on PHP 7.4, 8.1 and 8.3.

## Limitations

- The date field uses the browser's native date picker in the classic checkout; the block checkout API has no date type, so there it's a text field (YYYY-MM-DD).
- Changing a field's key later hides values saved under the old key.

## License

GPL-2.0-or-later
