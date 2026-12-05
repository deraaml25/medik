<?php

namespace App\Http\Controllers;

use App\Services\MenuHalamanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BukuResepController extends Controller
{
    public function __construct(
        protected MenuHalamanService $menuHalamanService
    ) {}

    /**
     * Tampilkan halaman Buku Resep MP-ASI interaktif.
     */
    public function index(Request $request): View
    {
        $rotasi = (int) $request->query('rotasi', 0);
        $anggaranKustom = $request->has('anggaran') ? (int) $request->query('anggaran') : null;

        $data = $this->menuHalamanService->siapkanDataMenu(Auth::user(), $rotasi, $anggaranKustom);
        $data['mulaiDiHariIni'] = $request->boolean('hari_ini');

        return view('buku-resep.index', $data);
    }
}
