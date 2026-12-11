<?php

namespace App\Http\Controllers;

use App\Models\LokasiPejabat;
use Illuminate\Http\Request;

class LokasiPejabatController extends Controller
{
    public function index()
    {
        $lokasiList = LokasiPejabat::ensureAndAll();

        return view('lokasi.index', [
            'lokasiList' => $lokasiList,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'lokasi'       => 'required|string|max:160',
            'nama_pejabat' => 'nullable|string|max:160',
            'nip'          => 'nullable|string|max:60',
            'jabatan'      => 'nullable|string|max:200',
            'instansi'     => 'nullable|string|max:200',
        ]);

        $namaPejabat = trim((string) ($validated['nama_pejabat'] ?? ''));

        $item = LokasiPejabat::create([
            'lokasi'       => trim($validated['lokasi']),
            'nama_pejabat' => $namaPejabat,
            'nip'          => trim((string) ($validated['nip'] ?? '')),
            'jabatan'      => trim((string) ($validated['jabatan'] ?? '')),
            'instansi'     => trim((string) ($validated['instansi'] ?? '')),
            'has_pejabat'  => $namaPejabat !== '',
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'item' => $item]);
        }

        return redirect()->route('lokasi.index')
            ->with('success', 'Default penanggung jawab untuk "' . $item->lokasi . '" berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $item = LokasiPejabat::find($id);
        if (!$item) {
            return redirect()->route('lokasi.index')->with('error', 'Data lokasi tidak ditemukan.');
        }

        $validated = $request->validate([
            'lokasi'       => 'required|string|max:160',
            'nama_pejabat' => 'nullable|string|max:160',
            'nip'          => 'nullable|string|max:60',
            'jabatan'      => 'nullable|string|max:200',
            'instansi'     => 'nullable|string|max:200',
        ]);

        $namaPejabat = trim((string) ($validated['nama_pejabat'] ?? ''));

        $item->fill([
            'lokasi'       => trim($validated['lokasi']),
            'nama_pejabat' => $namaPejabat,
            'nip'          => trim((string) ($validated['nip'] ?? '')),
            'jabatan'      => trim((string) ($validated['jabatan'] ?? '')),
            'instansi'     => trim((string) ($validated['instansi'] ?? '')),
            'has_pejabat'  => $namaPejabat !== '',
        ]);
        $item->save();

        return redirect()->route('lokasi.index')
            ->with('success', 'Default penanggung jawab untuk "' . $item->lokasi . '" berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $item = LokasiPejabat::find($id);
        if (!$item) {
            return redirect()->route('lokasi.index')->with('error', 'Data lokasi tidak ditemukan.');
        }

        $namaLokasi = $item->lokasi;
        $item->delete();

        return redirect()->route('lokasi.index')
            ->with('success', 'Data lokasi "' . $namaLokasi . '" dihapus.');
    }
}
