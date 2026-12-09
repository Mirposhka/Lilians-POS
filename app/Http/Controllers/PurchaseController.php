<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::orderBy('name')->get();

        $activePurchaseId = session('purchase_id');
        if ($activePurchaseId && ! Purchase::where('id', $activePurchaseId)->where('status', 'draft')->exists()) {
            session()->forget(['purchase_id', 'supplier_id']);
            $activePurchaseId = null;
        }

        return view('purchases.index', compact('suppliers', 'activePurchaseId'));
    }

    public function data()
    {
        $purchases = Purchase::query()
            ->with('supplier')
            ->where('status', 'completed')
            ->orderByDesc('id');

        return datatables()
            ->eloquent($purchases)
            ->addIndexColumn()
            ->editColumn('total_items', function (Purchase $purchase) {
                return format_currency($purchase->total_items);
            })
            ->editColumn('total_price', function (Purchase $purchase) {
                return '₱ ' . format_currency($purchase->total_price);
            })
            ->editColumn('paid_amount', function (Purchase $purchase) {
                return '₱ ' . format_currency($purchase->paid_amount);
            })
            ->addColumn('date', function (Purchase $purchase) {
                return format_date($purchase->created_at, false);
            })
            ->addColumn('supplier_name', function (Purchase $purchase) {
                return e($purchase->supplier?->name ?? 'Deleted Supplier');
            })
            ->editColumn('discount', function (Purchase $purchase) {
                return $purchase->discount . '%';
            })
            ->addColumn('actions', function (Purchase $purchase) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="showDetail(`' . route('purchases.show', $purchase->id) . '`)" class="btn btn-xs btn-primary btn-flat" title="View details" aria-label="View details"><i class="fa fa-eye"></i></button>
                    <button type="button" onclick="deleteData(`' . route('purchases.destroy', $purchase->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete purchase" aria-label="Delete purchase"><i class="fa fa-trash"></i></button>
                </div>';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function create($supplierId)
    {
        $supplier = Supplier::findOrFail($supplierId);

        $existingDraftId = session('purchase_id');
        $purchase = $existingDraftId
            ? Purchase::where('id', $existingDraftId)
                ->where('supplier_id', $supplier->id)
                ->where('status', 'draft')
                ->first()
            : null;

        if (! $purchase) {
            $purchase = Purchase::create([
                'supplier_id' => $supplier->id,
                'total_items' => 0,
                'total_price' => 0,
                'discount' => 0,
                'paid_amount' => 0,
                'status' => 'draft',
            ]);
        }

        session([
            'purchase_id' => $purchase->id,
            'supplier_id' => $purchase->supplier_id,
        ]);

        return redirect()->route('purchase_details.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_id' => ['required', 'integer', 'exists:purchases,id'],
            'discount' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $discount = (int) ($validated['discount'] ?? 0);

        DB::transaction(function () use ($validated, $discount) {
            $purchase = Purchase::lockForUpdate()->findOrFail($validated['purchase_id']);

            if ($purchase->status !== 'draft') {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase has already been completed.',
                ]);
            }

            $details = PurchaseDetail::where('purchase_id', $purchase->id)->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'purchase' => 'Please add at least one product before saving the purchase.',
                ]);
            }

            $totalItems = (int) $details->sum('quantity');
            $totalPrice = (int) $details->sum('subtotal');
            $paidAmount = (int) round($totalPrice - ($discount / 100 * $totalPrice));

            foreach ($details as $item) {
                $product = Product::lockForUpdate()->findOrFail($item->product_id);
                $product->increment('stock', $item->quantity);
            }

            $purchase->update([
                'total_items' => $totalItems,
                'total_price' => $totalPrice,
                'discount' => $discount,
                'paid_amount' => $paidAmount,
                'status' => 'completed',
            ]);
        });

        session()->forget(['purchase_id', 'supplier_id']);

        return redirect()->route('purchases.index')->with('success', 'Purchase completed successfully.');
    }

    public function show($id)
    {
        $details = PurchaseDetail::with('product')
            ->where('purchase_id', $id)
            ->get();

        return datatables()
            ->of($details)
            ->addIndexColumn()
            ->addColumn('product_code', function (PurchaseDetail $detail) {
                return '<span class="label label-success">' . e($detail->product?->code ?? 'N/A') . '</span>';
            })
            ->addColumn('product_name', function (PurchaseDetail $detail) {
                return e($detail->product?->name ?? 'Deleted Product');
            })
            ->editColumn('purchase_price', function (PurchaseDetail $detail) {
                return '₱ ' . format_currency($detail->purchase_price);
            })
            ->editColumn('quantity', function (PurchaseDetail $detail) {
                return format_currency($detail->quantity);
            })
            ->editColumn('subtotal', function (PurchaseDetail $detail) {
                return '₱ ' . format_currency($detail->subtotal);
            })
            ->rawColumns(['product_code'])
            ->make(true);
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $purchase = Purchase::lockForUpdate()->findOrFail($id);
            $details = PurchaseDetail::where('purchase_id', $purchase->id)->get();

            if ($purchase->status === 'completed') {
                foreach ($details as $item) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if ($product) {
                        $product->stock = max(0, $product->stock - $item->quantity);
                        $product->save();
                    }
                }
            }

            PurchaseDetail::where('purchase_id', $purchase->id)->delete();
            $purchase->delete();
        });

        if ((int) session('purchase_id') === (int) $id) {
            session()->forget(['purchase_id', 'supplier_id']);
        }

        return response(null, 204);
    }

    public function cancel()
    {
        $purchaseId = session('purchase_id');

        if ($purchaseId) {
            DB::transaction(function () use ($purchaseId) {
                $purchase = Purchase::lockForUpdate()
                    ->where('id', $purchaseId)
                    ->where('status', 'draft')
                    ->first();

                if ($purchase) {
                    PurchaseDetail::where('purchase_id', $purchase->id)->delete();
                    $purchase->delete();
                }
            });

            session()->forget(['purchase_id', 'supplier_id']);
        }

        return redirect()->route('purchases.index')->with('success', 'Active purchase draft cancelled.');
    }
}
