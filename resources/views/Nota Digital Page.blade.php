@php
    $isOwnerViewer = in_array(auth()->user()->role ?? '', ['admin', 'owner']);
    $isPosOrder = ($order->sumber_transaksi ?? 'online') === 'pos';
    $canPrintNota = ($order->status ?? '') === 'selesai';
@endphp

@extends($isOwnerViewer ? 'layouts.owner' : 'layouts.pelanggan')

@section('title', 'Nota Digital #' . ($order->kode ?? 'Pesanan') . ' - Kopi Tiga Titik')
@section('active_menu', $isOwnerViewer ? 'pos' : 'pesanan-saya')
@section('page_title', $isPosOrder ? 'Nota Transaksi POS Lapak' : 'Nota Digital Pesanan')
@section('role_badge', $isOwnerViewer ? 'OWNER' : 'PELANGGAN')
@section('page_subtitle', 'Bukti transaksi resmi dan rincian pemenuhan pesanan Kopi Tiga Titik')

@section('header_actions')
    <div class="flex items-center gap-1.5 sm:gap-2 print:hidden">
        @if($canPrintNota)
            <!-- Tombol Unduh PDF (Hanya aktif saat status Selesai - TC-14) -->
            <button type="button" 
                    id="btn-download-pdf-nav"
                    onclick="downloadReceiptPdf()" 
                    class="w-8 h-8 sm:w-auto px-0 sm:px-3 py-0 sm:py-1.5 bg-blue-900 hover:bg-blue-800 active:scale-95 text-white rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition-all shadow-xs cursor-pointer shrink-0" 
                    title="Unduh Nota Digital PDF">
                <span class="material-symbols-outlined text-base">file_download</span>
                <span class="hidden sm:inline">Unduh PDF</span>
            </button>

            <!-- Tombol Cetak Nota -->
            <button type="button" 
                    onclick="window.print()" 
                    class="w-8 h-8 sm:w-auto px-0 sm:px-3 py-0 sm:py-1.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 rounded-xl text-xs font-semibold flex items-center justify-center gap-1 transition-all shadow-2xs cursor-pointer shrink-0" 
                    title="Cetak Nota">
                <span class="material-symbols-outlined text-base">print</span>
                <span class="hidden sm:inline">Cetak</span>
            </button>
        @endif

        @if($isPosOrder && $isOwnerViewer)
            <!-- Kembali ke POS Kasir -->
            <a href="{{ route('owner.pos') }}" 
               class="w-8 h-8 sm:w-auto px-0 sm:px-3 py-0 sm:py-1.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 rounded-xl text-xs font-semibold flex items-center justify-center gap-1 transition-colors shadow-2xs shrink-0" 
               title="Kembali ke POS Kasir">
                <span class="material-symbols-outlined text-base">point_of_sale</span>
                <span class="hidden sm:inline">Kasir POS</span>
            </a>
        @else
            <!-- Tombol Lacak Live -->
            <a href="{{ route('tracking.detail', $order->kode) }}" 
               class="w-8 h-8 sm:w-auto px-0 sm:px-3 py-0 sm:py-1.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 rounded-xl text-xs font-semibold flex items-center justify-center gap-1 transition-colors shadow-2xs shrink-0" 
               title="Pantau Status Pesanan Live">
                <span class="material-symbols-outlined text-base">track_changes</span>
                <span class="hidden sm:inline">Lacak</span>
            </a>
        @endif
    </div>
@endsection

@section('content')

