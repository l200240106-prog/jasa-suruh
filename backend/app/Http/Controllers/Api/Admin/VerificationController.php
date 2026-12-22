<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\FreelancerProfileResource;
use App\Models\FreelancerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Fitur 6 · Verifikasi pendaftar freelancer. */
class VerificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $status = $request->input('status', 'pending');

        $profiles = FreelancerProfile::query()->with('user')
            ->when(in_array($status, FreelancerProfile::STATUSES), fn ($q) => $q->where('status', $status))
            ->latest()
            ->get();

        return FreelancerProfileResource::collection($profiles);
    }

    /** Jumlah pengajuan per status, untuk badge di tab. */
    public function counts(): JsonResponse
    {
        $counts = FreelancerProfile::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return response()->json(collect(FreelancerProfile::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)]));
    }

    /** Setujui (approved), tangguhkan (suspended), atau kembalikan ke pending. */
    public function update(Request $request, FreelancerProfile $profile): FreelancerProfileResource
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(FreelancerProfile::STATUSES)],
        ]);

        $profile->status = $data['status'];
        if ($data['status'] !== FreelancerProfile::STATUS_APPROVED) {
            $profile->is_available = false;
        }
        $profile->save();

        return FreelancerProfileResource::make($profile->load('user'));
    }

    /** Tolak pengajuan: profil dihapus agar pengguna bisa mendaftar ulang. */
    public function destroy(FreelancerProfile $profile): Response
    {
        abort_unless($profile->status === FreelancerProfile::STATUS_PENDING, 422, 'Hanya pengajuan pending yang bisa ditolak. Gunakan Tangguhkan untuk freelancer aktif.');

        if ($profile->photo) {
            Storage::disk('public')->delete($profile->photo);
        }
        $profile->delete();

        return response()->noContent();
    }
}
