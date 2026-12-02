<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kerusakan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Filesystem\FilesystemAdapter;

class LaporanKerusakanController extends Controller
{
    private const STATUS = [
        'dilaporkan'   => 'Dilaporkan',
        'ditinjau'     => 'Ditinjau',
        'diselesaikan' => 'Diselesaikan',
    ];

    private const RELASI = ['detailPemesanan.pemesanan.user', 'detailPemesanan.barang'];

    public function index(Request $request)
    {
        $laporanList = Kerusakan::with(self::RELASI)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $terpilih = $request->filled('laporan')
            ? Kerusakan::with(self::RELASI)->find($request->integer('laporan'))
            : null;
        $terpilih ??= $laporanList->first();

        return view('admin.laporanKerusakan', [
            'laporanList' => $laporanList,
            'terpilih'    => $terpilih,
            'opsiStatus'  => self::STATUS,
        ]);
    }

    // Foto bukti disimpan di disk privat, hanya admin yang boleh melihat
    public function foto(Kerusakan $laporan)
{
    /** @var FilesystemAdapter $disk */
    $disk = Storage::disk('local');

    abort_unless(
        $laporan->foto_kerusakan && $disk->exists($laporan->foto_kerusakan),
        404
    );

    return $disk->response($laporan->foto_kerusakan);
}

    public function update(Request $request, Kerusakan $laporan)
    {
        $data = $request->validate([
            'jumlah_denda' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'status'       => ['required', Rule::in(array_keys(self::STATUS))],
        ]);

        try {
            $laporan->update($data);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'Gagal menyimpan: terjadi kesalahan koneksi, perubahan ditahan.');
        }

        return redirect()
            ->route('admin.kerusakan.index', ['laporan' => $laporan->id, 'page' => $request->query('page')])
            ->with('success', 'Laporan dan denda berhasil disimpan.');
    }
}