<?php
/**
 * Admin product data tab.
 *
 * Renders the WooCommerce product data tab for connecting to Print.com.
 *
 * @package Pdc_Pod
 * @subpackage Pdc_Pod/admin/partials
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Variables available in this file
 *
 * @global WP_Post $post   Global post object.
 * @var string $pdc_pod_sku
 * @var string $pdc_pod_preset_id
 * @var string $preset_input_name
 * @var string $pdc_pod_approve_design
 * @var array<PdcPod\Admin\PrintDotCom\Product> $pdc_products
 * @var array<PdcPod\Admin\PrintDotCom\Preset> $pdc_pod_presets_for_sku
 */
?>
<div id="pdc_product_data_tab" class="panel woocommerce_options_panel">
	<?php wp_nonce_field( 'pdc_pod_save_product', 'pdc_pod_nonce' ); ?>
	<div class="options_group pdc_product_options">
		<p class="form-field">
			<label for="js-pdc-product-selector"><?php esc_html_e( 'Print.com SKU', 'pdc-pod' ); ?></label>
			<select
				id="js-pdc-product-selector"
				data-testid="pdc-product-sku"
				data-product_id="<?php echo esc_attr( $post->ID ); ?>"
				name="<?php echo esc_attr( $this->get_meta_key( 'product_sku' ) ); ?>"
				value="<?php echo esc_attr( (string) $pdc_pod_sku ); ?>">
				<option disabled selected value><?php esc_html_e( 'Choose a product', 'pdc-pod' ); ?></option>
				<?php foreach ( $pdc_products as $pdc_pod ) { ?>
					<option value="<?php echo esc_attr( $pdc_pod->sku ); ?>" <?php selected( $pdc_pod->sku, $pdc_pod_sku ); ?>><?php echo esc_attr( $pdc_pod->title ); ?></option>
				<?php } ?>
			</select>
		</p>
		<p class="form-field">
			<label for="pdc-presets-label"><?php esc_html_e( 'Print.com Preset', 'pdc-pod' ); ?></label>
			<span class="pdc-ac-preset-list">
				<select
					id="js-pdc-preset-list"
					class="pdc_preset_select js-pdc-preset-list-<?php echo esc_attr( $post->ID ); ?>"
					name="<?php echo esc_attr( $preset_input_name ); ?>" data-testid="pdc-preset-id"  data-current-value="<?php echo esc_attr( $pdc_pod_preset_id ); ?>" value="<?php echo esc_attr( (string) $pdc_pod_preset_id ); ?>">
					<?php require plugin_dir_path( __FILE__ ) . '/' . PDC_POD_NAME . '-admin-preset-select.php'; ?>
				</select>
			</span>
		</p>
		<?php
		/**
		 * Include the media upload input partial.
		 *
		 * @since 1.0.0
		 */
		require_once __DIR__ . '/html-input-mediaupload.php';
		?>
		<p class="form-field">
			<label for="pdc-approve-design"><?php esc_html_e( 'Design approval', 'pdc-pod' ); ?></label>
			<select
				id="pdc-approve-design"
				data-testid="pdc-approve-design"
				name="<?php echo esc_attr( $this->get_meta_key( 'approve_design' ) ); ?>">
				<option value="" <?php selected( $pdc_pod_approve_design, '' ); ?>><?php esc_html_e( 'Use global default', 'pdc-pod' ); ?></option>
				<option value="auto" <?php selected( $pdc_pod_approve_design, 'auto' ); ?>><?php esc_html_e( 'Approve automatically', 'pdc-pod' ); ?></option>
				<option value="manual" <?php selected( $pdc_pod_approve_design, 'manual' ); ?>><?php esc_html_e( 'Require manual approval', 'pdc-pod' ); ?></option>
			</select>
			<span class="description"><?php esc_html_e( 'With manual approval, you have to approve the design in the Print.com environment before production starts. Applies to all variations.', 'pdc-pod' ); ?></span>
		</p>
	</div>
</div>
