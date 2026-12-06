@extends('layouts.app')

@section('title', 'Stock & Inventory | FK KOOP')
@section('page', 'ingredients')
@section('page-title', 'Stock & Inventory')

@section('content')
<div class="stat-grid" id="productStats"></div>
<section class="card panel"><div class="toolbar"><div class="search"><input id="searchStock" placeholder="Search product name..."></div><select id="filterProductCategory"><option value="">All categories</option><option>Drinks</option><option>Instant Food</option><option>Bread &amp; Bakery</option><option>Dairy &amp; Chilled</option><option>Rice &amp; Dry Goods</option><option>Cooking Essentials</option><option>Canned Food</option><option>Snacks</option></select><select id="filterProductStatus"><option value="">All status</option><option>In Stock</option><option>Low Stock</option><option>Out of Stock</option></select><button class="button button-primary" id="addProduct">＋ New Product</button></div><div id="productsTable"></div></section>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
  const data = AppData;
  const CATEGORIES = ["Drinks","Instant Food","Bread & Bakery","Dairy & Chilled","Rice & Dry Goods","Cooking Essentials","Canned Food","Snacks"];
  const UNITS = ["bottle","packet","loaf","carton","tray","bag","tin","can","cup","pcs"];
  const stockStatus = item => item.qty <= 0 ? "Out of Stock" : item.qty <= item.min ? "Low Stock" : "In Stock";
  const drawStats = () => {
    const total = data.products.length;
    const low = data.products.filter(i => i.qty > 0 && i.qty <= i.min).length;
    const out = data.products.filter(i => i.qty <= 0).length;
    $("#productStats").innerHTML = [
      [total, "Total Products"], [low, "Low Stock"], [out, "Out of Stock"]
    ].map(([number, label]) => `<div class="card stat-card"><div><div class="stat-number">${number}</div><div class="stat-label">${label}</div></div></div>`).join("");
  };
  const drawTable = () => {
    drawStats();
    const query = $("#searchStock").value.toLowerCase();
    const category = $("#filterProductCategory").value;
    const status = $("#filterProductStatus").value;
    const rows = data.products.filter(i => i.name.toLowerCase().includes(query) && (!category || i.category === category) && (!status || stockStatus(i) === status));
    $("#productsTable").innerHTML = `<div class="table-wrap"><table><thead><tr><th>Product</th><th>Category</th><th>Stock Level</th><th>Min. Level</th><th>Status</th><th>Actions</th></tr></thead><tbody>${rows.map(i => {
      const percent = Math.max(0, Math.min(100, i.qty / Math.max(i.min * 2, 1) * 100));
      const statusName = stockStatus(i);
      const meterClass = i.qty <= 0 ? "meter-zero" : i.qty <= i.min ? "meter-low" : "";
      return `<tr><td><strong>${UI.escapeHtml(i.name)}</strong></td><td>${UI.escapeHtml(i.category)}</td><td>${i.qty} ${i.unit}<div class="meter ${meterClass}"><span style="width:${percent}%"></span></div></td><td>${i.min} ${i.unit}</td><td>${UI.statusPill(statusName)}</td><td><div class="actions"><button class="button button-secondary button-small" data-edit="${i.id}">Edit</button><button class="button button-danger button-small" data-delete="${i.id}">Delete</button></div></td></tr>`;
    }).join("") || '<tr><td colspan="6" class="empty">No products found.</td></tr>'}</tbody></table></div>`;
  };
  function openForm(item) {
    const isEdit = Boolean(item);
    const body = `<div class="form-grid">${UI.field("Product Name","name",item?.name || "")}${UI.selectField("Category","category",CATEGORIES.map(x=>({value:x,label:x})),item?.category || CATEGORIES[0])}${UI.field("Quantity","qty",item?.qty ?? 0,"number",true,'min="0" step="0.1"')}${UI.selectField("Unit","unit",UNITS.map(x=>({value:x,label:x})),item?.unit || "pcs")}${UI.field("Minimum Stock Level","min",item?.min ?? 0,"number",true,'min="0" step="0.1"')}</div>`;
    UI.showModal(isEdit ? "Edit Product" : "Add Product", body, isEdit ? "Update Product" : "Add Product", form => {
      const updated = {id:item?.id || Date.now(), name:form.name.trim(), category:form.category, qty:Number(form.qty), unit:form.unit, min:Number(form.min), batch:item?.batch || `B${String(data.products.length+1).padStart(3,"0")}`, expiry:item?.expiry || data.addDays(30)};
      if (item) Object.assign(item, updated); else {
        data.products.push(updated);
        data.expiryRecords.push({id:Date.now()+1, productId:updated.id, batch:updated.batch, qty:updated.qty, unit:updated.unit, expiry:updated.expiry});
      }
      drawTable(); UI.showToast(isEdit ? "Product updated" : "Product added");
    });
  }
  $("#addProduct").addEventListener("click", () => openForm());
  $("#searchStock").addEventListener("input", drawTable);
  $("#filterProductCategory").addEventListener("change", drawTable);
  $("#filterProductStatus").addEventListener("change", drawTable);
  $("#productsTable").addEventListener("click", event => {
    const edit=event.target.closest("[data-edit]"), del=event.target.closest("[data-delete]");
    if (edit) openForm(data.products.find(i=>i.id===Number(edit.dataset.edit)));
    if (del) {
      const item=data.products.find(i=>i.id===Number(del.dataset.delete));
      UI.confirmDelete(item.name,()=>{data.products=data.products.filter(i=>i.id!==item.id);data.expiryRecords=data.expiryRecords.filter(r=>r.productId!==item.id);drawTable();});
    }
  });
  drawTable();
});
</script>
@endpush
