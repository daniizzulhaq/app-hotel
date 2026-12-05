<?php

namespace App\Http\Controllers\Master;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\UserRequest;
use App\Models\Booking;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Models\Stay;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
            ->when(UserRole::tryFrom((string) $request->query('role')), fn ($q, $role) => $q->where('role', $role->value))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('master.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('master.users.form', ['user' => new User(['role' => UserRole::Resepsionis, 'is_active' => true])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::query()->create($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('users.index')->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('master.users.form', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->except('password');
        $data['is_active'] = $request->boolean('is_active');

        if ($user->is($request->user()) && (! $data['is_active'] || $data['role'] !== UserRole::Admin->value)) {
            return back()->withInput()->with('error', 'Anda tidak bisa menonaktifkan atau menurunkan role akun sendiri.');
        }

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', "Data {$user->name} berhasil diperbarui.");
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', "{$user->name} sekarang ".($user->is_active ? 'aktif' : 'nonaktif').'.');
    }

    public function resetPassword(ResetPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update(['password' => $request->validated('password')]);

        return back()->with('success', "Password {$user->name} berhasil direset.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }

        $used = Stay::query()->where('created_by', $user->id)->exists()
            || Booking::query()->where('created_by', $user->id)->exists()
            || Payment::query()->where('received_by', $user->id)->exists()
            || CashTransaction::query()->where('user_id', $user->id)->exists();

        if ($used) {
            return back()->with('error', "{$user->name} sudah memiliki riwayat transaksi, jadi tidak bisa dihapus. Nonaktifkan saja akunnya.");
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Karyawan berhasil dihapus.');
    }
}
