@php
    $ar = $lang === 'ar';
    $text = $ar ? [
        'cartAdded' => 'انضافت للسلة',
        'checkout' => 'هنا تجربة. في متجرك يكمل عميلك الدفع في سلة مباشرة.',
    ] : [
        'cartAdded' => 'Added to cart',
        'checkout' => 'This is a demo. In your store, the customer pays on Salla directly.',
    ];
@endphp
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Mochi</title>
<style>
html,body{margin:0;height:100%;background:#fff;font-family:"IBM Plex Sans Arabic",system-ui,sans-serif}
.toast{position:fixed;top:72px;left:50%;transform:translateX(-50%);background:#111827;color:#fff;font-size:13.5px;padding:10px 16px;border-radius:10px;opacity:0;pointer-events:none;transition:opacity .2s;z-index:2147483647;max-width:calc(100% - 32px);text-align:center}
.toast.on{opacity:1}
</style>
</head>
<body>
<div class="toast" id="toast" role="status"></div>

<script>
// Mochi from the Salla test store, open and filling this frame. /salla shows the frame.
(function () {
  var toastTimer;
  function toast(text) {
    var node = document.getElementById('toast');
    node.textContent = text;
    node.classList.add('on');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { node.classList.remove('on'); }, 3200);
  }

  // A stand-in for Salla's storefront SDK, so Mochi's cart buttons answer here.
  var config = { 'store.id': @json((string) $store->merchant_id), 'theme.color.primary': '#111827' };
  window.salla = {
    config: { get: function (key) { return config[key]; } },
    onReady: function (callback) { callback(); },
    url: { get: function () { return '#cart'; } },
    cart: {
      addItem: function () { toast(@json($text['cartAdded'])); return Promise.resolve({}); },
      submit: function () { toast(@json($text['checkout'])); return new Promise(function () {}); }
    }
  };

  function widgetRoot() {
    var host = document.getElementById('botzo-widget');
    return host && host.shadowRoot;
  }

  // The chat is the whole frame: no launcher, and it opens again if closed.
  function open(root) {
    var launcher = root.querySelector('.launcher');
    if (launcher && launcher.getAttribute('aria-expanded') !== 'true') launcher.click();
  }
  function setup(triesLeft) {
    var root = widgetRoot();
    if (!root || !root.querySelector('.launcher')) {
      if (triesLeft > 0) setTimeout(function () { setup(triesLeft - 1); }, 200);
      return;
    }
    var style = document.createElement('style');
    style.textContent = '.launcher-wrap,.bubble,.teaser{display:none!important}'
      + '.icon-btn[aria-label="أغلق المحادثة"],.icon-btn[aria-label="Close chat"]{display:none!important}';
    root.appendChild(style);
    open(root);
    new MutationObserver(function () { setTimeout(function () { open(root); }, 50); })
      .observe(root.querySelector('.launcher'), { attributes: true, attributeFilter: ['aria-expanded'] });
  }
  setup(50);

  // The /salla page sends its suggested questions here; they go through Mochi's own form.
  function ask(question, triesLeft) {
    var root = widgetRoot();
    var field = root && root.getElementById('bz-field');
    if (!field) {
      if (triesLeft > 0) setTimeout(function () { ask(question, triesLeft - 1); }, 250);
      return;
    }
    open(root);
    setTimeout(function () {
      field.value = question;
      field.dispatchEvent(new Event('input', { bubbles: true }));
      var form = field.form;
      if (form && form.requestSubmit) form.requestSubmit(); else if (form) form.dispatchEvent(new Event('submit', { cancelable: true }));
    }, 350);
  }
  window.addEventListener('message', function (event) {
    if (event.origin !== window.location.origin || !event.data || event.data.type !== 'botzo-demo-ask') return;
    ask(String(event.data.text || '').slice(0, 300), 20);
  });
})();
</script>
<script src="{{ url('/widget.js') }}" data-key="{{ $widgetKey }}" async></script>
</body>
</html>
