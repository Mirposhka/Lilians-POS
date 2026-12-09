<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDF;

class MemberController extends Controller
{
    public function index()
    {
        return view('members.index');
    }

    public function data()
    {
        $members = Member::query()->orderBy('code');

        return datatables()
            ->eloquent($members)
            ->addIndexColumn()
            ->addColumn('select_all', function (Member $member) {
                return '<input type="checkbox" class="row-checkbox" name="member_ids[]" value="' . $member->id . '" aria-label="Select ' . e($member->name) . '">';
            })
            ->editColumn('code', function (Member $member) {
                return '<span class="label label-success">' . e($member->code) . '</span>';
            })
            ->addColumn('actions', function (Member $member) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`' . route('members.update', $member->id) . '`)" class="btn btn-xs btn-primary btn-flat" title="Edit member" aria-label="Edit member"><i class="fa fa-pencil"></i></button>
                    <button type="button" onclick="deleteData(`' . route('members.destroy', $member->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete member" aria-label="Delete member"><i class="fa fa-trash"></i></button>
                </div>';
            })
            ->rawColumns(['actions', 'select_all', 'code'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated) {
            $nextNumber = ((int) Member::max('id')) + 1;
            $code = pad_zero($nextNumber, 5);
            while (Member::where('code', $code)->exists()) {
                $nextNumber++;
                $code = pad_zero($nextNumber, 5);
            }

            Member::create($validated + ['code' => $code]);
        });

        return response()->json(['message' => 'Member saved successfully.'], 200);
    }

    public function show($id)
    {
        return response()->json(Member::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $member = Member::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $member->update($validated);

        return response()->json(['message' => 'Member updated successfully.'], 200);
    }

    public function destroy($id)
    {
        $member = Member::findOrFail($id);
        $member->delete();

        return response(null, 204);
    }

    public function printCards(Request $request)
    {
        $validated = $request->validate([
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => ['integer', 'exists:members,id'],
        ]);

        $memberChunks = Member::whereIn('id', $validated['member_ids'])
            ->orderBy('code')
            ->get()
            ->chunk(2);

        $setting = Setting::first();

        $pdf = PDF::loadView('members.cards', compact('memberChunks', 'setting'));
        $pdf->setPaper([0, 0, 566.93, 850.39], 'portrait');

        return $pdf->stream('member-cards.pdf');
    }
}
