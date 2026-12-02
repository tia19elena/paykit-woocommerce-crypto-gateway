=== PayKit – No-KYC 7-Chain USDT & USDC Gateway for WooCommerce ===
Contributors: paykit, nexavault
Tags: woocommerce, usdt, usdc, crypto payment gateway, no-kyc
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept USDT and USDC across 7 networks (Arbitrum, Base, TRON, BSC, Polygon, Ethereum, Solana) in WooCommerce with 0% KYC and instant HMAC-SHA256 webhooks.

== Description ==

**PayKit** connects your WooCommerce store to **NexaVault Pay**—supporting direct non-custodial xPub settlement (0% commission) or hosted merchant ledger clearing across 7 major blockchains:

* **Arbitrum One & Base (L2)** — ~$0.01–$0.08 gas fees
* **Solana (SPL)** — Sub-second confirmation
* **TRON (TRC20)** — With built-in Energy cost guidance
* **BNB Smart Chain (BEP20), Polygon (POS), and Ethereum (ERC20)**

Full support for WooCommerce **HPOS (High-Performance Order Storage)** and **Checkout Blocks**.

== External services ==

This plugin connects to the configured PayKit / NexaVault gateway API (default: `https://spaceiax.com`) when creating checkout orders and verifying `DEPOSIT_CONFIRMED` payment webhooks.

== Installation ==

1. Upload `paykit-crypto-gateway.zip` via **Plugins → Add New → Upload Plugin** and activate it.
2. Go to **WooCommerce → Settings → Payments → PayKit** and enable the gateway.
3. Paste your `Merchant Key` and `Merchant Secret` from `https://spaceiax.com/dashboard` and save.

== Changelog ==

= 1.0.0 =
* Initial release with 7-chain USDT/USDC checkout, HPOS & Checkout Blocks compatibility, and HMAC-SHA256 webhook verification.
