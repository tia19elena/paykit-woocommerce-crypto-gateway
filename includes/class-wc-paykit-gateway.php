<?php
/**
 * PayKit WooCommerce 支付网关主类。
 * 实现免 KYC 7 链 USDT/USDC 订单创建、托管收银台跳转与 DEPOSIT_CONFIRMED 签名回调履约。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WC_Gateway_PayKit extends WC_Payment_Gateway {

	/** @var string 网关基础地址 */
	public $gateway_url = 'https://spaceiax.com';

	/** @var string 商户 Key */
	public $merchant_key = '';

	/** @var string 商户 Secret */
	public $merchant_secret = '';

	/** @var string 默认结算币种 */
	public $default_coin = 'USDT';

	/** @var string 默认公链 */
	public $default_chain = 'auto';

	/** @var bool 是否允许买家在收银台切换公链 */
	public $allow_chain_switch = true;

	/**
	 * 初始化网关元数据、配置表单并挂载保存与 Webhook 回调钩子。
	 */
	public function __construct() {
		$this->id                 = 'paykit';
		$this->icon               = PAYKIT_WC_URL . 'assets/images/paykit-icon.svg';
		$this->has_fields         = false;
		$this->method_title       = __( 'PayKit (No-KYC 7-Chain USDT / USDC)', 'paykit-crypto-gateway' );
		$this->method_description = __( 'Accept USDT & USDC on Arbitrum, Base, TRON, BSC, Polygon, Ethereum, and Solana via PayKit with 0% KYC.', 'paykit-crypto-gateway' );
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->enabled            = $this->get_option( 'enabled', 'no' );
		$this->title              = $this->get_option( 'title', __( 'USDT / USDC (7 Chains · Instant Crypto Checkout)', 'paykit-crypto-gateway' ) );
		$this->description        = $this->get_option( 'description', __( 'Pay seamlessly with USDT or USDC on Base, Arbitrum, TRON, Solana, BSC, Polygon, or Ethereum.', 'paykit-crypto-gateway' ) );
		$this->gateway_url        = untrailingslashit( $this->get_option( 'gateway_url', 'https://spaceiax.com' ) );
		$this->merchant_key       = trim( (string) $this->get_option( 'merchant_key', '' ) );
		$this->merchant_secret    = trim( (string) $this->get_option( 'merchant_secret', '' ) );
		$this->default_coin       = strtoupper( trim( (string) $this->get_option( 'default_coin', 'USDT' ) ) );
		$this->default_chain      = strtolower( trim( (string) $this->get_option( 'default_chain', 'auto' ) ) );
		$this->allow_chain_switch = ( 'yes' === $this->get_option( 'allow_chain_switch', 'yes' ) );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_api_wc_paykit_gateway', array( $this, 'handle_webhook' ) );
	}

	/**
	 * 定义 WooCommerce 后台网关设置字段。
	 */
	public function init_form_fields() {
		$webhook_url = WC()->api_request_url( 'wc_paykit_gateway' );

		$this->form_fields = array(
			'enabled'            => array(
				'title'   => __( 'Enable/Disable', 'paykit-crypto-gateway' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable PayKit Multi-Chain USDT/USDC Checkout', 'paykit-crypto-gateway' ),
				'default' => 'no',
			),
			'title'              => array(
				'title'       => __( 'Title', 'paykit-crypto-gateway' ),
				'type'        => 'text',
				'description' => __( 'Payment method title shown to customers at checkout.', 'paykit-crypto-gateway' ),
				'default'     => __( 'USDT / USDC (7 Chains · Instant Crypto Checkout)', 'paykit-crypto-gateway' ),
				'desc_tip'    => true,
			),
			'description'        => array(
				'title'       => __( 'Description', 'paykit-crypto-gateway' ),
				'type'        => 'textarea',
				'description' => __( 'Short description displayed below the payment method on checkout.', 'paykit-crypto-gateway' ),
				'default'     => __( 'Pay with USDT or USDC via Base, Arbitrum, Solana, TRON, BSC, Polygon, or Ethereum. Zero KYC required.', 'paykit-crypto-gateway' ),
				'desc_tip'    => true,
			),
			'gateway_url'        => array(
				'title'       => __( 'PayKit Gateway URL', 'paykit-crypto-gateway' ),
				'type'        => 'text',
				'description' => sprintf(
					/* translators: %s: merchant dashboard URL */
					__( 'Default: https://spaceiax.com — Need a Merchant Key? <a href="%s" target="_blank" rel="noopener">Create a free PayKit merchant account ↗</a>', 'paykit-crypto-gateway' ),
					'https://spaceiax.com/dashboard'
				),
				'default'     => 'https://spaceiax.com',
			),
			'merchant_key'       => array(
				'title'       => __( 'Merchant Key (X-Merchant-Key)', 'paykit-crypto-gateway' ),
				'type'        => 'text',
				'description' => __( 'Copied from PayKit Merchant Console → Settings / Developers.', 'paykit-crypto-gateway' ),
				'default'     => '',
			),
			'merchant_secret'    => array(
				'title'       => __( 'Merchant Secret', 'paykit-crypto-gateway' ),
				'type'        => 'password',
				'description' => sprintf(
					/* translators: %s: webhook callback URL */
					__( 'Used for HMAC-SHA256 request signing and webhook verification. Your store webhook endpoint: <code>%s</code>', 'paykit-crypto-gateway' ),
					esc_html( $webhook_url )
				),
				'default'     => '',
			),
			'default_coin'       => array(
				'title'   => __( 'Default Settlement Coin', 'paykit-crypto-gateway' ),
				'type'    => 'select',
				'default' => 'USDT',
				'options' => array(
					'USDT' => 'USDT (Tether)',
					'USDC' => 'USDC (USD Coin)',
				),
			),
			'default_chain'      => array(
				'title'       => __( 'Default Network', 'paykit-crypto-gateway' ),
				'type'        => 'select',
				'default'     => 'auto',
				'description' => __( 'Choose "auto" to let buyers pick the cheapest network on the hosted checkout page.', 'paykit-crypto-gateway' ),
				'options'     => array(
					'auto'     => __( 'Auto (Buyer selects on Checkout)', 'paykit-crypto-gateway' ),
					'base'     => 'Base (L2)',
					'arb'      => 'Arbitrum One (L2)',
					'solana'   => 'Solana (SPL)',
					'tron'     => 'TRON (TRC20)',
					'bsc'      => 'BNB Smart Chain (BEP20)',
					'polygon'  => 'Polygon (POS)',
					'eth'      => 'Ethereum (ERC20)',
				),
			),
			'allow_chain_switch' => array(
				'title'   => __( 'Allow Chain Switching', 'paykit-crypto-gateway' ),
				'type'    => 'checkbox',
				'label'   => __( 'Allow customers to switch between supported chains & stablecoins on checkout', 'paykit-crypto-gateway' ),
				'default' => 'yes',
			),
		);
	}

	/**
	 * 检查网关是否已完成必填凭据配置。
	 *
	 * @return bool 当网关启用且商户 Key 与 Secret 均非空时返回 true
	 */
	public function is_available() {
		if ( 'yes' !== $this->enabled ) {
			return false;
		}
		if ( '' === $this->merchant_key || '' === $this->merchant_secret || '' === $this->gateway_url ) {
			return false;
		}
		return parent::is_available();
	}

	/**
	 * 创建星汇充值收银单并引导买家跳转托管收银台页面。
	 *
	 * @param int $order_id WooCommerce 订单 ID
	 * @return array 包含 result 与 redirect URL 的结果数组
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wc_add_notice( __( 'Order not found.', 'paykit-crypto-gateway' ), 'error' );
			return array( 'result' => 'fail' );
		}

		$mch_order_no = 'WC_' . $order->get_id() . '_' . wp_generate_password( 6, false, false );
		$amount_str   = wc_format_decimal( $order->get_total(), 2 );
		$user_id      = $order->get_customer_id() ? (string) $order->get_customer_id() : ( 'guest_' . md5( (string) $order->get_billing_email() ) );
		$notify_url   = WC()->api_request_url( 'wc_paykit_gateway' );
		$return_url   = $this->get_return_url( $order );

		$payload = array(
			'mchOrderNo'       => $mch_order_no,
			'userId'           => $user_id,
			'chainKey'         => $this->default_chain ? $this->default_chain : 'auto',
			'coin'             => $this->default_coin ? $this->default_coin : 'USDT',
			'amount'           => $amount_str,
			'title'            => sprintf( '%s #%s', get_bloginfo( 'name' ), $order->get_order_number() ),
			'notifyUrl'        => $notify_url,
			'returnUrl'        => $return_url,
			'allowChainSwitch' => $this->allow_chain_switch,
		);

		$timestamp = (string) round( microtime( true ) * 1000 );
		$nonce     = wp_generate_password( 16, false, false );
		$sign_str  = WC_PayKit_Signer::build_sign_string( $payload, $timestamp, $nonce );
		$signature = WC_PayKit_Signer::sign( $sign_str, $this->merchant_secret );

		$endpoint = $this->gateway_url . '/api/v1/merchant/deposit/create';
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => array(
					'Content-Type'   => 'application/json; charset=utf-8',
					'X-Merchant-Key' => $this->merchant_key,
					'X-Timestamp'    => $timestamp,
					'X-Nonce'        => $nonce,
					'X-Signature'    => $signature,
				),
				'body'    => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
			)
		);

		if ( is_wp_error( $response ) ) {
			wc_add_notice( __( 'Payment gateway connection error: ', 'paykit-crypto-gateway' ) . $response->get_error_message(), 'error' );
			return array( 'result' => 'fail' );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || empty( $body ) || ! isset( $body['code'] ) || 0 !== (int) $body['code'] || empty( $body['data']['checkoutUrl'] ) ) {
			$err_msg = ! empty( $body['msg'] ) ? sanitize_text_field( (string) $body['msg'] ) : ( ! empty( $body['message'] ) ? sanitize_text_field( (string) $body['message'] ) : 'Unexpected gateway response' );
			wc_add_notice( __( 'Unable to initialize crypto checkout: ', 'paykit-crypto-gateway' ) . $err_msg, 'error' );
			return array( 'result' => 'fail' );
		}

		$data = $body['data'];
		$order->update_meta_data( '_paykit_order_no', sanitize_text_field( (string) ( $data['orderNo'] ?? '' ) ) );
		$order->update_meta_data( '_paykit_mch_order_no', $mch_order_no );
		$order->update_meta_data( '_paykit_expected_amount', $amount_str );
		$order->update_meta_data( '_paykit_coin', sanitize_text_field( (string) ( $data['coin'] ?? $this->default_coin ) ) );
		$order->update_status( 'pending', __( 'Awaiting PayKit on-chain USDT/USDC payment.', 'paykit-crypto-gateway' ) );
		$order->save();

		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->empty_cart();
		}

		return array(
			'result'   => 'success',
			'redirect' => esc_url_raw( (string) $data['checkoutUrl'] ),
		);
	}

	/**
	 * 接收并校验星汇异步 Webhook（DEPOSIT_CONFIRMED），完成幂等核销并返回约定 SUCCESS JSON 应答。
	 */
	public function handle_webhook() {
		$raw_body = file_get_contents( 'php://input' );
		$payload  = json_decode( (string) $raw_body, true );
		if ( ! is_array( $payload ) || empty( $payload['sign'] ) || empty( $payload['mchOrderNo'] ) ) {
			wp_send_json( array( 'code' => 400, 'ok' => false, 'msg' => 'Invalid payload' ), 400 );
		}

		// 校验回调时间窗（±5 分钟），防止过期重放请求
		$ts_ms  = isset( $payload['timestamp'] ) ? (float) $payload['timestamp'] : 0;
		$now_ms = round( microtime( true ) * 1000 );
		if ( $ts_ms <= 0 || abs( $now_ms - $ts_ms ) > 300000 ) {
			wp_send_json( array( 'code' => 401, 'ok' => false, 'msg' => 'Timestamp expired' ), 401 );
		}

		$sign_str = WC_PayKit_Signer::build_sign_string( $payload );
		if ( ! WC_PayKit_Signer::verify( $sign_str, $this->merchant_secret, (string) $payload['sign'] ) ) {
			wp_send_json( array( 'code' => 401, 'ok' => false, 'msg' => 'Invalid signature' ), 401 );
		}

		if ( ! isset( $payload['event'] ) || 'DEPOSIT_CONFIRMED' !== $payload['event'] ) {
			wp_send_json( array( 'code' => 0, 'ok' => true, 'msg' => 'IGNORED' ), 200 );
		}

		$mch_order_no = sanitize_text_field( (string) $payload['mchOrderNo'] );
		$order_id     = 0;
		if ( preg_match( '/^WC_(\d+)_/', $mch_order_no, $matches ) ) {
			$order_id = (int) $matches[1];
		}

		$order = $order_id > 0 ? wc_get_order( $order_id ) : false;
		if ( ! $order || $order->get_meta( '_paykit_mch_order_no' ) !== $mch_order_no ) {
			wp_send_json( array( 'code' => 404, 'ok' => false, 'msg' => 'Order not found' ), 404 );
		}

		// 幂等放行已支付订单，避免重复记账
		if ( $order->is_paid() ) {
			wp_send_json( array( 'code' => 0, 'ok' => true, 'msg' => 'SUCCESS' ), 200 );
		}

		$actual_amount   = isset( $payload['actualAmount'] ) ? (float) $payload['actualAmount'] : 0.0;
		$expected_amount = (float) $order->get_meta( '_paykit_expected_amount' );
		$chain_key       = sanitize_text_field( (string) ( $payload['chainKey'] ?? '' ) );
		$coin            = sanitize_text_field( (string) ( $payload['coin'] ?? '' ) );
		$tx_hash         = sanitize_text_field( (string) ( $payload['txHash'] ?? '' ) );

		if ( $expected_amount > 0 && $actual_amount + 0.0001 < $expected_amount ) {
			$order->update_status(
				'on-hold',
				sprintf(
					/* translators: 1: received amount, 2: coin, 3: expected amount, 4: tx hash */
					__( 'PayKit underpaid: received %1$s %2$s (expected %3$s). Tx: %4$s', 'paykit-crypto-gateway' ),
					$actual_amount,
					$coin,
					$expected_amount,
					$tx_hash
				)
			);
			$order->save();
			wp_send_json( array( 'code' => 0, 'ok' => true, 'msg' => 'SUCCESS' ), 200 );
		}

		$order->payment_complete( $tx_hash );
		$order->add_order_note(
			sprintf(
				/* translators: 1: actual amount, 2: coin, 3: chain key, 4: tx hash */
				__( 'PayKit confirmed on-chain payment: %1$s %2$s on %3$s. TxHash: %4$s', 'paykit-crypto-gateway' ),
				$actual_amount,
				$coin,
				strtoupper( $chain_key ),
				$tx_hash
			)
		);
		$order->save();

		wp_send_json( array( 'code' => 0, 'ok' => true, 'msg' => 'SUCCESS' ), 200 );
	}
}
