<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Fitur 5 · Manajemen pengguna oleh admin. */
class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->with('freelancerProfile')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->input('q').'%';
                $query->where(fn ($w) => $w->where('name', 'like', $q)->orWhere('email', 'like', $q));
            })
            ->when($request->input('role') === 'admin', fn ($query) => $query->where('role', 'admin'))
            ->when($request->input('role') === 'customer', fn ($query) => $query->where('role', 'user'))
            ->when($request->input('role') === 'freelancer', fn ($query) => $query->whereHas('freelancerProfile', fn ($f) => $f->where('status', 'approved')))
            ->when($request->input('status') === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($request->input('status') === 'blokir', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /** Ubah peran: pengguna biasa atau admin. */
    public function update(Request $request, User $user): UserResource
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['user', 'admin'])],
        ]);

        abort_if($user->is($request->user()) && $data['role'] !== 'admin', 422, 'Anda tidak bisa menurunkan peran akun sendiri.');

        $user->forceFill($data)->save();

        return UserResource::make($user->load('freelancerProfile'));
    }

    /** Blokir atau aktifkan kembali pengguna. */
    public function toggleActive(Request $request, User $user): UserResource
    {
        abort_if($user->is($request->user()), 422, 'Anda tidak bisa memblokir akun sendiri.');

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        return UserResource::make($user->load('freelancerProfile'));
    }

    public function destroy(Request $request, User $user): Response
    {
        abort_if($user->is($request->user()), 422, 'Anda tidak bisa menghapus akun sendiri.');

        $hasHistory = $user->orders()->exists()
            || $user->messages()->exists()
            || $user->freelancerProfile?->orders()->exists()
            || $user->freelancerProfile?->negotiations()->exists();

        abort_if($hasHistory, 422, 'Pengguna ini punya riwayat pesanan, jadi tidak bisa dihapus. Blokir saja akunnya.');

        foreach (array_filter([$user->photo, $user->freelancerProfile?->photo]) as $path) {
            Storage::disk('public')->delete($path);
        }

        $user->delete();

        return response()->noContent();
    }
}
