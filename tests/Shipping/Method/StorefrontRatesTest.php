<?php

namespace FS\Test\Shipping\Method;

use FS\Components\Event\Listener\CalculateShipping;
use FS\Components\Event\Listener\ShippingMethodSetup;
use FS\Components\Shipping\Method\FlagShipWcShippingMethod;
use FS\Test\Helper\FlagshipShippingUnitTestCase;

/** @group storefront-rates */
class StorefrontRatesTest extends FlagshipShippingUnitTestCase
{
    private $quoteCalls;
    private $package;
    private $originalRequest;
    private $originalCart;

    public function set_up()
    {
        parent::set_up();
        $this->quoteCalls = 0;
        $this->originalRequest = [$_GET, $_POST, $_REQUEST];
        $_GET = $_POST = $_REQUEST = [];
        $this->originalCart = WC()->cart;
        WC()->cart = new \WC_Cart();
        $this->ctx->addApplicationListener(new CalculateShipping());
        $this->ctx->option()->set('default_package_box_split', 'each');
        $this->ctx->option()->set('disable_courier_canadapost', 'no');
        $product = new \WC_Product_Simple();
        $product->set_name('In-memory shipping product');
        $product->set_weight('1');
        $product->set_length('10');
        $product->set_width('10');
        $product->set_height('10');
        $this->package = [
            'contents' => ['item' => ['data' => $product, 'quantity' => 1, 'line_total' => 10]],
            'contents_cost' => 10,
            'destination' => ['country' => 'CA', 'state' => 'ON', 'city' => 'Toronto', 'postcode' => 'M5V 3L9', 'address' => '301 Front Street West', 'address_2' => ''],
        ];
        add_filter('pre_http_request', [$this, 'interceptQuote'], 10, 3);
    }

    public function tear_down()
    {
        remove_filter('pre_http_request', [$this, 'interceptQuote'], 10);
        remove_filter('wp_doing_ajax', '__return_true');
        list($_GET, $_POST, $_REQUEST) = $this->originalRequest;
        WC()->cart = $this->originalCart;
        parent::tear_down();
    }

    public function interceptQuote($preempt, $args, $url)
    {
        $this->assertSame('/ship/rates', parse_url($url, PHP_URL_PATH));
        $this->assertSame('POST', $args['method']);
        $payload = json_decode($args['body'], true);
        $this->assertNotEmpty($payload['packages']);
        $this->assertSame('M5V 3L9', $payload['to']['postal_code']);
        ++$this->quoteCalls;
        $rates = require __DIR__.'/../../Fixture/FlagshipQuoteRates.php';
        $canadaPost = $rates[0];
        $canadaPost['service']['courier_name'] = 'canadapost';
        $rates[] = $canadaPost;

        return [
            'headers' => new \WpOrg\Requests\Utility\CaseInsensitiveDictionary([]),
            'body' => wp_json_encode(['content' => $rates, 'errors' => [], 'notices' => []]),
            'response' => ['code' => 200, 'message' => 'OK'],
            'cookies' => [],
        ];
    }

    /**
     * Isolate request state, including REST_REQUEST, between scenarios.
     * @dataProvider requestContexts
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testCalculationsAlwaysRequestQuotes($type, $value)
    {
        $this->setRequestContext($type, $value);
        $method = new FlagShipWcShippingMethod();
        $method->calculate_shipping($this->package);
        $this->assertSame(1, $this->quoteCalls, 'A shipping calculation must reach the quote endpoint exactly once.');
        $this->assertCount(13, $method->rates);
        $labels = array_map(function ($rate) { return $rate->get_label(); }, $method->rates);
        $this->assertStringContainsString('Canada Post', implode(' | ', $labels));
    }

    public static function requestContexts()
    {
        return [
            'classic cart' => ['page', 'cart'],
            'classic checkout' => ['page', 'checkout'],
            'background calculation' => ['background', ''],
            'add-to-cart' => ['request', 'add-to-cart'],
            'remove-item' => ['get', 'remove_item'],
            'undo-item' => ['get', 'undo_item'],
            'AJAX add-to-cart' => ['wc-ajax', 'add_to_cart'],
            'AJAX remove-from-cart' => ['wc-ajax', 'remove_from_cart'],
            'AJAX order review' => ['wc-ajax', 'update_order_review'],
            'AJAX checkout' => ['wc-ajax', 'checkout'],
            'AJAX shipping method' => ['wc-ajax', 'update_shipping_method'],
            'AJAX totals' => ['wc-ajax', 'get_cart_totals'],
            'admin AJAX add-to-cart' => ['admin-ajax', 'woocommerce_add_to_cart'],
            'Store API cart' => ['rest', '/cart'],
            'Store API add-item' => ['rest', '/cart/add-item'],
            'Store API remove-item' => ['rest', '/cart/remove-item'],
            'Store API update-item' => ['rest', '/cart/update-item'],
            'Store API update-customer' => ['rest', '/cart/update-customer'],
            'Store API checkout' => ['rest', '/checkout'],
            'Store API batch' => ['rest', '/batch'],
        ];
    }

    public function testShippingPackagesHaveNoDeferredCacheContext()
    {
        $listener = new ShippingMethodSetup();
        $listener->publishNativeHook($this->ctx);
        $packages = apply_filters('woocommerce_cart_shipping_packages', [$this->package]);
        $this->assertArrayNotHasKey('flagship_calculation_context', $packages[0]);
    }

    private function setRequestContext($type, $value)
    {
        if ($type === 'rest') {
            define('REST_REQUEST', true);
            $GLOBALS['wp']->query_vars['rest_route'] = '/wc/store/v1'.$value;
            return;
        }
        if ($type === 'page') {
            $page = self::factory()->post->create(['post_type' => 'page', 'post_status' => 'publish']);
            update_option('woocommerce_'.$value.'_page_id', $page);
            $this->go_to(get_permalink($page));
            return;
        }
        if ($type === 'request') {
            $_REQUEST[$value] = 123;
            return;
        }
        if ($type === 'get') {
            $_GET[$value] = 'item';
            return;
        }
        if ($type === 'wc-ajax') {
            $_GET['wc-ajax'] = $value;
            return;
        }
        if ($type === 'admin-ajax') {
            add_filter('wp_doing_ajax', '__return_true');
            $_POST['action'] = $value;
        }
    }
}
