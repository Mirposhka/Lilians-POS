<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use Illuminate\Http\Request;

class PurchaseDetailController extends Controller
{
    public function index()
    {
        $purchaseId = session('purchase_id');
        $purchase = $purchaseId
            ? Purchase::where('id', $purchaseId)->where('status', 'draft')->first()
            : null;
        $supplier = $purchase ? Supplier::find($purchase->supplier_id) : null;

        if (! $purchase || ! $supplier) {
            session()->forget(['purchase_id', 'supplier_id']);

            return redirect()->route('purchases.index')
                ->with('error', 'No active purchase draft found. Select a supplier to start a purchase.');
        }

        $products = Product::orderBy('name')->get();
        $discount = (int) $purchase->discount;

        return view('purchase_details.index', [
            'purchaseId' => $purchase->id,
            'products' => $products,
            'supplier' => $supplier,
            'discount' => $discount,
        ]);
    }

    public function data($id)
    {
        $details = PurchaseDetail::with('product')
            ->where('purchase_id', $id)
            ->get();

        $rows = [];
        $total = 0;
        $totalItems = 0;

        foreach ($details as $item) {
            $rows[] = [
                'product_code' => '<span class="label label-success">' . e($item->product?->code ?? 'N/A') . '</span>',
                'product_name' => e($item->product?->name ?? 'Deleted Product'),
                'purchase_price' => '₱ ' . format_currency($item->purchase_price),
                'quantity' => '<div class="input-group input-group-sm pos-qty-stepper">
                    <span class="input-group-btn"><button type="button" class="btn btn-default qty-dec" aria-label="Decrease quantity">&minus;</button></span>
                    <input type="number" min="1" max="10000" class="form-control text-center quantity" data-id="' . $item->id . '" value="' . $item->quantity . '" aria-label="Quantity">
                    <span class="input-group-btn"><button type="button" class="btn btn-default qty-inc" aria-label="Increase quantity">+</button></span>
                </div>',
                'subtotal' => '₱ ' . format_currency($item->subtotal),
                'actions' => '<div class="btn-group">
                    <button type="button" onclick="deleteData(`' . route('purchase_details.destroy', $item->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Remove item" aria-label="Remove item"><i class="fa fa-trash"></i></button>
                </div>',
            ];

            $total += $item->purchase_price * $item->quantity;
            $totalItems += $item->quantity;
        }

        $rows[] = [
            'product_code' => '<div class="total hide">' . $total . '</div><div class="total_items hide">' . $totalItems . '</div>',
            'product_name' => '',
            'purchase_price' => '',
            'quantity' => '',
            'subtotal' => '',
            'actions' => '',
        ];

        return datatables()
            ->of($rows)
            ->addIndexColumn()
            ->rawColumns(['actions', 'product_code', 'quantity'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_id' => ['required', 'integer', 'exists:purchases,id'],
            'product_id' => ['nullable', 'integer'],
            'product_code' => ['nullable', 'string'],
        ]);

        $purchase = Purchase::where('id', $validated['purchase_id'])->where('status', 'draft')->first();
        if (! $purchase) {
            return response()->json(['message' => 'Active purchase draft not found.'], 422);
        }

        $product = ! empty($validated['product_id'])
            ? Product::find($validated['product_id'])
            : Product::where('code', trim((string) ($validated['product_code'] ?? '')))->first();

        if (! $product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $existing = PurchaseDetail::where('purchase_id', $purchase->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->quantity += 1;
            $existing->subtotal = $existing->purchase_price * $existing->quantity;
            $existing->save();
        } else {
            PurchaseDetail::create([
                'purchase_id' => $purchase->id,
                'product_id' => $product->id,
                'purchase_price' => $product->purchase_price,
                'quantity' => 1,
                'subtotal' => $product->purchase_price,
            ]);
        }

        return response()->json(['message' => 'Product added to purchase.'], 200);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $detail = PurchaseDetail::findOrFail($id);
        $detail->quantity = (int) $validated['quantity'];
        $detail->subtotal = $detail->purchase_price * $detail->quantity;
        $detail->save();

        return response()->json(['message' => 'Quantity updated.'], 200);
    }

    public function destroy($id)
    {
        $detail = PurchaseDetail::findOrFail($id);
        $detail->delete();

        return response(null, 204);
    }

    public function loadForm($discount = 0, $total = 0)
    {
        $discount = max(0, min(100, (float) $discount));
        $total = max(0, (float) $total);
        $paidAmount = (int) round($total - ($discount / 100 * $total));

        return response()->json([
            'total_formatted' => format_currency($total),
            'paid_amount' => $paidAmount,
            'paid_formatted' => format_currency($paidAmount),
            'amount_in_words' => ucwords(number_to_words($paidAmount) . ' Pesos'),
        ]);
    }
}
