@extends('layouts.app')

@section('title', 'Expiry Records | FK KOOP')
@section('page', 'expiry')
@section('page-title', 'Expiry Monitoring & Reports')

@section('content')
<div class="stat-grid" id="expiryStats"></div>
<section class="card panel"><div class="tabs"><a class="tab active" href="{{ route('expiry.index') }}">Expiry Records</a><a class="tab" href="{{ route('reports.index') }}">Reports</a></div>
<div class="toolbar"><div class="search"><input id="searchExpiry" placeholder="Search product name or batch number..."></div><select id="filterExpiryCategory"><option value="">All categories</option><option>Drinks</option><option>Instant Food</option><option>Bread &amp; Bakery</option><option>Dairy &amp; Chilled</option><option>Rice &amp; Dry Goods</option><option>Cooking Essentials</option><option>Canned Food</option><option>Snacks</option></select><select id="filterExpiryStatus"><option value="">All status</option><option>Normal</option><option>Expiring Soon</option><option>Expired</option></select><button class="button button-primary" id="addExpiry">＋ Add Expiry Record</button></div>
<div id="expiryTable"></div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
  const data=AppData;
  const drawStats=()=>{
    const statuses=data.expiryRecords.map(UI.expiryStatus);
    $("#expiryStats").innerHTML=[
      UI.statCard("Normal",statuses.filter(s=>s==="Normal").length,"▣","green"),
      UI.statCard("Expiring Soon",statuses.filter(s=>s==="Expiring Soon").length,"◷","yellow"),
      UI.statCard("Expired",statuses.filter(s=>s==="Expired").length,"⚠","red"),
      UI.statCard("Total Records",data.expiryRecords.length,"▤")
    ].join("");
  };
  const drawTable=()=>{
    const query=$("#searchExpiry").value.toLowerCase(),category=$("#filterExpiryCategory").value,status=$("#filterExpiryStatus").value;
    const rows=data.expiryRecords.filter(record=>{
      const product=data.products.find(item=>item.id===record.productId);
      return product&&(product.name+" "+record.batch).toLowerCase().includes(query)&&(!category||product.category===category)&&(!status||UI.expiryStatus(record)===status);
    });
    $("#expiryTable").innerHTML=`<div class="table-wrap"><table><thead><tr><th>Batch No.</th><th>Product</th><th>Category</th><th>Quantity</th><th>Expiry Date</th><th>Status</th><th>Action</th></tr></thead><tbody>${rows.map(record=>{
      const product=data.products.find(item=>item.id===record.productId);
      return `<tr><td><strong>${UI.escapeHtml(record.batch)}</strong></td><td>${UI.escapeHtml(product.name)}</td><td>${UI.escapeHtml(product.category)}</td><td>${record.qty} ${UI.escapeHtml(record.unit)}</td><td>${UI.formatDate(record.expiry)}</td><td>${UI.statusPill(UI.expiryStatus(record))}</td><td><div class="actions"><button class="button button-secondary button-small" data-edit="${record.id}">Edit</button><button class="button button-danger button-small" data-delete="${record.id}">Delete</button></div></td></tr>`;
    }).join("")||'<tr><td colspan="7" class="empty">No expiry records found.</td></tr>'}</tbody></table></div>`;
  };
  function openForm(record){
    const edit=Boolean(record), currentProduct=record?.productId||data.products[0]?.id;
    const body=`<div class="form-grid">${UI.selectField("Product","productId",data.products.map(i=>({value:i.id,label:i.name})),currentProduct)}<div class="field"><label>Batch Number *</label><select name="batch" id="batchNumber" required></select><p class="helper">Batch number is linked to the selected product.</p></div>${UI.field("Expiry Date","expiry",record?.expiry||data.addDays(30),"date")}<div class="field"><label>Expiry Status</label><div id="previewStatus">${UI.statusPill(UI.expiryStatus({expiry:record?.expiry||data.addDays(30)}))}</div><p class="helper">You do not need to enter the status manually.</p></div></div>`;
    const modal=UI.showModal(edit?"Edit Expiry Record":"Add Expiry Record",body,edit?"Update Record":"Save Record",form=>{
      const product=data.products.find(i=>i.id===Number(form.productId));
      if(!product){UI.showToast("Please select a product");return false;}
      const updated={id:record?.id||Date.now(),productId:product.id,batch:form.batch,qty:product.qty,unit:product.unit,expiry:form.expiry};
      if(record)Object.assign(record,updated);else data.expiryRecords.push(updated);
      drawStats();drawTable();UI.showToast(edit?"Expiry record updated":"Expiry record added");
    });
    const productSelect=modal.querySelector('[name="productId"]'),batchSelect=modal.querySelector("#batchNumber"),dateInput=modal.querySelector('[name="expiry"]');
    function refreshBatch(){const product=data.products.find(i=>i.id===Number(productSelect.value));batchSelect.innerHTML=`<option value="${UI.escapeHtml(product?.batch||"")}">${UI.escapeHtml(product?.batch||"No batch")}</option>`;}
    function refreshStatus(){modal.querySelector("#previewStatus").innerHTML=UI.statusPill(UI.expiryStatus({expiry:dateInput.value||data.addDays(30)}));}
    refreshBatch();productSelect.addEventListener("change",refreshBatch);dateInput.addEventListener("change",refreshStatus);
  }
  $("#addExpiry").addEventListener("click",()=>openForm());
  $("#searchExpiry").addEventListener("input",drawTable);$("#filterExpiryCategory").addEventListener("change",drawTable);$("#filterExpiryStatus").addEventListener("change",drawTable);
  $("#expiryTable").addEventListener("click",event=>{
    const edit=event.target.closest("[data-edit]"),del=event.target.closest("[data-delete]");
    if(edit)openForm(data.expiryRecords.find(r=>r.id===Number(edit.dataset.edit)));
    if(del){const record=data.expiryRecords.find(r=>r.id===Number(del.dataset.delete));UI.confirmDelete(record.batch,()=>{data.expiryRecords=data.expiryRecords.filter(r=>r.id!==record.id);drawStats();drawTable();});}
  });
  drawStats();drawTable();
});
</script>
@endpush
