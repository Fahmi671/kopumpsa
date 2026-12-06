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

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
  const data = AppData;
  $("#filterMovementProduct").innerHTML = '<option value="">All products</option>' + data.products.map(i=>`<option>${UI.escapeHtml(i.name)}</option>`).join("");

  const round = n => Math.round(n * 100) / 100;
  const effect = (type, qty) => type === "Stock In" ? qty : -qty;
  const syncExpiry = item => { const record = data.expiryRecords.find(r => r.productId === item.id); if (record) record.qty = item.qty; };

  const drawTable = () => {
    const product=$("#filterMovementProduct").value, type=$("#filterMovementType").value;
    const rows=data.movements.filter(m=>(!product||m.product===product)&&(!type||m.type===type));
    $("#movementsTable").innerHTML=`<div class="table-wrap"><table><thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Quantity</th><th>Note</th><th>Action</th></tr></thead><tbody>${rows.map(m=>`<tr><td>${UI.formatDate(m.date)}</td><td>${UI.escapeHtml(m.product)}</td><td>${UI.statusPill(m.type)}</td><td>${m.qty}</td><td>${UI.escapeHtml(m.note)}</td><td><button class="button button-secondary button-small" data-edit="${m.id}">Edit</button></td></tr>`).join("")||'<tr><td colspan="6" class="empty">No stock movements found.</td></tr>'}</tbody></table></div>`;
  };

  function openForm(movement) {
    const isEdit = Boolean(movement);
    const body=`<div class="form-grid">${UI.selectField("Product","product",data.products.map(i=>({value:i.name,label:i.name})),movement?.product || "")}${UI.selectField("Movement Type","type",["Stock In","Stock Out"].map(x=>({value:x,label:x})),movement?.type || "Stock In")}${UI.field("Quantity","qty",movement?.qty ?? "","number",true,'min="0.1" step="0.1"')}${UI.field("Date","date",movement?.date || new Date().toISOString().slice(0,10),"date")}<div class="field full"><label>Note</label><input name="note" value="${UI.escapeHtml(movement?.note || "")}" placeholder="Supplier delivery or sold at counter"></div></div>`;
    UI.showModal(isEdit ? "Edit Stock Movement" : "Record Stock Movement",body,isEdit ? "Update Movement" : "Record Movement",form=>{
      const item=data.products.find(i=>i.name===form.product), qty=Number(form.qty);
      if(!item||qty<=0)return false;

      if (!isEdit) {
        if(form.type==="Stock Out"&&qty>item.qty){UI.showToast("Insufficient stock for this stock-out");return false;}
        item.qty = round(item.qty + effect(form.type, qty));
        syncExpiry(item);
        data.movements.unshift({id:Date.now(),date:form.date,product:item.name,type:form.type,qty,note:form.note});
        drawTable();UI.showToast("Stock movement recorded");
        return;
      }

      /* Edit: undo the old movement first, then apply the new one */
      const oldItem = data.products.find(i=>i.name===movement.product);
      const oldAfterUndo = oldItem ? round(oldItem.qty - effect(movement.type, movement.qty)) : 0;
      if (oldItem && oldAfterUndo < 0) { UI.showToast("This change would make the stock of " + oldItem.name + " negative"); return false; }
      const base = (oldItem && oldItem === item) ? oldAfterUndo : item.qty;
      const newQty = round(base + effect(form.type, qty));
      if (newQty < 0) { UI.showToast("Insufficient stock for this stock-out"); return false; }
      if (oldItem) { oldItem.qty = oldAfterUndo; syncExpiry(oldItem); }
      item.qty = newQty; syncExpiry(item);
      Object.assign(movement,{date:form.date,product:item.name,type:form.type,qty,note:form.note});
      drawTable();UI.showToast("Stock movement updated");
    });
  }

  $("#recordMovement").addEventListener("click",()=>openForm());
  $("#filterMovementProduct").addEventListener("change",drawTable);
  $("#filterMovementType").addEventListener("change",drawTable);
  $("#movementsTable").addEventListener("click",event=>{
    const button=event.target.closest("[data-edit]");if(!button)return;
    openForm(data.movements.find(m=>m.id===Number(button.dataset.edit)));
  });
  drawTable();
});
</script>
@endpush
