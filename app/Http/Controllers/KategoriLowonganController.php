<?php

namespace App\Http\Controllers;

use App\Models\KategoriLowongan;
use App\Models\Lowongan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KategoriLowonganController extends Controller
{
    public function storeKategori(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255', 'unique:kategori_lowongans,nama_kategori'],
        ]);

        $kategori = KategoriLowongan::create($validated);

        return response()->json([
            'message' => 'Kategori lowongan berhasil ditambahkan.',
            'data' => $kategori,
        ], 201);
    }

    public function updateKategori(Request $request, int $id): JsonResponse
    {
        $kategori = KategoriLowongan::findOrFail($id);

        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kategori_lowongans', 'nama_kategori')->ignore($kategori->id),
            ],
        ]);

        DB::transaction(function () use ($kategori, $validated) {
            $namaLama = $kategori->nama_kategori;
            $kategori->update($validated);

            Lowongan::where('kategori_pekerjaan', $namaLama)
                ->update(['kategori_pekerjaan' => $validated['nama_kategori']]);
        });

        return response()->json([
            'message' => 'Kategori lowongan berhasil diperbarui.',
            'data' => $kategori->fresh(),
        ]);
    }

    public function deleteKategori(int $id): JsonResponse
    {
        $kategori = KategoriLowongan::findOrFail($id);

        if (Lowongan::where('kategori_pekerjaan', $kategori->nama_kategori)->exists()) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh lowongan.',
            ], 409);
        }

        $kategori->delete();

        return response()->json([
            'message' => 'Kategori lowongan berhasil dihapus.',
        ]);
    }
}
