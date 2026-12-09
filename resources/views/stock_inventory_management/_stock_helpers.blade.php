@push('styles')
<style>
.field-error { color: var(--red); font-size: 12px; line-height: 1.3; }
.field.invalid input, .field.invalid select { border-color: var(--red); }
</style>
@endpush

@push('scripts')
<script>
/* Shared helpers for the Stock and Inventory pages: server requests and messages next to the field. */
window.StockApp = (function () {
  const csrf = "{{ csrf_token() }}";
  const loginUrl = "{{ route('login') }}";

  async function request(method, url, body) {
    let response;
    try {
      response = await fetch(url, {
        method,
        headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest" },
        body: body ? JSON.stringify(body) : undefined
      });
    } catch (error) {
      return { ok: false, data: { message: "Cannot reach the server. Please try again." } };
    }
    /* Session ended: send the staff member back to the Login page */
    if (response.status === 401 || response.status === 419) { window.location.href = loginUrl; return { ok: false, data: {} }; }
    let data = {};
    try { data = await response.json(); } catch (error) {}
    return { ok: response.ok, data };
  }

  function clearErrors(form) {
    form.querySelectorAll(".field-error").forEach(item => item.remove());
    form.querySelectorAll(".field.invalid").forEach(item => item.classList.remove("invalid"));
  }

  function showErrors(form, errors, fallback) {
    clearErrors(form);
    let first = null;
    Object.entries(errors || {}).forEach(([name, messages]) => {
      const input = form.querySelector(`[name="${name}"]`);
      const message = [].concat(messages)[0];
      if (!input) { UI.showToast(message); return; }
      const field = input.closest(".field");
      field.classList.add("invalid");
      const note = document.createElement("div");
      note.className = "field-error";
      note.textContent = message;
      field.appendChild(note);
      first = first || input;
    });
    if (first) first.focus(); else if (fallback) UI.showToast(fallback);
  }

  /* Opens a modal form that is checked by the server and keeps the typed values when there is an error */
  function openForm(title, body, submitLabel, send) {
    const wrapper = UI.showModal(title, body, submitLabel, values => {
      const form = wrapper.querySelector("[data-modal-form]");
      const button = form.querySelector("[type=submit]");
      button.disabled = true;
      send(values).then(result => {
        button.disabled = false;
        if (result.ok) { wrapper.remove(); UI.showToast(result.data.message); }
        else showErrors(form, result.data.errors, result.data.message);
      });
      return false;
    });
    wrapper.querySelector("[data-modal-form]").noValidate = true;
    return wrapper;
  }

  return { request, openForm, showErrors, clearErrors };
})();
</script>
@endpush
