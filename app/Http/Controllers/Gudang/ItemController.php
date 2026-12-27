<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemIn;
use App\Models\ItemSale;
use App\Models\RentalIntegrationTransferLine;
use App\Models\Pembelian;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Milon\Barcode\DNS1D;
use Picqer\Barcode\BarcodeGeneratorHTML;
use Picqer\Barcode\BarcodeGeneratorPNG;
use RealRashid\SweetAlert\Facades\Alert;

class ItemController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | AKSES LIHAT DIVISI LAIN
    |--------------------------------------------------------------------------
    | User gudang dari divisi ID 1 boleh MELIHAT data semua divisi,
    | tetapi hanya boleh mengubah (tambah/edit/hapus) data divisinya sendiri.
    */
    const DIVISI_PUSAT = 1;

    // Divisi yang tidak ditampilkan di pilihan dropdown divisi
    const DIVISI_DISEMBUNYIKAN = [6];

    private function canViewAllDivisi()
    {
        return (int) Auth::user()->divisi_id === self::DIVISI_PUSAT;
    }

    /**
     * Divisi yang sedang ditampilkan: id divisi, atau 'all'.
     */
    private function resolveDivisiId(Request $request)
    {
        $own = (int) Auth::user()->divisi_id;

        if (!$this->canViewAllDivisi()) {
            return $own;
        }

        $requested = $request->query('divisi_id');

        if ($requested === 'all') {
            return 'all';
        }

        if ($requested !== null && $requested !== '' && Divisi::whereKey($requested)->where('status', 'active')->whereNotIn('id', self::DIVISI_DISEMBUNYIKAN)->exists()) {
            return (int) $requested;
        }

        return $own;
    }

    private function authorizeOwnDivisi($model)
    {
        if ((int) $model->divisi_id !== (int) Auth::user()->divisi_id) {
            abort(403, 'Data divisi lain hanya bisa dilihat, tidak bisa diubah.');
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $title = 'Delete Item!';
        $text = "Are you sure you want to delete?";
        confirmDelete($title, $text);
        $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();

        $ownDivisiId = (int) Auth::user()->divisi_id;
        $canViewAll = $this->canViewAllDivisi();
        $selectedDivisi = $this->resolveDivisiId($request);
        $divisiList = $canViewAll ? Divisi::where('status', 'active')->whereNotIn('id', self::DIVISI_DISEMBUNYIKAN)->orderBy('name')->get() : collect();

        $items = Item::with(['divisi', 'cat'])->where('is_external', false)
            ->when($selectedDivisi !== 'all', function ($query) use ($selectedDivisi) {
                $query->where('divisi_id', $selectedDivisi);
            })
            ->get();
        $barcodes = [];

        foreach ($items as $item) {
            // Menghasilkan barcode untuk setiap item berdasarkan no_seri
            $barcode = base64_encode($generator->getBarcode($item->no_seri, $generator::TYPE_CODE_128));
            $barcodes[$item->id] = $barcode;
        }
        $setting = Setting::where('divisi_id', $ownDivisiId)->first();
        $cat = ItemCategory::all();
        return view('gudang.item.index', compact(
            'items', 'barcodes', 'setting', 'cat',
            'ownDivisiId', 'canViewAll', 'selectedDivisi', 'divisiList'
        ));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create($id = null)
    {
        $inject = [
            'url' => route('gudang.item.store'),
            'divisi' => Divisi::pluck('name', 'id')->toArray(),
        ];

        if ($id) {
            $item = Item::whereId($id)->first();

            if ($item) {
                $this->authorizeOwnDivisi($item);
            }

            // Mencari kode_msk yang sesuai dengan no_seri di table item_ins
            $itemIn = ItemIn::where('no_seri', $item->no_seri)->first();

            $inject = [
                'url' => route('gudang.item.update', $id),
                'divisi' => Divisi::pluck('name', 'id')->toArray(),
                'item' => $item,
                'itemIn' => $itemIn // Masukkan itemIn untuk diakses di Blade
            ];
        }

        $cat = ItemCategory::all();
        return view('gudang.item.create', $inject, compact('cat'));
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        return $this->save($request);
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
        return $this->create($id);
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
        return $this->save($request, $id);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        // Cari item berdasarkan ID
        $item = Item::findOrFail($id);
        $this->authorizeOwnDivisi($item);

        // Hapus semua item di tabel item_ins yang memiliki no_seri yang sama
        ItemIn::where('no_seri', $item->no_seri)->delete();

        // Hapus item dari tabel items
        $item->delete();

        // Tampilkan alert sukses

        return back()->withSuccess('Success', 'Delete Item Success');
    }

    private function save(Request $request)
    {
        $request->validate([
            'name.*' => 'required',
            'itemcategory_id.*' => 'required',
            'no_seri.*' => 'required',
        ]);

        $divisiId = Auth::user()->divisi_id;

        // Alat milik divisi lain tidak boleh diubah
        $editIds = array_filter((array) $request->id);
        if (!empty($editIds)) {
            $foreign = Item::whereIn('id', $editIds)->where('divisi_id', '!=', $divisiId)->exists();
            abort_if($foreign, 403, 'Data divisi lain hanya bisa dilihat, tidak bisa diubah.');
        }

        $duplicateSerials = [];
        $savedCount = 0;

        foreach ($request->name as $index => $name) {

            $id = $request->id[$index] ?? null;
            $noSeri = trim($request->no_seri[$index] ?? '');
            $kodeMsk = $request->kode_msk[$index] ?? null;

            /*
            |--------------------------------------------------------------------------
            | Cek no_seri
            |--------------------------------------------------------------------------
            | Jika sedang edit data yang sama, jangan dianggap duplicate.
            */
            $query = Item::where('no_seri', $noSeri);

            if ($id) {
                $query->where('id', '!=', $id);
            }

            $existingItem = $query->first();

            if ($existingItem) {
                $duplicateSerials[] = $noSeri;

                // Lewati baris ini, lanjutkan ke alat berikutnya
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Simpan / Update Item
            |--------------------------------------------------------------------------
            */
            $item = Item::updateOrCreate(
                ['id' => $id],
                [
                    'itemcategory_id' => $request->itemcategory_id[$index],
                    'name' => $name,
                    'no_seri' => $noSeri,
                    'region' => $request->region[$index] ?? null,
                    'created_at' => $request->created_at[$index] ?? now(),
                    'divisi_id' => $divisiId,
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Simpan ItemIn
            |--------------------------------------------------------------------------
            */
            ItemIn::updateOrCreate(
                ['no_seri' => $item->no_seri],
                [
                    'itemcategory_id' => $item->itemcategory_id,
                    'divisi_id' => $item->divisi_id,
                    'name' => $item->name,
                    'region' => $item->region,
                    'created_at' => $item->created_at,
                    'kode_msk' => $kodeMsk,
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Simpan Pembelian
            |--------------------------------------------------------------------------
            */
            if ($kodeMsk) {
                Pembelian::firstOrCreate(
                    [
                        'invoice' => $kodeMsk,
                        'divisi_id' => $divisiId,
                    ],
                    [
                        'status' => '1',
                    ]
                );
            }

            $savedCount++;
        }

        /*
        |--------------------------------------------------------------------------
        | Alert
        |--------------------------------------------------------------------------
        */

        if (count($duplicateSerials) > 0) {

            $duplicateList = implode(', ', $duplicateSerials);

            if ($savedCount > 0) {

                Alert::warning(
                    'Sebagian Data Disimpan',
                    $savedCount . ' alat berhasil disimpan. No. Seri berikut sudah tersedia: ' . $duplicateList
                );

            } else {

                Alert::error(
                    'Data Tidak Disimpan',
                    'No. Seri berikut sudah tersedia: ' . $duplicateList
                );
            }

        } else {

            Alert::success(
                'Success',
                $savedCount . ' data alat berhasil disimpan'
            );
        }

        return redirect()->route('gudang.item.index');
    }

    public function download(Item $item)
    {
        $generator = new BarcodeGeneratorPNG();
        $barcode = $generator->getBarcode($item->no_seri, $generator::TYPE_CODE_128);

        $fileName = 'barcode-' . $item->no_seri . '.png';


        return Response($barcode, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"'
        ]);
    }

    public function report()
    {
        // Ambil data item yang terjual
        $report = ItemSale::with('itemCategory')->get();

        // Ambil semua kategori
        $categories = ItemCategory::all();

        // Hitung frekuensi penjualan per kategori
        $categorySalesCount = $categories->mapWithKeys(function ($category) use ($report) {
            // Hitung jumlah penjualan untuk setiap kategori
            $count = $report->filter(function ($sale) use ($category) {
                return $sale->itemCategory->id == $category->id;
            })->count();

            return [$category->name => $count];
        });

        // Temukan kategori yang sering terjual dan jarang terjual
        $mostSoldCategories = $categorySalesCount->sortDesc()->take(5); // 5 kategori paling sering terjual
        $leastSoldCategories = $categorySalesCount->sort()->take(5); // 5 kategori paling jarang terjual

        return view('gudang.report-item.index', compact('report', 'categories', 'mostSoldCategories', 'leastSoldCategories', 'categorySalesCount'));
    }
    public function itemin()
    {
        $itemin = ItemIn::where('divisi_id', Auth::user()->divisi_id)->with('cat')->get();

        return view('gudang.item.itemin', compact('itemin'));
    }
    public function itemout()
    {
        $itemout = ItemSale::whereHas('sale.divisi', function ($query){
            $query->where('divisi_id', Auth::user()->divisi_id);
        })
            ->with('itemCategory')->get();

        // Alat dari Rental dicatat pada daftar Barang Keluar setelah dikirim.
        $rentalOutgoingLines = RentalIntegrationTransferLine::query()
            ->where('item_type', 'item')
            ->whereHas('transfer', function ($query) {
                $query->where('direction', 'incoming')
                    ->where('source_division_id', Auth::user()->divisi_id)
                    ->whereNotNull('stock_moved_at');
            })
            ->with(['item.cat', 'transfer'])
            ->get()
            ->sortByDesc(fn ($line) => $line->transfer?->shipped_at ?? $line->created_at)
            ->values();

        return view('gudang.item.itemin', compact('itemout', 'rentalOutgoingLines'));
    }
    public function print(Request $request)
    {
        // Ambil ID accessories yang dipilih dan jumlah barcode
        $selectedItems = $request->input('items', []);
        $barcodeQuantities = $request->input('barcode_quantity', []);

        // Validasi apakah ada accessories yang dipilih
        if (!$request->has('items') || !is_array($request->items)) {
            return redirect()->back()->withErrors(['error' => 'Pilih minimal 4 accessories untuk dicetak.']);
        }

        // Ambil data accessories yang dipilih
        $items = Item::whereIn('id', $request->items)->get();
        $setting = Setting::where('divisi_id', Auth::user()->divisi_id)->get();

        if ($items->isEmpty()) {
            return redirect()->back()->withErrors(['error' => 'Accessories yang dipilih tidak ditemukan.']);
        }

        // Hitung total jumlah barcode yang diminta
        $totalBarcodes = 0;
        foreach ($request->input('barcode_quantity', []) as $quantity) {
            $totalBarcodes += (int)$quantity;
        }

        // Validasi jumlah minimal barcode atau accessories
        if ($totalBarcodes < 4 && count($request->items) < 4) {
            return redirect()->back()->withErrors(['error' => 'Jika jumlah barcode kurang dari 4, maka minimal pilih 4 accessories.']);
        }


        // Ambil data accessories berdasarkan ID yang dipilih
        $barcodes = Item::whereIn('id', $selectedItems)
            ->select('id', 'no_seri', 'name')
            ->get();

        $generator = new BarcodeGeneratorHTML();
        $barcodePaths = [];
        $invalidBarcodes = [];

        // Generate barcode untuk masing-masing accessories
        foreach ($barcodes as $items) {
            $codeLength = strlen($items->no_seri);

            // Validasi panjang barcode


            $quantity = $barcodeQuantities[$items->id] ?? 1; // Default 1 jika tidak diisi
            $barcodePaths[$items->id] = [];
            for ($i = 0; $i < $quantity; $i++) {
                $barcodePaths[$items->id][] = $generator->getBarcode($items->no_seri, $generator::TYPE_CODE_128, 1.99, 30);
            }
        }

        // Jika ada barcode tidak valid, tampilkan pesan error


        // Render PDF
        $html = view('gudang.item.barcode-pdf', [
            'items' => $barcodes,
            'barcodePath' => $barcodePaths,
            'setting' => $setting,
        ])->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->stream('barcode-item.pdf', ['Attachment' => false]);
    }
    public function reject($id)
    {
        $this->authorizeOwnDivisi(Item::findOrFail($id));

        // Update hanya item dengan ID yang diberikan dan status 0
        $item = Item::where('id', $id)->where('status', 0)->first();

        if ($item) {
            $item->update(['status' => 1]);
            return back()->with('success', 'Item berhasil direject.');
        }

        return back()->with('error', 'Item tidak ditemukan atau sudah direject.');
    }

    public function redy($id)
    {
        $this->authorizeOwnDivisi(Item::findOrFail($id));

        // Update hanya item dengan ID yang diberikan dan status 0
        $item = Item::where('id', $id)->where('status', 1)->first();

        if ($item) {
            $item->update(['status' => 0]);
            return back()->with('success', 'Item sudah redy.');
        }

        return back()->with('error', 'Item tidak ditemukan atau sudah direject.');
    }
    public function khusus($id)
    {
        $this->authorizeOwnDivisi(Item::findOrFail($id));

        // Update hanya item dengan ID yang diberikan dan status 0
        $item = Item::where('id', $id)->first();

        if ($item) {
            $item->update(['status' => 2]);
            return back()->with('success', 'Item Khusus.');
        }

        return back()->with('error', 'Item tidak ditemukan atau sudah direject.');
    }
    public function setting(Request $request)
    {
        $divisiId = Auth::user()->divisi_id;

        // Cek apakah sudah ada data untuk divisi ini
        $setting = Setting::where('divisi_id', $divisiId)->first();

        if ($setting) {
            // Jika sudah ada, update data
            $setting->update([
                'width' => $request->input('width'),
                'height' => $request->input('height'),
            ]);
        } else {
            // Jika belum ada, buat data baru
            Setting::create([
                'divisi_id' => $divisiId,
                'width' => $request->input('width'),
                'height' => $request->input('height'),
            ]);
        }

        return back()->withSuccess('Ukuran diatur');
    }
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:items,id'
        ]);

        // Alat milik divisi lain tidak boleh dihapus
        $foreign = Item::whereIn('id', $request->ids)
            ->where('divisi_id', '!=', Auth::user()->divisi_id)
            ->exists();

        if ($foreign) {
            return response()->json([
                'status' => false,
                'message' => 'Data divisi lain hanya bisa dilihat, tidak bisa dihapus'
            ], 403);
        }

        try {
            // Ambil semua no_seri dari item yang dipilih
            $noSeriList = Item::whereIn('id', $request->ids)
                ->pluck('no_seri');

            // Hapus semua data di item_ins yang no_seri sama
            ItemIn::whereIn('no_seri', $noSeriList)->delete();

            // Hapus item
            Item::whereIn('id', $request->ids)->delete();

            return response()->json([
                'status' => true,
                'message' => 'Data item berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Gagal menghapus data'
            ], 500);
        }
    }

}
