<?php
/**
 * Plugin Name:       PayKit – 7-Chain USDT & USDC Payment Gateway
 * Plugin URI:        https://kitspry.com/paykit/
 * Description:       Accept USDT and USDC across 7 chains (Arbitrum, Base, TRON, BSC, Polygon, Ethereum, Solana) in WooCommerce (HPOS & Checkout Blocks) via PayKit with 0% KYC and automated HMAC-SHA256 webhooks.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Tested up to:      7.1.5
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   9.4
 * Author:            PayKit / NexaVault Contributors
 * Author URI:        https://spaceiax.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       paykit-crypto-gateway
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PAYKIT_WC_VERSION', '1.0.1' );
define( 'PAYKIT_WC_FILE', __FILE__ );
define( 'PAYKIT_WC_DIR', plugin_dir_path( __FILE__ ) );
define( 'PAYKIT_WC_URL', plugin_dir_url( __FILE__ ) );

/**
 * 声明兼容 WooCommerce HPOS 高性能订单存储与 Cart/Checkout Blocks。
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * 在 plugins_loaded 阶段初始化 PayKit 支付网关并注册至 WooCommerce 网关列表。
 */
function paykit_wc_init_gateway() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}

	require_once PAYKIT_WC_DIR . 'includes/class-wc-paykit-signer.php';
	require_once PAYKIT_WC_DIR . 'includes/class-wc-paykit-gateway.php';

	add_filter(
		'woocommerce_payment_gateways',
		function ( $gateways ) {
			$gateways[] = 'WC_Gateway_PayKit';
			return $gateways;
		}
	);
}
add_action( 'plugins_loaded', 'paykit_wc_init_gateway', 11 );

/**
 * 注册 WooCommerce Checkout Blocks 支付块集成。
 */
add_action(
	'woocommerce_blocks_loaded',
	function () {
		if ( ! class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			return;
		}
		require_once PAYKIT_WC_DIR . 'includes/class-wc-paykit-blocks.php';
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			function ( \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
				$payment_method_registry->register( new WC_PayKit_Blocks_Support() );
			}
		);
	}
);

/**
 * 在 WordPress 插件列表页补充“设置”快捷入口。
 *
 * @param array $links 现有插件操作链接数组
 * @return array 追加设置入口后的链接数组
 */
function paykit_wc_plugin_action_links( $links ) {
	$settings_url  = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=paykit' );
	$settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'paykit-crypto-gateway' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'paykit_wc_plugin_action_links' );
