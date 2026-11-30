<?php

namespace FS\Test\Helper;

use FS\Context\ApplicationContext as App;
use FS\Container;
use FS\Configurator;

/**
 * Base test case.
 *
 * @category Tests
 */
class FlagshipShippingUnitTestCase extends \WP_UnitTestCase
{
    protected $ctx = null;

    /**
     * Setup the test.
     */
    public function set_up()
    {
        parent::set_up();

        $options = include __DIR__.'/../Fixture/FlagshipShippingPluginSettings.php';
        update_option('woocommerce_flagship_shipping_method_settings', $options);

        $this->ctx = App::initialize(
            new Container(),
            new Configurator()
        );
    }

    /**
     * Tear down the test.
     */
    public function tear_down()
    {
        parent::tear_down();
    }

    public function getApplicationContext()
    {
        return $this->ctx;
    }

    protected function setAccessProtectedMethod($object, $methodName)
    {
        $reflect = new ReflectionObject($object);

        $method = $reflect->getMethod($methodName);
        $method->setAccessible(true);

        return $method;
    }
}
