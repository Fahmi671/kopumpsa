
@extends('layouts.app')

@section('title', 'Suppliers | FK KOOP')
@section('page', 'suppliers')
@section('page-title', 'Suppliers')

@push('styles')
<style>
    #suppliersTable .table-wrap { width: 100%; overflow-x: auto; }
    #suppliersTable .suppliers-table {
        width: 100%; min-width: 900px; table-layout: fixed; border-collapse: collapse;
    }
    #suppliersTable .suppliers-table th,
    #suppliersTable .suppliers-table td {
        box-sizing: border-box; overflow: hidden; vertical-align: middle;
    }
    #suppliersTable .supplier-name-cell { overflow: hidden; }
    #suppliersTable .supplier-name-cell .supplier-name-button {
        display: block; width: 100%; max-width: 100%; min-width: 0;
        overflow: hidden; white-space: nowrap; text-overflow: ellipsis;
        text-align: left;
    }
    #suppliersTable .products-cell { overflow: hidden; }
    #suppliersTable .products-cell-text {
        display: block; width: 100%; overflow: hidden;
        white-space: nowrap; text-overflow: ellipsis;
    }
    #suppliersTable .suppliers-pagination {
        display: flex; align-items: center; justify-content: space-between;
        gap: 12px; flex-wrap: wrap; padding: 14px 2px 2px;
    }
    #suppliersTable .suppliers-pagination-controls {
        display: flex; align-items: center; gap: 10px;
    }
    .supplier-product-picker { width: 100%; min-width: 0; }
    .supplier-product-picker > input[type="search"] {
        display: block; width: 100%; max-width: 100%; box-sizing: border-box;
    }
    .supplier-product-list {
        display: block; width: 100%; max-height: 260px; overflow-y: auto;
        overflow-x: hidden; box-sizing: border-box;
        border: 1px solid #d8e1e1; border-radius: 8px;
        padding: 6px 10px; margin-top: 10px;
    }
    .supplier-product-list .supplier-product-option {
        display: grid !important;
        grid-template-columns: 18px minmax(0, 1fr) !important;
        align-items: center !important; justify-content: start !important;
        column-gap: 10px !important; width: 100% !important;
        min-width: 0 !important; box-sizing: border-box;
        padding: 9px 4px !important; margin: 0 !important;
        text-align: left !important; cursor: pointer;
        border-bottom: 1px solid #edf0f0;
    }
    .supplier-product-list .supplier-product-option:last-child { border-bottom: 0; }
    .supplier-product-list .supplier-product-option.is-hidden { display: none !important; }
    .supplier-product-list .supplier-product-option input[type="checkbox"] {
        display: block !important; width: 16px !important; height: 16px !important;
        min-width: 16px !important; margin: 0 !important;
        justify-self: start !important; align-self: center !important;
    }
    .supplier-product-list .supplier-product-option span {
        display: block !important; min-width: 0 !important;
        width: 100% !important; overflow-wrap: anywhere;
        white-space: normal !important; text-align: left !important;
        justify-self: stretch !important;
    }
    .supplier-product-tools {
        display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-top: 10px;
    }
    .supplier-product-tools #supplierProductCount { margin-left: 2px; }
</style>
@endpush

@section('content')

<section class="card panel">

    <div class="toolbar">

        <div class="search">
            <input
                id="searchSuppliers"
                placeholder="Search supplier, contact or product..."
            >
        </div>

        <select id="filterSupplierStatus">
            <option value="">All status</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
        </select>

        @if ($canManageSuppliers)
            <button class="button button-primary" id="addSupplier">
                ＋ Add Supplier
            </button>
        @else
            <span class="helper">Staff access: supplier list only.</span>
        @endif

    </div>

    <div id="suppliersTable"></div>

</section>

@endsection


@push('scripts')

<script>

