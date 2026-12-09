<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDF;

class ProductController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('name')->pluck('name', 'id');

        return view('products.index', compact('categories'));
    }

    public function data()
    {
        $products = Product::query()
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->select('products.*', 'categories.name as category_name')
            ->orderByDesc('products.id');

        return datatables()
            ->eloquent($products)
            ->addIndexColumn()
            ->addColumn('select_all', function (Product $product) {
                return '<input type="checkbox" class="row-checkbox" name="product_ids[]" value="' . $product->id . '" aria-label="Select ' . e($product->name) . '">';
            })
            ->editColumn('code', function (Product $product) {
                return '<span class="label label-success">' . e($product->code) . '</span>';
            })
            ->editColumn('purchase_price', function (Product $product) {
                return '₱ ' . format_currency($product->purchase_price);
            })
            ->editColumn('selling_price', function (Product $product) {
                return '₱ ' . format_currency($product->selling_price);
            })
            ->editColumn('discount', function (Product $product) {
                return $product->discount . '%';
            })
            ->editColumn('stock', function (Product $product) {
                $formatted = format_currency($product->stock);
                if ($product->stock <= 0) {
                    return '<span class="label label-danger">Out (0)</span>';
                }
                if ($product->stock <= 5) {
                    return '<span class="label label-warning">' . $formatted . ' (Low)</span>';
                }

                return '<span class="label label-success">' . $formatted . '</span>';
            })
            ->addColumn('actions', function (Product $product) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`' . route('products.update', $product->id) . '`)" class="btn btn-xs btn-primary btn-flat" title="Edit product" aria-label="Edit product"><i class="fa fa-pencil"></i></button>
                    <button type="button" onclick="deleteData(`' . route('products.destroy', $product->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete product" aria-label="Delete product"><i class="fa fa-trash"></i></button>
                </div>';
            })
            ->filterColumn('category_name', function ($query, $keyword) {
                $query->where('categories.name', 'like', "%{$keyword}%");
            })
            ->rawColumns(['actions', 'code', 'select_all', 'stock'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:products,name'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:255'],
            'purchase_price' => ['required', 'integer', 'min:0'],
            'selling_price' => ['required', 'integer', 'min:0'],
            'discount' => ['nullable', 'integer', 'min:0', 'max:100'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $validated['discount'] = $validated['discount'] ?? 0;

        DB::transaction(function () use ($validated) {
            $nextNumber = ((int) Product::max('id')) + 1;
            $code = 'P' . pad_zero($nextNumber, 6);
            while (Product::where('code', $code)->exists()) {
                $nextNumber++;
                $code = 'P' . pad_zero($nextNumber, 6);
            }

            Product::create($validated + ['code' => $code]);
        });

        return response()->json(['message' => 'Product saved successfully.'], 200);
    }

    public function show($id)
    {
        return response()->json(Product::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:products,name,' . $product->id],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:255'],
            'purchase_price' => ['required', 'integer', 'min:0'],
            'selling_price' => ['required', 'integer', 'min:0'],
            'discount' => ['nullable', 'integer', 'min:0', 'max:100'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $validated['discount'] = $validated['discount'] ?? 0;
        $product->update($validated);

        return response()->json(['message' => 'Product updated successfully.'], 200);
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->saleDetails()->exists() || $product->purchaseDetails()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a product with existing sales or purchase history.',
            ], 422);
        }

        $product->delete();

        return response(null, 204);
    }

    public function deleteSelected(Request $request)
    {
        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ]);

        $products = Product::whereIn('id', $validated['product_ids'])->get();
        foreach ($products as $product) {
            if ($product->saleDetails()->exists() || $product->purchaseDetails()->exists()) {
                return response()->json([
                    'message' => "Cannot delete \"{$product->name}\" because it has transaction history.",
                ], 422);
            }
        }

        DB::transaction(function () use ($validated) {
            Product::whereIn('id', $validated['product_ids'])->delete();
        });

        return response(null, 204);
    }

    public function printBarcode(Request $request)
    {
        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ]);

        $products = Product::whereIn('id', $validated['product_ids'])->orderBy('code')->get();
        $index = 1;

        $pdf = PDF::loadView('products.barcode', compact('products', 'index'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('product-barcodes.pdf');
    }
}
