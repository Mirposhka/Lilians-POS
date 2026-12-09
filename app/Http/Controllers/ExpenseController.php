<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index()
    {
        return view('expenses.index');
    }

    public function data()
    {
        $expenses = Expense::query()->orderByDesc('id');

        return datatables()
            ->eloquent($expenses)
            ->addIndexColumn()
            ->editColumn('created_at', function (Expense $expense) {
                return format_date($expense->created_at, false);
            })
            ->editColumn('amount', function (Expense $expense) {
                return '₱ ' . format_currency($expense->amount);
            })
            ->addColumn('actions', function (Expense $expense) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`' . route('expenses.update', $expense->id) . '`)" class="btn btn-xs btn-primary btn-flat" title="Edit expense" aria-label="Edit expense"><i class="fa fa-pencil"></i></button>
                    <button type="button" onclick="deleteData(`' . route('expenses.destroy', $expense->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete expense" aria-label="Delete expense"><i class="fa fa-trash"></i></button>
                </div>';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'integer', 'min:0'],
        ]);

        Expense::create($validated);

        return response()->json(['message' => 'Expense saved successfully.'], 200);
    }

    public function show($id)
    {
        return response()->json(Expense::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $expense = Expense::findOrFail($id);

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'integer', 'min:0'],
        ]);

        $expense->update($validated);

        return response()->json(['message' => 'Expense updated successfully.'], 200);
    }

    public function destroy($id)
    {
        $expense = Expense::findOrFail($id);
        $expense->delete();

        return response(null, 204);
    }
}
