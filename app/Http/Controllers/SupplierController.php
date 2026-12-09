<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        return view('suppliers.index');
    }

    public function data()
    {
        $suppliers = Supplier::query()->orderByDesc('id');

        return datatables()
            ->eloquent($suppliers)
            ->addIndexColumn()
            ->addColumn('actions', function (Supplier $supplier) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`' . route('suppliers.update', $supplier->id) . '`)" class="btn btn-xs btn-primary btn-flat" title="Edit supplier" aria-label="Edit supplier"><i class="fa fa-pencil"></i></button>
                    <button type="button" onclick="deleteData(`' . route('suppliers.destroy', $supplier->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete supplier" aria-label="Delete supplier"><i class="fa fa-trash"></i></button>
                </div>';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        Supplier::create($validated);

        return response()->json(['message' => 'Supplier saved successfully.'], 200);
    }

    public function show($id)
    {
        return response()->json(Supplier::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $supplier->update($validated);

        return response()->json(['message' => 'Supplier updated successfully.'], 200);
    }

    public function destroy($id)
    {
        $supplier = Supplier::findOrFail($id);

        if ($supplier->purchases()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a supplier with existing purchases.',
            ], 422);
        }

        $supplier->delete();

        return response(null, 204);
    }
}
