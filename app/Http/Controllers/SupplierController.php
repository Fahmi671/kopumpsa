<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    // Display suppliers and available products
    
    // Display suppliers based on user role
    public function index(): View
    {
        $isAdmin = auth()->user()->role === 'admin';

        if ($isAdmin) {

            // Admin receives complete supplier information
            $suppliers = Supplier::with('products')
                ->orderBy('supplier_name')
                ->get()
                ->map(fn ($supplier) => $this->formatSupplier($supplier));

            $products = Product::orderBy('product_name')
                ->get(['product_id', 'product_name']);

        } else {

            // Staff receives only basic supplier information
            $suppliers = Supplier::orderBy('supplier_name')
                ->get([
                    'supplier_id',
                    'supplier_name',
                    'status'
                ])
                ->map(fn ($supplier) => [
                    'id' => $supplier->supplier_id,
                    'name' => $supplier->supplier_name,
                    'status' => $supplier->status
                ]);

            // Do not send product information to Staff
            $products = collect();

        }

        return view('supplier_management.managesuppliers', [
            'suppliers' => $suppliers,
            'products' => $products,
            'isAdmin' => $isAdmin
        ]);
    }


    // View full supplier details
    public function show(Supplier $supplier): JsonResponse
    {
        // Retrieve supplier information only after
        // the admin role middleware has approved access

        $supplier->load('products');

        return response()->json([
            'success' => true,
            'supplier' => $this->formatSupplier($supplier)
        ]);
    }

    // Add supplier
    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedData($request);

        $supplier = DB::transaction(function () use ($data) {

            $supplier = Supplier::create($data['supplier']);

            $supplier->products()->sync($data['products']);

            return $supplier->load('products');
        });

        return response()->json([
            'message' => 'Supplier added successfully.',
            'supplier' => $this->formatSupplier($supplier)
        ], 201);
    }

    // Update supplier
    public function update(
        Request $request,
        Supplier $supplier
    ): JsonResponse {

        $data = $this->validatedData($request);

        DB::transaction(function () use ($data, $supplier) {

            $supplier->update($data['supplier']);

            // Update selected products
            $supplier->products()->sync($data['products']);

        });

        $supplier->load('products');

        return response()->json([
            'message' => 'Supplier updated successfully.',
            'supplier' => $this->formatSupplier($supplier)
        ]);
    }

    // Delete supplier
    public function destroy(Supplier $supplier): JsonResponse
    {
        DB::transaction(function () use ($supplier) {

            // Remove supplier-product relationships
            $supplier->products()->detach();

            // Delete supplier record
            $supplier->delete();

        });

        return response()->json([
            'message' => 'Supplier deleted successfully.'
        ]);
    }

    // Validate supplier information
    private function validatedData(Request $request): array
    {
        $validated = $request->validate([

            'name' => ['required', 'string', 'max:150'],

            'contact' => ['required', 'string', 'max:120'],

            'phone' => ['required', 'string', 'max:30'],

            'email' => ['nullable', 'email', 'max:150'],

            'address' => ['required', 'string', 'max:500'],

            'status' => ['required', 'in:Active,Inactive'],

            'products' => ['nullable', 'array'],

            'products.*' => [
                'integer',
                'distinct',
                'exists:products,product_id'
            ],

        ]);

        return [

            'supplier' => [

                'supplier_name' => trim($validated['name']),

                'contact_person' => trim($validated['contact']),

                'phone_number' => trim($validated['phone']),

                'email' => !empty($validated['email'])
                    ? trim($validated['email'])
                    : null,

                'address' => trim($validated['address']),

                'status' => $validated['status'],

            ],

            'products' => $validated['products'] ?? [],

        ];
    }

    // Format supplier information for JavaScript
    private function formatSupplier(Supplier $supplier): array
    {
        return [

            'id' => $supplier->supplier_id,

            'name' => $supplier->supplier_name,

            'contact' => $supplier->contact_person,

            'phone' => $supplier->phone_number,

            'email' => $supplier->email,

            'address' => $supplier->address,

            'status' => $supplier->status,

            'products' => $supplier->products
                ->pluck('product_name')
                ->values()
                ->all(),

            'product_ids' => $supplier->products
                ->pluck('product_id')
                ->values()
                ->all(),

        ];
    }
}
