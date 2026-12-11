@extends('layouts.app')

@section('title', 'Dashboard | FK KOOP')
@section('page', 'dashboard')
@section('page-title', 'Dashboard')

@section('content')

<div class="stat-grid" id="dashboardStats"></div>


<div class="grid-two">

    <section class="card panel">
        <h2>Stock Overview</h2>
        <div id="stockOverview"></div>
    </section>


    <section class="card panel">
        <h2>Expiry Alert</h2>
        <div id="expiryOverview"></div>
    </section>

</div>


<section class="card panel">

    <div class="panel-header">

        <h2>Recent Activities</h2>

        <span class="helper">
            Latest records
        </span>

    </div>


    <div class="activity-grid" id="recentActivities"></div>

</section>

@endsection


@push('scripts')

<script>

document.addEventListener("DOMContentLoaded", () => {

    const data = window.AppData;


    /*
    |--------------------------------------------------------------------------
    | Latest Product From Database
    |--------------------------------------------------------------------------
    */

    const latestProduct =
        @json(
            optional(
                \App\Models\Product::latest('product_id')->first()
            )->product_name ?? '—'
        );


    /*
    |--------------------------------------------------------------------------
    | Dashboard Statistics
    |--------------------------------------------------------------------------
    */

    const statuses =
        data.expiryRecords.map(UI.expiryStatus);


    const lowStock =
        data.products.filter(
            item => item.qty > 0 && item.qty <= item.min
        ).length;


    const outOfStock =
        data.products.filter(
            item => item.qty <= 0
        ).length;


    $("#dashboardStats").innerHTML = [

        UI.statCard(
            "Products",
            data.products.length,
            "◇"
        ),

        UI.statCard(
            "Stock & Inventory",
            data.products.length,
            "◈"
        ),

        UI.statCard(
            "Suppliers",
            data.suppliers.length,
            "♧"
        ),

        UI.statCard(
            "Expiry Records",
            data.expiryRecords.length,
            "▦",
            "yellow"
        )

    ].join("");


    /*
    |--------------------------------------------------------------------------
    | Stock Overview
    |--------------------------------------------------------------------------
    */

    $("#stockOverview").innerHTML = `

        <div class="overview-row">
            <span>Low Stock</span>
            <strong>${lowStock}</strong>
        </div>

        <div class="overview-row">
            <span>Out of Stock</span>
            <strong>${outOfStock}</strong>
        </div>

        <div class="overview-row">
            <span>Product Records</span>
            <strong>${data.products.length}</strong>
        </div>

    `;


    /*
    |--------------------------------------------------------------------------
    | Expiry Overview
    |--------------------------------------------------------------------------
    */

    $("#expiryOverview").innerHTML = [

        "Normal",
        "Expiring Soon",
        "Expired"

    ].map(status => `

        <div class="overview-row">

            <span>
                ${UI.statusPill(status)}
            </span>

            <strong>
                ${
                    statuses.filter(
                        value => value === status
                    ).length
                }
            </strong>

        </div>

    `).join("");


    /*
    |--------------------------------------------------------------------------
    | Recent Activities
    |--------------------------------------------------------------------------
    */

    $("#recentActivities").innerHTML = [

        [
            "Product Added",
            latestProduct
        ],

        [
            "Stock Updated",
            data.movements[0]?.product || "—"
        ],

        [
            "Supplier Added",
            data.suppliers[0]?.name || "—"
        ]

    ].map(([label, value]) => `

        <div class="activity-item">

            <small>
                ${label}
            </small>

            <strong>
                ${UI.escapeHtml(value)}
            </strong>

        </div>

    `).join("");

});

</script>

@endpush