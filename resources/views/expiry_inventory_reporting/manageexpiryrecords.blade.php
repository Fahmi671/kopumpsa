@extends('layouts.app')

@section('title', 'Expiry Records | FK KOOP')
@section('page', 'expiry')
@section('page-title', 'Expiry Monitoring & Reports')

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
    <button class="button button-primary" type="button" id="addExpiryRecord">＋ Add Expiry Record</button>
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
            <td>{{ $record->quantity }}</td>
            <td>{{ $record->expiry_date->format('d/m/Y') }}</td>
            <td><span class="pill pill-{{ $record->status_color }}">{{ $record->status }}</span></td>
            <td>
              <div class="actions">
                <button
                  class="button button-secondary button-small"
                  type="button"
                  data-edit-expiry
                  data-id="{{ $record->expiry_id }}"
                  data-product="{{ $record->product->product_name }}"
                  data-batch="{{ $record->batch_number }}"
                  data-quantity="{{ $record->quantity }}"
                  data-expiry="{{ $record->expiry_date->format('Y-m-d') }}"
                >
                  Edit
                </button>
                <button
                  class="button button-danger button-small"
                  type="button"
                  data-delete-expiry
                  data-id="{{ $record->expiry_id }}"
                  data-batch="{{ $record->batch_number }}"
                >
                  Delete
                </button>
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

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", () => {

  const batches = @json($batches);
  const csrfToken = @json(csrf_token());
  const expiryUrl = @json(url('/expiry-records'));

  async function sendRequest(url, method, body = null) {
    const response = await fetch(url, {
      method,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: body ? JSON.stringify(body) : null
    });

    const result = await response.json();

    if (!response.ok) {
      if (result.errors) {
        throw new Error(Object.values(result.errors).flat().join('\n'));
      }
      throw new Error(result.message || 'Something went wrong.');
    }

    return result;
  }

  const readOnly = (label, value) =>
    `<div class="field"><label>${label}</label><input value="${UI.escapeHtml(value)}" data-show="${label}" disabled></div>`;

  /* No record = add (pick a batch that has no record yet). With a record = change its date only. */
  function openForm(record = null) {

    const edit = Boolean(record);

    if (!edit && !batches.length) {
      UI.showToast("No batch is waiting for an expiry date. Record a Stock In first.");
      return;
    }

    const products = [...new Map(batches.map(b => [b.product_id, { value: b.product_id, label: b.product }])).values()];

    const batchFields = edit
      ? `${readOnly("Product", record.product)}${readOnly("Batch Number", record.batch_number)}`
      : `${UI.selectField("Product", "product_id", products, products[0].value)}
         <div class="field"><label>Batch Number *</label><select name="batch_number" required></select></div>`;

    const body = `<div class="form-grid">
      ${batchFields}
      ${readOnly("Quantity", edit ? record.quantity : "")}
      <div></div>
      ${UI.field("Expiry Date", "expiry_date", record?.expiry_date || "", "date")}
      <div class="field"><label>Status</label><div data-status></div></div>
    </div>`;

    const modal = UI.showModal(
      edit ? "Edit Expiry Record" : "Add Expiry Record",
      body,
      edit ? "Update Record" : "Save Record",
      async form => {
        try {
          if (edit) {
            await sendRequest(`${expiryUrl}/${record.id}`, 'PUT', form);
            UI.showToast("Expiry record updated successfully");
          } else {
            await sendRequest(expiryUrl, 'POST', form);
            UI.showToast("Expiry record added successfully");
          }
          window.location.reload();
        } catch (error) {
          UI.showToast(error.message);
          return false;
        }
      }
    );

    const dateInput = modal.querySelector('[name="expiry_date"]');
    const showStatus = () => {
      modal.querySelector('[data-status]').innerHTML = dateInput.value
        ? UI.statusPill(UI.expiryStatus({ expiry: dateInput.value }))
        : "—";
    };
    dateInput.addEventListener("input", showStatus);
    showStatus();

    if (edit) return;

    const productSelect = modal.querySelector('[name="product_id"]');
    const batchSelect = modal.querySelector('[name="batch_number"]');
    const showQuantity = () => {
      const batch = batches.find(b => String(b.product_id) === productSelect.value && b.batch_number === batchSelect.value);
      modal.querySelector('[data-show="Quantity"]').value = batch?.quantity ?? "";
    };
    const showBatches = () => {
      batchSelect.innerHTML = batches
        .filter(b => String(b.product_id) === productSelect.value)
        .map(b => `<option value="${UI.escapeHtml(b.batch_number)}">${UI.escapeHtml(b.batch_number)}</option>`)
        .join("");
      showQuantity();
    };
    productSelect.addEventListener("change", showBatches);
    batchSelect.addEventListener("change", showQuantity);
    showBatches();
  }

  $("#addExpiryRecord")?.addEventListener("click", () => openForm());

  $$("[data-edit-expiry]").forEach(button => {
    button.addEventListener("click", () => {
      openForm({
        id: button.dataset.id,
        product: button.dataset.product,
        batch_number: button.dataset.batch,
        quantity: button.dataset.quantity,
        expiry_date: button.dataset.expiry
      });
    });
  });

  $$("[data-delete-expiry]").forEach(button => {
    button.addEventListener("click", () => {
      UI.confirmDelete(button.dataset.batch, async () => {
        try {
          await sendRequest(`${expiryUrl}/${button.dataset.id}`, 'DELETE');
          window.location.reload();
        } catch (error) {
          UI.showToast(error.message);
        }
      });
    });
  });

});
</script>
@endpush

@endsection
