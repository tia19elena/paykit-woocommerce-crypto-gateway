/**
 * WooCommerce Checkout Blocks 前端支付方式注册脚本。
 * 从服务端注入的 wcSettings 中读取 PayKit 标题与描述并注册至区块结账面板。
 */
(function () {
  var blocksRegistry = window.wc && window.wc.wcBlocksRegistry;
  var wcSettings = window.wc && window.wc.wcSettings;
  var el = window.wp && window.wp.element && window.wp.element.createElement;
  var decodeEntities = window.wp && window.wp.htmlEntities && window.wp.htmlEntities.decodeEntities;

  if (!blocksRegistry || !wcSettings || !el) {
    return;
  }

  var settings = wcSettings.getSetting('paykit_data', {});
  var titleText = decodeEntities ? decodeEntities(settings.title || 'USDT / USDC (7 Chains)') : (settings.title || 'USDT / USDC (7 Chains)');
  var descText = decodeEntities ? decodeEntities(settings.description || '') : (settings.description || '');

  /**
   * 渲染结账面板中的 PayKit 说明文案组件。
   * @returns {Object} React 元素节点
   */
  var Content = function () {
    return el('div', { style: { fontSize: '13px', lineHeight: '1.5' } }, descText);
  };

  blocksRegistry.registerPaymentMethod({
    name: 'paykit',
    label: el('span', { style: { display: 'inline-flex', alignItems: 'center', gap: '8px', fontWeight: 600 } }, titleText),
    content: el(Content, null),
    edit: el(Content, null),
    canMakePayment: function () {
      return true;
    },
    ariaLabel: titleText,
    supports: {
      features: settings.supports || ['products'],
    },
  });
})();
