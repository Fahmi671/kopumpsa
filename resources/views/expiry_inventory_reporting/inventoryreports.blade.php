@extends('layouts.app')

@section('title', 'Inventory Reports | FK KOOP')
@section('page', 'expiry')
@section('page-title', 'Expiry Monitoring & Reports')

@section('content')
<div class="stat-grid" id="reportStats"></div>
<section class="card panel"><div class="tabs"><a class="tab" href="{{ route('expiry.index') }}">Expiry Records</a><a class="tab active" href="{{ route('reports.index') }}">Reports</a></div>
<div class="report-filters"><div class="field"><label>Report type</label><select id="reportType"><option value="all">All Stock & Inventory</option><option value="Normal">Normal Items</option><option value="Expiring Soon">Expiring Soon Items</option><option value="Expired">Expired Items</option></select></div><div class="field"><label>Category</label><select id="reportCategory"><option value="">All categories</option><option>Drinks</option><option>Instant Food</option><option>Bread &amp; Bakery</option><option>Dairy &amp; Chilled</option><option>Rice &amp; Dry Goods</option><option>Cooking Essentials</option><option>Canned Food</option><option>Snacks</option></select></div><div class="field"><label>Expiry date from</label><input type="date" id="dateFrom"></div><div class="field"><label>Expiry date to</label><input type="date" id="dateTo"></div><button class="button button-primary" id="generateReport">Generate Report</button><button class="button button-secondary" id="printReport">Print / Save PDF</button></div>
<div id="reportResult"><div class="empty">Choose a report type, then select <strong>Generate Report</strong>.</div></div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {
  const data=AppData;
  const statuses=data.expiryRecords.map(UI.expiryStatus);
  $("#reportStats").innerHTML=[
    UI.statCard("Normal",statuses.filter(s=>s==="Normal").length,"▣","green"),
    UI.statCard("Expiring Soon",statuses.filter(s=>s==="Expiring Soon").length,"◷","yellow"),
    UI.statCard("Expired",statuses.filter(s=>s==="Expired").length,"⚠","red"),
    UI.statCard("Total Records",data.expiryRecords.length,"▤")
  ].join("");
  function generateReport(){
    const type=$("#reportType").value,category=$("#reportCategory").value,from=$("#dateFrom").value,to=$("#dateTo").value;
    const rows=data.expiryRecords.filter(record=>{
      const product=data.products.find(item=>item.id===record.productId);
      const status=UI.expiryStatus(record);
      return product&&(type==="all"||status===type)&&(!category||product.category===category)&&(!from||record.expiry>=from)&&(!to||record.expiry<=to);
    });
    const reportName=type==="all"?"All Stock & Inventory":type+" Items";
    $("#reportResult").innerHTML=`<div class="report-title"><div><h2>${UI.escapeHtml(reportName)} Report</h2><p class="subtitle">Generated ${new Date().toLocaleDateString("en-GB")} · ${rows.length} records</p></div></div><div class="table-wrap"><table><thead><tr><th>Batch No.</th><th>Product</th><th>Quantity</th><th>Category</th><th>Expiry Date</th><th>Days Left</th><th>Status</th></tr></thead><tbody>${rows.map(record=>{
      const product=data.products.find(item=>item.id===record.productId);
      const days=Math.round((new Date(record.expiry+"T00:00:00")-data.today)/86400000);
      const daysText=days<0?`${Math.abs(days)} days overdue`:days===0?"Today":`${days} days`;
      return `<tr><td>${UI.escapeHtml(record.batch)}</td><td>${UI.escapeHtml(product.name)}</td><td>${record.qty} ${UI.escapeHtml(record.unit)}</td><td>${UI.escapeHtml(product.category)}</td><td>${UI.formatDate(record.expiry)}</td><td>${daysText}</td><td>${UI.statusPill(UI.expiryStatus(record))}</td></tr>`;
    }).join("")||'<tr><td colspan="7" class="empty">No records match these filters.</td></tr>'}</tbody></table></div>`;
  }
  $("#generateReport").addEventListener("click",generateReport);
  $("#printReport").addEventListener("click",()=>window.print());
  generateReport();
});
</script>
@endpush
