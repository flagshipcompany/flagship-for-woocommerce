# PHPUnit tests

Run from the plugin directory:

```sh
composer install
composer test
```

To run only the storefront rate and confirmation phone regressions:

```sh
vendor/bin/phpunit --group storefront-rates,shipping-phone
```

The suite requires the WordPress PHPUnit test library and a separate test
database configured in `wp-tests-config.php`. The bootstrap defaults to
`/tmp/wordpress-tests-lib`; set `WP_TESTS_DIR` to use another installation.
WooCommerce must be installed in the adjacent `../woocommerce` directory.
The WordPress test bootstrap resets its configured database, so never point
it at the storefront database. See the [WordPress PHPUnit setup guide](https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/).

The local setup used for this change has WordPress 6.8.3, PHPUnit 9.6, PHP 8.3,
and a dedicated `flagship_phpunit` database. Its configuration is in
`/tmp/flagship-wordpress-tests/wp-tests-config.php`.

`StorefrontRatesTest` covers 20 request contexts, checks that each shipping
calculation sends one quote request and registers rates, verifies the Canada
Post label, and checks that no deferred cache context is injected. These are
calculation-path integration tests; they do not submit actual REST or AJAX
requests through a browser. Each request scenario runs in a separate PHP process to isolate request state,
including `REST_REQUEST`, which cannot be unset.

`ShippingPhoneTest` checks `to.phone` in the assembled shipment confirmation
payload when shipping and billing phones differ, when shipping phone is empty
or absent, when only shipping phone exists, and when both are empty. The
sender phone is also checked to remain unchanged.

Quote responses use fixtures. External HTTP is blocked, and no shipment is
confirmed by these tests.
