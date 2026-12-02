<?php
/**
 * WooCommerce Checkout Blocks 区块结账适配类。
 * 将 PayKit 支付方式暴露给新版基于 React 的 WooCommerce 结账区块。
 */

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WC_PayKit_Blocks_Support extends AbstractPaymentMethodType {

	/** @var string 支付网关唯一标识 */
	protected $name = 'paykit';

	/** @var array 网关配置缓存 */
	private $settings = array();

	/**
	 * 初始化读取 WooCommerce 选项中持久化的 PayKit 配置。
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_paykit_settings', array() );
	}

	/**
	 * 判断当前支付方式在区块结账中是否可用。
	 *
	 * @return bool 是否启用且已配置商户凭据
	 */
	public function is_active() {
		return isset( $this->settings['enabled'] )
			&& 'yes' === $this->settings['enabled']
			&& ! empty( $this->settings['merchant_key'] )
			&& ! empty( $this->settings['merchant_secret'] );
	}

	/**
	 * 注册前端区块结账脚本句柄。
	 *
	 * @return array 脚本文档句柄列表
	 */
	public function get_payment_method_script_handles() {
		wp_register_script(
			'wc-paykit-blocks-integration',
			PAYKIT_WC_URL . 'assets/js/paykit-blocks.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			PAYKIT_WC_VERSION,
			true
		);
		return array( 'wc-paykit-blocks-integration' );
	}

	/**
	 * 向前端区块结账传递展示标题、描述与图标地址。
	 *
	 * @return array 前端区块可用的元数据字典
	 */
	public function get_payment_method_data() {
		return array(
			'title'       => isset( $this->settings['title'] ) ? $this->settings['title'] : __( 'USDT / USDC (7 Chains)', 'paykit-crypto-gateway' ),
			'description' => isset( $this->settings['description'] ) ? $this->settings['description'] : __( 'Pay with USDT or USDC across 7 networks with 0% KYC.', 'paykit-crypto-gateway' ),
			'icon'        => PAYKIT_WC_URL . 'assets/images/paykit-icon.svg',
			'supports'    => array( 'products' ),
		);
	}
}
