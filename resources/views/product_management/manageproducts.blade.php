@extends('layouts.app')

@section('title', 'Products | FK KOOP')
@section('page', 'products')
@section('page-title', 'Products')

@push('styles')
<style>
.pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 20px; }
.pager-pages { display: flex; flex-wrap: wrap; gap: 6px; }
.pager-button { display: grid; place-items: center; min-width: 38px; height: 38px; padding: 0 8px; border: 1px solid var(--border); border-radius: 8px; color: inherit; text-decoration: none; font-size: 13px; }
a.pager-button:hover { background: #EFF8F7; }
.pager-button.active { background: var(--orange-dark); border-color: var(--orange-dark); color: white; font-weight: 600; }
.pager-button.disabled { color: #b5bcc4; background: #F4F8F8; }
</style>
@endpush

@section('content')

@if(session('success'))
    <div class="card panel" style="margin-bottom: 15px;">
        <strong style="color: #168044;">
            {{ session('success') }}
        </strong>
    </div>
@endif

@if($errors->any())
    <div class="card panel" style="margin-bottom: 15px;">
        <strong style="color: #c52d2d;">
            Please check the following:
        </strong>

        <ul style="margin-bottom: 0;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif


{{-- Statistics --}}
<div
    class="stat-grid"
    style="grid-template-columns: repeat(4, minmax(0, 1fr));"
>

    <div class="card stat-card">
        <div>
            <div class="stat-number">
                {{ $products->total() }}
            </div>

            <div class="stat-label">
                Total Products
            </div>
        </div>
    </div>


    <div class="card stat-card stat-green">
        <div>
            <div class="stat-number">
                {{ \App\Models\Product::where('is_available', true)->count() }}
            </div>

            <div class="stat-label">
                Available
            </div>
        </div>
    </div>


    <div class="card stat-card stat-yellow">
        <div>
            <div class="stat-number">
                {{ \App\Models\Product::where('is_available', false)->count() }}
            </div>

            <div class="stat-label">
                Unavailable
            </div>
        </div>
    </div>


    <div class="card stat-card">
        <div>
            <div class="stat-number">
                {{ $categories->count() }}
            </div>

            <div class="stat-label">
                Categories
            </div>
        </div>
    </div>

</div>


{{-- Products Table --}}
<section class="card panel">

    <div class="toolbar">

        <div class="search">
            <input
                id="searchProducts"
                type="text"
                placeholder="Search product name..."
            >
        </div>


        <select id="filterProductStatus">
            <option value="">All status</option>
            <option value="1">Available</option>
            <option value="0">Unavailable</option>
        </select>


        <button
            class="button button-primary"
            id="addProduct"
            type="button"
        >
            ＋ New Product
        </button>

    </div>


    <div id="productsTable">

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>PRODUCT</th>
                        <th>CODE</th>
                        <th>CATEGORY</th>
                        <th>PRICE</th>
                        <th>DESCRIPTION</th>
                        <th>AVAILABILITY</th>
                        <th>ACTIONS</th>
                    </tr>
                </thead>


                <tbody>

                    @forelse($products as $product)

                        <tr>

                            <td>
                                <strong>
                                    {{ $product->product_name }}
                                </strong>
                            </td>


                            <td>
                                {{ $product->product_code }}
                            </td>


                            <td>
                                {{ $product->category?->category_name ?? '—' }}
                            </td>


                            <td>
                                RM {{ number_format($product->selling_price, 2) }}
                            </td>


                            <td>
                                {{ $product->description ?? '-' }}
                            </td>


                            <td>
                                @if($product->is_available)

                                    <span class="pill pill-green">
                                        Available
                                    </span>

                                @else

                                    <span class="pill pill-red">
                                        Unavailable
                                    </span>

                                @endif
                            </td>


                            <td>

                                <div class="actions">

                                    <button
                                        class="button button-secondary button-small edit-product"
                                        type="button"
                                        data-id="{{ $product->product_id }}"
                                        data-name="{{ $product->product_name }}"
                                        data-code="{{ $product->product_code }}"
                                        data-category="{{ $product->category_id }}"
                                        data-price="{{ $product->selling_price }}"
                                        data-description="{{ $product->description }}"
                                        data-available="{{ $product->is_available ? 1 : 0 }}"
                                        data-minimum="{{ $product->minimum_stock_level }}"
                                    >
                                        Edit
                                    </button>


                                    <button
                                        class="button button-danger button-small delete-product"
                                        type="button"
                                        data-id="{{ $product->product_id }}"
                                        data-name="{{ $product->product_name }}"
                                    >
                                        Delete
                                    </button>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="empty">
                                No products found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- Pagination --}}
        <div class="pager">

            <span class="helper">
                Showing {{ $products->firstItem() ?? 0 }} to {{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products
            </span>

            <nav class="pager-pages" aria-label="Product pages">

                @if($products->onFirstPage())
                    <span class="pager-button disabled">‹</span>
                @else
                    <a class="pager-button" href="{{ $products->previousPageUrl() }}" aria-label="Previous page">‹</a>
                @endif

                {{-- ponytail: lists every page; add ellipses if the list ever runs to dozens of pages. --}}
                @foreach($products->getUrlRange(1, $products->lastPage()) as $page => $url)
                    @if($page === $products->currentPage())
                        <span class="pager-button active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pager-button" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if($products->hasMorePages())
                    <a class="pager-button" href="{{ $products->nextPageUrl() }}" aria-label="Next page">›</a>
                @else
                    <span class="pager-button disabled">›</span>
                @endif

            </nav>

        </div>

    </div>

</section>

@endsection


@push('scripts')

<script>

document.addEventListener("DOMContentLoaded", () => {


    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    */

    const categories = @json(
        $categories->map(fn($category) => [
            'value' => $category->category_id,
            'label' => $category->category_name
        ])->values()
    );


    /*
    |--------------------------------------------------------------------------
    | Add Product
    |--------------------------------------------------------------------------
    */

    const addButton = document.getElementById('addProduct');

    addButton.addEventListener('click', () => {

        const categoryOptions = categories.map(category => ({
            value: category.value,
            label: category.label
        }));


        const body = `

            <div class="form-grid">

                ${UI.field(
                    "Product Name",
                    "product_name",
                    "",
                    "text",
                    true
                )}

                ${UI.field(
                    "Product Code",
                    "product_code",
                    "",
                    "text",
                    true
                )}

                ${UI.selectField(
                    "Category",
                    "category_id",
                    categoryOptions,
                    categoryOptions.length
                        ? categoryOptions[0].value
                        : ""
                )}

                ${UI.field(
                    "Selling Price (RM)",
                    "selling_price",
                    "",
                    "number",
                    true,
                    'min="0" step="0.01"'
                )}

                ${UI.field(
                    "Minimum Stock Level",
                    "minimum_stock_level",
                    "0",
                    "number",
                    true,
                    'min="0"'
                )}

                ${UI.selectField(
                    "Availability",
                    "is_available",
                    [
                        {
                            value: "1",
                            label: "Available"
                        },
                        {
                            value: "0",
                            label: "Unavailable"
                        }
                    ],
                    "1"
                )}

                <div class="field full">

                    <label>Description</label>

                    <textarea
                        name="description"
                        rows="3"
                    ></textarea>

                </div>

            </div>

        `;


        UI.showModal(
            "Add Product",
            body,
            "Add Product",
            form => {

                fetch("{{ route('products.store') }}", {

                    method: "POST",

                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    },

                    body: JSON.stringify(form)

                })

                .then(async response => {

                    const data = await response.json();

                    if (!response.ok) {

                        console.error(
                            "Laravel validation error:",
                            data
                        );

                        throw data;
                    }

                    return data;

                })

                .then(() => {

                    window.location.reload();

                })

                .catch(error => {

                    console.error(
                        "Product add error:",
                        error
                    );

                    let message = "Unable to add product.";

                    if (error.errors) {

                        const firstError =
                            Object.values(error.errors)[0];

                        if (firstError) {
                            message = firstError[0];
                        }

                    }

                    UI.showToast(message);

                });

                return false;

            }
        );

    });


    /*
    |--------------------------------------------------------------------------
    | Search and Filter
    |--------------------------------------------------------------------------
    */

    const searchInput =
        document.getElementById('searchProducts');

    const statusFilter =
        document.getElementById('filterProductStatus');


    function filterProducts() {

        const search =
            searchInput.value.toLowerCase();

        const status =
            statusFilter.value;


        document
            .querySelectorAll('tbody tr')
            .forEach(row => {

                if (!row.querySelector('td')) {
                    return;
                }


                const productName =
                    row.querySelector('td strong')
                        ?.textContent
                        .toLowerCase() || "";


                const available =
                    row.querySelector('.pill-green')
                        ? "1"
                        : "0";


                const matchesSearch =
                    productName.includes(search);


                const matchesStatus =
                    !status ||
                    available === status;


                row.style.display =
                    matchesSearch && matchesStatus
                        ? ""
                        : "none";

            });

    }


    searchInput.addEventListener(
        'input',
        filterProducts
    );


    statusFilter.addEventListener(
        'change',
        filterProducts
    );


    /*
    |--------------------------------------------------------------------------
    | Edit Product
    |--------------------------------------------------------------------------
    */

    document
        .querySelectorAll('.edit-product')
        .forEach(button => {

            button.addEventListener('click', () => {

                const product = {

                    id: button.dataset.id,

                    name: button.dataset.name,

                    code: button.dataset.code,

                    category_id:
                        button.dataset.category,

                    price:
                        button.dataset.price,

                    description:
                        button.dataset.description,

                    available:
                        button.dataset.available,

                    minimum:
                        button.dataset.minimum

                };


                const categoryOptions =
                    categories.map(category => ({
                        value: category.value,
                        label: category.label
                    }));


                const body = `

                    <div class="form-grid">

                        ${UI.field(
                            "Product Name",
                            "product_name",
                            product.name,
                            "text",
                            true
                        )}

                        ${UI.field(
                            "Product Code",
                            "product_code",
                            product.code,
                            "text",
                            true
                        )}

                        ${UI.selectField(
                            "Category",
                            "category_id",
                            categoryOptions,
                            product.category_id
                        )}

                        ${UI.field(
                            "Selling Price (RM)",
                            "selling_price",
                            product.price,
                            "number",
                            true,
                            'min="0" step="0.01"'
                        )}

                        ${UI.field(
                            "Minimum Stock Level",
                            "minimum_stock_level",
                            product.minimum,
                            "number",
                            true,
                            'min="0"'
                        )}

                        ${UI.selectField(
                            "Availability",
                            "is_available",
                            [
                                {
                                    value: "1",
                                    label: "Available"
                                },
                                {
                                    value: "0",
                                    label: "Unavailable"
                                }
                            ],
                            product.available
                        )}

                        <div class="field full">

                            <label>
                                Description
                            </label>

                            <textarea
                                name="description"
                                rows="3"
                            >${UI.escapeHtml(
                                product.description || ""
                            )}</textarea>

                        </div>

                    </div>

                `;


                UI.showModal(
                    "Edit Product",
                    body,
                    "Update Product",
                    form => {

                        fetch(
                            `/products/${product.id}`,
                            {

                                method: "PUT",

                                headers: {

                                    "Content-Type":
                                        "application/json",

                                    "X-CSRF-TOKEN":
                                        "{{ csrf_token() }}",

                                    "Accept":
                                        "application/json"

                                },

                                body:
                                    JSON.stringify(form)

                            }
                        )

                        .then(async response => {

                            const data =
                                await response.json();

                            if (!response.ok) {

                                console.error(
                                    "Laravel update error:",
                                    data
                                );

                                throw data;
                            }

                            return data;

                        })

                        .then(() => {

                            window.location.reload();

                        })

                        .catch(error => {

                            console.error(
                                "Product update error:",
                                error
                            );

                            let message =
                                "Unable to update product.";

                            if (error.errors) {

                                const firstError =
                                    Object.values(
                                        error.errors
                                    )[0];

                                if (firstError) {
                                    message =
                                        firstError[0];
                                }

                            }

                            UI.showToast(message);

                        });

                        return false;

                    }
                );

            });

        });


    /*
    |--------------------------------------------------------------------------
    | Delete Product
    |--------------------------------------------------------------------------
    */

    document
        .querySelectorAll('.delete-product')
        .forEach(button => {

            button.addEventListener('click', () => {

                const id =
                    button.dataset.id;

                const name =
                    button.dataset.name;


                UI.confirmDelete(
                    name,
                    () => {

                        fetch(
                            `/products/${id}`,
                            {

                                method: "DELETE",

                                headers: {

                                    "X-CSRF-TOKEN":
                                        "{{ csrf_token() }}",

                                    "Accept":
                                        "application/json"

                                }

                            }
                        )

                        .then(async response => {

                            const data =
                                await response.json();

                            if (!response.ok) {

                                console.error(
                                    "Laravel delete error:",
                                    data
                                );

                                throw data;
                            }

                            return data;

                        })

                        .then(() => {

                            window.location.reload();

                        })

                        .catch(error => {

                            console.error(
                                "Product delete error:",
                                error
                            );

                            UI.showToast(
                                "Unable to delete product."
                            );

                        });

                    }
                );

            });

        });

});

</script>

@endpush