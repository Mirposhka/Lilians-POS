<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Setting;
use Illuminate\Http\Request;

class SaleDetailController extends Controller
{
    public function index()
    {
        $saleId = session('sale_id');
        $sale = $saleId
            ? Sale::with('member')->where('id', $saleId)->where('status', 'draft')->first()
            : null;

        if (! $sale) {
            session()->forget('sale_id');

            return redirect()->route('pos.new');
        }

        $categories = Category::orderBy('name')->get();
        $products = Product::with('category')->orderBy('name')->get();
        $members = Member::orderBy('name')->get();
        $discount = (int) (Setting::first()?->discount ?? 0);
        $selectedMember = $sale->member ?? new Member();

        return view('sale_details.index', compact(
            'categories',
            'products',
            'members',
            'discount',
            'saleId',
            'sale',
            'selectedMember'
        ));
    }

    public function data($id)
    {
        $details = SaleDetail::with('product')
            ->where('sale_id', $id)
            ->get();

        $rows = [];
        $total = 0;
        $totalItems = 0;

        foreach ($details as $item) {
            $maxStock = max(1, (int) ($item->product?->stock ?? 10000));
            $rows[] = [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'code' => $item->product?->code ?? 'N/A',
                'name' => $item->product?->name ?? 'Deleted Product',
                'raw_price' => (int) $item->selling_price,
                'raw_quantity' => (int) $item->quantity,
                'raw_max_stock' => $maxStock,
                'raw_discount' => (int) $item->discount,
                'raw_subtotal' => (int) $item->subtotal,
                'delete_url' => route('pos.destroy', $item->id),
                'product_code' => '<span class="label label-success">' . e($item->product?->code ?? 'N/A') . '</span>',
                'product_name' => e($item->product?->name ?? 'Deleted Product'),
                'selling_price' => '₱ ' . format_currency($item->selling_price),
                'quantity' => '<div class="input-group input-group-sm pos-qty-stepper">
                    <span class="input-group-btn"><button type="button" class="btn btn-default qty-dec" aria-label="Decrease quantity">&minus;</button></span>
                    <input type="number" min="1" max="' . $maxStock . '" class="form-control text-center quantity" data-id="' . $item->id . '" value="' . $item->quantity . '" aria-label="Quantity">
                    <span class="input-group-btn"><button type="button" class="btn btn-default qty-inc" aria-label="Increase quantity">+</button></span>
                </div>',
                'discount' => $item->discount . '%',
                'subtotal' => '₱ ' . format_currency($item->subtotal),
                'actions' => '<div class="btn-group">
                    <button type="button" onclick="deleteData(`' . route('pos.destroy', $item->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Remove item" aria-label="Remove item"><i class="fa fa-trash"></i></button>
                </div>',
            ];

            $total += $item->subtotal;
            $totalItems += $item->quantity;
        }

        return datatables()
            ->of($rows)
            ->addIndexColumn()
            ->with([
                'total' => $total,
                'total_items' => $totalItems,
            ])
            ->rawColumns(['actions', 'product_code', 'quantity'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sale_id' => ['required', 'integer', 'exists:sales,id'],
            'product_id' => ['nullable', 'integer'],
            'product_code' => ['nullable', 'string'],
        ]);

        $sale = Sale::where('id', $validated['sale_id'])->where('status', 'draft')->first();
        if (! $sale) {
            return response()->json(['message' => 'Active sale draft not found.'], 422);
        }

        $product = ! empty($validated['product_id'])
            ? Product::find($validated['product_id'])
            : Product::where('code', trim((string) ($validated['product_code'] ?? '')))->first();

        if (! $product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $existing = SaleDetail::where('sale_id', $sale->id)
            ->where('product_id', $product->id)
            ->first();

        $nextQuantity = ($existing?->quantity ?? 0) + 1;
        if ($product->stock < $nextQuantity) {
            return response()->json([
                'message' => "Insufficient stock for {$product->name} (available: {$product->stock}).",
            ], 422);
        }

        $discount = (int) $product->discount;
        $lineSubtotal = (int) round(
            ($product->selling_price * $nextQuantity) - (($discount * $nextQuantity) / 100 * $product->selling_price)
        );

        if ($existing) {
            $existing->update([
                'quantity' => $nextQuantity,
                'subtotal' => $lineSubtotal,
            ]);
        } else {
            SaleDetail::create([
                'sale_id' => $sale->id,
                'product_id' => $product->id,
                'selling_price' => $product->selling_price,
                'quantity' => 1,
                'discount' => $discount,
                'subtotal' => $lineSubtotal,
            ]);
        }

        return response()->json(['message' => 'Product added to sale.'], 200);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $detail = SaleDetail::with('product')->findOrFail($id);
        $quantity = (int) $validated['quantity'];

        if ($detail->product && $detail->product->stock < $quantity) {
            return response()->json([
                'message' => "Insufficient stock for {$detail->product->name} (available: {$detail->product->stock}).",
            ], 422);
        }

        $subtotal = (int) round(
            ($detail->selling_price * $quantity) - (($detail->discount * $quantity) / 100 * $detail->selling_price)
        );

        $detail->update([
            'quantity' => $quantity,
            'subtotal' => $subtotal,
        ]);

        return response()->json(['message' => 'Quantity updated.'], 200);
    }

    public function destroy($id)
    {
        $detail = SaleDetail::findOrFail($id);
        $detail->delete();

        return response(null, 204);
    }

    public function loadForm($discount = 0, $total = 0, $received = 0)
    {
        $discount = max(0, min(100, (float) $discount));
        $total = max(0, (float) $total);
        $received = max(0, (float) $received);

        $totalPay = (int) round($total - ($discount / 100 * $total));
        $change = $received > 0 ? ($received - $totalPay) : 0;

        $changeWords = $change < 0
            ? 'Insufficient by ' . number_to_words(abs($change)) . ' Pesos'
            : ucwords(number_to_words($change) . ' Pesos');

        return response()->json([
            'total_formatted' => format_currency($total),
            'total_pay' => $totalPay,
            'total_pay_formatted' => format_currency($totalPay),
            'amount_in_words' => ucwords(number_to_words($totalPay) . ' Pesos'),
            'change' => $change,
            'change_formatted' => ($change < 0 ? '-' : '') . format_currency(abs($change)),
            'change_in_words' => $changeWords,
        ]);
    }
}
