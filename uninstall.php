<?php
/**
 * PayKit WooCommerce 插件卸载清理脚本。
 * 在插件被彻底删除时移除其选项配置，保留历史订单交易记录以备财务对账。
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'woocommerce_paykit_settings' );
