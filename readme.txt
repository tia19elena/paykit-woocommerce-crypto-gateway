=== PayKit – 7-Chain USDT & USDC Payment Gateway ===
Contributors: paykit, nexavault
Tags: woocommerce, usdt, usdc, crypto payment gateway, no-kyc
Requires at least: 6.2
Tested up to: 7.1.5
Requires PHP: 7.4
Stable tag: 1.0.1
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

This plugin connects to external payment gateway endpoints **only** when a customer initiates a PayKit checkout or when an incoming payment webhook is verified:

1. **PayKit / NexaVault Gateway API (default: `https://spaceiax.com`, configurable in WooCommerce Payments settings)**:
   * Purpose: Creates a multi-chain deposit order (`/api/v1/merchant/deposit/create`), redirects the customer to the hosted checkout page, and verifies `DEPOSIT_CONFIRMED` HMAC-SHA256 webhook callbacks.
   * Data transmitted: Store order reference (`mchOrderNo`), order total and currency symbol, chosen network, callback/return URLs, and a hashed customer identifier (`userId`). No credit card numbers, private keys, or customer passwords are ever collected or transmitted.
   * Service documentation & policies: [Terms of Service](https://kitspry.com/terms/) | [Privacy Policy](https://kitspry.com/privacy-policy/).

== Installation ==

1. Upload `paykit-crypto-gateway.zip` via **Plugins → Add New → Upload Plugin** and activate it.
2. Go to **WooCommerce → Settings → Payments → PayKit** and enable the gateway.
3. Paste your `Merchant Key` and `Merchant Secret` from `https://spaceiax.com/dashboard` and save.

== Changelog ==

= 1.0.1 =
* Updated WordPress compatibility metadata and expanded External Services privacy & data-flow disclosure.

= 1.0.0 =
* Initial release with 7-chain USDT/USDC checkout, HPOS & Checkout Blocks compatibility, and HMAC-SHA256 webhook verification.
