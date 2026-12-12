@extends('layouts.app')

@section('title', 'Inventory Reports | FK KOOP')
@section('page', 'expiry')
@section('page-title', 'Expiry Monitoring & Reports')

@push('styles')
<style>
.report-letterhead { display: none; }
.stat-green .stat-number { color: var(--green); }
.stat-yellow .stat-number, .pill-yellow { color: #8a6100; }
.stat-red .stat-number { color: var(--red); }
/* The report prints itself, and browsers drop background colours unless told to keep them. */
.pill { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
@media print {
  .report-letterhead {
    display: block; margin-bottom: 18px; padding-bottom: 14px;
    border-bottom: 2px solid #000; text-align: center;
  }
  .report-letterhead .brand { font: bold 20px Georgia, serif; letter-spacing: .5px; }
  .report-letterhead .tagline { margin-top: 2px; font-size: 12px; color: #444; }
  .report-letterhead .meta { margin-top: 10px; font-size: 11px; color: #222; text-align: left; }
  .report-letterhead .meta div { margin-bottom: 2px; }
  @page { margin: 16mm; }
}
</style>
@endpush

@php
  $reportLabels = ['current_stock' => 'Current Stock', 'low_stock' => 'Low Stock', 'expiry' => 'Expiry'];
  $reportName = $reportCategory === 'expiry'
      ? ($filters['type'] === 'all' ? 'All Stock & Inventory' : $filters['type'] . ' Items')
      : $reportLabels[$reportCategory];
  $categoryName = $categories->firstWhere('category_id', $filters['category_id'] ?? null)?->category_name ?? 'All categories';
@endphp

@section('content')
<div class="stat-grid no-print">
  @if ($reportCategory === 'expiry')
    <div class="card stat-card stat-green"><div><div class="stat-number">{{ $stats['Normal'] }}</div><div class="stat-label">Normal</div></div></div>
    <div class="card stat-card stat-yellow"><div><div class="stat-number">{{ $stats['Expiring Soon'] }}</div><div class="stat-label">Expiring Soon</div></div></div>
    <div class="card stat-card stat-red"><div><div class="stat-number">{{ $stats['Expired'] }}</div><div class="stat-label">Expired</div></div></div>
    <div class="card stat-card"><div><div class="stat-number">{{ $stats['Total'] }}</div><div class="stat-label">Total Records</div></div></div>
  @else
    <div class="card stat-card stat-green"><div><div class="stat-number">{{ $stats['In Stock'] }}</div><div class="stat-label">In Stock</div></div></div>
    <div class="card stat-card stat-yellow"><div><div class="stat-number">{{ $stats['Low Stock'] }}</div><div class="stat-label">Low Stock</div></div></div>
    <div class="card stat-card stat-red"><div><div class="stat-number">{{ $stats['Out of Stock'] }}</div><div class="stat-label">Out of Stock</div></div></div>
    <div class="card stat-card"><div><div class="stat-number">{{ $stats['Total'] }}</div><div class="stat-label">Total Products</div></div></div>
  @endif
</div>

<section class="card panel">
  <div class="tabs no-print">
    <a class="tab" href="{{ route('expiry.index') }}">Expiry Records</a>
    <a class="tab active" href="{{ route('reports.index') }}">Reports</a>
  </div>

  <form method="GET" action="{{ route('reports.index') }}" class="report-filters no-print"
        onsubmit="this.querySelector('button[type=submit]').disabled = true; this.querySelector('button[type=submit]').textContent = 'Generating...';">
    <div class="field">
      <label>Report</label>
      <select name="report">
        <option value="expiry" @selected($reportCategory === 'expiry')>Expiry Report</option>
        <option value="current_stock" @selected($reportCategory === 'current_stock')>Current Stock</option>
        <option value="low_stock" @selected($reportCategory === 'low_stock')>Low Stock</option>
      </select>
    </div>
    @if ($reportCategory === 'expiry')
      <div class="field">
        <label>Status</label>
        <select name="type">
          <option value="all" @selected($filters['type'] === 'all')>All Stock & Inventory</option>
          @foreach (['Normal', 'Expiring Soon', 'Expired'] as $status)
            <option value="{{ $status }}" @selected($filters['type'] === $status)>{{ $status }} Items</option>
          @endforeach
        </select>
      </div>
    @endif
    <div class="field">
      <label>Category</label>
      <select name="category_id">
        <option value="">All categories</option>
        @foreach ($categories as $category)
          <option value="{{ $category->category_id }}" @selected(($filters['category_id'] ?? null) == $category->category_id)>{{ $category->category_name }}</option>
        @endforeach
      </select>
    </div>
    @if ($reportCategory === 'expiry')
      <div class="field">
        <label>Expiry date from</label>
        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
      </div>
      <div class="field">
        <label>Expiry date to</label>
        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
      </div>
    @endif
    <button class="button button-primary" type="submit">Generate Report</button>
  </form>

  @if ($error)
    <p class="helper" style="color:var(--red);margin-bottom:14px">{{ $error }}</p>
  @endif

  <div class="report-letterhead">
    <div class="brand">FK KOOP</div>
    <div class="tagline">Retail Store Inventory Management System &middot; Faculty of Computing, UMPSA</div>
    <div class="meta">
      <div><strong>Report:</strong> {{ $reportName }} Report</div>
      <div><strong>Category:</strong> {{ $categoryName }}</div>
      @if ($reportCategory === 'expiry')
        <div><strong>Expiry date range:</strong> {{ ($filters['date_from'] ?? null) || ($filters['date_to'] ?? null) ? ($filters['date_from'] ?? '…') . ' to ' . ($filters['date_to'] ?? '…') : 'All dates' }}</div>
      @endif
      <div><strong>Generated:</strong> {{ now()->format('d/m/Y H:i') }}</div>
      <div><strong>Total records:</strong> {{ $records->count() }}</div>
    </div>
  </div>

  <div class="report-title no-print">
    <div>
      <h2>{{ $reportName }} Report</h2>
      <p class="subtitle">Generated {{ now()->format('d/m/Y') }} · {{ $records->count() }} records</p>
    </div>
  </div>

  <div class="table-wrap">
    @if ($reportCategory === 'expiry')
      <table>
        <thead>
          <tr><th>Batch No.</th><th>Product</th><th>Quantity</th><th>Category</th><th>Expiry Date</th><th>Days Left</th><th>Status</th></tr>
        </thead>
        <tbody>
          @forelse ($records as $record)
            <tr>
              <td>{{ $record->batch_number }}</td>
              <td>{{ $record->product->product_name }}</td>
              <td>{{ $record->quantity }}</td>
              <td>{{ $record->product->category->category_name ?? '—' }}</td>
              <td>{{ $record->expiry_date->format('d/m/Y') }}</td>
              <td>{{ $record->days_left_label }}</td>
              <td><span class="pill pill-{{ $record->status_color }}">{{ $record->status }}</span></td>
            </tr>
          @empty
            <tr><td colspan="7" class="empty">No records match these filters.</td></tr>
          @endforelse
        </tbody>
      </table>
    @else
      <table>
        <thead>
          <tr><th>Product</th><th>Category</th><th>Current Quantity</th><th>Minimum Level</th><th>Status</th></tr>
        </thead>
        <tbody>
          @forelse ($records as $product)
            @php
              $quantity = $product->current_quantity ?? 0;
              $stockStatus = $quantity <= 0 ? 'Out of Stock' : ($quantity <= $product->minimum_stock_level ? 'Low Stock' : 'In Stock');
              $stockColor = $stockStatus === 'Out of Stock' ? 'red' : ($stockStatus === 'Low Stock' ? 'yellow' : 'green');
            @endphp
            <tr>
              <td>{{ $product->product_name }}</td>
              <td>{{ $product->category->category_name ?? '—' }}</td>
              <td>{{ $quantity }}</td>
              <td>{{ $product->minimum_stock_level }}</td>
              <td><span class="pill pill-{{ $stockColor }}">{{ $stockStatus }}</span></td>
            </tr>
          @empty
            <tr><td colspan="5" class="empty">No products match these filters.</td></tr>
          @endforelse
        </tbody>
      </table>
    @endif
  </div>
</section>

@if ($generated && !$error)
  @push('scripts')
  <script>window.addEventListener('load', () => window.print());</script>
  @endpush
@endif
@endsection
