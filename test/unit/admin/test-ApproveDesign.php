<?php

/**
 * Test design approval
 *
 * Covers the global setting, the product override and the order in which they
 * are resolved when an order item is purchased.
 *
 * @package Pdc_Pod
 * @subpackage Pdc_Pod/tests
 * @since 1.7.0
 */

namespace PdcPod\Tests;

use PdcPod\Admin\AdminCore;
use WP_Mock;
use WP_Mock\Tools\TestCase;

/**
 * Design approval test case.
 *
 * @since 1.7.0
 */
class Test_ApproveDesign extends TestCase
{
    const ITEM_ID = 11;
    const PRODUCT_ID = 20;
    const VARIATION_ID = 21;

    public static function setUpBeforeClass(): void
    {
        if (!defined('PDC_POD_NAME')) {
            define('PDC_POD_NAME', 'pdc-pod');
        }
    }

    public function setUp(): void
    {
        parent::setUp();

        \WC_Order_Item_Product::$product_ids = array(self::ITEM_ID => self::PRODUCT_ID);

        WP_Mock::userFunction('sanitize_key', array(
            'return' => function ($key) {
                return strtolower(preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $key));
            },
        ));
    }

    public function tearDown(): void
    {
        \WC_Order_Item_Product::$product_ids = array();
        \WC_Order_Item_Product::$variation_ids = array();
        $_POST = array();

        parent::tearDown();
    }

    private function admin_core($client = null)
    {
        return new AdminCore($client ?: \Mockery::mock('PdcPod\Admin\PrintDotCom\APIClient'));
    }

    /**
     * @param mixed $product_config Stored pdc-pod-product option, false when absent.
     * @param array $overrides      Map of post ID to the stored override.
     */
    private function mock_settings($product_config, array $overrides = array())
    {
        WP_Mock::userFunction('get_option', array(
            'return' => function ($name, $default = false) use ($product_config) {
                if (PDC_POD_NAME . '-loglevel' === $name) {
                    return 'none';
                }
                return PDC_POD_NAME . '-product' === $name ? $product_config : $default;
            },
        ));
        WP_Mock::userFunction('get_post_meta', array(
            'return' => function ($post_id, $key, $single = false) use ($overrides) {
                return '_pdc-pod_approve_design' === $key && isset($overrides[$post_id]) ? $overrides[$post_id] : '';
            },
        ));
    }

    /**
     * Answers the order item with a preset and a PDF, so it can be purchased.
     */
    private function mock_purchasable_item()
    {
        WP_Mock::userFunction('wc_get_order_item_meta', array(
            'return' => function ($item_id, $key) {
                $meta = array(
                    '_pdc-pod_preset_id' => 'flyers_a5',
                    '_pdc-pod_pdf_url' => 'https://example.com/a.pdf',
                );
                return isset($meta[$key]) ? $meta[$key] : '';
            },
        ));
        WP_Mock::onFilter('pdc_pod_order_item_pdf_url')
            ->with('https://example.com/a.pdf', self::ITEM_ID)
            ->reply('https://example.com/a.pdf');
    }

    public function resolution_provider()
    {
        $on = array('approve_designs' => true);
        $off = array('approve_designs' => false);

        return array(
            'untouched install' => array(false, '', true),
            'option saved before this setting existed' => array(array('use_preset_copies' => true), '', true),
            'global on, no override' => array($on, '', true),
            'global off, no override' => array($off, '', false),
            'global off, product approves' => array($off, 'auto', true),
            'global on, product requires approval' => array($on, 'manual', false),
            'untouched install, product requires approval' => array(false, 'manual', false),
            'unknown override follows global' => array($off, 'bogus', false),
        );
    }

    /**
     * @testdox should_approve_design() resolves product override, then global setting, then true
     * @dataProvider resolution_provider
     */
    public function test_resolution_order($product_config, $override, $expected)
    {
        $this->mock_settings($product_config, array(self::PRODUCT_ID => $override));

        $item = new \WC_Order_Item_Product(self::ITEM_ID);

        $this->assertSame($expected, $this->admin_core()->should_approve_design($item));
    }

    /**
     * @testdox should_approve_design() uses the parent product for a variation
     */
    public function test_variation_follows_parent()
    {
        \WC_Order_Item_Product::$variation_ids = array(self::ITEM_ID => self::VARIATION_ID);
        $this->mock_settings(false, array(self::PRODUCT_ID => 'manual', self::VARIATION_ID => 'auto'));

        $item = new \WC_Order_Item_Product(self::ITEM_ID);

        $this->assertFalse($this->admin_core()->should_approve_design($item));
    }

    /**
     * @testdox get_purchasable_items() carries the decision, for 'Purchase all' and automatic purchases
     */
    public function test_purchasable_items_carry_decision()
    {
        $this->mock_settings(false, array(self::PRODUCT_ID => 'manual'));
        $this->mock_purchasable_item();

        $order = \Mockery::mock('WC_Order');
        $order->shouldReceive('get_items')->andReturn(array(new \WC_Order_Item_Product(self::ITEM_ID)));

        $result = $this->admin_core()->get_purchasable_items($order);

        $this->assertFalse($result['items'][0]['approve_design']);
    }

    /**
     * @testdox pdc_place_order_item() carries the decision when a single item is purchased
     */
    public function test_single_item_purchase_carries_decision()
    {
        $this->mock_settings(false, array(self::PRODUCT_ID => 'manual'));
        $this->mock_purchasable_item();

        WP_Mock::userFunction('absint', array('return' => function ($value) {
            return abs((int) $value);
        }));
        WP_Mock::userFunction('is_wp_error', array('return' => function ($value) {
            return $value instanceof \WP_Error;
        }));
        WP_Mock::userFunction('wp_strip_all_tags', array('return_arg' => 0));
        WP_Mock::userFunction('wc_get_order_id_by_order_item_id', array('return' => 77));
        WP_Mock::userFunction('wc_get_order', array('return' => \Mockery::mock('WC_Order')));

        $purchased = null;
        $client = \Mockery::mock('PdcPod\Admin\PrintDotCom\APIClient');
        $client->shouldReceive('purchase_order_items')->once()->andReturnUsing(
            function ($order, $items) use (&$purchased) {
                $purchased = $items;
                return new \WP_Error(500, 'stop here');
            }
        );

        $request = \Mockery::mock('WP_REST_Request');
        $request->shouldReceive('get_param')->with('id')->andReturn(self::ITEM_ID);

        $this->admin_core($client)->pdc_place_order_item($request);

        $this->assertFalse($purchased[0]['approve_design']);
    }

    public function sanitize_provider()
    {
        return array(
            'checked' => array(array('approve_designs' => '1'), true),
            'unchecked' => array(array('approve_designs' => '0'), false),
            'already sanitized' => array(array('approve_designs' => false), false),
            'missing' => array(array('use_preset_copies' => '1'), true),
            'not an array' => array(null, true),
        );
    }

    /**
     * @testdox sanitize_product() only turns automatic approval off when asked to
     * @dataProvider sanitize_provider
     */
    public function test_sanitize_product($value, $expected)
    {
        $this->assertSame($expected, $this->admin_core()->sanitize_product($value)['approve_designs']);
    }

    public function save_provider()
    {
        return array(
            'automatic' => array('auto', 'auto'),
            'manual' => array('manual', 'manual'),
            'global default' => array('', ''),
            'tampered' => array('bogus', ''),
        );
    }

    /**
     * @testdox save_product_data_fields() stores only known overrides
     * @dataProvider save_provider
     */
    public function test_save_product_override($posted, $stored)
    {
        $_POST = array(
            'woocommerce_meta_nonce' => 'nonce',
            '_pdc-pod_approve_design' => $posted,
        );
        WP_Mock::userFunction('wp_unslash', array('return_arg' => 0));
        WP_Mock::userFunction('wp_verify_nonce', array('return' => true));
        WP_Mock::userFunction('update_post_meta', array(
            'times' => 1,
            'args' => array(self::PRODUCT_ID, '_pdc-pod_approve_design', $stored),
        ));

        $this->admin_core()->save_product_data_fields(self::PRODUCT_ID);
        $this->assertConditionsMet();
    }
}
