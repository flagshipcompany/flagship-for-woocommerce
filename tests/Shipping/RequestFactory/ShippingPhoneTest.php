<?php

namespace FS\Test\Shipping\RequestFactory;

use FS\Components\Shipping\Factory\ShippingFactory;
use FS\Test\Helper\FlagshipShippingUnitTestCase;
use FS\Test\Helper\FlagshipShippingWooCommerceFactory;

/** @group shipping-phone */
class ShippingPhoneTest extends FlagshipShippingUnitTestCase
{
    /** @dataProvider phoneNumbers */
    public function testConfirmationPayloadUsesShippingPhoneWithBillingFallback($shippingPhone, $billingPhone, $expected)
    {
        $order = new \WC_Order();
        $product = FlagshipShippingWooCommerceFactory::createSimpleProduct();
        $order->add_product($product, 1);
        $order->set_shipping_country('CA');
        $order->set_shipping_state('ON');
        $order->set_shipping_postcode('M5V 3L9');
        $order->set_billing_phone($billingPhone);
        // Null represents a shipping phone that was never supplied.
        if ($shippingPhone !== null) {
            $order->set_shipping_phone($shippingPhone);
        }
        $shipping = $this->ctx->_('\\FS\\Components\\Shipping\\Factory\\ShippingFactory')->resolve(
            ShippingFactory::RESOURCE_SHIPPING,
            ['native_order' => $order]
        );
        $request = $this->ctx->_('\\FS\\Components\\Web\\RequestParam');
        $request->request->set('flagship_shipping_service', 'flagship_shipping_method|canadapost|DOM.RP|Regular Parcel|1796256000|2');
        $payload = $this->ctx->_('\\FS\\Components\\Shipping\\Request\\Factory\\ShoppingOrderConfirmation')->setPayload([
            'shipping' => $shipping,
            'options' => $this->ctx->option(),
            'request' => $request,
        ])->getRequest()->getRequest();

        $this->assertSame($expected, $payload['to']['phone']);
        $this->assertSame('+1 866 320 8383', $payload['from']['phone']);
    }

    public static function phoneNumbers()
    {
        return [
            'prefer shipping over billing' => ['416-555-0101', '514-555-0102', '416-555-0101'],
            'empty shipping falls back to billing' => ['', '514-555-0102', '514-555-0102'],
            'missing shipping falls back to billing' => [null, '514-555-0102', '514-555-0102'],
            'shipping without billing' => ['416-555-0101', '', '416-555-0101'],
            'neither phone supplied' => ['', '', ''],
        ];
    }
}
