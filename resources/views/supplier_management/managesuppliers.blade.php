
@extends('layouts.app')

@section('title', 'Suppliers | FK KOOP')
@section('page', 'suppliers')
@section('page-title', 'Suppliers')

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

        @if($isAdmin)
            <button class="button button-primary" id="addSupplier">
                ＋ Add Supplier
            </button>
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

    const isAdmin = @json($isAdmin);

    const csrfToken = @json(csrf_token());

    const supplierUrl = @json(url('/suppliers'));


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

        const query = $("#searchSuppliers").value.toLowerCase();

        const status = $("#filterSupplierStatus").value;

        const rows = data.suppliers.filter(s => {

            // Admin can search full supplier information
            // Staff can only search supplier names

            const searchable = isAdmin
                ? (
                    s.name + " " +
                    s.contact + " " +
                    s.phone + " " +
                    s.products.join(" ")
                ).toLowerCase()
                : s.name.toLowerCase();

            return searchable.includes(query) &&
                (!status || s.status === status);

        });


        // Different table columns based on user role

        const tableHeader = isAdmin
            ? `
                <th>Supplier Name</th>
                <th>Contact Person</th>
                <th>Phone</th>
                <th>Products Supplied</th>
                <th>Status</th>
                <th>Actions</th>
            `
            : `
                <th>Supplier Name</th>
                <th>Status</th>
                <th>Actions</th>
            `;


        const tableRows = rows.map(s => {

            if (isAdmin) {

                return `

                    <tr>

                        <td>
                            <button
                                class="button button-secondary button-small"
                                data-view="${s.id}"
                            >
                                ${UI.escapeHtml(s.name)}
                            </button>
                        </td>

                        <td>${UI.escapeHtml(s.contact)}</td>

                        <td>${UI.escapeHtml(s.phone)}</td>

                        <td class="products-cell">
                            ${UI.escapeHtml(s.products.join(", ") || "—")}
                        </td>

                        <td>
                            ${UI.statusPill(s.status)}
                        </td>

                        <td>
                            <div class="actions">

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

                            </div>
                        </td>

                    </tr>

                `;

            }


            // Staff view

            return `

                <tr>

                    <td>
                        ${UI.escapeHtml(s.name)}
                    </td>

                    <td>
                        ${UI.statusPill(s.status)}
                    </td>

                    <td>
                        <button
                            class="button button-secondary button-small"
                            data-view="${s.id}"
                        >
                            View Details
                        </button>
                    </td>

                </tr>

            `;

        }).join("");


        $("#suppliersTable").innerHTML = `

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            ${tableHeader}
                        </tr>
                    </thead>

                    <tbody>

                        ${tableRows || `

                            <tr>
                                <td colspan="${isAdmin ? 6 : 3}" class="empty">
                                    No suppliers found.
                                </td>
                            </tr>

                        `}

                    </tbody>

                </table>

            </div>

        `;

    };



    // ==========================================
    // 4. ADD AND EDIT SUPPLIER FORM
    // ==========================================

    function openForm(supplier = null) {

        const edit = Boolean(supplier);

        const selectedProducts = supplier?.product_ids || [];


        // Create product checkboxes from database

        const productOptions = data.products.map(product => {

            const checked = selectedProducts.includes(
                product.product_id
            ) ? "checked" : "";

            return `

                <label class="supplier-product-option">

                    <input
                        type="checkbox"
                        name="product_${product.product_id}"
                        value="${product.product_id}"
                        ${checked}
                    >

                    ${UI.escapeHtml(product.product_name)}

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

                    <details class="supplier-product-dropdown">

                        <summary>
                            Select products
                        </summary>

                        <div class="supplier-product-list">

                            ${productOptions || `
                                <p class="helper">
                                    No products available. Add products
                                    in Product Management first.
                                </p>
                            `}

                        </div>

                    </details>

                    <small class="helper">
                        You can select more than one product.
                    </small>

                </div>

            </div>

        `;


        UI.showModal(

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

    if (isAdmin) {

        $("#addSupplier").addEventListener("click", () => {

            openForm();

        });

    }


    // ==========================================
    // 7. SEARCH SUPPLIERS
    // ==========================================

    $("#searchSuppliers").addEventListener("input", drawTable);


    // ==========================================
    // 8. FILTER SUPPLIER STATUS
    // ==========================================

    $("#filterSupplierStatus").addEventListener("change", drawTable);


    // ==========================================
    // 9. VIEW, EDIT AND DELETE
    // ==========================================

    $("#suppliersTable").addEventListener("click", event => {

        const edit = event.target.closest("[data-edit]");

        const del = event.target.closest("[data-delete]");

        const view = event.target.closest("[data-view]");


        // VIEW

        if (view) {

            const supplier = data.suppliers.find(
                s => s.id === Number(view.dataset.view)
            );

            if (view) {

                const supplierId = Number(view.dataset.view);

                viewDetails(supplierId);

            }

        }


        // EDIT

        if (edit) {

            const supplier = data.suppliers.find(
                s => s.id === Number(edit.dataset.edit)
            );

            if (supplier) openForm(supplier);

        }


        // DELETE

        if (del) {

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
