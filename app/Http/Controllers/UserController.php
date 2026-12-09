<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index');
    }

    public function data()
    {
        $users = User::isNotAdmin()->orderByDesc('id');

        return datatables()
            ->eloquent($users)
            ->addIndexColumn()
            ->addColumn('actions', function (User $user) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`' . route('users.update', $user->id) . '`)" class="btn btn-xs btn-primary btn-flat" title="Edit user" aria-label="Edit user"><i class="fa fa-pencil"></i></button>
                    <button type="button" onclick="deleteData(`' . route('users.destroy', $user->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete user" aria-label="Delete user"><i class="fa fa-trash"></i></button>
                </div>';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 2,
            'photo' => '/img/user.png',
        ]);

        return response()->json(['message' => 'User saved successfully.'], 200);
    }

    public function show($id)
    {
        return response()->json(User::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();

        return response()->json(['message' => 'User updated successfully.'], 200);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) auth()->id() || (int) $user->role === 1) {
            return response()->json(['message' => 'Cannot delete administrator accounts.'], 422);
        }

        if (\App\Models\Sale::where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Cannot delete a user with recorded sales.'], 422);
        }

        $user->delete();

        return response(null, 204);
    }

    public function profile()
    {
        $profile = auth()->user();

        return view('users.profile', compact('profile'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'old_password' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user->name = $validated['name'];

        if (! empty($validated['password'])) {
            if (! Hash::check((string) ($validated['old_password'] ?? ''), $user->password)) {
                return response()->json(['message' => 'The current password is incorrect.'], 422);
            }
            $user->password = Hash::make($validated['password']);
        }

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = 'avatar-' . date('YmdHis') . '-' . Str::random(6) . '.' . $file->extension();
            $file->move(public_path('/img'), $filename);
            $user->photo = "/img/$filename";
        }

        $user->save();

        return response()->json($user, 200);
    }
}