document.addEventListener("DOMContentLoaded", () => {

    // ==========================================
    // 1. DATABASE DATA
    // ==========================================

    const data = {
        suppliers: @json($suppliers),
        products: @json($products)
    };

    const csrfToken = @json(csrf_token());

    const supplierUrl = @json(url('/suppliers'));
    const loginUrl = @json(route('login'));
    const canManageSuppliers = @json($canManageSuppliers);

    // Revalidate a supplier page restored from the browser's Back/Forward cache.
    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    });

    function handleExpiredSession(response) {
        if (response.status === 401) {
            window.location.replace(loginUrl);
            return true;
        }

        // An expired session/CSRF token requires a fresh page, not a repeated write.
        if (response.status === 419) {
            window.location.reload();
            return true;
        }

        return false;
    }

    let currentPage = 1;
    const suppliersPerPage = 10;


    // ==========================================
    // 2. SEND REQUEST TO CONTROLLER
    // ==========================================

    async function sendRequest(url, method, body = null) {

        const response = await fetch(url, {

            method: method,

            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },

            body: body ? JSON.stringify(body) : null

        });

        if (handleExpiredSession(response)) {
            throw new Error('Your session has expired. Please sign in again if required.');
        }

        const result = await response.json();

        if (!response.ok) {

            if (result.errors) {
                throw new Error(
                    Object.values(result.errors).flat().join('\n')
                );
            }

            throw new Error(
                result.message || 'Something went wrong.'
            );

        }

        return result;
    }


    // ==========================================
    // 3. DISPLAY SUPPLIER TABLE
    // ==========================================

    const drawTable = () => {

        const query = $("#searchSuppliers").value.toLowerCase().trim();

        const status = $("#filterSupplierStatus").value;

        const filteredRows = data.suppliers.filter(s => {

            const searchable = (
                s.name + " " +
                s.contact + " " +
                s.phone + " " +
                (s.products || []).join(" ")
            ).toLowerCase();

            return searchable.includes(query) &&
                (!status || s.status === status);

        });

        const totalPages = Math.max(1, Math.ceil(filteredRows.length / suppliersPerPage));
        currentPage = Math.min(currentPage, totalPages);

        const startIndex = (currentPage - 1) * suppliersPerPage;
        const rows = filteredRows.slice(startIndex, startIndex + suppliersPerPage);


        const tableHeader = `
            <th>Supplier Name</th>
            <th>Contact Person</th>
            <th>Phone</th>
            <th>Products Supplied</th>
            <th>Status</th>
            <th>Actions</th>
        `;


        const tableRows = rows.map(s => {

            const productNames = (s.products || []).join(", ") || "—";

            return `

                <tr>

                    <td class="supplier-name-cell">
                        <button
                            class="button button-secondary button-small supplier-name-button"
                            type="button"
                            data-view="${s.id}"
                            title="${UI.escapeHtml(s.name)}"
                        >
                            ${UI.escapeHtml(s.name)}
                        </button>
                    </td>

                    <td>${UI.escapeHtml(s.contact || "—")}</td>

                    <td>${UI.escapeHtml(s.phone || "—")}</td>

                    <td class="products-cell" title="${UI.escapeHtml(productNames)}">
                        <span class="products-cell-text">${UI.escapeHtml(productNames)}</span>
                    </td>

                    <td>
                        ${UI.statusPill(s.status)}
                    </td>

                    <td>
                        ${canManageSuppliers ? `<div class="actions">

                            <button
                                class="button button-secondary button-small"
                                data-edit="${s.id}"
                            >
                                Edit
                            </button>

                            <button
                                class="button button-danger button-small"
                                data-delete="${s.id}"
                            >
                                Delete
                            </button>

                        </div>` : '<span class="helper">View only</span>'}
                    </td>

                </tr>

            `;

        }).join("");


        const pagination = filteredRows.length > 0 ? `
            <div class="suppliers-pagination">
                <span class="helper">
                    Showing ${startIndex + 1}–${Math.min(startIndex + suppliersPerPage, filteredRows.length)}
                    of ${filteredRows.length} suppliers
                </span>
                <div class="suppliers-pagination-controls">
                    <button type="button" class="button button-secondary button-small"
                        id="suppliersPrevPage" ${currentPage === 1 ? "disabled" : ""}>Previous</button>
                    <span class="helper">Page ${currentPage} of ${totalPages}</span>
                    <button type="button" class="button button-secondary button-small"
                        id="suppliersNextPage" ${currentPage === totalPages ? "disabled" : ""}>Next</button>
                </div>
            </div>
        ` : "";


        $("#suppliersTable").innerHTML = `

            <div class="table-wrap">

                <table class="suppliers-table">

                    <colgroup>
                        <col style="width: 16%">
                        <col style="width: 15%">
                        <col style="width: 12%">
                        <col style="width: 27%">
                        <col style="width: 10%">
                        <col style="width: 20%">
                    </colgroup>

                    <thead>
                        <tr>
                            ${tableHeader}
                        </tr>
                    </thead>

                    <tbody>

                        ${tableRows || `

                            <tr>
                                <td colspan="6" class="empty">
                                    No suppliers found.
                                </td>
                            </tr>

                        `}

                    </tbody>

                </table>

            </div>

            ${pagination}

        `;

        const previousButton = $("#suppliersPrevPage");
        const nextButton = $("#suppliersNextPage");

        if (previousButton) {
            previousButton.addEventListener("click", () => {
                if (currentPage > 1) { currentPage--; drawTable(); }
            });
        }

        if (nextButton) {
            nextButton.addEventListener("click", () => {
                if (currentPage < totalPages) { currentPage++; drawTable(); }
            });
        }

    };



    // ==========================================
    // 4. ADD AND EDIT SUPPLIER FORM
    // ==========================================

    function updateSelectedProductCount() {

        const countElement = document.getElementById("supplierProductCount");

        if (!countElement) return;

        const selectedCount = document.querySelectorAll(
            "#supplierProductList .supplier-product-checkbox:checked"
        ).length;

        countElement.textContent = `${selectedCount} products selected`;

    }

    function openForm(supplier = null) {

        if (!canManageSuppliers) return;

        const edit = Boolean(supplier);

        const selectedProducts = supplier?.product_ids || [];


        // Searchable product options with bulk selection for matching products.

        const productOptions = data.products.map(product => {

            const checked = selectedProducts.includes(
                Number(product.product_id)
            ) ? "checked" : "";

            return `

                <label
                    class="supplier-product-option"
                    data-product-search="${UI.escapeHtml(product.product_name.toLowerCase())}"
                >

                    <input
                        type="checkbox"
                        class="supplier-product-checkbox"
                        name="product_${product.product_id}"
                        value="${product.product_id}"
                        ${checked}
                    >

                    <span>${UI.escapeHtml(product.product_name)}</span>

                </label>

            `;

        }).join("");


        const body = `

            <div class="form-grid">

                ${UI.field(
                    "Supplier Name",
                    "name",
                    supplier?.name || ""
                )}

                ${UI.field(
                    "Contact Person",
                    "contact",
                    supplier?.contact || ""
                )}

                ${UI.field(
                    "Phone Number",
                    "phone",
                    supplier?.phone || ""
                )}

                ${UI.field(
                    "Email Address",
                    "email",
                    supplier?.email || "",
                    "email"
                )}

                ${UI.field(
                    "Address",
                    "address",
                    supplier?.address || ""
                )}

                ${UI.selectField(
                    "Status",
                    "status",
                    ["Active", "Inactive"].map(x => ({
                        value: x,
                        label: x
                    })),
                    supplier?.status || "Active"
                )}

                <div class="field full">

                    <label>Products Supplied</label>

                    <div class="supplier-product-picker">

                        <input
                            type="search"
                            id="supplierProductSearch"
                            placeholder="Search products by name..."
                            autocomplete="off"
                        >

                        <div class="supplier-product-tools">
                            <button type="button" class="button button-secondary button-small"
                                id="selectMatchingProducts">Select all matching</button>
                            <button type="button" class="button button-secondary button-small"
                                id="clearSupplierProducts">Clear selection</button>
                            <small class="helper" id="supplierProductCount">${selectedProducts.length} products selected</small>
                        </div>

                        <div class="supplier-product-list" id="supplierProductList">

                            ${productOptions || `
                                <p class="helper">
                                    No products available. Add products in Product Management first.
                                </p>
                            `}

                        </div>

                    </div>

                    <small class="helper">
                        Search for a product to narrow the list. You can select all products shown by your search.
                    </small>

                </div>

            </div>

        `;


        const wrapper = UI.showModal(

            edit ? "Edit Supplier" : "Add New Supplier",

            body,

            edit ? "Update Supplier" : "Add Supplier",

            async form => {

                // Get selected product IDs from checkboxes

                const productIds = Object.entries(form)

                    .filter(([key, value]) => {

                        return key.startsWith("product_") &&
                            value !== false &&
                            value !== null &&
                            value !== "";

                    })

                    .map(([key, value]) => {

                        return Number(value);

                    })
                    .filter(id => Number.isInteger(id) && id > 0);


                // Prepare supplier information

                const item = {

                    name: form.name.trim(),

                    contact: form.contact.trim(),

                    phone: form.phone.trim(),

                    email: form.email.trim(),

                    address: form.address.trim(),

                    status: form.status,

                    products: productIds

                };


                try {

                    if (supplier) {

                        // Confirm before overwriting an existing supplier's details
                        const confirmed = window.confirm(
                            `Are you sure you want to update the details for "${supplier.name}"?`
                        );

                        if (!confirmed) return false;

                        // UPDATE SUPPLIER

                        const result = await sendRequest(

                            `${supplierUrl}/${supplier.id}`,

                            'PUT',

                            item

                        );

                        const index = data.suppliers.findIndex(

                            s => s.id === supplier.id

                        );

                        data.suppliers[index] = result.supplier;

                        UI.showToast(
                            "Supplier updated successfully"
                        );

                    } else {

                        // ADD SUPPLIER

                        const result = await sendRequest(

                            supplierUrl,

                            'POST',

                            item

                        );

                        data.suppliers.push(result.supplier);

                        UI.showToast(
                            "Supplier added successfully"
                        );

                    }

                    drawTable();

                } catch (error) {

                    UI.showToast(error.message);

                }

            }

        );

        // Product picker search and bulk selection, scoped to this modal instance.

        wrapper.querySelector("#supplierProductSearch")?.addEventListener("input", event => {

            const searchTerm = event.target.value.toLowerCase().trim();

            wrapper.querySelectorAll("#supplierProductList .supplier-product-option")
                .forEach(option => {
                    const productName = option.dataset.productSearch || "";
                    option.classList.toggle("is-hidden", !productName.includes(searchTerm));
                });

        });

        wrapper.querySelector("#selectMatchingProducts")?.addEventListener("click", () => {

            const searchInput = wrapper.querySelector("#supplierProductSearch");
            const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : "";

            if (!searchTerm) {
                UI.showToast("Please search for a product first before selecting matching products.");
                return;
            }

            wrapper.querySelectorAll("#supplierProductList .supplier-product-option")
                .forEach(option => {
                    if (!option.classList.contains("is-hidden")) {
                        const checkbox = option.querySelector(".supplier-product-checkbox");
                        if (checkbox) checkbox.checked = true;
                    }
                });

            updateSelectedProductCount();

        });

        wrapper.querySelector("#clearSupplierProducts")?.addEventListener("click", () => {

            wrapper.querySelectorAll("#supplierProductList .supplier-product-checkbox")
                .forEach(checkbox => { checkbox.checked = false; });

            updateSelectedProductCount();

        });

        wrapper.querySelectorAll(".supplier-product-checkbox").forEach(checkbox => {
            checkbox.addEventListener("change", updateSelectedProductCount);
        });

    }



    // ==========================================
    // 5. VIEW SUPPLIER DETAILS (SECURE)
    // ==========================================

    async function viewDetails(supplierId) {

        try {

            // Request supplier details from Laravel
            const response = await fetch(
                `${supplierUrl}/${supplierId}/details`,
                {
                    method: 'GET',

                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            if (handleExpiredSession(response)) return;

            const result = await response.json();

            // Check whether access is denied
            if (response.status === 403) {

                UI.showToast(
                    result.message ||
                    'Access denied. You are not authorised to view supplier details.'
                );

                return;
            }

            // Check other errors
            if (!response.ok) {

                UI.showToast(
                    result.message ||
                    'Unable to retrieve supplier details.'
                );

                return;
            }

            // Get supplier information from server
            const supplier = result.supplier;

            const body = `

                <div class="form-grid">

                    <div>
                        <div class="helper">Supplier Name</div>
                        <strong>${UI.escapeHtml(supplier.name)}</strong>
                    </div>

                    <div>
                        <div class="helper">Status</div>
                        ${UI.statusPill(supplier.status)}
                    </div>

                    <div>
                        <div class="helper">Contact Person</div>
                        <strong>${UI.escapeHtml(supplier.contact)}</strong>
                    </div>

                    <div>
                        <div class="helper">Phone</div>
                        <strong>${UI.escapeHtml(supplier.phone)}</strong>
                    </div>

                    <div>
                        <div class="helper">Email</div>
                        <strong>${UI.escapeHtml(supplier.email || "—")}</strong>
                    </div>

                    <div>
                        <div class="helper">Address</div>
                        <strong>${UI.escapeHtml(supplier.address)}</strong>
                    </div>

                    <div class="field full">

                        <label>Products Supplied</label>

                        <p>
                            ${UI.escapeHtml(
                                supplier.products.join(", ") || "None recorded"
                            )}
                        </p>

                    </div>

                </div>

            `;

            UI.showModal(
                "Supplier Details",
                body,
                "Close",
                () => {}
            );

        } catch (error) {

            console.error(error);

            UI.showToast(
                "An error occurred while retrieving supplier details."
            );

        }

    }



    // ==========================================
    // 6. ADD SUPPLIER BUTTON
    // ==========================================

    $("#addSupplier")?.addEventListener("click", () => {

        openForm();

    });


    // ==========================================
    // 7. SEARCH SUPPLIERS
    // ==========================================

    $("#searchSuppliers").addEventListener("input", () => {
        currentPage = 1;
        drawTable();
    });


    // ==========================================
    // 8. FILTER SUPPLIER STATUS
    // ==========================================

    $("#filterSupplierStatus").addEventListener("change", () => {
        currentPage = 1;
        drawTable();
    });


    // ==========================================
    // 9. VIEW, EDIT AND DELETE
    // ==========================================

    $("#suppliersTable").addEventListener("click", event => {

        const edit = event.target.closest("[data-edit]");

        const del = event.target.closest("[data-delete]");

        const view = event.target.closest("[data-view]");


        // VIEW

        if (view) {

            const supplierId = Number(view.dataset.view);

            viewDetails(supplierId);

        }


        // EDIT

        if (edit && canManageSuppliers) {

            const supplier = data.suppliers.find(
                s => s.id === Number(edit.dataset.edit)
            );

            if (supplier) openForm(supplier);

        }


        // DELETE

        if (del && canManageSuppliers) {

            const supplier = data.suppliers.find(
                s => s.id === Number(del.dataset.delete)
            );

            if (!supplier) return;


            UI.confirmDelete(supplier.name, async () => {

                try {

                    await sendRequest(
                        `${supplierUrl}/${supplier.id}`,
                        'DELETE'
                    );

                    data.suppliers = data.suppliers.filter(
                        s => s.id !== supplier.id
                    );

                    drawTable();

                    UI.showToast(
                        "Supplier deleted successfully"
                    );

                } catch (error) {

                    UI.showToast(error.message);

                }

            });

        }

    });


    // ==========================================
    // 10. INITIAL DISPLAY
    // ==========================================

    drawTable();

});

</script>

@endpush
