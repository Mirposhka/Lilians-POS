<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('categories.index');
    }

    public function data()
    {
        $categories = Category::query()->orderByDesc('id');

        return datatables()
            ->eloquent($categories)
            ->addIndexColumn()
            ->addColumn('actions', function (Category $category) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`' . route('categories.update', $category->id) . '`)" class="btn btn-xs btn-primary btn-flat" title="Edit category" aria-label="Edit category"><i class="fa fa-pencil"></i></button>
                    <button type="button" onclick="deleteData(`' . route('categories.destroy', $category->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete category" aria-label="Delete category"><i class="fa fa-trash"></i></button>
                </div>';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
        ]);

        Category::create($validated);

        return response()->json(['message' => 'Category saved successfully.'], 200);
    }

    public function show($id)
    {
        return response()->json(Category::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name,' . $category->id],
        ]);

        $category->update($validated);

        return response()->json(['message' => 'Category updated successfully.'], 200);
    }

    public function destroy($id)
    {
        $category = Category::findOrFail($id);

        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a category that still has products.',
            ], 422);
        }

        $category->delete();

        return response(null, 204);
    }
}
