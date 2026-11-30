<?php

namespace FS\Test\Helper;

use FS\Injection\I;
use FS\Context\ApplicationContext as App;
use FS\Container;
use FS\Configurator;

class Bootstrap
{
    protected $wpTestsDir = null;
    protected $testsDir = null;
    protected $pluginDir = null;

    public function __construct($testDir, $wpTestDir)
    {
        $this->testsDir = $testDir;
        $this->pluginDir = \dirname($this->testsDir);

        $this->wpTestsDir = $wpTestDir;

        // Give access to tests_add_filter() function.
        require_once $this->wpTestsDir.'/includes/functions.php';

        // Load WooCommerce
        \tests_add_filter('muplugins_loaded', array($this, 'loadWooCommerce'));

        // Load the plugin
        \tests_add_filter('muplugins_loaded', array($this, 'loadPlugin'));

        // WooCommerce queries its custom tables during init.
        \tests_add_filter('setup_theme', array('WC_Install', 'create_tables'));
        \tests_add_filter('pre_http_request', function () {
            return new \WP_Error('tests_block_external_http', 'External HTTP is disabled in PHPUnit.');
        });

        // Start up the WP testing environment.
        include_once $this->wpTestsDir.'/includes/bootstrap.php';
    }

    public function loadPlugin()
    {
        I::boot($this->testsDir.'/..');

        // convenient way to define text domain
        define('FLAGSHIP_SHIPPING_TEXT_DOMAIN', I::textDomain());

        // init app
        App::initialize(new Container(), new Configurator());
    }

    public function loadWooCommerce()
    {
        require_once $this->pluginDir.'/../woocommerce/woocommerce.php';
        require_once $this->pluginDir.'/../woocommerce/includes/admin/wc-admin-functions.php';
    }

    public static function initialize($testDir, $wpTestDir)
    {
        return new self($testDir, $wpTestDir);
    }
}
