<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDF;

class SaleController extends Controller
{
    public function index()
    {
        return view('sales.index');
    }

    public function data()
    {
        $receiptType = (int) (Setting::first()?->receipt_type ?? 1);
        $sales = Sale::query()
            ->with(['member', 'user'])
            ->where('status', 'completed')
            ->orderByDesc('id');

        return datatables()
            ->eloquent($sales)
            ->addIndexColumn()
            ->editColumn('total_items', function (Sale $sale) {
                return format_currency($sale->total_items);
            })
            ->editColumn('total_price', function (Sale $sale) {
                return '₱ ' . format_currency($sale->total_price);
            })
            ->editColumn('total_pay', function (Sale $sale) {
                return '₱ ' . format_currency($sale->total_pay);
            })
            ->addColumn('date', function (Sale $sale) {
                return format_date($sale->created_at, false);
            })
            ->addColumn('member_code', function (Sale $sale) {
                $code = $sale->member?->code ?? '';

                return $code ? '<span class="label label-success">' . e($code) . '</span>' : '<span class="text-muted">Walk-in</span>';
            })
            ->editColumn('discount', function (Sale $sale) {
                return $sale->discount . '%';
            })
            ->addColumn('cashier', function (Sale $sale) {
                return e($sale->user?->name ?? 'Unknown');
            })
            ->addColumn('actions', function (Sale $sale) use ($receiptType) {
                $printUrl = $receiptType === 1
                    ? route('pos.receipt', ['sale_id' => $sale->id])
                    : route('pos.invoice_pdf', ['sale_id' => $sale->id]);

                return '
                <div class="btn-group">
                    <button type="button" onclick="showDetail(`' . route('sales.show', $sale->id) . '`)" class="btn btn-xs btn-primary btn-flat" title="View details" aria-label="View details"><i class="fa fa-eye"></i></button>
                    <a href="' . $printUrl . '" target="_blank" class="btn btn-xs btn-default btn-flat" title="Reprint receipt" aria-label="Reprint receipt"><i class="fa fa-print"></i></a>
                    <button type="button" onclick="deleteData(`' . route('sales.destroy', $sale->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete sale" aria-label="Delete sale"><i class="fa fa-trash"></i></button>
                </div>';
            })
            ->rawColumns(['actions', 'member_code'])
            ->make(true);
    }

