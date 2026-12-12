@extends('layouts.app')

@section('title', 'Stock & Inventory | FK KOOP')
@section('page', 'ingredients')
@section('page-title', 'Stock & Inventory')

@section('content')
<div class="stat-grid" id="productStats"></div>
<section class="card panel"><div class="toolbar"><div class="search"><input id="searchStock" placeholder="Search product name..."></div><select id="filterProductCategory"><option value="">All categories</option>@foreach ($categories as $category)<option>{{ $category->category_name }}</option>@endforeach</select><select id="filterProductStatus"><option value="">All status</option><option>In Stock</option><option>Low Stock</option><option>Out of Stock</option></select></div><div id="productsTable"></div></section>
@endsection

@include('stock_inventory_management._stock_helpers')

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
  let products = @json($products);

  const drawStats = () => {
    const total = products.length;
    const low = products.filter(i => i.status === "Low Stock").length;
    const out = products.filter(i => i.status === "Out of Stock").length;
    $("#productStats").innerHTML = [
      [total, "Total Products"], [low, "Low Stock"], [out, "Out of Stock"]
    ].map(([number, label]) => `<div class="card stat-card"><div><div class="stat-number">${number}</div><div class="stat-label">${label}</div></div></div>`).join("");
  };
  const drawTable = () => {
    drawStats();
    const query = $("#searchStock").value.toLowerCase();
    const category = $("#filterProductCategory").value;
    const status = $("#filterProductStatus").value;
    const rows = products.filter(i => i.name.toLowerCase().includes(query) && (!category || i.category === category) && (!status || i.status === status));
    $("#productsTable").innerHTML = `<div class="table-wrap"><table><thead><tr><th>Product</th><th>Category</th><th>Stock Level</th><th>Min. Level</th><th>Status</th></tr></thead><tbody>${rows.map(i => {
      const percent = Math.max(0, Math.min(100, i.qty / Math.max(i.min * 2, 1) * 100));
      const meterClass = i.status === "Out of Stock" ? "meter-zero" : i.status === "Low Stock" ? "meter-low" : "";
      return `<tr><td><strong>${UI.escapeHtml(i.name)}</strong></td><td>${UI.escapeHtml(i.category)}</td><td>${i.qty} ${UI.escapeHtml(i.unit)}<div class="meter ${meterClass}"><span style="width:${percent}%"></span></div></td><td>${i.min} ${UI.escapeHtml(i.unit)}</td><td>${UI.statusPill(i.status)}</td></tr>`;
    }).join("") || '<tr><td colspan="5" class="empty">No products found.</td></tr>'}</tbody></table></div>`;
  };

  $("#searchStock").addEventListener("input", drawTable);
  $("#filterProductCategory").addEventListener("change", drawTable);
  $("#filterProductStatus").addEventListener("change", drawTable);
  drawTable();
});
</script>
@endpush
