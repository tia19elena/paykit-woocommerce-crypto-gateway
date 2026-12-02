# PayKit Crypto Payment Gateway for WooCommerce (No KYC · 7 Chains · Watch-Only xPub)

Official **WooCommerce USDT & USDC Payment Gateway** supporting **High-Performance Order Storage (HPOS)** and **Gutenberg Checkout Blocks**. Accept stablecoins across **7 blockchains** with **0% processor fees**, zero private keys stored on your web server, and replay-protected `HMAC-SHA256` webhooks.

- **Setup & Architecture Guide**: [https://kitspry.com/paykit/woocommerce-usdt-payment-gateway/](https://kitspry.com/paykit/woocommerce-usdt-payment-gateway/)
- **BIP-32 Watch-Only xPub Deep Dive**: [https://kitspry.com/paykit/self-hosted-crypto-payment-gateway/](https://kitspry.com/paykit/self-hosted-crypto-payment-gateway/)
- **Direct `.zip` Plugin Download**: [paykit-crypto-gateway.zip](https://spaceiax.com/portal-assets/paykit-crypto-gateway.zip)
- **Merchant Console (Instant API Keys)**: [https://spaceiax.com/dashboard](https://spaceiax.com/dashboard)

## Supported Networks & Tokens

| Network | Tokens | Typical Buyer Gas | Finality |
| --- | --- | --- | --- |
| **Base Mainnet** | USDC, USDT | `< $0.02` | ~2s |
| **Arbitrum One** | USDC, USDT | `< $0.03` | ~2s |
| **Solana** | USDC, USDT | `< $0.01` | ~1s |
| **BNB Smart Chain (BEP-20)** | USDT, USDC | `~$0.05` | ~3s |
| **Polygon PoS** | USDC, USDT | `< $0.02` | ~4s |
| **TRON (TRC-20)** | USDT | `~$0.62` (with Stake 2.0 Energy) | ~3s |
| **Ethereum Mainnet** | USDT, USDC | Variable L1 | ~24s |

## Key Engineering Highlights

1. **Zero Private Keys on Server (`BIP-32 xPub`)**: Derive isolated per-order deposit addresses directly from your hardware wallet's read-only extended public key. Customer funds land straight in your cold wallet.
2. **HPOS & Checkout Blocks Ready**: Declares `custom_order_tables` compatibility and registers `AbstractPaymentMethodType` for modern React-based WooCommerce checkouts alongside classic shortcodes.
3. **Signed `HMAC-SHA256` Webhooks**: Constant-time signature verification (`X-PayKit-Signature`) over timestamped payloads prevents replay attacks and spoofed order fulfillments.
4. **Zero-TRX TRON Sweeps**: Built-in TRON Stake 2.0 Energy delegation consolidates zero-TRX child addresses without stranding dust TRX across order wallets. Estimate TRON Energy vs. burn costs at [ChainFee Calculator](https://gas.spaceiax.com/).

## Quick Installation (WordPress 6.2+ / WooCommerce 8.0+)

1. Download `paykit-crypto-gateway.zip` from [Releases](../../releases) or [spaceiax.com](https://spaceiax.com/portal-assets/paykit-crypto-gateway.zip).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin** and activate **PayKit Crypto Gateway for WooCommerce**.
3. Open **WooCommerce → Settings → Payments → PayKit Crypto (USDT / USDC)** and paste your Merchant ID, API Key, and Webhook Secret from [spaceiax.com/dashboard](https://spaceiax.com/dashboard).

## License

GPL-2.0-or-later
