<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'FK KOOP')</title>
  <style>
/* FK KOOP Retail Store Inventory Management System
   Shared design system used by every page. */
:root {
  --brown: #0B6265;
  --brown-light: #084B4E;
  --orange: #087F83;
  --orange-dark: #087F83;
  --background: #EFF8F7;
  --surface: #ffffff;
  --border: #D2E2E1;
  --text: #202124;
  --muted: #737984;
  --green: #168044;
  --green-bg: #dcfce7;
  --yellow: #087F83;
  --yellow-bg: #FFF4A3;
  --red: #c52d2d;
  --red-bg: #ffe0e0;
  --blue: #087F83;
  --radius: 12px;
  --shadow: 0 6px 20px rgba(35, 25, 12, 0.05);
}
* { box-sizing: border-box; }
body {
  margin: 0;
  background: var(--background);
  color: var(--text);
  font: 14px/1.5 Arial, Helvetica, sans-serif;
}

/* Supplier Product Dropdown */

.supplier-product-dropdown {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 10px;
    background: #fff;
}

.supplier-product-dropdown summary {
    cursor: pointer;
    font-size: 14px;
    padding: 5px;
}

.supplier-product-list {
    max-height: 200px;
    overflow-y: auto;
    margin-top: 10px;
    border-top: 1px solid #eee;
    padding-top: 10px;
}

.supplier-product-option {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px;
    cursor: pointer;
    font-size: 14px;
}

.supplier-product-option:hover {
    background: #f5f5f5;
}

.supplier-product-option input {
    cursor: pointer;
}

