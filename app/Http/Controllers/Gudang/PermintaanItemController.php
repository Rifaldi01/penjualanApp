<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\DetailItem;
use App\Models\Divisi;
use App\Models\Item;
use App\Models\ItemIn;
use App\Models\PermintaanItem;
use App\Services\SidebarNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PermintaanItemController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        PermintaanItem::where('status', 'pending')
            ->whereDate('created_at', '<', now()->subDays(7))
            ->delete();

        $bulan = $request->bulan;
        $tahun = $request->tahun;
        $divisiAsal = $request->divisi_asal;

        $query = PermintaanItem::with([
            'detailItem.itemIn',
            'divisiAsal',
            'divisiTujuan'
        ])
            ->whereNotIn('status', ['retur pending', 'retur'])
            ->where('divisi_id_tujuan', $request->user()->divisi_id);

        // FILTER BULAN
        if ($bulan) {
            $query->whereMonth('created_at', $bulan);
        }

        // FILTER TAHUN
        if ($tahun) {
            $query->whereYear('created_at', $tahun);
        }

        // FILTER DIVISI ASAL
        if ($divisiAsal) {
            $query->where('divisi_id_asal', $divisiAsal);
        }

        $permintaans = $query
            ->orderBy('status', 'asc')
            ->latest()
            ->get();

        $divisis = Divisi::where('id', '!=', Auth::user()->divisi_id)
            ->get();

        return view('gudang.permintaanitem.index', compact(
            'permintaans',
            'divisis',
            'bulan',
            'tahun',
            'divisiAsal'
        ));
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $divisi = Divisi::where('id', '!=', Auth::user()->divisi_id)
            ->where('status', 'active')
            ->get();
        return view('gudang.permintaanitem.create', compact( 'divisi'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // Validasi input
        $validated = $request->validate([
            'divisi_id_asal' => 'required|exists:divisis,id',
            'item_in_id' => 'required|array|min:1',
            'item_in_id.*' => 'required|distinct|exists:item_ins,id', // Memastikan ID Item yang diminta valid
            'jumlah' => 'required|array|min:1',
            'jumlah.*' => 'required|integer|min:1', // Validasi jumlah yang diminta
        ]);

        $divisiAsal = $validated['divisi_id_asal'];
        $availableCount = ItemIn::whereIn('id', $validated['item_in_id'])
            ->where('divisi_id', $divisiAsal)->where('is_external', false)
            ->whereIn('no_seri', Item::where('is_external', false)->select('no_seri'))->count();
        if ($availableCount !== count($validated['item_in_id'])) {
            return back()->withInput()->withErrors('Satu atau lebih Item sedang tidak tersedia atau sudah berada di luar PenjualanApp.');
        }
        $totalJumlah = 0; // Variabel untuk menghitung total jumlah

        // Menghitung total jumlah berdasarkan jumlah per item
        foreach ($validated['jumlah'] as $jumlahItem) {
            $totalJumlah += $jumlahItem; // Menambahkan jumlah item ke total
        }

        // Membuat permintaan item dan menyimpan total jumlah
        $permintaan = PermintaanItem::create([
            'divisi_id_asal' => $divisiAsal,
            'divisi_id_tujuan' => $request->user()->divisi_id,
            'kode' => 'REQ-' . strtoupper(uniqid()),
            'jumlah' => $totalJumlah, // Mengisi kolom jumlah dengan total jumlah yang diminta
            'status' => 'pending',
        ]);

        // Menyimpan detail item tanpa kolom jumlah di tabel detail_items
        foreach ($validated['item_in_id'] as $index => $item_in_id) {
            DetailItem::create([
                'permintaan_item_id' => $permintaan->id,
                'item_in_id' => $item_in_id, // Menyimpan ID item yang diminta
            ]);
        }
        SidebarNotificationService::broadcast($permintaan->divisi_id_asal);
        SidebarNotificationService::broadcast($permintaan->divisi_id_tujuan);
        // Redirect kembali dengan pesan sukses
        return redirect()->route('gudang.permintaanitem.index')->with('success', 'Permintaan berhasil dibuat!');
    }




    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $permintaan = PermintaanItem::findOrFail($id);

        // Hapus semua item di tabel item_ins yang memiliki no_seri yang sama
        DetailItem::where('permintaan_item_id', $permintaan->id)->delete();

        // Hapus item dari tabel items
        $permintaan->delete();
        return back()->with('success', 'Permintaan berhasil dibatalkan.');

    }
    public function fetchAccessories($divisi_id)
    {
        $accessories = ItemIn::where('divisi_id', $divisi_id)
            ->where('is_external', false)
            ->whereIn('no_seri', function($query) {
                $query->select('no_seri')->from('items');
            })
            ->get();

        return response()->json($accessories);
    }

    public function konfirmasi(Request $request)
    {
        PermintaanItem::where('status', 'pending')
            ->whereNotIn('status', ['retur pending', 'retur'])
            ->whereDate('created_at', '<', now()->subDays(7))
            ->delete();

        $bulan = $request->bulan;
        $tahun = $request->tahun;
        $divisiTujuan = $request->divisi_tujuan;

        $query = PermintaanItem::with([
            'detailItem.itemIn',
            'divisiAsal',
            'divisiTujuan'
        ])
            ->where('divisi_id_asal', $request->user()->divisi_id);

        // FILTER BULAN
        if ($bulan) {
            $query->whereMonth('created_at', $bulan);
        }

        // FILTER TAHUN
        if ($tahun) {
            $query->whereYear('created_at', $tahun);
        }

        // FILTER DIVISI TUJUAN
        if ($divisiTujuan) {
            $query->where('divisi_id_tujuan', $divisiTujuan);
        }

        $permintaans = $query
            ->orderBy('status', 'asc')
            ->latest()
            ->get();

        $divisis = Divisi::where('id', '!=', Auth::user()->divisi_id)
            ->get();

        return view('gudang.permintaanitem.konfirmasi', compact(
            'permintaans',
            'divisis',
            'bulan',
            'tahun',
            'divisiTujuan'
        ));
    }
    public function approve($id)
    {
        $permintaan = PermintaanItem::findOrFail($id);

        if ((int) Auth::user()->divisi_id !== (int) $permintaan->divisi_id_tujuan) {
            return redirect()->back()->withErrors('Anda tidak berhak menyetujui permintaan ini.');
        }

        try {
            DB::transaction(function () use ($id) {
                $permintaan = PermintaanItem::with('detailItem')
                    ->whereKey($id)->lockForUpdate()->firstOrFail();

                if ($permintaan->status !== 'pending') {
                    throw new \RuntimeException('Permintaan Item sudah diproses atau statusnya tidak valid.');
                }

                if ($permintaan->detailItem->isEmpty()) {
                    throw new \RuntimeException('Detail Item pada permintaan ini kosong.');
                }

                foreach ($permintaan->detailItem as $detail) {
                    $itemAsal = ItemIn::whereKey($detail->item_in_id)
                        ->where('divisi_id', $permintaan->divisi_id_asal)
                        ->where('is_external', false)
                        ->lockForUpdate()
                        ->first();

                    if (!$itemAsal) {
                        throw new \RuntimeException('Item '.$detail->item_in_id.' sudah tidak tersedia di divisi asal.');
                    }

                    $item = Item::where('no_seri', $itemAsal->no_seri)->where('is_external', false)->lockForUpdate()->first();
                    if (!$item) {
                        throw new \RuntimeException('Data master Item '.$itemAsal->no_seri.' tidak ditemukan.');
                    }

                    $itemAsal->update(['divisi_id' => $permintaan->divisi_id_tujuan]);
                    $item->update(['divisi_id' => $permintaan->divisi_id_tujuan]);
                }

                $permintaan->update(['status' => 'diterima']);
            }, 3);
        } catch (\Throwable $exception) {
            report($exception);
            return redirect()->back()->withErrors($exception->getMessage());
        }

        $permintaan = PermintaanItem::findOrFail($id);
        SidebarNotificationService::broadcast($permintaan->divisi_id_asal);
        SidebarNotificationService::broadcast($permintaan->divisi_id_tujuan);

        return redirect()->route('gudang.permintaanitem.index')->with('success', 'Permintaan berhasil diterima.');
    }
    public function receive($id)
    {
        $permintaan = PermintaanItem::findOrFail($id);

        // Pastikan user hanya dapat menerima jika mereka yang membuat permintaan
        if (Auth::user()->divisi_id != $permintaan->divisi_id_asal) {
            return redirect()->back()->withErrors('Anda tidak berhak menerima permintaan ini.');
        }

        $permintaan->update(['status' => 'disetujui']);
        SidebarNotificationService::broadcast($permintaan->divisi_id_asal);
        SidebarNotificationService::broadcast($permintaan->divisi_id_tujuan);
        return redirect()->route('gudang.permintaanitem.konfirmasi')->with('success', 'Permintaan disetujui.');
    }
    public function retur(Request $request)
    {
        $returs = PermintaanItem::with(['detailItem.itemIn', 'divisiAsal', 'divisiTujuan'])
            ->whereIn('status', ['retur pending', 'retur'])
            ->where('divisi_id_asal', $request->user()->divisi_id)
            ->orderBy('status', 'asc')
            ->get();
        $returminta = PermintaanItem::with(['detailItem', 'divisiAsal', 'divisiTujuan'])
            ->whereIn('status', ['retur pending', 'retur'])
            ->where('divisi_id_tujuan', $request->user()->divisi_id)
            ->orderBy('status', 'asc') // Mengurutkan dari data yang baru ditambahkan
            ->get();
        return view('gudang.permintaanitem.retur', compact('returs', 'returminta' ));
    }
    public function returRequest($id)
    {
        $permintaan = PermintaanItem::findOrFail($id);

        if (Auth::user()->divisi_id != $permintaan->divisi_id_tujuan) {
            return back()->withErrors('Tidak berhak retur.');
        }

        if ($permintaan->status != 'diterima') {
            return back()->withErrors('Status belum diterima.');
        }

        $permintaan->update([
            'status' => 'retur pending'
        ]);
        SidebarNotificationService::broadcast($permintaan->divisi_id_asal);
        SidebarNotificationService::broadcast($permintaan->divisi_id_tujuan);
        return back()->with('success','Permintaan retur dikirim.');
    }
    public function returApprove($id)
    {
        // Ambil permintaan item beserta relasi terkait
        $permintaan = PermintaanItem::with(['detailItem', 'divisiAsal', 'divisiTujuan'])->findOrFail($id);

        // Validasi: Pastikan hanya divisi tujuan yang dapat menyetujui
        if (Auth::user()->divisi_id != $permintaan->divisi_id_asal) {
            return redirect()->back()->withErrors('Anda tidak berhak menyetujui permintaan ini.');
        }

        // Proses setiap detail item
        foreach ($permintaan->detailItem as $detail) {
            // Ambil item dari divisi asal
            $itemAsal = ItemIn::where('id', $detail->item_in_id)
                ->where('divisi_id', $permintaan->divisi_id_tujuan)
                ->first();

            // Pastikan item ditemukan sebelum melakukan update
            if ($itemAsal) {
                // Update divisi_id pada tabel item_in ke divisi tujuan (yang sedang login)
                $itemInUpdate = ItemIn::where('id', $detail->item_in_id)
                    ->update(['divisi_id' => Auth::user()->divisi_id]);

                // Ambil data item berdasarkan no_seri dari tabel items
                $item = Item::where('no_seri', $itemAsal->no_seri)->first();

                // Pastikan item ditemukan dan update divisi_id pada tabel items
                if ($item) {
                    $item->divisi_id = Auth::user()->divisi_id; // Update divisi_id ke divisi tujuan
                    $item->save(); // Simpan perubahan
                }
            }
        }

        // Update status permintaan menjadi 'diterima'
        $permintaan->update(['status' => 'retur']);
        SidebarNotificationService::broadcast($permintaan->divisi_id_asal);
        SidebarNotificationService::broadcast($permintaan->divisi_id_tujuan);
        // Redirect ke halaman permintaan dengan pesan sukses
        return back()->with('success', 'Retur diterima.');
    }
}
