<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Member;
use App\Models\MemberMeasurement;
use App\Support\PrivateMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $member = Member::where('email', $user->email)->first();

        // 1. Fetch Measurement History (For Charts)
        $history = $member ? $member->measurements()->latest()->get() : [];

        // 2. Fetch Latest Blogs (For Dashboard Widget)
        $blogs = Blog::published()->latest()->take(3)->get();

        return view('member.dashboard', compact('user', 'member', 'history', 'blogs'));
    }

    public function storeMeasurement(Request $request)
    {
        // Validate Input
        $request->validate([
            'weight' => 'nullable|numeric|min:0|max:999.99', // kolom decimal(5,2) (INT-11)
            'waist_size' => 'nullable|numeric|min:0|max:999.99',
            'arm_size' => 'nullable|numeric|min:0|max:999.99',
            'thigh_size' => 'nullable|numeric|min:0|max:999.99',
            'notes' => 'nullable|string',
            'progress_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:5120', // Max 5MB
        ]);

        // UBAH DI SINI: Ambil langsung dari tabel members
        $member = Member::where('email', Auth::user()->email)->first();

        if (! $member) {
            return back()->with('error', 'Akun kamu belum terhubung dengan Member Gym.');
        }

        // Handle File Upload (Progress Photo)
        $photoPath = null;
        if ($request->hasFile('progress_photo')) {
            $photoPath = $request->file('progress_photo')->store('progress_photos', PrivateMedia::DISK); // disk privat (SEC-10)
        }

        // Save Measurement Data
        MemberMeasurement::create([
            'member_id' => $member->id,
            'weight' => $request->weight,
            'waist_size' => $request->waist_size,
            'arm_size' => $request->arm_size,
            'thigh_size' => $request->thigh_size,
            'progress_photo' => $photoPath,
            'notes' => $request->notes,
            'measured_at' => now(),
        ]);

        return back()->with('success', 'Progress berhasil disimpan!');
    }

    public function destroyMeasurement($id)
    {
        $member = Member::where('email', Auth::user()->email)->first();
        $measurement = MemberMeasurement::findOrFail($id);

        // Keamanan (akun yang belum tertaut ke member juga ditolak, bukan error 500 — REL-03)
        if (! $member || $measurement->member_id != $member->id) {
            return back()->with('error', 'Anda tidak memiliki akses untuk menghapus data ini.');
        }

        // Hapus foto dari storage (jika ada) biar server gak penuh
        if ($measurement->progress_photo) {
            PrivateMedia::delete($measurement->progress_photo);
        }

        $measurement->delete();

        return back()->with('success', 'Data progress berhasil dihapus!');
    }
}
