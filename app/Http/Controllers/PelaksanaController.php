<?php

namespace App\Http\Controllers;

use App\Models\Pelaksana;
use Illuminate\Http\Request;

class PelaksanaController extends Controller
{
    public function index()
    {
        $pelaksanaList = Pelaksana::allOrdered();

        return view('pelaksana.index', [
            'pelaksanaList' => $pelaksanaList,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'             => 'required|string|max:160',
            'nip'              => 'nullable|string|max:60',
            'pangkat_golongan' => 'nullable|string|max:120',
            'jabatan'          => 'nullable|string|max:200',
            'tingkat_biaya'    => 'nullable|string|max:10',
        ]);

        $pelaksana = Pelaksana::create([
            'nama'             => trim($validated['nama']),
            'nip'              => trim((string) ($validated['nip'] ?? '')) ?: '-',
            'pangkat_golongan' => trim((string) ($validated['pangkat_golongan'] ?? '')),
            'jabatan'          => trim((string) ($validated['jabatan'] ?? '')),
            'tingkat_biaya'    => trim((string) ($validated['tingkat_biaya'] ?? '')) ?: 'C',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok'        => true,
                'pelaksana' => [
                    'id'               => (string) $pelaksana->_id,
                    'nama'             => $pelaksana->nama,
                    'nip'              => $pelaksana->nip,
                    'pangkat_golongan' => $pelaksana->pangkat_golongan,
                    'jabatan'          => $pelaksana->jabatan,
                    'tingkat_biaya'    => $pelaksana->tingkat_biaya,
                ],
            ]);
        }

        return redirect()->route('pelaksana.index')
            ->with('success', 'Data pelaksana "' . $pelaksana->nama . '" berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $pelaksana = Pelaksana::find($id);
        if (!$pelaksana) {
            return redirect()->route('pelaksana.index')->with('error', 'Data pelaksana tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama'             => 'required|string|max:160',
            'nip'              => 'nullable|string|max:60',
            'pangkat_golongan' => 'nullable|string|max:120',
            'jabatan'          => 'nullable|string|max:200',
            'tingkat_biaya'    => 'nullable|string|max:10',
        ]);

        $pelaksana->fill([
            'nama'             => trim($validated['nama']),
            'nip'              => trim((string) ($validated['nip'] ?? '')) ?: '-',
            'pangkat_golongan' => trim((string) ($validated['pangkat_golongan'] ?? '')),
            'jabatan'          => trim((string) ($validated['jabatan'] ?? '')),
            'tingkat_biaya'    => trim((string) ($validated['tingkat_biaya'] ?? '')) ?: 'C',
        ]);
        $pelaksana->save();

        return redirect()->route('pelaksana.index')
            ->with('success', 'Data pelaksana "' . $pelaksana->nama . '" berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $pelaksana = Pelaksana::find($id);
        if (!$pelaksana) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false], 404);
            }
            return redirect()->route('pelaksana.index')->with('error', 'Data pelaksana tidak ditemukan.');
        }

        $nama = $pelaksana->nama;
        $pelaksana->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('pelaksana.index')
            ->with('success', 'Data pelaksana "' . $nama . '" dihapus.');
    }
}
