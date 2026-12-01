<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', 'in:admin,staff,customer'],
        ]);

        $query = User::query();

        if (!empty($validated['q'])) {
            $tokens = preg_split('/\s+/u', trim($validated['q'])) ?: [];

            foreach ($tokens as $token) {
                $query->where(function ($subQuery) use ($token) {
                    $likeToken = '%' . $token . '%';

                    $subQuery->where('name', 'like', $likeToken)
                        ->orWhere('email', 'like', $likeToken)
                        ->orWhere('phone', 'like', $likeToken);
                });
            }
        }

        if (!empty($validated['role'])) {
            $query->where('role', $validated['role']);
        }

        $users = $query->latest()->paginate(15)->appends($request->query());

        return view('admin.users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            ...$this->roleRules(),
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'permissions' => $this->permissions($validated),
        ]);
        $user->forceFill(['can_report_issues' => $request->boolean('can_report_issues')])->save();

        return redirect()->route('admin.users.index')
            ->with('success', __('admin.users.messages.created'));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $locale, User $user)
    {
        $user->load('orders');
        return view('admin.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $locale, User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $locale, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            ...$this->roleRules(),
        ]);

        // The owner cannot lock themself out of the admin panel.
        if ($user->is($request->user()) && $validated['role'] !== $user->role) {
            return back()->withInput()->withErrors(['role' => __('staff.users.own_role')]);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        $user->permissions = $this->permissions($validated);
        if ($request->has('can_report_issues')) {
            $user->can_report_issues = $request->boolean('can_report_issues');
        }

        // Only update password if provided
        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', __('admin.users.messages.updated'));
    }

    private function roleRules(): array
    {
        return [
            'role' => ['required', 'in:admin,staff,customer'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'in:' . implode(',', User::PERMISSIONS)],
            'can_report_issues' => ['sometimes', 'boolean'],
        ];
    }

    /** Staff keep the chosen sections (returns live on the order page); others none. */
    private function permissions(array $validated): ?array
    {
        if ($validated['role'] !== 'staff') {
            return null;
        }
        $chosen = $validated['permissions'] ?? [];
        if (in_array('returns', $chosen, true)) {
            $chosen[] = 'orders';
        }

        return array_values(array_intersect(User::PERMISSIONS, $chosen));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $locale, User $user)
    {
        // Prevent deleting yourself
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.users.index')
                ->with('error', __('admin.users.messages.cannot_delete_self'));
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', __('admin.users.messages.deleted'));
    }
}
