<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\RiwayatPetugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function index()
    {
        $petugasId = Auth::id();

        // Ambil riwayat perawatan petugas
        $riwayat = RiwayatPetugas::with('booking')
            ->where('petugas_id', $petugasId)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('petugas.profile', [
            'user' => Auth::user(),
            'riwayat' => $riwayat
        ]);
    }
    /**
     * Tampilkan form edit profil
     */
    public function edit()
    {
        return view('petugas.profile-edit', [
            'user' => Auth::user()
        ]);
    }

    /**
     * Update data profil (termasuk foto)
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'email'    => 'nullable|email|unique:users,email,' . $user->id,
            'nomor_wa' => 'nullable|string|max:20',
            'foto'     => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $user->email    = $request->email;
        $user->nomor_wa = $request->nomor_wa;

        // Upload foto baru
        if ($request->hasFile('foto')) {
            // Hapus foto lama jika ada
            if ($user->foto) {
                Storage::disk('public')->delete('foto_petugas/' . $user->foto);
            }

            $file = $request->file('foto');
            $filename = 'petugas_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('foto_petugas', $filename, 'public');
            $user->foto = $filename;
        }

        $user->save();

        return redirect()->route('petugas.profile.index')
            ->with('success', 'Profil berhasil diperbarui.');
    }
}