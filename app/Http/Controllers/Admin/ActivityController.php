<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\User;
use Illuminate\Http\Request;

/** Who changed what in the admin panel (the owner only). */
class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'user' => ['nullable', 'integer'],
            'type' => ['nullable', 'string', 'max:40'],
        ]);

        $activities = AdminActivity::query()
            ->when($validated['user'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($validated['type'] ?? null, fn ($q, $type) => $q->where('subject_type', $type))
            ->latest('created_at')->latest('id')
            ->paginate(50)->withQueryString();

        $people = User::whereIn('role', ['admin', 'staff'])->orderBy('name')->get(['id', 'name', 'role']);
        $types = AdminActivity::query()->distinct()->orderBy('subject_type')->pluck('subject_type');

        return view('admin.activity.index', compact('activities', 'people', 'types'));
    }
}
