<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\Shipment;
use App\Models\ShipmentAttachment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::when($request->q, fn ($q) => $q->where('name', 'like', "%{$request->q}%"))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:super_admin,admin,sales,gudang,pabrik',
        ]);

        $user = User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
            'status' => 'active',
        ]);

        ActivityLog::record(
            'user.created',
            "{$request->user()->name} membuat akun baru '{$user->name}' dengan role {$user->roleLabel()}.",
            $user,
            ['email' => $user->email, 'role' => $user->role]
        );

        return redirect()->route('users.index')->with('success', 'Pengguna baru berhasil dibuat.');
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }


    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => 'required|in:super_admin,admin,sales,gudang,pabrik',
            'status' => 'required|in:active,inactive',
        ]);

        if (
            $user->role === 'super_admin'
            && ($validated['role'] !== 'super_admin' || $validated['status'] !== 'active')
            && User::where('role', 'super_admin')->where('status', 'active')->where('id', '!=', $user->id)->doesntExist()
        ) {
            return back()->withErrors([
                'role' => 'Tidak bisa mengubah role/status akun ini karena ini adalah satu-satunya Super Admin yang aktif.',
            ])->withInput();
        }

        $oldRole = $user->role;
        $fields = ['name', 'email', 'role', 'status'];
        $before = $user->only($fields);

        $user->fill($validated);

        if ($user->isDirty(['role', 'status'])) {
            $user->forceFill(['remember_token' => Str::random(60)]);
        }

        $user->save();

        $after = $user->only($fields);
        $changedKeys = array_keys(array_diff_assoc($after, $before));
        $meta = [
            'target_user_id' => $user->id,
            'target_role' => $user->role,
            'before' => Arr::only($before, $changedKeys),
            'after' => Arr::only($after, $changedKeys),
        ];

        // Aksi terhadap sesama Super Admin diberi penanda agar mudah ditelusuri
        $targetNote = ($oldRole === 'super_admin' || $user->role === 'super_admin') ? ' (Super Admin)' : '';

        if ($oldRole !== $user->role) {
            ActivityLog::record('user.role_changed', "{$request->user()->name} mengubah role {$user->name}{$targetNote} dari {$oldRole} menjadi {$user->role}.", $user, $meta);
        }

        ActivityLog::record(
            'user.updated',
            "{$request->user()->name} memperbarui data pengguna {$user->name}{$targetNote}"
                . (empty($changedKeys) ? ' (tidak ada perubahan).' : ' — diubah: ' . implode(', ', $changedKeys) . '.'),
            $user,
            $meta
        );

        return redirect()->route('users.index')->with('success', 'Data pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.']);
        }

        // Jangan sampai Super Admin aktif terakhir dinonaktifkan
        if (
            $user->role === 'super_admin'
            && User::where('role', 'super_admin')->where('status', 'active')->where('id', '!=', $user->id)->doesntExist()
        ) {
            return back()->withErrors(['user' => 'Tidak bisa menonaktifkan satu-satunya Super Admin yang aktif.']);
        }

        $user->forceFill([
            'status' => 'inactive',
            'remember_token' => Str::random(60),
        ])->save();

        $targetNote = $user->isSuperAdmin() ? ' (Super Admin)' : '';

        ActivityLog::record('user.deactivated', "{$request->user()->name} menonaktifkan akun {$user->name}{$targetNote}.", $user, ['target_user_id' => $user->id, 'target_role' => $user->role]);

        return back()->with('success', 'Akun pengguna dinonaktifkan.');
    }

    public function forceDestroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak bisa menghapus akun Anda sendiri.']);
        }

        $hasRelatedData = Shipment::where('sales_id', $user->id)
            ->orWhere('approved_by', $user->id)
            ->orWhere('factory_ready_by', $user->id)
            ->orWhere('shipped_by', $user->id)
            ->orWhere('completed_by', $user->id)
            ->orWhere('cancelled_by', $user->id)
            ->orWhere('production_updated_by', $user->id)
            ->exists()
            || Client::where('created_by', $user->id)->exists()
            || ClientAddress::where('created_by', $user->id)->exists()
            || ShipmentAttachment::withTrashed()->where('uploaded_by', $user->id)->exists();

        if ($hasRelatedData) {
            return back()->withErrors([
                'user' => "Akun '{$user->name}' sudah memiliki riwayat data (pengiriman/client/dsb) dan tidak bisa dihapus permanen. Gunakan opsi Nonaktifkan.",
            ]);
        }

        $name = $user->name;
        $meta = $user->only(['id', 'name', 'email', 'role', 'status']);
        $targetNote = $user->isSuperAdmin() ? ' (Super Admin)' : '';
        $user->delete();

        ActivityLog::record('user.deleted', "{$request->user()->name} menghapus permanen akun '{$name}'{$targetNote}.", null, $meta);

        return redirect()->route('users.index')->with('success', "Akun '{$name}' berhasil dihapus permanen.");
    }
}