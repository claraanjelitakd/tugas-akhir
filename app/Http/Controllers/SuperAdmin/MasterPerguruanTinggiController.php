<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Kabupaten;
use App\Models\LogActivity;
use App\Models\Propinsi;
use App\Models\RefNegara;
use App\Models\RefPerguruanTinggi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MasterPerguruanTinggiController
 *
 * Mengelola CRUD data referensi perguruan tinggi (F18B) pada panel Superadmin.
 */
class MasterPerguruanTinggiController extends Controller
{
    /**
     * Menampilkan daftar perguruan tinggi dengan pencarian dan paginasi.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $kodeProvinsi = trim((string) $request->input('kode_provinsi', ''));

        $items = RefPerguruanTinggi::query()
            ->with(['provinsi:kode_provinsi,nama_provinsi', 'kabupaten:kode_kabupaten,nama_kabupaten'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('nama_pt', 'like', '%'.$search.'%')
                        ->orWhere('kode_pt', 'like', '%'.$search.'%')
                        ->orWhere('singkatan', 'like', '%'.$search.'%');
                });
            })
            ->when($kodeProvinsi !== '', function ($query) use ($kodeProvinsi): void {
                $query->where('kode_provinsi', $kodeProvinsi);
            })
            ->orderBy('nama_pt')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('SuperAdmin/PerguruanTinggi/Index', [
            'items' => $items,
            'filters' => [
                'search' => $search,
                'kode_provinsi' => $kodeProvinsi,
            ],
            'provinces' => Propinsi::orderBy('nama_provinsi')->get(['kode_provinsi', 'nama_provinsi']),
            'kabupatens' => Kabupaten::orderBy('nama_kabupaten')->get(['kode_kabupaten', 'kode_provinsi', 'nama_kabupaten']),
            'negaras' => RefNegara::orderBy('nama_negara')->get(['kode_negara', 'nama_negara']),
        ]);
    }

    /**
     * Menambahkan perguruan tinggi baru ke master referensi.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_pt' => 'nullable|string|max:50|unique:ref_perguruan_tinggi,kode_pt',
            'nama_pt' => 'required|string|max:255',
            'singkatan' => 'nullable|string|max:50',
            'status_pt' => 'nullable|string|max:50',
            'kode_negara' => 'nullable|string|max:10',
            'kode_provinsi' => 'nullable|string|max:10|exists:propinsi,kode_provinsi',
            'kode_kabupaten' => 'nullable|string|max:10|exists:kabupaten,kode_kabupaten',
            'is_active' => 'boolean',
        ]);

        $kodeNegara = filled($validated['kode_negara'] ?? null) ? trim((string) $validated['kode_negara']) : 'ID';

        $item = RefPerguruanTinggi::create([
            'kode_pt' => filled($validated['kode_pt'] ?? null) ? trim((string) $validated['kode_pt']) : null,
            'nama_pt' => trim((string) $validated['nama_pt']),
            'singkatan' => filled($validated['singkatan'] ?? null) ? trim((string) $validated['singkatan']) : null,
            'status_pt' => filled($validated['status_pt'] ?? null) ? trim((string) $validated['status_pt']) : 'Aktif',
            'kode_negara' => $kodeNegara,
            'kode_provinsi' => $kodeNegara === 'ID' && filled($validated['kode_provinsi'] ?? null) ? $validated['kode_provinsi'] : null,
            'kode_kabupaten' => $kodeNegara === 'ID' && filled($validated['kode_kabupaten'] ?? null) ? $validated['kode_kabupaten'] : null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        LogActivity::record('MASTER_PT_CREATED', 'Menambahkan referensi perguruan tinggi: '.$item->nama_pt, $item);

        return redirect()->back()->with('success', 'Perguruan tinggi berhasil ditambahkan.');
    }

    /**
     * Memperbarui data perguruan tinggi.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $item = RefPerguruanTinggi::findOrFail($id);

        $validated = $request->validate([
            'kode_pt' => 'nullable|string|max:50|unique:ref_perguruan_tinggi,kode_pt,'.$item->id,
            'nama_pt' => 'required|string|max:255',
            'singkatan' => 'nullable|string|max:50',
            'status_pt' => 'nullable|string|max:50',
            'kode_negara' => 'nullable|string|max:10',
            'kode_provinsi' => 'nullable|string|max:10|exists:propinsi,kode_provinsi',
            'kode_kabupaten' => 'nullable|string|max:10|exists:kabupaten,kode_kabupaten',
            'is_active' => 'boolean',
        ]);

        $kodeNegara = filled($validated['kode_negara'] ?? null) ? trim((string) $validated['kode_negara']) : 'ID';

        $item->update([
            'kode_pt' => filled($validated['kode_pt'] ?? null) ? trim((string) $validated['kode_pt']) : null,
            'nama_pt' => trim((string) $validated['nama_pt']),
            'singkatan' => filled($validated['singkatan'] ?? null) ? trim((string) $validated['singkatan']) : null,
            'status_pt' => filled($validated['status_pt'] ?? null) ? trim((string) $validated['status_pt']) : $item->status_pt,
            'kode_negara' => $kodeNegara,
            'kode_provinsi' => $kodeNegara === 'ID' && filled($validated['kode_provinsi'] ?? null) ? $validated['kode_provinsi'] : null,
            'kode_kabupaten' => $kodeNegara === 'ID' && filled($validated['kode_kabupaten'] ?? null) ? $validated['kode_kabupaten'] : null,
            'is_active' => $validated['is_active'] ?? $item->is_active,
        ]);

        LogActivity::record('MASTER_PT_UPDATED', 'Memperbarui referensi perguruan tinggi: '.$item->nama_pt, $item);

        return redirect()->back()->with('success', 'Data perguruan tinggi berhasil diperbarui.');
    }

    /**
     * Menghapus data perguruan tinggi.
     */
    public function destroy(int $id): RedirectResponse
    {
        $item = RefPerguruanTinggi::findOrFail($id);
        $nama = $item->nama_pt;
        $item->delete();

        LogActivity::record('MASTER_PT_DELETED', 'Menghapus referensi perguruan tinggi: '.$nama);

        return redirect()->back()->with('success', 'Perguruan tinggi berhasil dihapus.');
    }
}
