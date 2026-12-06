@extends('layouts.app')

@section('title', 'Suppliers | FK KOOP')
@section('page', 'suppliers')
@section('page-title', 'Suppliers')

@section('content')
<section class="card panel"><div class="toolbar"><div class="search"><input id="searchSuppliers" placeholder="Search supplier, contact or product..."></div><select id="filterSupplierStatus"><option value="">All status</option><option>Active</option><option>Inactive</option></select><button class="button button-primary" id="addSupplier">＋ Add Supplier</button></div><div id="suppliersTable"></div></section>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
  const data=AppData;
  const drawTable=()=>{
    const query=$("#searchSuppliers").value.toLowerCase(), status=$("#filterSupplierStatus").value;
    const rows=data.suppliers.filter(s=>(s.name+" "+s.contact+" "+s.products.join(" ")).toLowerCase().includes(query)&&(!status||s.status===status));
    $("#suppliersTable").innerHTML=`<div class="table-wrap"><table><thead><tr><th>Supplier Name</th><th>Contact Person</th><th>Phone</th><th>Products Supplied</th><th>Status</th><th>Actions</th></tr></thead><tbody>${rows.map(s=>`<tr><td><button class="button button-secondary button-small" data-view="${s.id}">${UI.escapeHtml(s.name)}</button></td><td>${UI.escapeHtml(s.contact)}</td><td>${UI.escapeHtml(s.phone)}</td><td>${UI.escapeHtml(s.products.join(", "))}</td><td>${UI.statusPill(s.status)}</td><td><div class="actions"><button class="button button-secondary button-small" data-edit="${s.id}">Edit</button><button class="button button-danger button-small" data-delete="${s.id}">Delete</button></div></td></tr>`).join("")||'<tr><td colspan="6" class="empty">No suppliers found.</td></tr>'}</tbody></table></div>`;
  };
  function openForm(supplier){
    const edit=Boolean(supplier);
    const body=`<div class="form-grid">${UI.field("Supplier Name","name",supplier?.name||"")}${UI.field("Contact Person","contact",supplier?.contact||"")}${UI.field("Phone Number","phone",supplier?.phone||"")}${UI.field("Email Address","email",supplier?.email||"","email")}${UI.field("Address","address",supplier?.address||"")}${UI.selectField("Status","status",["Active","Inactive"].map(x=>({value:x,label:x})),supplier?.status||"Active")}<div class="field full"><label>Products Supplied (comma separated)</label><input name="products" value="${UI.escapeHtml(supplier?.products.join(", ")||"")}" placeholder="White Rice 5kg, Cooking Oil 1kg"></div></div>`;
    UI.showModal(edit?"Edit Supplier":"Add New Supplier",body,edit?"Update Supplier":"Add Supplier",form=>{
      const item={id:supplier?.id||Date.now(),name:form.name.trim(),contact:form.contact,phone:form.phone,email:form.email,address:form.address,status:form.status,products:form.products.split(",").map(x=>x.trim()).filter(Boolean)};
      if(supplier)Object.assign(supplier,item);else data.suppliers.push(item);
      drawTable();UI.showToast(edit?"Supplier updated":"Supplier added");
    });
  }
  function viewDetails(supplier){
    const body=`<div class="form-grid"><div><div class="helper">Supplier name</div><strong>${UI.escapeHtml(supplier.name)}</strong></div><div><div class="helper">Status</div>${UI.statusPill(supplier.status)}</div><div><div class="helper">Contact person</div><strong>${UI.escapeHtml(supplier.contact)}</strong></div><div><div class="helper">Phone</div><strong>${UI.escapeHtml(supplier.phone)}</strong></div><div><div class="helper">Email</div><strong>${UI.escapeHtml(supplier.email)}</strong></div><div><div class="helper">Address</div><strong>${UI.escapeHtml(supplier.address)}</strong></div><div class="field full"><label>Products Supplied</label><p>${UI.escapeHtml(supplier.products.join(", ")||"None recorded")}</p></div></div>`;
    UI.showModal("Supplier Details",body,"Close",()=>{});
  }
  $("#addSupplier").addEventListener("click",()=>openForm());
  $("#searchSuppliers").addEventListener("input",drawTable);
  $("#filterSupplierStatus").addEventListener("change",drawTable);
  $("#suppliersTable").addEventListener("click",event=>{
    const edit=event.target.closest("[data-edit]"),del=event.target.closest("[data-delete]"),view=event.target.closest("[data-view]");
    if(edit)openForm(data.suppliers.find(s=>s.id===Number(edit.dataset.edit)));
    if(view)viewDetails(data.suppliers.find(s=>s.id===Number(view.dataset.view)));
    if(del){const supplier=data.suppliers.find(s=>s.id===Number(del.dataset.delete));UI.confirmDelete(supplier.name,()=>{data.suppliers=data.suppliers.filter(s=>s.id!==supplier.id);drawTable();});}
  });
  drawTable();
});
</script>
@endpush
