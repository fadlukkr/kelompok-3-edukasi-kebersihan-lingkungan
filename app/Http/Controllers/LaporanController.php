<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Laporan;

class LaporanController extends Controller
{
    public function exportPdf()
    {
        // Data sementara untuk pengujian
        $data = Laporan::where('status_verifikasi', 'terverifikasi')->latest('id_laporan')->get();

        $pdf = Pdf::loadView('view_pdf', [
            'data' => $data
        ]);

        return $pdf->download('laporan-ecolearn.pdf');
    }
}