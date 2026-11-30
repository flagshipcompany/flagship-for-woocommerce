<?php

require_once __DIR__.'/../vendor/autoload.php';

define('WP_TESTS_PHPUNIT_POLYFILLS_PATH', __DIR__.'/../vendor/yoast/phpunit-polyfills');

\FS\Test\Helper\Bootstrap::initialize(
    dirname(__FILE__),
    getenv('WP_TESTS_DIR') ? getenv('WP_TESTS_DIR') : '/tmp/wordpress-tests-lib'
);
