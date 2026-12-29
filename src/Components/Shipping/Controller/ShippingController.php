<?php

namespace FS\Components\Shipping\Controller;

use FS\Components\AbstractComponent;
use FS\Components\Web\RequestParam as Req;
use FS\Context\ApplicationContext as Context;

class ShippingController extends AbstractComponent
{
    public function calculate(Req $request, Context $context, $package, $method)
    {
        $factory = $context
            ->_('\\FS\\Components\\Shipping\\Request\\Factory\\ShoppingCartRate');
        $notifier = $context
            ->alert();

        $rateProcessorFactory = $context
            ->_('\\FS\\Components\\Shipping\\RateProcessor\\Factory\\RateProcessorFactory');

        // no shipping address, alert customer
        if (empty($package['destination']['postcode'])) {
            $context->alert()->notice('Add shipping address to get shipping rates! (click "Calculate Shipping")');

            return;
        }

        if (!$context->option('token')) {
            $context->alert()->error(MetaboxController::$tokenMissingMessage);

            return;
        }

        $quoteRequest = $factory->setPayload([
            'package' => $package,
            'options' => $context->option(),
            'notifier' => $notifier,
        ])->getRequest();

        $cacheKey = 'flagship_quote_v2_'.md5(\wp_json_encode([
            $quoteRequest->getRequest(),
            $context->option('token'),
        ]));

        $cached = \get_transient($cacheKey);

        if (false === $cached) {
            // Limit uncached quotes, per visitor and store-wide
            $window = floor(time() / (10 * MINUTE_IN_SECONDS));
            $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';

            $limits = [
                'flagship_rl_'.md5($ip.$window) => 20,
                'flagship_rl_all_'.$window => 300,
            ];

            foreach ($limits as $key => $max) {
                $count = (int) \get_transient($key);

                if ($count >= $max) {
                    $this->markForRetry(true);
                    $context->alert()->error('Too many shipping quote requests. Please try again in a few minutes.');

                    return;
                }

                \set_transient($key, $count + 1, 10 * MINUTE_IN_SECONDS);
            }

            $response = $context->command()->quote($context->api(), $quoteRequest);

            if (!$response->isSuccessful()) {
                $this->markForRetry(true);
                $errorMsg = $response->getStatusCode() === 403 ? MetaboxController::$tokenInvalidMessage : MetaboxController::$noRatesMessage;
                $context->alert()->error($errorMsg);

                return;
            }

            $cached = [
                'rates' => $response->getContent(),
                'partial' => (int) $response->getStatusCode() === 206,
            ];

            if (!empty($cached['rates'])) {
                $ttl = $cached['partial'] ? MINUTE_IN_SECONDS : 15 * MINUTE_IN_SECONDS;
                \set_transient($cacheKey, $cached, $ttl);
            }
        }

        $this->markForRetry($cached['partial']);

        $rates = $rateProcessorFactory
            ->resolve('ProcessRate')
            ->getProcessedRates($cached['rates'], [
                'factory' => $rateProcessorFactory,
                'options' => $context->option(),
                'instanceId' => property_exists($method, 'instance_id') ? $method->instance_id : false,
                'methodId' => $context->setting('FLAGSHIP_SHIPPING_PLUGIN_ID'),
                'extra_info' => $factory->getExtraReqInfo(),
            ]);

        foreach ($rates as $rate) {
            //Set the method id to rate id so that the selected rate will show up in backend
            $method->id = $rate['id'];
            $method->add_rate($rate);
        }
    }

    private function markForRetry($retry)
    {
        if (\WC()->session) {
            \WC()->session->set('flagship_partial_rates', $retry);
        }
    }
}
