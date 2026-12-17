<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    public function operations(): View
    {
        return view('modules.placeholder', [
            'title' => 'Modul Barang & Konsumen',
            'features' => [
                'Barang masuk dan keluar' => 'Pertukaran barang sepanjang proses pencucian.',
                'Data konsumen' => 'Informasi konsumen dan riwayat cucian.',
                'Pembayaran' => 'Pencatatan pembayaran jasa pencucian.',
            ],
            'description' => 'Pencatatan barang masuk/keluar, konsumen, pembayaran, dan riwayat cucian disiapkan pada tahap berikutnya.',
        ]);
    }
}
