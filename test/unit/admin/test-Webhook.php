<?php

/**
 * Test the Print.com order webhook
 *
 * Covers the in-production and shipped events, and the payloads that used to
 * crash the handler: an unknown order item, an item without an order, and a
 * body that is not an event.
 *
 * @package Pdc_Pod
 * @subpackage Pdc_Pod/tests
 * @since 1.6.1
 */

namespace PdcPod\Tests;

use PdcPod\Admin\AdminCore;
use WP_Mock;
use WP_Mock\Tools\TestCase;

/**
 * Order webhook test case.
 *
 * @since 1.6.1
 */
class Test_Webhook extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!defined('PDC_POD_NAME')) {
            define('PDC_POD_NAME', 'pdc-pod');
        }
    }

    public function setUp(): void
    {
        parent::setUp();

        \WC_Order_Item_Product::$orders = array();
        \WC_Order_Item_Product::$saved_meta = array();

        // The 'none' log level keeps the logger from writing files.
        WP_Mock::userFunction('get_option', array('return' => 'none'));
        WP_Mock::userFunction('__', array('return_arg' => 0));
        WP_Mock::userFunction('wp_cache_set', array('return' => true));
    }

    public function tearDown(): void
    {
        unset($GLOBALS['wpdb']);
        parent::tearDown();
    }

    private function admin_core()
    {
        return new AdminCore(\Mockery::mock('PdcPod\Admin\PrintDotCom\APIClient'));
    }

    private function request($body)
    {
        $request = \Mockery::mock('WP_REST_Request');
        $request->shouldReceive('get_body')->andReturn(is_string($body) ? $body : json_encode($body));
        return $request;
    }

    /**
     * Makes the order item lookup find the given order item IDs.
     */
    private function mock_wpdb(array $order_item_ids)
    {
        WP_Mock::userFunction('wp_cache_get', array('return' => false));
        $wpdb = \Mockery::mock('wpdb');
        $wpdb->prefix = 'wp_';
        $wpdb->shouldReceive('prepare')->andReturn('SQL');
        $wpdb->shouldReceive('get_results')->andReturn(array_map(function ($id) {
            return (object) array('order_item_id' => (string) $id);
        }, $order_item_ids));
        $GLOBALS['wpdb'] = $wpdb;
    }

    private function mock_order($expected_note)
    {
        $order = \Mockery::mock('WC_Order');
        $order->shouldReceive('add_order_note')->once()->with($expected_note);
        $order->shouldReceive('save')->once();
        return $order;
    }

    public function test_shipment_created_marks_item_shipped_and_adds_note()
    {
        $this->mock_wpdb(array(42));
        \WC_Order_Item_Product::$orders[42] = $this->mock_order(
            'Item has been shipped by Print.com. Track & Trace code: <a href="https://track.example/1">https://track.example/1</a>.'
        );

        $this->admin_core()->pdc_order_webhook($this->request(array(
            'event_type' => 'SHIPMENT_CREATED',
            'payload' => array('order_item_number' => '6000012345-1', 'tracking_code' => 'https://track.example/1'),
        )));

        $this->assertSame('shipped', \WC_Order_Item_Product::$saved_meta[42]['_pdc-pod_order_item_status']);
        $this->assertSame('https://track.example/1', \WC_Order_Item_Product::$saved_meta[42]['_pdc-pod_order_item_tnt_url']);
    }

    public function test_accepted_by_supplier_marks_item_in_production()
    {
        $this->mock_wpdb(array(42));
        \WC_Order_Item_Product::$orders[42] = $this->mock_order('Item is being produced at Print.com.');

        $this->admin_core()->pdc_order_webhook($this->request(array(
            'event_type' => 'ORDER_STATUS_CHANGED',
            'payload' => array('order_item_number' => '6000012345-1', 'status' => 'ACCEPTEDBYSUPPLIER'),
        )));

        $this->assertSame('production', \WC_Order_Item_Product::$saved_meta[42]['_pdc-pod_order_item_status']);
    }

    public function test_cached_order_item_id_skips_the_query()
    {
        WP_Mock::userFunction('wp_cache_get', array(
            'args' => array('6000012345-1', '_pdc-pod_order_item_number'),
            'return' => 42,
        ));
        $wpdb = \Mockery::mock('wpdb');
        $wpdb->shouldNotReceive('get_results');
        $GLOBALS['wpdb'] = $wpdb;
        \WC_Order_Item_Product::$orders[42] = $this->mock_order('Item is being produced at Print.com.');

        $this->admin_core()->pdc_order_webhook($this->request(array(
            'event_type' => 'ORDER_STATUS_CHANGED',
            'payload' => array('order_item_number' => '6000012345-1', 'status' => 'ACCEPTEDBYSUPPLIER'),
        )));

        $this->assertSame('production', \WC_Order_Item_Product::$saved_meta[42]['_pdc-pod_order_item_status']);
    }

    /**
     * @dataProvider unknown_item_events
     */
    public function test_unknown_order_item_is_ignored($event)
    {
        $this->mock_wpdb(array());

        $result = $this->admin_core()->pdc_order_webhook($this->request($event));

        $this->assertNull($result);
        $this->assertSame(array(), \WC_Order_Item_Product::$saved_meta);
    }

    public function unknown_item_events()
    {
        return array(
            'shipment' => array(array(
                'event_type' => 'SHIPMENT_CREATED',
                'payload' => array('order_item_number' => 'unknown-1', 'tracking_code' => 'x'),
            )),
            'production' => array(array(
                'event_type' => 'ORDER_STATUS_CHANGED',
                'payload' => array('order_item_number' => 'unknown-1', 'status' => 'ACCEPTEDBYSUPPLIER'),
            )),
        );
    }

    public function test_item_without_order_is_ignored()
    {
        $this->mock_wpdb(array(42));

        $result = $this->admin_core()->pdc_order_webhook($this->request(array(
            'event_type' => 'SHIPMENT_CREATED',
            'payload' => array('order_item_number' => '6000012345-1', 'tracking_code' => 'x'),
        )));

        $this->assertNull($result);
        $this->assertSame(array(), \WC_Order_Item_Product::$saved_meta);
    }

    public function test_shipment_without_order_item_number_is_ignored()
    {
        $wpdb = \Mockery::mock('wpdb');
        $wpdb->shouldNotReceive('get_results');
        $GLOBALS['wpdb'] = $wpdb;

        $result = $this->admin_core()->pdc_order_webhook($this->request(array(
            'event_type' => 'SHIPMENT_CREATED',
            'payload' => array('tracking_code' => 'x'),
        )));

        $this->assertNull($result);
        $this->assertSame(array(), \WC_Order_Item_Product::$saved_meta);
    }

    public function test_body_that_is_not_an_event_is_rejected()
    {
        $result = $this->admin_core()->pdc_order_webhook($this->request('not json'));

        $this->assertInstanceOf(\WP_Error::class, $result);
        $this->assertSame(array('status' => 400), $result->get_error_data());
    }
}
