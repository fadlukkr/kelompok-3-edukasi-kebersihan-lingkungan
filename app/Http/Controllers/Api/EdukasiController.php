<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EdukasiResource;
use App\Models\Admin;
use App\Models\Edukasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EdukasiController extends Controller
{
     public function index(): JsonResponse
    {
        $materi = Edukasi::with('admin')->latest('id_edukasi')->paginate(10);
        return response()->json([
            'status' => 'success',
            'data' => EdukasiResource::collection($materi)->response()->getData(true),
        ], 200);
    }
    public function show(int|string $id): JsonResponse
    {
        $edukasi = Edukasi::with('admin')->find($id);
        if (! $edukasi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Materi edukasi tidak ditemukan.',
            ], 404);
        }
        return response()->json([
            'status' => 'success',
            'data' => new EdukasiResource($edukasi),
        ], 200);
    }
    public function store(Request $request): JsonResponse
    {
        if (! ($request->user() instanceof Admin)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Forbidden: hanya admin yang dapat menambah materi.',
            ], 403);
        }
        $validated = $request->validate([
            'judul_edukasi' => 'required|string|max:255',
            'isi_materi' => 'required|string|min:10',
        ]);
        $edukasi = Edukasi::create([
            'judul_edukasi' => $validated['judul_edukasi'],
            'isi_materi' => $validated['isi_materi'],
            'id_admin' => $request->user()->id_admin,
            'tanggal_upload' => now(),
        ]);
        return response()->json([
            'status' => 'success',
            'message' => 'Materi edukasi berhasil ditambahkan.',
            'data' => new EdukasiResource($edukasi->load('admin')),
        ], 201);
    }
    public function update(Request $request, int|string $id): JsonResponse
    {
        if (! ($request->user() instanceof Admin)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Forbidden: hanya admin yang dapat mengubah materi.',
            ], 403);
        }
        $edukasi = Edukasi::find($id);
        if (! $edukasi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Materi edukasi tidak ditemukan.',
            ], 404);
        }
        $validated = $request->validate([
            'judul_edukasi' => 'required|string|max:255',
            'isi_materi' => 'required|string|min:10',
        ]);
        $edukasi->update($validated);
        return response()->json([
            'status' => 'success',
            'message' => 'Materi edukasi berhasil diperbarui.',
            'data' => new EdukasiResource($edukasi->load('admin')),
        ], 200);
    }
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        if (! ($request->user() instanceof Admin)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Forbidden: hanya admin yang dapat menghapus materi.',
            ], 403);
        }
        $edukasi = Edukasi::find($id);
        if (! $edukasi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Materi edukasi tidak ditemukan.',
            ], 404);
        }
        $edukasi->delete();
        return response()->json([
            'status' => 'success',
            'message' => 'Materi edukasi berhasil dihapus.',
        ], 200);
    }
}
