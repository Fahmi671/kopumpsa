@extends('layouts.app')

@section('title', 'Stock Movements | FK KOOP')
@section('page', 'movements')
@section('page-title', 'Stock Movements')

@push('styles')
<style>
/* Same width for the Stock In and Stock Out labels */
#movementsTable .pill { min-width: 76px; justify-content: center; }
</style>
@endpush

@section('content')
<section class="card panel"><div class="toolbar"><select id="filterMovementProduct"><option value="">All products</option></select><select id="filterMovementType"><option value="">Stock In &amp; Out</option><option>Stock In</option><option>Stock Out</option></select><button class="button button-primary" id="recordMovement">＋ Record Stock</button></div><div id="movementsTable"></div></section>
@endsection

@include('stock_inventory_management._stock_helpers')

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
  let movements = @json($movements);
  let batches = @json($batches);
  const products = @json($products);
  const urls = { store: "{{ route('movements.store') }}", item: id => `{{ url('/stock-movements') }}/${id}` };

  const drawFilter = () => {
    const names = [...new Set(batches.map(b => b.product))];
    const current = $("#filterMovementProduct").value;
    $("#filterMovementProduct").innerHTML = '<option value="">All products</option>' + names.map(name => `<option>${UI.escapeHtml(name)}</option>`).join("");
    $("#filterMovementProduct").value = current;
  };

  const drawTable = () => {
    const product = $("#filterMovementProduct").value, type = $("#filterMovementType").value;
    const rows = movements.filter(m => (!product || m.product === product) && (!type || m.type === type));
    $("#movementsTable").innerHTML = `<div class="table-wrap"><table><thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Quantity</th><th>Note</th><th>Action</th></tr></thead><tbody>${rows.map(m => `<tr><td>${UI.formatDate(m.date)}</td><td>${UI.escapeHtml(m.product)}<div class="helper">Batch ${UI.escapeHtml(m.batch)}</div></td><td>${UI.statusPill(m.type)}</td><td>${m.qty}</td><td>${UI.escapeHtml(m.note)}</td><td><div class="actions"><button class="button button-secondary button-small" data-edit="${m.id}">Edit</button><button class="button button-danger button-small" data-delete="${m.id}">Delete</button></div></td></tr>`).join("") || '<tr><td colspan="6" class="empty">No stock movements found.</td></tr>'}</tbody></table></div>`;
  };

  function openForm(movement) {
    const isEdit = Boolean(movement);
    const typeField = UI.selectField("Movement Type","movement_type",["Stock In","Stock Out"].map(x=>({value:x,label:x})),movement?.type || "Stock In");
    const rest = `${UI.field("Quantity","quantity",movement?.qty ?? "","number",true,'min="1" step="1"')}${UI.field("Date","movement_date",movement?.date || new Date().toISOString().slice(0,10),"date")}<div class="field full"><label>Note</label><input name="note" value="${UI.escapeHtml(movement?.note || "")}" placeholder="Supplier delivery or sold at counter"></div>`;
    /* Edit: the product and batch stay the same. Record: Stock In needs a batch number and expiry date, Stock Out picks an existing batch. */
    const productFields = isEdit
      ? `<input type="hidden" name="expiry_id" value="${movement.expiry_id}">`
      : `<div data-group="in" style="display:contents">${UI.selectField("Product","product_id",products.map(p => ({value:p.product_id,label:p.name})),products[0]?.product_id)}${UI.field("Batch Number","batch_number","","text",true,'placeholder="e.g. DLY-006" maxlength="255"')}${UI.field("Expiry Date","expiry_date","","date")}</div><div data-group="out" style="display:none">${UI.selectField("Product (Batch)","expiry_id",batches.map(b => ({value:b.expiry_id,label:b.label})),batches[0]?.expiry_id)}</div>`;
    const body = `<div class="form-grid">${typeField}${productFields}${rest}</div>`;
    const wrapper = StockApp.openForm(isEdit ? "Edit Stock Movement" : "Record Stock Movement", body, isEdit ? "Update Movement" : "Record Movement", async values => {
      const result = isEdit
        ? await StockApp.request("PUT", urls.item(movement.id), values)
        : await StockApp.request("POST", urls.store, values);
      if (result.ok) { movements = result.data.movements; batches = result.data.batches; drawFilter(); drawTable(); }
      return result;
    });
    if (!isEdit) {
      const form = wrapper.querySelector("[data-modal-form]");
      const type = form.querySelector('[name="movement_type"]');
      const toggle = () => {
        const stockIn = type.value === "Stock In";
        form.querySelectorAll("[data-group]").forEach(group => {
          const show = (group.dataset.group === "in") === stockIn;
          group.style.display = show ? "contents" : "none";
          group.querySelectorAll("input,select").forEach(input => { input.disabled = !show; });
        });
      };
      type.addEventListener("change", toggle);
      toggle();
    }
  }

  function confirmDelete(movement) {
    const label = `${UI.escapeHtml(movement.type)} of ${movement.qty} for ${UI.escapeHtml(movement.product)}`;
    const wrapper = UI.showModal("Confirm Deletion", `<p>Are you sure you want to delete this record: <strong>${label}</strong>? This action cannot be undone.</p>`, "Delete", () => {
      StockApp.request("DELETE", urls.item(movement.id)).then(result => {
        if (result.ok) {
          movements = result.data.movements; batches = result.data.batches; drawFilter(); drawTable();
          wrapper.remove(); UI.showToast(result.data.message);
        } else {
          wrapper.remove(); UI.showToast(result.data.message || "The record could not be deleted.");
        }
      });
      return false;
    });
    wrapper.querySelector(".button-primary")?.classList.replace("button-primary", "button-danger");
  }

  $("#recordMovement").addEventListener("click", () => openForm());
  $("#filterMovementProduct").addEventListener("change", drawTable);
  $("#filterMovementType").addEventListener("change", drawTable);
  $("#movementsTable").addEventListener("click", event => {
    const edit = event.target.closest("[data-edit]"), del = event.target.closest("[data-delete]");
    if (edit) openForm(movements.find(m => m.id === Number(edit.dataset.edit)));
    if (del) confirmDelete(movements.find(m => m.id === Number(del.dataset.delete)));
  });
  drawFilter();
  drawTable();
});
</script>
@endpush
