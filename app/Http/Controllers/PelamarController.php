<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStatusLamaranRequest;
use App\Services\LamaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sisi penyedia/mitra: daftar pelamar per lowongan dan unduh CV. */
class PelamarController extends Controller
{
    public function __construct(protected LamaranService $service) {}

    // GET /api/penyedia/lowongan/{id}/pelamar?status=Terkirim
    public function index(Request $request, int $id): JsonResponse
    {
        $hasil = $this->service->daftarPelamar($request->user(), $id, $request->query('status'));

        return response()->json([
            'success'  => true,
            'message'  => 'Daftar pelamar berhasil diambil.',
            'lowongan' => [
                'id'           => $hasil['lowongan']->id,
                'judul_posisi' => $hasil['lowongan']->judul_posisi,
            ],
            'data'     => $hasil['pelamar'],
            'total'    => $hasil['pelamar']->count(),
        ]);
    }

    // GET /api/penyedia/lamaran/{id}/cv  -> file PDF (snapshot CV saat melamar)
    public function unduhCv(Request $request, int $id): StreamedResponse
    {
        $lamaran = $this->service->cvPelamar($request->user(), $id);

        $nama = Str::slug($lamaran->mahasiswa->nama_lengkap ?: 'pelamar', '_');

        return Storage::disk('public')->download(
            $lamaran->cv_snapshot_path,
            'CV_' . $nama . '.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    // PATCH /api/penyedia/lamaran/{id}/status
    public function updateStatus(UpdateStatusLamaranRequest $request, int $id): JsonResponse
    {
        $lamaran = $this->service->ubahStatusPelamar(
            $request->user(),
            $id,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Status lamaran berhasil diperbarui menjadi ' . $lamaran->status_lamaran . '.',
            'data'    => [
                'id'               => $lamaran->id,
                'status_lamaran'   => $lamaran->status_lamaran,
                'catatan_penyedia' => $lamaran->catatan_penyedia,
            ],
        ]);
    }
}
