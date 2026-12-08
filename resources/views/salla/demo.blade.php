@php
    $ar = $lang === 'ar';
    $sar = $ar ? 'ر.س' : 'SAR';
    $money = fn ($value) => number_format((float) $value, 0);
    $text = $ar ? [
        'notice' => 'متجر تجريبي على سلة · المنتجات والأسعار للعرض فقط',
        'nav' => ['الجديد', 'فساتين', 'تنانير', 'بلايز', 'جاكيتات'],
        'title' => 'وصل حديثاً',
        'sub' => 'اسأل موتشي عن أي قطعة، وهو يرد عليك من منتجات المتجر',
        'cartAdded' => 'انضافت للسلة',
        'checkout' => 'هذا متجر تجريبي. في متجرك يكمل عميلك الدفع في سلة مباشرة.',
        'search' => 'بحث', 'account' => 'حسابي', 'cart' => 'السلة',
    ] : [
        'notice' => 'A demo store on Salla · products and prices for display only',
        'nav' => ['New in', 'Dresses', 'Skirts', 'Tops', 'Jackets'],
        'title' => 'New in',
        'sub' => 'Ask Mochi about any piece; it answers from the store\'s products',
        'cartAdded' => 'Added to cart',
        'checkout' => 'This is a demo store. In your store, the customer pays on Salla directly.',
        'search' => 'Search', 'account' => 'Account', 'cart' => 'Cart',
    ];
@endphp
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $store->store_name }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
html,body{margin:0}
body{font-family:"IBM Plex Sans Arabic",system-ui,sans-serif;color:#1c1c1c;background:#fff;font-size:15px;line-height:1.6;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
img{display:block;max-width:100%}
.notice{background:#1c1c1c;color:#e9e6df;text-align:center;font-size:12.5px;padding:7px 16px}
header{border-bottom:1px solid #ecebe8;position:sticky;top:0;background:#fff;z-index:5}
.top{display:flex;align-items:center;gap:20px;max-width:1180px;margin:0 auto;padding:16px 24px}
.brand{font-size:20px;font-weight:700;letter-spacing:.2px;white-space:nowrap}
nav{display:flex;gap:22px;margin-inline-start:24px;font-size:14px;color:#55524c}
nav a:first-child{color:#1c1c1c;font-weight:600}
.icons{margin-inline-start:auto;display:flex;align-items:center;gap:6px}
.icons button{position:relative;width:40px;height:40px;border:0;background:none;color:#1c1c1c;display:grid;place-items:center;border-radius:10px;cursor:pointer}
.icons button:hover{background:#f4f3f0}
.count{position:absolute;top:3px;inset-inline-end:2px;min-width:17px;height:17px;padding:0 4px;border-radius:9px;background:#1c1c1c;color:#fff;font-size:10.5px;font-weight:700;display:grid;place-items:center;transform:scale(0);transition:transform .25s}
.count.on{transform:scale(1)}
main{max-width:1180px;margin:0 auto;padding:28px 24px 120px}
.head{display:flex;align-items:baseline;justify-content:space-between;gap:16px;margin-bottom:18px}
h1{font-size:22px;margin:0;font-weight:700}
.head p{margin:0;color:#77736b;font-size:13.5px}
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:22px 16px}
.card .ph{position:relative;aspect-ratio:3/4;background:#f3f2ef;border-radius:6px;overflow:hidden}
.card .ph img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
.card:hover .ph img{transform:scale(1.03)}
.off{position:absolute;top:10px;inset-inline-start:10px;background:#b4232c;color:#fff;font-size:11.5px;font-weight:600;padding:2px 8px;border-radius:4px}
.card h2{font-size:14px;font-weight:500;margin:10px 0 2px}
.price{display:flex;gap:8px;align-items:baseline;font-size:14px}
.price b{font-weight:700}
.price s{color:#9a968e;font-size:12.5px}
.toast{position:fixed;top:84px;left:50%;transform:translate(-50%,-12px);background:#1c1c1c;color:#fff;font-size:13.5px;padding:10px 16px;border-radius:10px;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s;z-index:10;max-width:calc(100% - 32px);text-align:center}
.toast.on{opacity:1;transform:translate(-50%,0)}
@media (max-width:900px){nav{display:none}.grid{grid-template-columns:repeat(3,1fr)}}
@media (max-width:620px){.grid{grid-template-columns:repeat(2,1fr)}.head p{display:none}.top{padding:12px 16px}main{padding:20px 16px 120px}}
</style>
</head>
<body>
<div class="notice">{{ $text['notice'] }}</div>
<header>
  <div class="top">
    <span class="brand">{{ $store->store_name }}</span>
    <nav aria-label="{{ $ar ? 'الأقسام' : 'Categories' }}">
      @foreach ($text['nav'] as $item)<a href="#">{{ $item }}</a>@endforeach
    </nav>
    <div class="icons">
      <button type="button" aria-label="{{ $text['search'] }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
      <button type="button" aria-label="{{ $text['account'] }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg></button>
      <button type="button" aria-label="{{ $text['cart'] }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg><span class="count" id="count">0</span></button>
    </div>
  </div>
</header>
<main>
  <div class="head"><h1>{{ $text['title'] }}</h1><p>{{ $text['sub'] }}</p></div>
  <div class="grid">
    @foreach ($products as $product)
      @php $off = $product->regular_price > $product->price ? (int) round((1 - $product->price / $product->regular_price) * 100) : 0; @endphp
      <a class="card" href="#">
        <div class="ph">
          <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}" width="333" height="444">
          @if ($off)<span class="off">-{{ $off }}%</span>@endif
        </div>
        <h2>{{ $product->name }}</h2>
        <div class="price"><b>{{ $money($product->price) }} {{ $sar }}</b>@if ($off)<s>{{ $money($product->regular_price) }}</s>@endif</div>
      </a>
    @endforeach
  </div>
</main>
<div class="toast" id="toast" role="status"></div>

<script>
// A stand-in for Salla's storefront SDK, so Mochi's cart buttons work in this demo.
(function () {
  var count = 0;
  var toastTimer;
  function toast(text) {
    var node = document.getElementById('toast');
    node.textContent = text;
    node.classList.add('on');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { node.classList.remove('on'); }, 3200);
  }
  var config = { 'store.id': @json((string) $store->merchant_id), 'theme.color.primary': '#1c1c1c' };
  window.salla = {
    config: { get: function (key) { return config[key]; } },
    onReady: function (callback) { callback(); },
    url: { get: function () { return '#cart'; } },
    cart: {
      addItem: function () {
        count += 1;
        var badge = document.getElementById('count');
        badge.textContent = count;
        badge.classList.add('on');
        toast(@json($text['cartAdded']));
        return Promise.resolve({});
      },
      submit: function () {
        toast(@json($text['checkout']));
        return new Promise(function () {});
      }
    }
  };

  // The /salla page sends the suggested questions here; they go through Mochi's own form.
  function widgetRoot() {
    var host = document.getElementById('botzo-widget');
    return host && host.shadowRoot;
  }
  function ask(question, triesLeft) {
    var root = widgetRoot();
    var field = root && root.getElementById('bz-field');
    if (!field) {
      if (triesLeft > 0) setTimeout(function () { ask(question, triesLeft - 1); }, 250);
      return;
    }
    var launcher = root.querySelector('.launcher');
    if (launcher && launcher.getAttribute('aria-expanded') !== 'true') launcher.click();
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
