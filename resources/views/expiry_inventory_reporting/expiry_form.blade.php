@extends('layouts.app')

@section('title', ($record->exists ? 'Edit' : 'Add') . ' Expiry Record | FK KOOP')
@section('page', 'expiry')
@section('page-title', 'Expiry Monitoring & Reports')

@push('styles')
<style>.error { margin-top: 6px; color: var(--red); font-size: 12.5px; }</style>
@endpush

@section('content')
<section class="card panel form-card">
  <div class="panel-header">
    <h2>{{ $record->exists ? 'Edit Expiry Record' : 'Add Expiry Record' }}</h2>
  </div>

  <form method="POST" action="{{ $record->exists ? route('expiry.update', $record) : route('expiry.store') }}"
        onsubmit="this.querySelector('button[type=submit]').disabled = true;">
    @csrf
    @if ($record->exists) @method('PUT') @endif

    <div class="form-grid">
      <div class="field">
        <label>Product *</label>
        <select name="product_id" required>
          <option value="">Select a product</option>
          @foreach ($products as $product)
            <option value="{{ $product->product_id }}" @selected((int) old('product_id', $record->product_id) === $product->product_id)>{{ $product->product_name }}</option>
          @endforeach
        </select>
        @error('product_id')<div class="error">{{ $message }}</div>@enderror
        @if ($products->isEmpty())
          <p class="helper">No products found yet — add a product before creating an expiry record.</p>
        @endif
      </div>

      <div class="field">
        <label>Batch Number *</label>
        <input type="text" name="batch_number" value="{{ old('batch_number', $record->batch_number) }}" required>
        @error('batch_number')<div class="error">{{ $message }}</div>@enderror
      </div>

      <div class="field">
        <label>Quantity *</label>
        <input type="number" name="quantity" min="0" step="1" value="{{ old('quantity', $record->quantity) }}" required>
        @error('quantity')<div class="error">{{ $message }}</div>@enderror
      </div>

      <div class="field">
        <label>Expiry Date *</label>
        <input type="date" name="expiry_date" value="{{ old('expiry_date', optional($record->expiry_date)->format('Y-m-d')) }}" required>
        @error('expiry_date')<div class="error">{{ $message }}</div>@enderror
      </div>
    </div>

    <div class="form-actions">
      <a class="button button-secondary" href="{{ route('expiry.index') }}">Cancel</a>
      <button class="button button-primary" type="submit">{{ $record->exists ? 'Update Record' : 'Save Record' }}</button>
    </div>
  </form>
</section>
@endsection