    public function create()
    {
        $existingDraftId = session('sale_id');
        $sale = $existingDraftId
            ? Sale::where('id', $existingDraftId)
                ->where('user_id', auth()->id())
                ->where('status', 'draft')
                ->first()
            : null;

        if ($sale && SaleDetail::where('sale_id', $sale->id)->exists()) {
            $sale = null;
        }

        if (! $sale) {
            $sale = Sale::where('user_id', auth()->id())
                ->where('status', 'draft')
                ->whereDoesntHave('details')
                ->latest('id')
                ->first();
        }

        if (! $sale) {
            $sale = Sale::create([
                'member_id' => null,
                'total_items' => 0,
                'total_price' => 0,
                'discount' => 0,
                'total_pay' => 0,
                'received_amount' => 0,
                'user_id' => auth()->id(),
                'status' => 'draft',
            ]);
        }

        session(['sale_id' => $sale->id]);

        return redirect()->route('pos.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sale_id' => ['required', 'integer', 'exists:sales,id'],
            'member_id' => ['nullable', 'integer', 'exists:members,id'],
            'received_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $completedSaleId = DB::transaction(function () use ($validated) {
            $sale = Sale::lockForUpdate()->findOrFail($validated['sale_id']);

            if ($sale->status !== 'draft') {
                throw ValidationException::withMessages([
                    'sale' => 'This sale has already been completed.',
                ]);
            }

            $details = SaleDetail::where('sale_id', $sale->id)->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'sale' => 'Please add at least one product before saving the transaction.',
                ]);
            }

            $memberId = $validated['member_id'] ?? null;
            $discount = $memberId ? (int) (Setting::first()?->discount ?? 0) : 0;
            $totalItems = (int) $details->sum('quantity');
            $totalPrice = (int) $details->sum('subtotal');
            $totalPay = (int) round($totalPrice - ($discount / 100 * $totalPrice));
            $receivedAmount = (int) round((float) $validated['received_amount']);

            if ($receivedAmount < $totalPay) {
                throw ValidationException::withMessages([
                    'received_amount' => 'Received amount must be at least ₱ ' . format_currency($totalPay) . '.',
                ]);
            }

            foreach ($details as $item) {
                $product = Product::lockForUpdate()->findOrFail($item->product_id);
                if ($product->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient stock for {$product->name} (available: {$product->stock}).",
                    ]);
                }

                $product->decrement('stock', $item->quantity);
            }

            $sale->update([
                'member_id' => $memberId,
                'total_items' => $totalItems,
                'total_price' => $totalPrice,
                'discount' => $discount,
                'total_pay' => $totalPay,
                'received_amount' => $receivedAmount,
                'status' => 'completed',
            ]);

            return $sale->id;
        });

        session()->forget('sale_id');
        session(['last_completed_sale_id' => $completedSaleId]);

        return redirect()->route('pos.complete');
    }

    public function show($id)
    {
        $details = SaleDetail::with('product')
            ->where('sale_id', $id)
            ->get();

        return datatables()
            ->of($details)
            ->addIndexColumn()
            ->addColumn('product_code', function (SaleDetail $detail) {
                return '<span class="label label-success">' . e($detail->product?->code ?? 'N/A') . '</span>';
            })
            ->addColumn('product_name', function (SaleDetail $detail) {
                return e($detail->product?->name ?? 'Deleted Product');
            })
            ->editColumn('selling_price', function (SaleDetail $detail) {
                return '₱ ' . format_currency($detail->selling_price);
            })
            ->editColumn('quantity', function (SaleDetail $detail) {
                return format_currency($detail->quantity);
            })
            ->editColumn('subtotal', function (SaleDetail $detail) {
                return '₱ ' . format_currency($detail->subtotal);
            })
            ->rawColumns(['product_code'])
            ->make(true);
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $sale = Sale::lockForUpdate()->findOrFail($id);
            $details = SaleDetail::where('sale_id', $sale->id)->get();

            if ($sale->status === 'completed') {
                foreach ($details as $item) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if ($product) {
                        $product->increment('stock', $item->quantity);
                    }
                }
            }

            SaleDetail::where('sale_id', $sale->id)->delete();
            $sale->delete();
        });

        if ((int) session('sale_id') === (int) $id) {
            session()->forget('sale_id');
        }

        return response(null, 204);
    }

    public function cancel()
    {
        $saleId = session('sale_id');

        if ($saleId) {
            DB::transaction(function () use ($saleId) {
                $sale = Sale::lockForUpdate()
                    ->where('id', $saleId)
                    ->where('status', 'draft')
                    ->first();

                if ($sale) {
                    SaleDetail::where('sale_id', $sale->id)->delete();
                    $sale->delete();
                }
            });

            session()->forget('sale_id');
        }

        return redirect()->route('dashboard')->with('success', 'Active sale draft cancelled.');
    }

    public function complete()
    {
        $setting = Setting::first();

        return view('sales.complete', compact('setting'));
    }

    public function receipt(Request $request)
    {
        $setting = Setting::first();
        $sale = $this->resolvePrintableSale($request);
        $details = SaleDetail::with('product')->where('sale_id', $sale->id)->get();

        return view('sales.receipt', compact('setting', 'sale', 'details'));
    }

    public function invoicePdf(Request $request)
    {
        $setting = Setting::first();
        $sale = $this->resolvePrintableSale($request);
        $details = SaleDetail::with('product')->where('sale_id', $sale->id)->get();

        $pdf = PDF::loadView('sales.invoice_pdf', compact('setting', 'sale', 'details'));
        $pdf->setPaper([0, 0, 609, 440], 'portrait');

        return $pdf->stream('Transaction-' . date('Y-m-d-His') . '.pdf');
    }

    protected function resolvePrintableSale(Request $request): Sale
    {
        $requestedId = $request->query('sale_id');
        $saleId = $requestedId ?: (session('last_completed_sale_id') ?? session('sale_id'));
        $sale = $saleId ? Sale::with(['member', 'user'])->find($saleId) : null;

        if (! $sale) {
            abort(404);
        }

        if ($requestedId && (int) auth()->user()->role !== 1 && (int) $sale->user_id !== (int) auth()->id()) {
            abort(403, 'You are not allowed to print another cashier\'s receipt.');
        }

        return $sale;
    }
}
