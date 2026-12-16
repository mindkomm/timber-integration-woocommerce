# Timber Integration for WooCommerce

This integration tries to make it easier to develop Timber themes for WooCommerce.

Here’s a short list of features it adds and problems it tries to solve:

- [Automatic handling of the `$product` global](https://github.com/mindkomm/timber-integration-woocommerce/blob/1.x/docs/usage.md#product-global). Whenever you loop through a list of WooCommerce products, the integration will set the `$product` global for you. This will improve compatibility for WooCommerce and its integrations.
- [Enhance Timber’s context](https://github.com/mindkomm/timber-integration-woocommerce/blob/1.x/docs/usage.md#woocommerce-context).
- [Automatic Twig partial selection](https://github.com/mindkomm/timber-integration-woocommerce/blob/1.x/docs/usage.md#automatic-twig-partial-selection).
- Provide default templates, tips and examples.

## Why would I need this?

This integrations makes sense if you need to develop a highly customized WooCommerce theme in a Timber context. If you try to stick to WooCommerce’s default as much as possible, you might not need this.

## Documentation

- [Installation](https://github.com/mindkomm/timber-integration-woocommerce/blob/1.x/docs/installation.md)
- [Getting Started](https://github.com/mindkomm/timber-integration-woocommerce/blob/1.x/docs/getting-started.md)
- [Usage Guide](https://github.com/mindkomm/timber-integration-woocommerce/blob/1.x/docs/usage.md)
- [Images](https://github.com/mindkomm/timber-integration-woocommerce/blob/1.x/docs/images.md)
- [Examples](https://github.com/mindkomm/timber-integration-woocommerce/blob/1.x/docs/examples.md)
- [Mini Cart](https://github.com/mindkomm/timber-integration-woocommerce/blob/1.x/docs/mini-cart.md)

## Running the tests

The tests use [Mantle Testkit](https://mantle.alley.com/docs/testing/testkit) with a SQLite database, so you don’t need a database server. You need PHP 8.3 or higher with the `pdo_sqlite` extension.

```bash
composer install
composer test
```

The first run installs the latest versions of WordPress and WooCommerce in the `tmp/` folder. Delete that folder to update them.
