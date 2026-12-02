<?php
/**
 * PayKit 开放 API 与 Webhook 回调 HMAC-SHA256 签名工具类。
 * 与服务端 MerchantSignUtil（canonicalJsonStringify + buildSignString）保持字节级一致。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WC_PayKit_Signer {

	/**
	 * 将嵌套数组或对象按关联键名 ASCII 升序进行确定性紧凑 JSON 序列化。
	 * 与 JavaScript 端 canonicalJsonStringify 行为一致，不转义斜杠与 Unicode。
	 *
	 * @param mixed $value 待序列化的任意值
	 * @return string 键序稳定的紧凑 JSON 字符串
	 */
	public static function canonical_json( $value ) {
		if ( is_null( $value ) || is_scalar( $value ) ) {
			return wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		if ( is_object( $value ) ) {
			$value = get_object_vars( $value );
		}
		if ( is_array( $value ) ) {
			if ( empty( $value ) ) {
				return '[]';
			}
			$is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );
			if ( $is_list ) {
				$items = array();
				foreach ( $value as $item ) {
					$items[] = self::canonical_json( $item );
				}
				return '[' . implode( ',', $items ) . ']';
			}
			ksort( $value, SORT_STRING );
			$entries = array();
			foreach ( $value as $k => $v ) {
				if ( is_null( $v ) ) {
					continue;
				}
				$key_json  = wp_json_encode( (string) $k, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
				$entries[] = $key_json . ':' . self::canonical_json( $v );
			}
			return '{' . implode( ',', $entries ) . '}';
		}
		return wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}

	/**
	 * 按键名 ASCII 升序拼装待签名字符串，排除 sign、signature、null 及空字符串。
	 * 布尔值统一转换为 "true"/"false"，嵌套对象与数组走 canonical_json 序列化。
	 *
	 * @param array           $params    业务参数键值对
	 * @param string|int|null $timestamp 可选毫秒时间戳（调用 API 时追加在末尾）
	 * @param string|null     $nonce     可选随机串（调用 API 时追加在末尾）
	 * @return string 形如 key1=val1&key2=val2... 的待签名原文
	 */
	public static function build_sign_string( array $params, $timestamp = null, $nonce = null ) {
		$filtered = array();
		foreach ( $params as $k => $v ) {
			if ( 'sign' === $k || 'signature' === $k || is_null( $v ) ) {
				continue;
			}
			if ( is_bool( $v ) ) {
				$str_val = $v ? 'true' : 'false';
			} elseif ( is_array( $v ) || is_object( $v ) ) {
				$str_val = self::canonical_json( $v );
			} else {
				$str_val = (string) $v;
			}
			if ( '' === trim( $str_val ) ) {
				continue;
			}
			$filtered[ (string) $k ] = $str_val;
		}

		ksort( $filtered, SORT_STRING );
		$pairs = array();
		foreach ( $filtered as $k => $v ) {
			$pairs[] = $k . '=' . $v;
		}

		if ( null !== $timestamp && '' !== trim( (string) $timestamp ) ) {
			$pairs[] = 'timestamp=' . (string) $timestamp;
		}
		if ( null !== $nonce && '' !== trim( (string) $nonce ) ) {
			$pairs[] = 'nonce=' . (string) $nonce;
		}

		return implode( '&', $pairs );
	}

	/**
	 * 使用商户密钥计算待签名原文的小写十六进制 HMAC-SHA256 摘要。
	 *
	 * @param string $payload_string 待签名字符串
	 * @param string $secret         商户密钥
	 * @return string 64 位小写十六进制签名
	 */
	public static function sign( $payload_string, $secret ) {
		return strtolower( hash_hmac( 'sha256', (string) $payload_string, (string) $secret ) );
	}

	/**
	 * 使用常量时间比对校验回调签名是否合法。
	 *
	 * @param string $payload_string 待签名字符串
	 * @param string $secret         商户密钥
	 * @param string $expected_sign  请求或回调携带的十六进制签名
	 * @return bool 验签是否通过
	 */
	public static function verify( $payload_string, $secret, $expected_sign ) {
		if ( '' === $payload_string || '' === $secret || '' === $expected_sign ) {
			return false;
		}
		$clean_expected = strtolower( trim( (string) $expected_sign ) );
		if ( ! preg_match( '/^[0-9a-f]{64}$/', $clean_expected ) ) {
			return false;
		}
		$calculated = self::sign( $payload_string, $secret );
		return hash_equals( $calculated, $clean_expected );
	}
}