button, input, select, textarea { font: inherit; }
button { cursor: pointer; }
a { color: inherit; }
.hidden { display: none !important; }
.layout { min-height: 100vh; }
.sidebar {
  position: fixed; inset: 0 auto 0 0; z-index: 10;
  width: 238px; padding: 24px 14px 10px;
  display: flex; flex-direction: column;
  overflow-y: auto;
  background: var(--brown); color: #fff;
}
.brand { padding: 0 10px 26px; }
.brand-logo { display: block; width: 150px; max-width: 100%; height: auto; margin-bottom: 10px; padding: 6px 8px; border-radius: 8px; background: #fff; }
.brand-name { font: bold 23px Georgia, serif; letter-spacing: -.5px; }
.brand-sub { color: #ead9c8; font-size: 12px; margin-top: 3px; }
.nav-label { padding: 8px 12px; color: #bfa48d; font-size: 10px; letter-spacing: 1.3px; text-transform: uppercase; }
.nav-link {
  display: flex; align-items: center; gap: 12px; width: 100%;
  padding: 10px 12px; margin: 3px 0; border: 0; border-radius: 9px;
  color: #edf2f9; text-align: left; text-decoration: none;
  background: transparent; font-size: 14px;
}
.nav-link:hover { background: rgba(255,255,255,.09); }
.nav-link.active { background: var(--orange); color: white; font-weight: 700; }
.nav-icon { width: 20px; display: inline-flex; align-items: center; justify-content: center; line-height: 1; font-size: 17px; }
.sidebar-bottom { margin-top: auto; padding: 12px 0 4px; border-top: 1px solid rgba(255,255,255,.13); }
.sidebar-bottom .nav-link { margin-bottom: 0; }
.main { min-height: 100vh; margin-left: 238px; }
.topbar {
  position: sticky; top: 0; z-index: 5; height: 68px;
  display: flex; align-items: center; justify-content: space-between;
  padding: 0 30px; background: var(--surface); border-bottom: 1px solid var(--border);
}
.breadcrumb { color: var(--muted); font-size: 12px; }
.header-page-title { color: var(--text); font-size: 22px; font-weight: 700; letter-spacing: -.4px; }
.profile { display: flex; align-items: center; gap: 10px; }
.avatar { width: 36px; height: 36px; display: grid; place-items: center; border-radius: 50%; background: #FFF4A3; font-size: 18px; }
.profile strong, .profile small { display: block; }
.profile small { color: var(--muted); }
.content { max-width: 1600px; margin: 0 auto; padding: 28px 30px 42px; }
.page-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 22px; }
h1 { margin: 0 0 7px; font-size: 27px; letter-spacing: -.6px; }
h2 { margin: 0 0 14px; font-size: 17px; }
.subtitle { margin: 0; color: var(--muted); line-height: 1.5; }
.card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); }
.panel { margin-bottom: 20px; padding: 20px; }
.panel-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
.button {
  display: inline-flex; align-items: center; justify-content: center; gap: 7px;
  padding: 10px 14px; border: 1px solid transparent; border-radius: 8px;
  font-weight: 600; text-decoration: none; white-space: nowrap;
}
.button-primary { background: var(--orange-dark); color: white; }
.button-primary:hover { background: #087F83; }
.button-secondary { background: white; border-color: #D2E2E1; color: #333; }
.button-danger { background: white; border-color: #ffaaaa; color: var(--red); }
.button-small { padding: 6px 9px; border-radius: 6px; font-size: 12px; }
.stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 16px; margin-bottom: 22px; }
.stat-card { min-height: 100px; display: flex; align-items: center; gap: 14px; padding: 18px; }
.stat-icon { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 12px; background: #fff8cc; color: var(--orange-dark); font-size: 21px; }
.stat-number { font-size: 27px; font-weight: 750; line-height: 1.15; }
.stat-label { margin-top: 5px; font-weight: 650; }
.stat-note { margin-top: 4px; color: var(--muted); font-size: 12px; }
.stat-green .stat-icon { background: var(--green-bg); color: var(--green); }
.stat-yellow .stat-icon { background: var(--yellow-bg); color: var(--yellow); }
.stat-red .stat-icon { background: var(--red-bg); color: var(--red); }
.grid-two { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 20px; }
.overview-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 13px 0; border-bottom: 1px solid #DDEDEC; }
.overview-row:last-child { border-bottom: 0; }
.activity-grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 12px; }
.activity-item { padding: 14px; border: 1px solid var(--border); border-radius: 9px; }
.activity-item small { display: block; margin-bottom: 6px; color: var(--muted); }
.toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 16px; }
.search { position: relative; flex: 1; min-width: 220px; }
.search::before { content: "⌕"; position: absolute; left: 13px; top: 7px; color: #69717b; font-size: 23px; }
.search input { padding-left: 37px; }
input, select, textarea {
  width: 100%; padding: 11px 12px; color: var(--text); background: white;
  border: 1px solid #D2E2E1; border-radius: 8px; outline: none;
}
input:focus, select:focus, textarea:focus { border-color: var(--orange); box-shadow: 0 0 0 3px rgba(223,118,37,.12); }
.toolbar select { width: auto; min-width: 145px; }
.field { display: flex; flex-direction: column; gap: 7px; min-width: 0; }
.field label { color: #444b54; font-size: 12px; font-weight: 650; }
.form-card { max-width: 850px; padding: 24px; }
.form-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 18px; }
.form-grid .full { grid-column: 1 / -1; }
.form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 22px; }
.helper { color: var(--muted); font-size: 12px; line-height: 1.5; }
.table-wrap { overflow: auto; border: 1px solid var(--border); border-radius: 10px; }
table { width: 100%; border-collapse: collapse; background: white; white-space: nowrap; }
th { padding: 12px 14px; color: #626973; background: #EFF8F7; border-bottom: 1px solid var(--border); text-align: left; text-transform: uppercase; letter-spacing: .35px; font-size: 10px; }
td { padding: 12px 14px; border-bottom: 1px solid #DDEDEC; font-size: 13px; }
tbody tr:last-child td { border-bottom: 0; }
tbody tr:hover { background: #f7f9fc; }
.actions { display: flex; align-items: center; gap: 6px; }
.pill { display: inline-flex; align-items: center; padding: 5px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
.pill-green { background: var(--green-bg); color: var(--green); }
.pill-yellow { background: var(--yellow-bg); color: var(--yellow); }
.pill-red { background: var(--red-bg); color: var(--red); }
.pill-gray { background: #DDEDEC; color: #59616b; }
.pill-blue { background: #dbeafe; color: #1d4ed8; }
.meter { width: 80px; height: 6px; margin-top: 5px; overflow: hidden; border-radius: 10px; background: #e1e1e1; }
.meter span { display: block; height: 100%; border-radius: 10px; background: var(--green); }
.meter-low span { background: #FFD400; }.meter-zero span { background: #d9534f; }
.tabs { display: flex; gap: 6px; margin-bottom: 18px; border-bottom: 1px solid var(--border); }
.tab { padding: 12px 17px; border: 0; border-bottom: 3px solid transparent; color: #646b75; background: transparent; font-weight: 650; }
.tab.active { color: var(--orange-dark); border-bottom-color: var(--orange-dark); }
.report-filters { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; margin-bottom: 18px; }
.report-filters .field { min-width: 155px; }.report-filters .field:first-child { flex: 1; }
.report-title { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin: 8px 0 14px; }
.empty { padding: 34px; text-align: center; color: var(--muted); }
.toast { position: fixed; right: 24px; bottom: 24px; z-index: 50; max-width: 360px; padding: 13px 18px; border-radius: 10px; color: white; background: #173b72; box-shadow: var(--shadow); }
.modal-backdrop { position: fixed; inset: 0; z-index: 30; display: grid; place-items: center; padding: 18px; background: rgba(20,15,10,.48); }
.modal { width: 100%; max-width: 650px; max-height: 90vh; overflow: auto; padding: 24px; }
.mobile-menu { display: none; }
@media(max-width:1000px) {
  .sidebar { width: 205px; }.main { margin-left: 205px; }
  .content { padding: 22px 18px; }.stat-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
  .grid-two { grid-template-columns: 1fr; }
}
@media(max-width:680px) {
  .sidebar { width: 250px; transform: translateX(-100%); transition: transform .2s; }
  .sidebar.open { transform: translateX(0); }.main { margin-left: 0; }
  .topbar { padding: 0 16px; }.mobile-menu { display: inline-flex; }
  .content { padding: 18px 12px; }.stat-grid { gap: 9px; grid-template-columns: repeat(2,minmax(0,1fr)); }
  .stat-card { gap: 9px; padding: 12px; }.stat-number { font-size: 22px; }.stat-icon { width: 35px; height: 35px; }
  .page-header { flex-direction: column; }.form-grid { grid-template-columns: 1fr; }.form-grid .full { grid-column: auto; }
  .activity-grid { grid-template-columns: 1fr; }.toolbar select { flex: 1; }.form-card { padding: 16px; }
}
.print-only { display: none; }
@media print {
  .sidebar, .topbar, .no-print, .page-header .button { display: none !important; }
  .main { margin: 0; }.content { padding: 0; }.card { box-shadow: none; border: none; }
  .table-wrap { overflow: visible; } body { background: white; }
  .print-only { display: block; }
}

/* UI refinements: remove decorative metric icons and keep toolbar actions inline */
.stat-icon { display: none !important; }
.stat-card { gap: 0 !important; }
.toolbar .button { flex: 0 0 auto; white-space: nowrap; }
.toolbar .search { min-width: 180px; }
@media (max-width: 760px) { .toolbar .search { flex: 1 1 100%; } .toolbar select { flex: 1 1 140px; } }
  </style>
  @stack('styles')
</head>
<body data-page="@yield('page')">
<div class="layout">
<aside class="sidebar" id="sidebar">
  <div class="brand"><img class="brand-logo" src="{{ asset('images/LogoImages.jpg') }}" alt=""><div class="brand-name">FK KOOP</div><div class="brand-sub">Retail Store Inventory Management System</div></div>
  <div class="nav-label">Main menu</div>
  <a class="nav-link" data-nav-page="dashboard" href="{{ route('dashboard') }}"><span class="nav-icon">⌂</span>Dashboard</a>
  <a class="nav-link" data-nav-page="products" href="{{ route('products.index') }}"><span class="nav-icon">◇</span>Product Management</a>
  <a class="nav-link" data-nav-page="ingredients" href="{{ route('inventory.index') }}"><span class="nav-icon">◈</span>Stock & Inventory</a>
  <a class="nav-link" data-nav-page="movements" href="{{ route('movements.index') }}"><span class="nav-icon">⇄</span>Stock Movements</a>
  <a class="nav-link" data-nav-page="suppliers" href="{{ route('suppliers.index') }}"><span class="nav-icon">♧</span>Supplier Management</a>
  <a class="nav-link" data-nav-page="expiry" href="{{ route('expiry.index') }}"><span class="nav-icon">▦</span>Expiry Date Monitoring &amp; Reports</a>
  <div class="sidebar-bottom">
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="nav-link"><span class="nav-icon">↪</span>Logout</button>
    </form>
  </div>
</aside>
<main class="main">
  <header class="topbar">
    <button class="button button-secondary mobile-menu" id="menuButton" type="button">☰</button>
    <div class="header-page-title">@yield('page-title')</div>
  </header>
  <div class="content">
    @yield('content')
  </div>
</main>
</div>
<div id="toast" class="toast hidden"></div>
<script>
/* Dummy data for this standalone interface */
/* Sample data shared by the demo pages. Replace this with API/database data later. */
(function () {
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  function addDays(days) {
    const date = new Date(today);
    date.setDate(date.getDate() + days);
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
  }

  window.AppData = {
    today,
    addDays,
    products: [
      { id: 1, name: "Bottled Drinking Water 500ml", code: "FKP001", category: "Drinks", price: 1.00, unit: "bottle", qty: 18, min: 24, batch: "WAT-2610", expiry: addDays(120), description: "Mineral drinking water 500ml", available: true },
      { id: 2, name: "Instant Noodles Chicken", code: "FKP002", category: "Instant Food", price: 1.50, unit: "packet", qty: 42, min: 20, batch: "NDL-2610", expiry: addDays(210), description: "Chicken flavour instant noodles", available: true },
      { id: 3, name: "White Bread 400g", code: "FKP003", category: "Bread & Bakery", price: 3.20, unit: "loaf", qty: 7, min: 12, batch: "BRD-1610", expiry: addDays(3), description: "Sliced white bread 400g", available: true },
      { id: 4, name: "Fresh Milk 1L", code: "FKP004", category: "Dairy & Chilled", price: 6.50, unit: "carton", qty: 5, min: 10, batch: "MLK-1510", expiry: addDays(2), description: "Fresh milk 1 litre", available: true },
      { id: 5, name: "Grade A Eggs 10s", code: "FKP005", category: "Dairy & Chilled", price: 7.90, unit: "tray", qty: 0, min: 8, batch: "EGG-1410", expiry: addDays(-2), description: "Grade A chicken eggs, 10 per tray", available: false },
      { id: 6, name: "White Rice 5kg", code: "FKP006", category: "Rice & Dry Goods", price: 18.90, unit: "bag", qty: 16, min: 10, batch: "RIC-2609", expiry: addDays(300), description: "White rice 5kg bag", available: true },
      { id: 7, name: "Chocolate Malt Drink 1kg", code: "FKP007", category: "Drinks", price: 16.90, unit: "tin", qty: 4, min: 6, batch: "MLT-2609", expiry: addDays(90), description: "Chocolate malt drink powder 1kg", available: true },
      { id: 8, name: "Cooking Oil 1kg", code: "FKP008", category: "Cooking Essentials", price: 8.50, unit: "bottle", qty: 11, min: 8, batch: "OIL-2609", expiry: addDays(180), description: "Cooking oil 1kg bottle", available: true },
      { id: 9, name: "Canned Sardines 155g", code: "FKP009", category: "Canned Food", price: 4.20, unit: "can", qty: 26, min: 12, batch: "SRD-2608", expiry: addDays(240), description: "Sardines in tomato sauce 155g", available: true },
      { id: 10, name: "Chocolate Biscuits 200g", code: "FKP010", category: "Snacks", price: 3.80, unit: "packet", qty: 3, min: 10, batch: "BSC-1610", expiry: addDays(150), description: "Chocolate biscuits 200g", available: true },
      { id: 11, name: "Cup Noodles Curry", code: "FKP011", category: "Instant Food", price: 2.80, unit: "cup", qty: 15, min: 10, batch: "CUP-2610", expiry: addDays(200), description: "Curry flavour cup noodles", available: true },
      { id: 12, name: "Yogurt Drink 250ml", code: "FKP012", category: "Dairy & Chilled", price: 2.00, unit: "bottle", qty: 6, min: 10, batch: "YGT-1510", expiry: addDays(5), description: "Chilled yogurt drink 250ml", available: true }
    ],
    suppliers: [
      { id: 1, name: "Kuantan Food Wholesale Sdn. Bhd.", contact: "Nur Aisyah", phone: "09-555 2180", email: "sales@kuantanfood.example", address: "Kawasan Perindustrian Semambu, Kuantan, Pahang", products: ["White Rice 5kg", "Cooking Oil 1kg", "Canned Sardines 155g"], status: "Active" },
      { id: 2, name: "Pantai Timur Fresh Supply", contact: "Mohd Firdaus", phone: "012-670 4412", email: "orders@pantaitimur.example", address: "Jalan Beserah, Kuantan, Pahang", products: ["Fresh Milk 1L", "Grade A Eggs 10s", "Yogurt Drink 250ml"], status: "Active" },
      { id: 3, name: "Campus Daily Goods Trading", contact: "Siti Hajar", phone: "013-882 1904", email: "campusgoods@example", address: "Gambang, Pahang", products: ["Instant Noodles Chicken", "Cup Noodles Curry", "Chocolate Biscuits 200g", "Bottled Drinking Water 500ml"], status: "Active" },
      { id: 4, name: "Roti & Bakeri Timur", contact: "Azlan Ismail", phone: "011-2600 7318", email: "orders@rotitimur.example", address: "Kuantan, Pahang", products: ["White Bread 400g"], status: "Active" }
    ],
    movements: [
      { id: 1, date: addDays(-1), product: "Bottled Drinking Water 500ml", type: "Stock In", qty: 48, note: "Delivery from Campus Daily Goods Trading" },
      { id: 2, date: addDays(-1), product: "White Bread 400g", type: "Stock Out", qty: 5, note: "Daily sales at campus grocery" },
      { id: 3, date: addDays(-2), product: "Fresh Milk 1L", type: "Stock Out", qty: 3, note: "Sold to university students" },
      { id: 4, date: addDays(-2), product: "White Rice 5kg", type: "Stock In", qty: 10, note: "Weekly grocery restock" },
      { id: 5, date: addDays(-3), product: "Chocolate Biscuits 200g", type: "Stock Out", qty: 7, note: "Campus shop sales" }
    ]
  };

  window.AppData.expiryRecords = window.AppData.products.map((product, index) => ({
    id: index + 1,
    productId: product.id,
    batch: product.batch,
    qty: product.qty,
    unit: product.unit,
    expiry: product.expiry
  }));
})();

/* Shared helpers used by the interface scripts. */
(function () {
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  window.$ = $;
  window.$$ = $$;

  function escapeHtml(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
      "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
    })[character]);
  }

  function formatDate(value) {
    return value ? new Date(`${value}T00:00:00`).toLocaleDateString("en-GB") : "—";
  }

  function expiryStatus(record) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const expiry = new Date(`${record.expiry}T00:00:00`);
    const daysLeft = Math.round((expiry - today) / 86400000);
    if (daysLeft < 0) return "Expired";
    if (daysLeft <= 7) return "Expiring Soon";
    return "Normal";
  }

  function statusClass(status) {
    if (status === "Normal" || status === "In Stock" || status === "Active" || status === "Available" || status === "Stock In") return "green";
    if (status === "Expiring Soon" || status === "Low Stock") return "yellow";
    if (status === "Expired" || status === "Out of Stock" || status === "Unavailable" || status === "Stock Out") return "red";
    return "gray";
  }

  function statusPill(status) {
    return `<span class="pill pill-${statusClass(status)}">${escapeHtml(status)}</span>`;
  }

  function showToast(message) {
    let toast = $("#toast");
    if (!toast) {
      toast = document.createElement("div");
      toast.id = "toast";
      toast.className = "toast";
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.classList.remove("hidden");
    window.setTimeout(() => toast.classList.add("hidden"), 2600);
  }

  function pageHeader(title, subtitle, action = "") {
    return `<div class="page-header"><div><h1>${title}</h1><p class="subtitle">${subtitle}</p></div>${action}</div>`;
  }

  function statCard(label, number, icon, tone = "") {
    return `<div class="card stat-card ${tone ? `stat-${tone}` : ""}"><div class="stat-icon">${icon}</div><div><div class="stat-number">${number}</div><div class="stat-label">${label}</div></div></div>`;
  }

  function field(label, name, value = "", type = "text", required = true, extra = "") {
    return `<div class="field"><label>${label}${required ? " *" : ""}</label><input name="${name}" type="${type}" value="${escapeHtml(value)}" ${required ? "required" : ""} ${extra}></div>`;
  }

  function selectField(label, name, options, value = "", required = true) {
    return `<div class="field"><label>${label}${required ? " *" : ""}</label><select name="${name}" ${required ? "required" : ""}>${options.map(option => `<option value="${escapeHtml(option.value)}" ${String(option.value) === String(value) ? "selected" : ""}>${escapeHtml(option.label)}</option>`).join("")}</select></div>`;
  }

  function showModal(title, body, submitLabel, onSubmit) {
    const wrapper = document.createElement("div");
    wrapper.className = "modal-backdrop";
    wrapper.innerHTML = `<section class="card modal"><div class="panel-header"><h2 style="margin:0">${title}</h2><button class="button button-secondary button-small" type="button" data-close>✕</button></div><form data-modal-form>${body}<div class="form-actions"><button type="button" class="button button-secondary" data-close>Cancel</button><button type="submit" class="button button-primary">${submitLabel}</button></div></form></section>`;
    document.body.appendChild(wrapper);

    const close = () => wrapper.remove();
    $$("[data-close]", wrapper).forEach(button => button.addEventListener("click", close));
    wrapper.addEventListener("click", event => { if (event.target === wrapper) close(); });
    $("[data-modal-form]", wrapper).addEventListener("submit", event => {
      event.preventDefault();
      const formData = Object.fromEntries(new FormData(event.currentTarget).entries());
      if (onSubmit(formData) !== false) close();
    });
    return wrapper;
  }

  function confirmDelete(label, onConfirm) {
    showModal("Confirm Deletion", `<p>Are you sure you want to delete <strong>${escapeHtml(label)}</strong>? This action cannot be undone.</p>`, "Delete", () => {
      onConfirm();
      showToast("Record deleted");
    });
    const submit = $(".modal-backdrop .button-primary");
    if (submit) {
      submit.classList.remove("button-primary");
      submit.classList.add("button-danger");
    }
  }

  function bindSharedLayout() {
    const sidebar = $("#sidebar");
    $("#menuButton")?.addEventListener("click", () => sidebar?.classList.toggle("open"));
    $("#logoutButton")?.addEventListener("click", () => { window.location.href = "{{ route('login') }}"; });
    const current = document.body.dataset.page;
    $$("[data-nav-page]").forEach(link => {
      if (link.dataset.navPage === current) link.classList.add("active");
    });
  }

  window.UI = {
    $, $$, escapeHtml, formatDate, expiryStatus, statusPill, showToast,
    pageHeader, statCard, field, selectField, showModal, confirmDelete, bindSharedLayout
  };
  document.addEventListener("DOMContentLoaded", bindSharedLayout);
})();
</script>
@stack('scripts')
</body>
</html>
