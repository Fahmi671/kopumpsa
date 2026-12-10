@extends('layouts.app')

@section('title', 'Stock & Inventory | FK KOOP')
@section('page', 'ingredients')
@section('page-title', 'Stock & Inventory')

@section('content')
<div class="stat-grid" id="productStats"></div>
<section class="card panel"><div class="toolbar"><div class="search"><input id="searchStock" placeholder="Search product name..."></div><select id="filterProductCategory"><option value="">All categories</option>@foreach ($categories as $category)<option>{{ $category->category_name }}</option>@endforeach</select><select id="filterProductStatus"><option value="">All status</option><option>In Stock</option><option>Low Stock</option><option>Out of Stock</option></select><button class="button button-primary" id="addProduct">＋ New Product</button></div><div id="productsTable"></div></section>
@endsection

@include('stock_inventory_management._stock_helpers')

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
  let products = @json($products);
  const CATEGORIES = @json($categories);
  const UNITS = @json($units);
  const urls = { store: "{{ route('inventory.store') }}", item: id => `{{ url('/inventory') }}/${id}` };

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
    $("#productsTable").innerHTML = `<div class="table-wrap"><table><thead><tr><th>Product</th><th>Category</th><th>Stock Level</th><th>Min. Level</th><th>Status</th><th>Actions</th></tr></thead><tbody>${rows.map(i => {
      const percent = Math.max(0, Math.min(100, i.qty / Math.max(i.min * 2, 1) * 100));
      const meterClass = i.status === "Out of Stock" ? "meter-zero" : i.status === "Low Stock" ? "meter-low" : "";
      return `<tr><td><strong>${UI.escapeHtml(i.name)}</strong></td><td>${UI.escapeHtml(i.category)}</td><td>${i.qty} ${UI.escapeHtml(i.unit)}<div class="meter ${meterClass}"><span style="width:${percent}%"></span></div></td><td>${i.min} ${UI.escapeHtml(i.unit)}</td><td>${UI.statusPill(i.status)}</td><td><div class="actions"><button class="button button-secondary button-small" data-edit="${i.id}">Edit</button><button class="button button-danger button-small" data-delete="${i.id}">Delete</button></div></td></tr>`;
    }).join("") || '<tr><td colspan="6" class="empty">No products found.</td></tr>'}</tbody></table></div>`;
  };

  function openForm(item) {
    const isEdit = Boolean(item);
    const quantityField = isEdit
      ? `<div class="field"><label>Quantity</label><input value="${item.qty}" disabled><div class="helper">Change the quantity in Stock Movements.</div></div>`
      : UI.field("Quantity", "quantity", 0, "number", true, 'min="0" step="1"');
    const body = `<div class="form-grid">${UI.field("Product Name","product_name",item?.name || "")}${UI.selectField("Category","category_id",CATEGORIES.map(x=>({value:x.category_id,label:x.category_name})),item?.category_id || CATEGORIES[0]?.category_id)}${quantityField}${UI.selectField("Unit","unit",UNITS.map(x=>({value:x,label:x})),item?.unit || "unit")}${UI.field("Minimum Stock Level","minimum_stock_level",item?.min ?? 0,"number",true,'min="0" step="1"')}</div>`;
    StockApp.openForm(isEdit ? "Edit Product" : "Add Product", body, isEdit ? "Update Product" : "Add Product", async values => {
      const result = isEdit
        ? await StockApp.request("PUT", urls.item(item.id), values)
        : await StockApp.request("POST", urls.store, values);
      if (result.ok) { products = result.data.products; drawTable(); }
      return result;
    });
  }

  function confirmDelete(item) {
    const wrapper = UI.showModal("Confirm Deletion", `<p>Are you sure you want to delete <strong>${UI.escapeHtml(item.name)}</strong>? This action cannot be undone.</p>`, "Delete", () => {
      StockApp.request("DELETE", urls.item(item.id)).then(result => {
        if (result.ok) { products = result.data.products; drawTable(); wrapper.remove(); UI.showToast(result.data.message); }
        else UI.showToast(result.data.message || "The product could not be deleted.");
      });
      return false;
    });
    wrapper.querySelector(".button-primary")?.classList.replace("button-primary", "button-danger");
  }

  $("#addProduct").addEventListener("click", () => openForm());
  $("#searchStock").addEventListener("input", drawTable);
  $("#filterProductCategory").addEventListener("change", drawTable);
  $("#filterProductStatus").addEventListener("change", drawTable);
  $("#productsTable").addEventListener("click", event => {
    const edit = event.target.closest("[data-edit]"), del = event.target.closest("[data-delete]");
    if (edit) openForm(products.find(i => i.id === Number(edit.dataset.edit)));
    if (del) confirmDelete(products.find(i => i.id === Number(del.dataset.delete)));
  });
  drawTable();
});
</script>
@endpush
