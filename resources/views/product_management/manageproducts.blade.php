@extends('layouts.app')

@section('title', 'Products | FK KOOP')
@section('page', 'products')
@section('page-title', 'Products')

@section('content')
<div class="stat-grid" id="productStats"></div>
<section class="card panel"><div class="toolbar"><div class="search"><input id="searchProducts" placeholder="Search product name..."></div><select id="filterProductCategory"><option value="">All categories</option><option>Drinks</option><option>Instant Food</option><option>Bread &amp; Bakery</option><option>Dairy &amp; Chilled</option><option>Rice &amp; Dry Goods</option><option>Cooking Essentials</option><option>Canned Food</option><option>Snacks</option></select><select id="filterProductStatus"><option value="">All status</option><option value="true">Available</option><option value="false">Unavailable</option></select><button class="button button-primary" id="addProduct">＋ New Product</button></div><div id="productsTable"></div></section>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
  const data = AppData;
  const CATEGORIES = ["Drinks","Instant Food","Bread & Bakery","Dairy & Chilled","Rice & Dry Goods","Cooking Essentials","Canned Food","Snacks"];
  const drawStats = () => {
    $("#productStats").innerHTML = [
      UI.statCard("Total Products", data.products.length, "◇"),
      UI.statCard("Available", data.products.filter(p => p.available).length, "✓", "green"),
      UI.statCard("Unavailable", data.products.filter(p => !p.available).length, "−", "yellow"),
      UI.statCard("Categories", new Set(data.products.map(p => p.category)).size, "▤")
    ].join("");
  };
  const drawTable = () => {
    const query = $("#searchProducts").value.toLowerCase();
    const category = $("#filterProductCategory").value;
    const status = $("#filterProductStatus").value;
    const rows = data.products.filter(p => p.name.toLowerCase().includes(query) && (!category || p.category === category) && (!status || String(p.available) === status));
    $("#productsTable").innerHTML = `<div class="table-wrap"><table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Description</th><th>Availability</th><th>Actions</th></tr></thead><tbody>${rows.map(p => `<tr><td><strong>${UI.escapeHtml(p.name)}</strong></td><td>${UI.escapeHtml(p.category)}</td><td>RM ${Number(p.price).toFixed(2)}</td><td>${UI.escapeHtml(p.description)}</td><td>${UI.statusPill(p.available ? "Available" : "Unavailable")}</td><td><div class="actions"><button class="button button-secondary button-small" data-edit="${p.id}">Edit</button><button class="button button-danger button-small" data-delete="${p.id}">Delete</button></div></td></tr>`).join("") || '<tr><td colspan="6" class="empty">No products found.</td></tr>'}</tbody></table></div>`;
  };
  function openForm(product) {
    const isEdit = Boolean(product);
    const body = `<div class="form-grid">${UI.field("Product Name","name",product?.name || "")}${UI.selectField("Category","category",CATEGORIES.map(x=>({value:x,label:x})),product?.category || CATEGORIES[0])}${UI.field("Selling Price (RM)","price",product?.price ?? "","number",true,'min="0" step="0.01"')}${UI.selectField("Availability","available",[{value:"true",label:"Available"},{value:"false",label:"Unavailable"}],String(product?.available ?? true))}<div class="field full"><label>Description</label><textarea name="description" rows="3">${UI.escapeHtml(product?.description || "")}</textarea></div></div>`;
    UI.showModal(isEdit ? "Edit Product" : "Add Product", body, isEdit ? "Update Product" : "Add Product", form => {
      const item = {id: product?.id || Date.now(), name: form.name.trim(), category: form.category, price: Number(form.price), description: form.description, available: form.available === "true"};
      if (product) Object.assign(product, item); else data.products.push(item);
      drawStats(); drawTable(); UI.showToast(isEdit ? "Product updated" : "Product added");
    });
  }
  $("#addProduct").addEventListener("click", () => openForm());
  $("#searchProducts").addEventListener("input", drawTable);
  $("#filterProductCategory").addEventListener("change", drawTable);
  $("#filterProductStatus").addEventListener("change", drawTable);
  $("#productsTable").addEventListener("click", event => {
    const edit = event.target.closest("[data-edit]"), del = event.target.closest("[data-delete]");
    if (edit) openForm(data.products.find(p => p.id === Number(edit.dataset.edit)));
    if (del) {
      const product = data.products.find(p => p.id === Number(del.dataset.delete));
      UI.confirmDelete(product.name, () => { data.products = data.products.filter(p => p.id !== product.id); drawStats(); drawTable(); });
    }
  });
  drawStats(); drawTable();
});
</script>
@endpush
