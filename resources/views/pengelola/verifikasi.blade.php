@extends('layouts.app')
@section('title', 'Verifikasi Pembayaran Warga — Bumcash')
@section('content')
<section class="mx-auto max-w-7xl px-4 pb-14 pt-8 sm:px-6 sm:pt-10">
    <p class="text-xs font-bold uppercase tracking-[.18em] text-muted">Rekonsiliasi Loket</p>
    <div class="mt-2 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Verifikasi Pembayaran Warga</h1>
            <p class="mt-2 text-sm text-muted">Periksa pengajuan pembayaran dan pengecekan tagihan variabel sebelum mencatat pemasukan ke buku kas Unit Usaha.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start">
            @if(isset($permintaanVariabel) && $permintaanVariabel->isNotEmpty())
                <span class="inline-flex items-center gap-2 rounded-lg bg-[#FDE68A] px-4 py-2 text-xs font-bold text-[#624300]"><i data-lucide="search" stroke-width="1.75" class="h-4 w-4 shrink-0"></i>{{ $permintaanVariabel->count() }} cek tagihan variabel</span>
            @endif
            <span class="inline-flex items-center gap-2 rounded-lg bg-[#F7F3E7] px-4 py-2 text-xs font-bold text-[#6B665C]"><i data-lucide="hourglass" stroke-width="1.75" class="h-4 w-4 shrink-0 "></i>{{ $transaksi->total() }} menunggu verifikasi</span>
        </div>
    </div>
    @if(session('success'))<div class="mt-5 rounded-xl border border-[#FBD34D] bg-[#FDE68A] p-4 text-sm text-[#624300]"><i data-lucide="circle-check" stroke-width="1.75" class="h-4 w-4 shrink-0 mr-2"></i>{{ session('success') }}</div>@endif
    @if($errors->any())<div class="mt-5 rounded-xl border border-[#F2DADA] bg-[#FCEAEA] p-4 text-sm text-[#A83838]"><ul class="list-inside list-disc space-y-0.5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    @if(isset($permintaanVariabel) && $permintaanVariabel->isNotEmpty())
        <div class="mt-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold">Antrean Pengecekan Tagihan Variabel (Provider Pihak Lain)</h2>
                    <p class="mt-1 text-xs text-muted">Periksa tagihan melalui kanal provider resmi lalu masukkan nominal aktual untuk menerbitkan tagihan warga.</p>
                </div>
            </div>
            <div class="grid gap-4 xl:grid-cols-2">
                @foreach($permintaanVariabel as $req)
                    <article class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-muted">{{ $req->kode_permintaan }}</p>
                                <h3 class="mt-1 text-base font-bold">{{ $req->warga->nama_lengkap }}</h3>
                                <p class="mt-1 text-xs text-muted">{{ $req->warga->kode_pelanggan ?: '—' }} · {{ $req->warga->alamat_dusun ?: 'Warga BUMDes' }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-[#FBD34D] bg-[#FDE68A] px-3 py-1 text-xs font-semibold text-[#624300]">Menunggu Pengecekan</span>
                        </div>
                        <div class="mt-4 rounded-xl bg-canvas p-4">
                            <x-unit-badge :unit-code="$req->layanan->unitUsaha->kode_unit">{{ $req->layanan->unitUsaha->nama_unit }}</x-unit-badge>
                            <p class="mt-2 text-sm font-bold">{{ $req->layanan->nama_layanan }}</p>
                            <p class="mt-1 text-xs text-muted">ID Pelanggan / Nomor Objek: <strong class="text-ink">{{ $req->nomor_objek }}</strong></p>
                            <p class="mt-1 text-xs text-muted">Diajukan {{ $req->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                        <div class="mt-4 space-y-3">
                            <form method="POST" action="{{ route('pengelola.verifikasi.variabel.terbitkan', $req) }}" class="space-y-2.5">
                                @csrf
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <label for="nominal-var-{{ $req->id }}" class="sr-only">Nominal Aktual (Rp)</label>
                                        <input id="nominal-var-{{ $req->id }}" type="number" name="nominal" min="0.01" max="9999999999.99" step="0.01" required placeholder="Nominal aktual (Rp)" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-xs tabular-nums focus:border-[#E09F09] focus:outline-none">
                                    </div>
                                    <div>
                                        <label for="ref-var-{{ $req->id }}" class="sr-only">Referensi Provider</label>
                                        <input id="ref-var-{{ $req->id }}" type="text" name="referensi_provider" maxlength="100" placeholder="No. referensi provider (opsional)" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-xs focus:border-[#E09F09] focus:outline-none">
                                    </div>
                                </div>
                                <div class="flex flex-col gap-2 sm:flex-row">
                                    <label for="cat-terbit-{{ $req->id }}" class="sr-only">Catatan</label>
                                    <input id="cat-terbit-{{ $req->id }}" type="text" name="catatan" maxlength="1000" placeholder="Catatan tagihan (opsional)" class="min-w-0 flex-1 rounded-lg border border-line bg-white px-3 py-2.5 text-xs focus:border-[#E09F09] focus:outline-none">
                                    <button type="submit" class="shrink-0 rounded-lg bg-[#E09F09] px-4 py-2.5 text-xs font-bold text-[#1A1302] hover:bg-[#C78A05]"><i data-lucide="file-plus" stroke-width="1.75" class="mr-1 h-4 w-4 shrink-0"></i>Terbitkan Tagihan</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('pengelola.verifikasi.variabel.tolak', $req) }}" class="flex gap-2">
                                @csrf
                                <label for="cat-tolak-var-{{ $req->id }}" class="sr-only">Alasan penolakan</label>
                                <input id="cat-tolak-var-{{ $req->id }}" type="text" name="catatan" required maxlength="1000" placeholder="Alasan penolakan (mis. ID tidak ditemukan)" class="min-w-0 flex-1 rounded-lg border border-line bg-white px-3 py-2.5 text-xs focus:border-[#F2DADA] focus:outline-none">
                                <button type="submit" class="shrink-0 rounded-lg bg-[#FCEAEA] px-4 py-2.5 text-xs font-bold text-[#A83838]"><i data-lucide="x" stroke-width="1.75" class="mr-1 h-4 w-4 shrink-0"></i>Tolak</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mt-6 grid gap-4 xl:grid-cols-2">
        @forelse($transaksi as $item)
            <article class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-muted">{{ $item->kode_transaksi }}</p>
                        <h2 class="mt-1 text-lg font-bold">{{ $item->warga->nama_lengkap }}</h2>
                        <p class="mt-1 text-xs text-muted">{{ $item->warga->kode_pelanggan ?: '—' }} · {{ $item->warga->alamat_dusun ?: 'Warga BUMDes' }}</p>
                    </div>
                    <x-payment-status-badge status="MENUNGGU_KONFIRMASI" />
                </div>
                <div class="mt-4 rounded-xl bg-canvas p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <x-unit-badge :unit-code="$item->tagihan->layanan->unitUsaha->kode_unit">{{ $item->tagihan->layanan->unitUsaha->nama_unit }}</x-unit-badge>
                            <p class="mt-2 text-sm font-bold">{{ $item->tagihan->namaLayananTampil() }}</p>
                            <p class="mt-1 text-xs text-muted">Tagihan {{ $item->tagihan->kode_tagihan }} · {{ $item->tagihan->labelPeriode() }}</p>
                        </div>
                        <strong class="text-xl font-extrabold tabular-nums">Rp {{ number_format((float) $item->nominal_dibayar,0,',','.') }}</strong>
                    </div>
                    <div class="mt-3 flex flex-wrap justify-between gap-2 border-t border-line pt-3 text-xs text-muted">
                        <span>Metode: {{ $item->metode_pembayaran === 'TRANSFER_BANK_DESA' ? 'Transfer Bank Desa' : 'Tunai di Loket BUMDes' }}</span>
                        <span>Diajukan {{ $item->waktu_bayar->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                    </div>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <form method="POST" action="{{ route('pengelola.verifikasi.konfirmasi', $item) }}">@csrf<button class="w-full rounded-lg bg-[#E09F09] px-5 py-3 text-sm font-bold text-[#1A1302] hover:bg-[#C78A05]"><i data-lucide="circle-check" stroke-width="1.75" class="h-4 w-4 shrink-0 mr-2"></i>Konfirmasi Lunas</button></form>
                    <form method="POST" action="{{ route('pengelola.verifikasi.tolak', $item) }}" class="flex gap-2">@csrf<label class="sr-only" for="catatan-{{ $item->id }}">Alasan penolakan</label><input id="catatan-{{ $item->id }}" name="catatan_pengelola" required maxlength="255" placeholder="Alasan penolakan" class="min-w-0 flex-1 rounded-lg border border-line bg-white px-4 py-3 text-xs focus:border-[#F2DADA] focus:outline-none"><button class="shrink-0 rounded-lg bg-[#FCEAEA] px-4 py-3 text-xs font-bold text-[#A83838] hover:bg-[#FCEAEA]"><i data-lucide="x" stroke-width="1.75" class="h-4 w-4 shrink-0 mr-1"></i>Tolak</button></form>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-line bg-white px-5 py-14 text-center xl:col-span-2"><span class="mx-auto grid size-12 place-items-center rounded-xl bg-[#F7F3E7] text-muted"><i data-lucide="circle-check" stroke-width="1.75" class="h-4 w-4 shrink-0 "></i></span><h2 class="mt-4 font-bold">Antrean verifikasi pembayaran kosong</h2><p class="mt-1 text-sm text-muted">Pengajuan pembayaran baru dari warga akan muncul di sini.</p></div>
        @endforelse
    </div>
    @if($transaksi->hasPages())<div class="mt-5">{{ $transaksi->links() }}</div>@endif
</section>
@endsection