<div class="max-w-2xl mx-auto w-full flex flex-col gap-4 sm:gap-5">

    <!-- Card Nota Digital Utama (Printable) -->
    <div id="printable-receipt" class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-8 shadow-xs border border-slate-200/90 flex flex-col gap-5 sm:gap-6 relative overflow-hidden">
        
        <!-- Watermark / Dekorasi Latar -->
        <div class="absolute -right-8 -top-8 w-36 h-36 bg-blue-50/50 rounded-full pointer-events-none blur-2xl"></div>

        <!-- Header Nota dengan Logo Resmi Kopi Tiga Titik -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 sm:pb-6 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 sm:w-14 sm:h-14 bg-white rounded-2xl border border-slate-200/90 shadow-2xs flex items-center justify-center p-1.5 shrink-0 overflow-hidden">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Kopi Tiga Titik" class="w-full h-full object-contain" onerror="this.onerror=null; this.src='https://placehold.co/100x100/1e3a8a/ffffff?text=KTT'" />
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base font-black text-slate-900 uppercase tracking-tight font-['Plus_Jakarta_Sans'] truncate sm:whitespace-normal">
                        {{ $sellerStoreName ?? 'Kopi Tiga Titik Mojokerto' }}
                    </h2>
                    <p class="text-[11px] text-slate-500 leading-tight mt-0.5">
                        {{ $sellerStoreAddress ?? 'Jl. Kuwung, Mergelo, Kec. Magersari, Kota Mojokerto' }}
                    </p>
                    <p class="text-[10px] text-slate-400 font-mono mt-0.5">
                        WhatsApp: {{ $sellerWaDisplay ?? '0857-1088-5120' }}
                    </p>
                </div>
            </div>

            <div class="flex flex-row sm:flex-col justify-between sm:items-end items-center pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100/80">
                <div class="text-left sm:text-right">
                    <span class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-slate-400 block">NOMOR NOTA RESMI</span>
                    <span class="text-xs sm:text-base font-extrabold text-blue-900 font-mono tracking-tight block">
                        #{{ $order->kode }}
                    </span>
                </div>
                <span class="text-[10px] text-slate-500 text-right font-medium">
                    {{ $order->created_at ? $order->created_at->translatedFormat('d M Y, H:i') . ' WIB' : now()->translatedFormat('d M Y, H:i') . ' WIB' }}
                </span>
            </div>
        </div>

        <!-- Badge Status Transaksi & Pembayaran -->
        @php
            $isCancelledNota = $order->status === 'dibatalkan'
                || ($order->payment && in_array($order->payment->status, ['gagal', 'kedaluwarsa'], true));
            $isPaidNota = !$isCancelledNota
                && ($isPosOrder || ($order->payment && $order->payment->isSuccess()) || in_array($order->status, ['diproses', 'dikirim', 'selesai'], true));

            if ($isCancelledNota) {
                $notaStatusLabel = match ($order->payment?->status) {
                    'kedaluwarsa' => 'KEDALUWARSA',
                    'gagal' => 'GAGAL',
                    default => 'DIBATALKAN',
                };
                $notaBoxClass = 'bg-rose-100 text-rose-700';
                $notaBadgeClass = 'bg-rose-600 text-white';
                $notaIcon = 'cancel';
            } elseif ($isPaidNota) {
                $notaStatusLabel = $isPosOrder
                    ? (($order->payment?->metode_pembayaran ?? 'tunai') === 'tunai' ? 'LUNAS (TUNAI LAPAK)' : 'LUNAS (QRIS LAPAK)')
                    : 'LUNAS (VERIFIKASI QRIS)';
                $notaBoxClass = 'bg-emerald-100 text-emerald-800';
                $notaBadgeClass = 'bg-emerald-600 text-white';
                $notaIcon = 'verified';
            } else {
                $notaStatusLabel = 'MENUNGGU PEMBAYARAN';
                $notaBoxClass = 'bg-amber-100 text-amber-700';
                $notaBadgeClass = 'bg-amber-600 text-white';
                $notaIcon = 'schedule';
            }
        @endphp
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 bg-slate-50 rounded-2xl border border-slate-200/80">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-xl {{ $notaBoxClass }} flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-lg">{{ $notaIcon }}</span>
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-bold text-slate-900">Status Pembayaran:</span>
                        <span class="px-2 py-0.5 {{ $notaBadgeClass }} font-extrabold text-[10px] rounded-md tracking-wider">
                            {{ $notaStatusLabel }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 truncate mt-0.5">
                        @if($isPosOrder)
                            Ref: {{ $order->kode }} • POS Kasir Offline (Dikonfirmasi Owner)
                        @else
                            Ref: {{ $order->payment?->referensi_provider ?? $order->kode }} • Kanal QRIS Sandbox
                        @endif
                    </p>
                </div>
            </div>

            <div class="sm:text-right shrink-0">
                @if($isPaidNota)
                    <span class="text-[10px] text-slate-500 block">Waktu Verifikasi Lunas:</span>
                    <span class="text-[11px] font-bold text-slate-800 font-mono">
                        {{ $order->payment?->waktu_verifikasi ? $order->payment->waktu_verifikasi->translatedFormat('d M Y, H:i') . ' WIB' : ($order->created_at ? $order->created_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Otomatis Server') }}
                    </span>
                @elseif($isCancelledNota)
                    <span class="text-[10px] text-slate-500 block">Status Pembayaran:</span>
                    <span class="text-[11px] font-bold text-rose-700 font-mono">
                        Belum Dibayar / Dibatalkan
                    </span>
                @else
                    <span class="text-[10px] text-slate-500 block">Batas Waktu Pembayaran:</span>
                    <span class="text-[11px] font-bold text-amber-700 font-mono">
                        {{ $order->expires_at ? $order->expires_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Menunggu Verifikasi' }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Data Pemesan & Rincian Pemenuhan (Pengiriman vs Ambil Sendiri vs POS Lapak) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            
            <!-- Info Pelanggan -->
            <div class="p-4 bg-white rounded-2xl border border-slate-200/80 flex flex-col gap-1.5 shadow-2xs">
                <div class="flex items-center gap-1.5 text-slate-400 font-bold uppercase tracking-wider text-[10px]">
                    <span class="material-symbols-outlined text-sm text-blue-900">person</span>
                    <span>Pelanggan / Penerima</span>
                </div>
                <div class="font-bold text-slate-900 text-sm mt-0.5">{{ $order->nama_pelanggan ?? $order->nama_penerima ?? 'Pelanggan Lapak' }}</div>
                @if($order->telepon)
                    <div class="text-slate-600 font-mono text-[11px]">{{ $order->telepon }}</div>
                @elseif($isPosOrder)
                    <div class="text-slate-500 text-[11px]">Pembelian Langsung di Lapak</div>
                @endif
                @if($order->catatan)
                    <div class="mt-1 pt-1 border-t border-slate-100 text-[10px] text-slate-500 italic">
                        "Catatan: {{ $order->catatan }}"
                    </div>
                @endif
            </div>

            <!-- Info Metode Pemenuhan -->
            <div class="p-4 bg-white rounded-2xl border border-slate-200/80 flex flex-col gap-1.5 shadow-2xs">
                <div class="flex items-center gap-1.5 text-slate-400 font-bold uppercase tracking-wider text-[10px]">
                    <span class="material-symbols-outlined text-sm text-blue-900">
                        {{ $isPosOrder ? 'point_of_sale' : ($order->metode_pemenuhan === 'ambil_sendiri' ? 'storefront' : 'local_shipping') }}
                    </span>
                    <span>Metode Pemenuhan</span>
                </div>

                @if($isPosOrder)
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="font-bold text-emerald-800 text-xs">Transaksi Langsung di Lapak (POS)</span>
                        <span class="px-1.5 py-0.2 bg-emerald-100 text-emerald-800 font-bold text-[9px] rounded">Selesai</span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-tight">
                        {{ $order->nama_lokasi_asal ?? ($lokasiAktif->nama_lokasi ?? 'Lapak Kopi Tiga Titik') }}
                        @if($order->alamat_lokasi_asal ?? ($lokasiAktif->alamat ?? null))
                            — {{ $order->alamat_lokasi_asal ?? $lokasiAktif->alamat }}
                        @endif
                    </p>
                @elseif($order->metode_pemenuhan === 'ambil_sendiri')
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="font-bold text-blue-900 text-xs">Ambil Sendiri di Lapak</span>
                        <span class="px-1.5 py-0.2 bg-emerald-100 text-emerald-800 font-bold text-[9px] rounded">Bebas Ongkir</span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-tight">
                        {{ $order->nama_lokasi_asal ?? 'Lapak Jl. Kuwung' }} ({{ $order->alamat_lokasi_asal ?? 'Jl. Kuwung, Magersari, Mojokerto' }})
                    </p>

                    <!-- Batas Pengambilan 24 Jam (FR-13 / PPL-24) -->
                    <div class="mt-2 p-2 bg-amber-50 rounded-xl border border-amber-200/80 flex flex-col gap-0.5">
                        <span class="text-[10px] font-bold text-amber-900 flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs text-amber-700">timer</span>
                            <span>Batas Waktu Pengambilan (Maks 24 Jam):</span>
                        </span>
                        <span class="text-[11px] font-black text-amber-950 font-mono">
                            @php
                                $pickupDeadline = $order->batas_pengambilan 
                                    ?? ($order->payment?->waktu_verifikasi ? $order->payment->waktu_verifikasi->copy()->addHours(24) : $order->created_at->copy()->addHours(24));
                            @endphp
                            {{ $pickupDeadline->translatedFormat('d F Y, H:i') }} WIB
                        </span>
                        <span class="text-[9px] text-amber-800 mt-0.5">
                            Tunjukkan nomor nota ini ke barista di lapak saat pengambilan pesanan.
                        </span>
                    </div>

                @else
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="font-bold text-purple-900 text-xs">Pengantaran Kurir Toko</span>
                        <span class="px-1.5 py-0.2 bg-purple-100 text-purple-900 font-bold text-[9px] rounded">Delivery</span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        {{ $order->alamat }}
                    </p>
                    <div class="text-[10px] text-slate-500 mt-0.5">
                        Kurir: <span class="font-semibold text-slate-800">{{ $order->courier ? $order->courier->name : 'Kurir Resmi Kopi Tiga Titik' }}</span>
                        @if($order->jarak_pengiriman)
                            • Jarak: <span class="font-semibold text-slate-800">{{ $order->jarak_pengiriman }} km</span>
                        @endif
                    </div>
                @endif
            </div>

        </div>

        <!-- Tabel Item Produk Kopi -->
        <div class="flex flex-col gap-2">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">RINCIAN PESANAN KOPI (250ML)</span>
            <div class="border border-slate-200 rounded-2xl overflow-hidden shadow-2xs overflow-x-auto">
                <table class="w-full text-xs text-left min-w-[300px]">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold text-slate-600 uppercase">
                        <tr>
                            <th class="py-2.5 px-3">Menu Kopi</th>
                            <th class="py-2.5 px-2 text-center">Qty</th>
                            <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                            <th class="py-2.5 px-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($order->orderItems as $item)
                            <tr>
                                <td class="py-2.5 sm:py-3 px-3">
                                    <div class="font-bold text-slate-900 text-xs sm:text-sm">{{ $item->nama_produk }}</div>
                                    <div class="text-[10px] text-slate-500">Botol Segar 250ml</div>
                                </td>
                                <td class="py-2.5 sm:py-3 px-2 text-center font-bold text-slate-900">{{ $item->jumlah }}</td>
                                <td class="py-2.5 sm:py-3 px-3 text-right font-mono text-[11px] sm:text-xs">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                                <td class="py-2.5 sm:py-3 px-3 text-right font-bold text-slate-900 font-mono text-[11px] sm:text-xs">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rincian Biaya & Total -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4 pt-2 border-t border-slate-100">
            <div class="text-[10px] text-slate-500 max-w-xs leading-relaxed">
                <p class="font-bold text-slate-700">Terima kasih atas pesananmu!</p>
                <p>Kopi botol 250ml disajikan dingin dan segar. Simpan di lemari pendingin (chiller) untuk ketahanan maksimal.</p>
            </div>

            <div class="w-full sm:w-64 flex flex-col gap-1.5 text-xs text-slate-600 bg-slate-50 sm:bg-transparent p-3.5 sm:p-0 rounded-2xl sm:rounded-none border sm:border-0 border-slate-200/70">
                <div class="flex justify-between">
                    <span>Subtotal Produk:</span>
                    <span class="font-mono font-semibold text-slate-900">{{ $order->subtotal_formatted ?? ('Rp ' . number_format($order->subtotal, 0, ',', '.')) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Ongkos Kirim:</span>
                    <span class="font-mono font-semibold {{ $order->ongkir == 0 ? 'text-emerald-700' : 'text-slate-900' }}">
                        {{ $order->ongkir == 0 ? 'Bebas Ongkir (Rp 0)' : ('Rp ' . number_format($order->ongkir, 0, ',', '.')) }}
                    </span>
                </div>
                <div class="border-t border-slate-200 pt-2 mt-1 flex justify-between items-center text-sm">
                    <span class="font-extrabold text-slate-900">Total Pembayaran:</span>
                    <span class="font-black text-blue-900 font-['Plus_Jakarta_Sans'] text-base">
                        {{ $order->total_formatted ?? ('Rp ' . number_format($order->total, 0, ',', '.')) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Footer Nota & Barcode Digital -->
        <div class="pt-4 border-t border-dashed border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left text-[10px] text-slate-400">
            <div>
                <span>ID Transaksi Sistem: </span>
                <span class="font-mono font-bold text-slate-600">{{ $order->kode }}-{{ $order->id }}</span>
                <span class="block">Kopi Tiga Titik Mojokerto • Dokumen Digital Sah</span>
            </div>
            <div class="flex items-center gap-1 font-mono text-[9px] bg-slate-50 px-2 py-1 rounded border border-slate-200">
                <span class="material-symbols-outlined text-xs text-emerald-600">check_circle</span>
                <span>AUTHENTICATED RECEIPT</span>
            </div>
        </div>

    </div>

    <!-- Baris Tombol Aksi Unduh PDF, Gambar PNG & Cetak di Bawah Struk (Aktif Saat Status Selesai - TC-14) -->
    @if($canPrintNota)
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 print:hidden">
            <!-- 1. Unduh File PDF Resmi A4 -->
            <button type="button" 
                    onclick="downloadReceiptPdf()" 
                    id="btn-download-pdf-bottom"
                    class="py-3 px-3 bg-blue-900 hover:bg-blue-800 active:scale-98 text-white rounded-2xl text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-base">picture_as_pdf</span>
                <span id="btn-download-text-bottom">Unduh File PDF</span>
            </button>

            <!-- 2. Unduh Gambar Struk (PNG) untuk Kirim Cepat / Galeri HP -->
            <button type="button" 
                    onclick="downloadReceiptPng()" 
                    id="btn-download-png-bottom"
                    class="py-3 px-3 bg-indigo-50 hover:bg-indigo-100 text-indigo-900 border border-indigo-200 active:scale-98 rounded-2xl text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-2xs cursor-pointer">
                <span class="material-symbols-outlined text-base text-indigo-700">image</span>
                <span id="btn-download-png-text">Unduh Gambar (PNG)</span>
            </button>

            <!-- 3. Cetak Nota / Thermal Print -->
            <button type="button" 
                    onclick="window.print()" 
                    class="py-3 px-3 bg-white hover:bg-slate-50 active:scale-98 text-slate-700 border border-slate-300 rounded-2xl text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-2xs cursor-pointer">
                <span class="material-symbols-outlined text-base text-slate-500">print</span>
                <span>Cetak Nota</span>
            </button>
        </div>
    @else
        <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-start gap-2.5 text-amber-900 text-xs print:hidden">
            <span class="material-symbols-outlined text-amber-600 text-lg shrink-0 mt-0.5">lock</span>
            <div>
                <p class="font-bold text-amber-950">Cetak &amp; Unduh Nota Belum Tersedia</p>
                <p class="text-[11px] text-amber-800 mt-0.5 leading-relaxed">
                    Tombol <strong>Cetak Nota</strong>, <strong>Unduh PDF</strong>, dan <strong>Unduh PNG</strong> akan otomatis aktif setelah status pesanan ini <strong>Selesai</strong>.
                </p>
            </div>
        </div>
    @endif

    <!-- Tombol Aksi Hubungi Penjual & Navigasi (Khusus Pelanggan vs Owner) -->
    <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3 print:hidden">
        @if($isOwnerViewer)
            <a href="{{ route('owner.pos') }}" 
               class="w-full sm:flex-1 py-3 px-4 bg-blue-900 hover:bg-blue-800 active:scale-98 text-white rounded-2xl text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-xs">
                <span class="material-symbols-outlined text-base">point_of_sale</span>
                <span>Kembali ke POS Kasir</span>
            </a>

            <a href="{{ route('owner.dashboard') }}" 
               class="w-full sm:flex-1 py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-2xl text-xs font-bold flex items-center justify-center gap-2 transition-colors">
                <span class="material-symbols-outlined text-base">dashboard</span>
                <span>Kembali ke Dashboard Owner</span>
            </a>
        @else
            <!-- Tombol Hubungi Penjual (WhatsApp Resmi) -->
            @php
                $waMessage = "Halo Admin Kopi Tiga Titik, saya ingin konfirmasi pesanan dengan nomor Nota: #" . ($order->kode ?? '') . " atas nama " . ($order->nama_penerima ?? '') . ".";
                $waUrl = "https://wa.me/" . preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $sellerWa ?? '6285710885120')) . "?text=" . urlencode($waMessage);
            @endphp

            <a href="{{ $waUrl }}" 
               target="_blank" 
               rel="noopener noreferrer"
               class="w-full sm:flex-1 py-3 px-4 bg-emerald-600 hover:bg-emerald-700 active:scale-98 text-white rounded-2xl text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-xs">
                <span class="material-symbols-outlined text-base">chat</span>
                <span>Hubungi Penjual via WhatsApp</span>
            </a>

            <a href="{{ route('tracking.detail', $order->kode) }}" 
               class="w-full sm:flex-1 py-3 px-4 bg-blue-900/10 hover:bg-blue-900/20 text-blue-900 active:scale-98 rounded-2xl text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-2xs">
                <span class="material-symbols-outlined text-base">track_changes</span>
                <span>Pantau Status Live</span>
            </a>

            <a href="{{ route('orders') }}" 
               class="w-full sm:w-auto py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-2xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-base">receipt_long</span>
                <span class="inline">Daftar Pesanan</span>
            </a>
        @endif
    </div>

</div>

@endsection

@push('styles')
<style>
@media print {
    /* Sembunyikan seluruh navigasi web dan sidebar saat dicetak */
    nav, header, footer, aside, #mainSidebar, #mobileBackdrop, .print\:hidden, #header-container, #global-toast-container {
        display: none !important;
    }
    body, #contentWrapper, main {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        padding-left: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
    }
    #printable-receipt {
        border: none !important;
        box-shadow: none !important;
        padding: 12px 16px !important;
        max-width: 100% !important;
        width: 100% !important;
    }
    /* Sembunyikan watermark saat dicetak */
    .blur-2xl {
        display: none !important;
    }
}
</style>
@endpush

@push('scripts')
<!-- Library html2pdf.bundle.min.js lokal (hanya pakai engine jsPDF via .from(canvas, 'canvas') — bebas crash oklch Tailwind v4) -->
<script src="{{ asset('js/html2pdf.bundle.min.js') }}"></script>
<script>
    @php
        $receiptItemsPayload = $order->orderItems->map(function ($item) {
            return [
                'nama_produk' => (string) $item->nama_produk,
                'jumlah' => (int) $item->jumlah,
                'harga_satuan' => (int) $item->harga_satuan,
                'subtotal' => (int) $item->subtotal,
            ];
        })->values()->all();

        $receiptPickupDeadlineText = null;
        if (!$isPosOrder && $order->metode_pemenuhan === 'ambil_sendiri') {
            $deadlineCarbon = $order->batas_pengambilan
                ?? ($order->payment?->waktu_verifikasi ? $order->payment->waktu_verifikasi->copy()->addHours(24) : $order->created_at?->copy()->addHours(24));
            $receiptPickupDeadlineText = $deadlineCarbon ? ($deadlineCarbon->translatedFormat('d F Y, H:i') . ' WIB') : null;
        }

        $receiptPayload = [
            'kode' => (string) ($order->kode ?? 'Pesanan'),
            'id' => (int) ($order->id ?? 0),
            'store_name' => (string) ($sellerStoreName ?? 'KOPI TIGA TITIK MOJOKERTO'),
            'store_address' => (string) ($sellerStoreAddress ?? 'Jl. Kuwung, Mergelo, Kec. Magersari, Kota Mojokerto'),
            'store_wa' => (string) ($sellerWaDisplay ?? '0857-1088-5120'),
            'created_at' => (string) ($order->created_at ? $order->created_at->translatedFormat('d M Y, H:i') . ' WIB' : now()->translatedFormat('d M Y, H:i') . ' WIB'),
            'status_label' => (string) $notaStatusLabel,
            'is_paid' => (bool) $isPaidNota,
            'is_cancelled' => (bool) $isCancelledNota,
            'is_pos' => (bool) $isPosOrder,
            'ref_text' => (string) ($isPosOrder
                ? ('Ref: ' . $order->kode . ' • POS Kasir Offline')
                : ('Ref: ' . ($order->payment?->referensi_provider ?? $order->kode) . ' • QRIS')),
            'verified_at' => (string) ($isPaidNota
                ? ($order->payment?->waktu_verifikasi ? $order->payment->waktu_verifikasi->translatedFormat('d M Y, H:i') . ' WIB' : ($order->created_at ? $order->created_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Otomatis'))
                : ($isCancelledNota ? 'Belum Dibayar / Dibatalkan' : ($order->expires_at ? $order->expires_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Menunggu Verifikasi'))),
            'customer_name' => (string) ($order->nama_pelanggan ?? $order->nama_penerima ?? 'Pelanggan Lapak'),
            'customer_phone' => (string) ($order->telepon ?? ($isPosOrder ? 'Pembelian Langsung di Lapak' : '-')),
            'catatan' => (string) ($order->catatan ?? ''),
            'metode_pemenuhan' => (string) ($isPosOrder ? 'pos' : ($order->metode_pemenuhan ?? 'delivery')),
            'fulfillment_title' => (string) ($isPosOrder
                ? 'Transaksi Langsung di Lapak (POS)'
                : ($order->metode_pemenuhan === 'ambil_sendiri' ? 'Ambil Sendiri di Lapak (Bebas Ongkir)' : 'Pengantaran Kurir Toko (Delivery)')),
            'fulfillment_detail' => (string) ($isPosOrder
                ? (($order->nama_lokasi_asal ?? ($lokasiAktif->nama_lokasi ?? 'Lapak Kopi Tiga Titik')) . (($order->alamat_lokasi_asal ?? ($lokasiAktif->alamat ?? null)) ? ' — ' . ($order->alamat_lokasi_asal ?? $lokasiAktif->alamat) : ''))
                : ($order->metode_pemenuhan === 'ambil_sendiri'
                    ? (($order->nama_lokasi_asal ?? 'Lapak Jl. Kuwung') . ' (' . ($order->alamat_lokasi_asal ?? 'Jl. Kuwung, Magersari, Mojokerto') . ')')
                    : ($order->alamat ?? '-'))),
            'pickup_deadline' => $receiptPickupDeadlineText,
            'courier_info' => (!$isPosOrder && $order->metode_pemenuhan !== 'ambil_sendiri')
                ? ('Kurir: ' . ($order->courier ? $order->courier->name : 'Kurir Resmi Kopi Tiga Titik') . ($order->jarak_pengiriman ? ' • Jarak: ' . $order->jarak_pengiriman . ' km' : ''))
                : null,
            'items' => $receiptItemsPayload,
            'subtotal' => (int) ($order->subtotal ?? 0),
            'ongkir' => (int) ($order->ongkir ?? 0),
            'total' => (int) ($order->total ?? 0),
        ];
    @endphp
    const RECEIPT_DATA = @json($receiptPayload);

    function formatNotaRupiah(amount) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function wrapCanvasLines(ctx, text, maxWidth) {
        const words = String(text || '').trim().split(/\s+/).filter(Boolean);
        if (!words.length) return [];
        const lines = [];
        let current = words[0];
        for (let i = 1; i < words.length; i++) {
            const next = current + ' ' + words[i];
            if (ctx.measureText(next).width <= maxWidth) {
                current = next;
            } else {
                lines.push(current);
                current = words[i];
            }
        }
        lines.push(current);
        return lines;
    }

    /**
     * Render Nota Digital Resmi ke HTML5 Canvas 2D Resolusi Tinggi (100% bebas error oklch Tailwind v4 & bebas potong - R-06/TC-14)
     */
    function buildDigitalReceiptCanvas(data) {
        const scale = 2;
        const width = 640;
        const padX = 36;
        const innerW = width - (padX * 2);

        // Hitung tinggi dinamis terlebih dahulu agar tidak pernah terpotong
        const probe = document.createElement('canvas').getContext('2d');
        probe.font = '12px sans-serif';
        const addrLines = wrapCanvasLines(probe, data.store_address, innerW - 180);
        const fulfillLines = wrapCanvasLines(probe, data.fulfillment_detail, innerW - 24);
        const noteLines = data.catatan ? wrapCanvasLines(probe, 'Catatan: ' + data.catatan, innerW - 24) : [];
        const items = Array.isArray(data.items) ? data.items : [];

        const dynamicHeight =
            40 + // top accent + padding
            72 + (addrLines.length * 16) + // header toko
            84 + // status pembayaran box
            96 + (noteLines.length * 16) + // info pelanggan
            84 + (fulfillLines.length * 16) + (data.pickup_deadline ? 34 : 0) + (data.courier_info ? 20 : 0) + // metode pemenuhan
            58 + (items.length * 42) + // tabel produk
            126 + // ringkasan biaya
            76; // footer resmi

        const canvas = document.createElement('canvas');
        canvas.width = width * scale;
        canvas.height = dynamicHeight * scale;
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);

        const drawRoundRect = (x, y, w, h, r, fill, stroke = null) => {
            ctx.beginPath();
            ctx.moveTo(x + r, y);
            ctx.lineTo(x + w - r, y);
            ctx.quadraticCurveTo(x + w, y, x + w, y + r);
            ctx.lineTo(x + w, y + h - r);
            ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
            ctx.lineTo(x + r, y + h);
            ctx.quadraticCurveTo(x, y + h, x, y + h - r);
            ctx.lineTo(x, y + r);
            ctx.quadraticCurveTo(x, y, x + r, y);
            ctx.closePath();
            if (fill) {
                ctx.fillStyle = fill;
                ctx.fill();
            }
            if (stroke) {
                ctx.strokeStyle = stroke;
                ctx.lineWidth = 1;
                ctx.stroke();
            }
        };

        const drawDivider = (posY, dashed = true) => {
            ctx.save();
            if (dashed) ctx.setLineDash([5, 4]);
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(padX, posY);
            ctx.lineTo(width - padX, posY);
            ctx.stroke();
            ctx.restore();
        };

        // Latar belakang putih bersih
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, dynamicHeight);

        // Garis aksen biru navy di bagian atas
        ctx.fillStyle = '#1e3a8a';
        ctx.fillRect(0, 0, width, 10);

        // 1. Header Toko & Nomor Nota
        let y = 36;
        drawRoundRect(padX, y - 6, 44, 44, 10, '#1e3a8a');
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 18px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('KTT', padX + 22, y + 22);

        ctx.textAlign = 'left';
        ctx.fillStyle = '#0f172a';
        ctx.font = 'bold 17px sans-serif';
        ctx.fillText(String(data.store_name || 'KOPI TIGA TITIK MOJOKERTO').toUpperCase(), padX + 56, y + 10);

        ctx.fillStyle = '#64748b';
        ctx.font = '12px sans-serif';
        let addrY = y + 28;
        addrLines.forEach(ln => {
            ctx.fillText(ln, padX + 56, addrY);
            addrY += 16;
        });
        ctx.fillStyle = '#94a3b8';
        ctx.font = '11px monospace';
        ctx.fillText('WhatsApp: ' + data.store_wa, padX + 56, addrY + 2);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#94a3b8';
        ctx.font = 'bold 10px sans-serif';
        ctx.fillText('NOMOR NOTA RESMI', width - padX, y + 4);
        ctx.fillStyle = '#1e3a8a';
        ctx.font = 'bold 15px monospace';
        ctx.fillText('#' + data.kode, width - padX, y + 24);
        ctx.fillStyle = '#64748b';
        ctx.font = '11px sans-serif';
        ctx.fillText(data.created_at, width - padX, y + 42);

        y = Math.max(addrY + 20, y + 60);
        drawDivider(y, false);
        y += 18;

        // 2. Box Status Pembayaran
        const statusColor = data.is_paid ? '#059669' : (data.is_cancelled ? '#e11d48' : '#d97706');
        const statusBg = data.is_paid ? '#ecfdf5' : (data.is_cancelled ? '#fff1f2' : '#fffbeb');
        drawRoundRect(padX, y, innerW, 64, 14, '#f8fafc', '#e2e8f0');

        ctx.textAlign = 'left';
        ctx.fillStyle = '#0f172a';
        ctx.font = 'bold 12px sans-serif';
        ctx.fillText('Status Pembayaran:', padX + 16, y + 24);

        ctx.font = 'bold 11px sans-serif';
        const badgeText = data.status_label;
        const badgeW = ctx.measureText(badgeText).width + 18;
        drawRoundRect(padX + 138, y + 10, badgeW, 20, 6, statusColor);
        ctx.fillStyle = '#ffffff';
        ctx.fillText(badgeText, padX + 147, y + 24);

        ctx.fillStyle = '#64748b';
        ctx.font = '11px monospace';
        const refTrunc = data.ref_text.length > 52 ? data.ref_text.slice(0, 52) + '...' : data.ref_text;
        ctx.fillText(refTrunc, padX + 16, y + 48);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#64748b';
        ctx.font = '10px sans-serif';
        ctx.fillText(data.is_paid ? 'Waktu Verifikasi:' : 'Keterangan Waktu:', width - padX - 16, y + 24);
        ctx.fillStyle = statusColor;
        ctx.font = 'bold 11px monospace';
        ctx.fillText(data.verified_at, width - padX - 16, y + 44);

        y += 80;

        // 3. Info Pelanggan
        const custBoxH = 68 + (noteLines.length * 16);
        drawRoundRect(padX, y, innerW, custBoxH, 14, '#ffffff', '#e2e8f0');
        ctx.textAlign = 'left';
        ctx.fillStyle = '#94a3b8';
        ctx.font = 'bold 10px sans-serif';
        ctx.fillText('PELANGGAN / PENERIMA', padX + 14, y + 20);
        ctx.fillStyle = '#0f172a';
        ctx.font = 'bold 14px sans-serif';
        ctx.fillText(data.customer_name, padX + 14, y + 40);
        ctx.fillStyle = '#475569';
        ctx.font = '12px monospace';
        ctx.fillText(data.customer_phone, padX + 14, y + 57);
        if (noteLines.length) {
            ctx.fillStyle = '#64748b';
            ctx.font = 'italic 11px sans-serif';
            let ny = y + 74;
            noteLines.forEach(ln => {
                ctx.fillText(ln, padX + 14, ny);
                ny += 16;
            });
        }
        y += custBoxH + 14;

        // 4. Info Metode Pemenuhan
        const fulfillBoxH = 56 + (fulfillLines.length * 16) + (data.pickup_deadline ? 34 : 0) + (data.courier_info ? 20 : 0);
        drawRoundRect(padX, y, innerW, fulfillBoxH, 14, '#ffffff', '#e2e8f0');
        ctx.textAlign = 'left';
        ctx.fillStyle = '#94a3b8';
        ctx.font = 'bold 10px sans-serif';
        ctx.fillText('METODE PEMENUHAN', padX + 14, y + 20);
        ctx.fillStyle = '#1e3a8a';
        ctx.font = 'bold 13px sans-serif';
        ctx.fillText(data.fulfillment_title, padX + 14, y + 39);

        ctx.fillStyle = '#475569';
        ctx.font = '12px sans-serif';
        let fy = y + 56;
        fulfillLines.forEach(ln => {
            ctx.fillText(ln, padX + 14, fy);
            fy += 16;
        });
        if (data.courier_info) {
            ctx.fillStyle = '#334155';
            ctx.font = 'bold 11px sans-serif';
            ctx.fillText(data.courier_info, padX + 14, fy + 4);
            fy += 20;
        }
        if (data.pickup_deadline) {
            drawRoundRect(padX + 14, fy + 2, innerW - 28, 26, 8, '#fffbeb', '#fde68a');
            ctx.fillStyle = '#92400e';
            ctx.font = 'bold 11px monospace';
            ctx.fillText('Batas Pengambilan (Maks 24 Jam): ' + data.pickup_deadline, padX + 24, fy + 19);
        }
        y += fulfillBoxH + 18;

        // 5. Tabel Rincian Pesanan Kopi
        ctx.textAlign = 'left';
        ctx.fillStyle = '#94a3b8';
        ctx.font = 'bold 10px sans-serif';
        ctx.fillText('RINCIAN PESANAN KOPI (250ML)', padX, y);
        y += 10;

        const tableH = 34 + (items.length * 42);
        drawRoundRect(padX, y, innerW, tableH, 14, '#ffffff', '#e2e8f0');
        drawRoundRect(padX + 1, y + 1, innerW - 2, 32, 12, '#f8fafc');

        ctx.fillStyle = '#475569';
        ctx.font = 'bold 11px sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText('MENU KOPI', padX + 14, y + 21);
        ctx.textAlign = 'center';
        ctx.fillText('QTY', padX + 315, y + 21);
        ctx.textAlign = 'right';
        ctx.fillText('HARGA', padX + 440, y + 21);
        ctx.fillText('SUBTOTAL', width - padX - 14, y + 21);

        let iy = y + 34;
        items.forEach((item, idx) => {
            if (idx > 0) {
                ctx.strokeStyle = '#f1f5f9';
                ctx.beginPath();
                ctx.moveTo(padX + 12, iy);
                ctx.lineTo(width - padX - 12, iy);
                ctx.stroke();
            }
            ctx.textAlign = 'left';
            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 13px sans-serif';
            ctx.fillText(item.nama_produk, padX + 14, iy + 18);
            ctx.fillStyle = '#64748b';
            ctx.font = '10px sans-serif';
            ctx.fillText('Botol Segar 250ml', padX + 14, iy + 33);

            ctx.textAlign = 'center';
            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 13px sans-serif';
            ctx.fillText(String(item.jumlah), padX + 315, iy + 24);

            ctx.textAlign = 'right';
            ctx.fillStyle = '#475569';
            ctx.font = '12px monospace';
            ctx.fillText(formatNotaRupiah(item.harga_satuan), padX + 440, iy + 24);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 12px monospace';
            ctx.fillText(formatNotaRupiah(item.subtotal), width - padX - 14, iy + 24);
            iy += 42;
        });

        y += tableH + 18;

        // 6. Rincian Biaya & Total
        drawRoundRect(padX, y, innerW, 102, 14, '#f8fafc', '#e2e8f0');
        const drawCostRow = (label, value, rowY, isTotal = false, color = '#0f172a') => {
            ctx.textAlign = 'left';
            ctx.fillStyle = isTotal ? '#0f172a' : '#475569';
            ctx.font = (isTotal ? 'bold 14px ' : '12px ') + 'sans-serif';
            ctx.fillText(label, padX + 16, rowY);

            ctx.textAlign = 'right';
            ctx.fillStyle = color;
            ctx.font = (isTotal ? 'bold 16px ' : 'bold 12px ') + 'monospace';
            ctx.fillText(value, width - padX - 16, rowY);
        };

        drawCostRow('Subtotal Produk', formatNotaRupiah(data.subtotal), y + 26);
        drawCostRow(
            'Ongkos Kirim',
            data.ongkir === 0 ? 'Bebas Ongkir (Rp 0)' : formatNotaRupiah(data.ongkir),
            y + 48,
            false,
            data.ongkir === 0 ? '#047857' : '#0f172a'
        );
        ctx.strokeStyle = '#cbd5e1';
        ctx.beginPath();
        ctx.moveTo(padX + 16, y + 62);
        ctx.lineTo(width - padX - 16, y + 62);
        ctx.stroke();
        drawCostRow('Total Pembayaran', formatNotaRupiah(data.total), y + 86, true, '#1e3a8a');

        y += 120;
        drawDivider(y, true);
        y += 22;

        // 7. Footer Resmi
        ctx.textAlign = 'left';
        ctx.fillStyle = '#475569';
        ctx.font = 'bold 11px monospace';
        ctx.fillText('ID Transaksi: ' + data.kode + '-' + data.id, padX, y);
        ctx.fillStyle = '#94a3b8';
        ctx.font = '10px sans-serif';
        ctx.fillText('Kopi Tiga Titik Mojokerto • Dokumen Digital Sah (Simpan di chiller 5-7 hari)', padX, y + 16);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#059669';
        ctx.font = 'bold 10px monospace';
        ctx.fillText('AUTHENTICATED RECEIPT', width - padX, y + 8);

        return canvas;
    }

    /**
     * Unduh Nota Digital langsung sebagai Dokumen PDF (1 halaman penuh tanpa dialog print - R-06/TC-14)
     */
    function downloadReceiptPdf() {
        const btnNav = document.getElementById('btn-download-pdf-nav');
        const btnBottom = document.getElementById('btn-download-pdf-bottom');
        const textBottom = document.getElementById('btn-download-text-bottom');

        if (btnNav) btnNav.disabled = true;
        if (btnBottom) btnBottom.disabled = true;
        if (textBottom) textBottom.textContent = 'Membuat Dokumen PDF...';

        const filename = 'Nota-Kopi-Tiga-Titik-' + (RECEIPT_DATA.kode || 'Pesanan') + '.pdf';

        const cleanupAndReset = () => {
            if (btnNav) btnNav.disabled = false;
            if (btnBottom) btnBottom.disabled = false;
            if (textBottom) textBottom.textContent = 'Unduh File PDF';
        };

        try {
            const canvas = buildDigitalReceiptCanvas(RECEIPT_DATA);
            if (typeof html2pdf === 'undefined') {
                cleanupAndReset();
                window.print();
                return;
            }

            const marginMm = 10;
            const pageWidthMm = 210;
            const contentWidthMm = pageWidthMm - (marginMm * 2);
            const contentHeightMm = (canvas.height / canvas.width) * contentWidthMm;
            const pageHeightMm = Math.max(297, Math.ceil(contentHeightMm + (marginMm * 2)) + 2);

            html2pdf()
                .set({
                    margin: marginMm,
                    filename: filename,
                    enableLinks: false,
                    image: { type: 'png', quality: 1 },
                    jsPDF: { unit: 'mm', format: [pageWidthMm, pageHeightMm], orientation: 'portrait' }
                })
                .setPageSize()
                .from(canvas, 'canvas')
                .toPdf()
                .save()
                .then(() => cleanupAndReset())
                .catch(err => {
                    console.error('PDF export error:', err);
                    cleanupAndReset();
                    window.print();
                });
        } catch (err) {
            console.error('PDF build error:', err);
            cleanupAndReset();
            window.print();
        }
    }

    /**
     * Unduh Nota Digital langsung sebagai Gambar PNG Jernih tanpa loncat scroll (R-06/TC-14)
     */
    function downloadReceiptPng() {
        const btnPng = document.getElementById('btn-download-png-bottom');
        const textPng = document.getElementById('btn-download-png-text');

        if (btnPng) btnPng.disabled = true;
        if (textPng) textPng.textContent = 'Menyimpan PNG...';

        try {
            const canvas = buildDigitalReceiptCanvas(RECEIPT_DATA);
            const filename = 'Nota-Kopi-Tiga-Titik-' + (RECEIPT_DATA.kode || 'Pesanan') + '.png';

            const triggerDownload = (url, revoke = false) => {
                const a = document.createElement('a');
                a.download = filename;
                a.href = url;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                if (revoke) setTimeout(() => URL.revokeObjectURL(url), 1000);
            };

            if (canvas.toBlob) {
                canvas.toBlob((blob) => {
                    if (blob) {
                        triggerDownload(URL.createObjectURL(blob), true);
                    } else {
                        triggerDownload(canvas.toDataURL('image/png'));
                    }
                    if (btnPng) btnPng.disabled = false;
                    if (textPng) textPng.textContent = 'Unduh Gambar (PNG)';
                }, 'image/png');
            } else {
                triggerDownload(canvas.toDataURL('image/png'));
                if (btnPng) btnPng.disabled = false;
                if (textPng) textPng.textContent = 'Unduh Gambar (PNG)';
            }
        } catch (err) {
            console.error('PNG export error:', err);
            if (btnPng) btnPng.disabled = false;
            if (textPng) textPng.textContent = 'Unduh Gambar (PNG)';
        }
    }
</script>
@endpush
