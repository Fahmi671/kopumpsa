@extends('layouts.app')

@section('title', 'Expiry Records | FK KOOP')
@section('page', 'expiry')
@section('page-title', 'Expiry Monitoring & Reports')

@push('styles')
<style>.actions form { display: inline-flex; }</style>
@endpush

@section('content')
<div class="stat-grid">
  <div class="card stat-card stat-green"><div><div class="stat-number">{{ $stats['Normal'] }}</div><div class="stat-label">Normal</div></div></div>
  <div class="card stat-card stat-yellow"><div><div class="stat-number">{{ $stats['Expiring Soon'] }}</div><div class="stat-label">Expiring Soon</div></div></div>
  <div class="card stat-card stat-red"><div><div class="stat-number">{{ $stats['Expired'] }}</div><div class="stat-label">Expired</div></div></div>
  <div class="card stat-card"><div><div class="stat-number">{{ $stats['Total'] }}</div><div class="stat-label">Total Records</div></div></div>
</div>

<section class="card panel">
  <div class="tabs">
    <a class="tab active" href="{{ route('expiry.index') }}">Expiry Records</a>
    <a class="tab" href="{{ route('reports.index') }}">Reports</a>
  </div>

  @if (session('status'))
    <p class="helper" style="margin-bottom:14px;color:var(--green)">{{ session('status') }}</p>
  @endif

  <form method="GET" action="{{ route('expiry.index') }}" class="toolbar">
    <div class="search"><input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search product name or batch number..."></div>
    <select name="category_id">
      <option value="">All categories</option>
      @foreach ($categories as $category)
        <option value="{{ $category->category_id }}" @selected(($filters['category_id'] ?? null) == $category->category_id)>{{ $category->category_name }}</option>
      @endforeach
    </select>
    <select name="status">
      <option value="">All status</option>
      @foreach (['Normal', 'Expiring Soon', 'Expired'] as $status)
        <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ $status }}</option>
      @endforeach
    </select>
    <button class="button button-secondary" type="submit">Filter</button>
    <a class="button button-primary" href="{{ route('expiry.create') }}">＋ Add Expiry Record</a>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Batch No.</th><th>Product</th><th>Category</th><th>Quantity</th><th>Expiry Date</th><th>Status</th><th>Action</th></tr>
      </thead>
      <tbody>
        @forelse ($records as $record)
          <tr>
            <td><strong>{{ $record->batch_number }}</strong></td>
            <td>{{ $record->product->product_name }}</td>
            <td>{{ $record->product->category->category_name ?? '—' }}</td>
            <td>{{ $record->quantity }} {{ $record->product->unit }}</td>
            <td>{{ $record->expiry_date->format('d/m/Y') }}</td>
            <td><span class="pill pill-{{ $record->status_color }}">{{ $record->status }}</span></td>
            <td>
              <div class="actions">
                <a class="button button-secondary button-small" href="{{ route('expiry.edit', $record) }}">Edit</a>
                <form method="POST" action="{{ route('expiry.destroy', $record) }}" onsubmit="return confirm('Delete this expiry record?');">
                  @csrf
                  @method('DELETE')
                  <button class="button button-danger button-small" type="submit">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="empty">No expiry records found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
