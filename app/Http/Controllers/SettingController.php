<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function index()
    {
        return view('settings.index');
    }

    public function show()
    {
        return Setting::firstOrFail();
    }

    public function update(Request $request)
    {
        $setting = Setting::firstOrFail();

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:1000'],
            'discount' => ['required', 'integer', 'min:0', 'max:100'],
            'receipt_type' => ['required', 'integer', 'in:1,2'],
            'logo_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'member_card_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $setting->fill([
            'company_name' => $validated['company_name'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'discount' => $validated['discount'],
            'receipt_type' => $validated['receipt_type'],
        ]);

        if ($request->hasFile('logo_path')) {
            $file = $request->file('logo_path');
            $filename = 'logo-' . date('YmdHis') . '-' . Str::random(6) . '.' . $file->extension();
            $file->move(public_path('/img'), $filename);
            $setting->logo_path = "/img/$filename";
        }

        if ($request->hasFile('member_card_path')) {
            $file = $request->file('member_card_path');
            $filename = 'card-' . date('YmdHis') . '-' . Str::random(6) . '.' . $file->extension();
            $file->move(public_path('/img'), $filename);
            $setting->member_card_path = "/img/$filename";
        }

        $setting->save();

        return response()->json(['message' => 'Settings updated successfully.'], 200);
    }
}
