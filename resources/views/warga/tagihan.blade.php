@extends('layouts.warga')
@section('title', 'Dashboard Warga — Bumcash')
@section('content')
<div class="mx-auto max-w-[1600px] space-y-6">
    <section class="flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-[.18em] text-[#9A6200] dark:text-[#E5C97B]">Portal Pelayanan Warga</p>
            <h1 class="mt-1 text-[clamp(1.1rem,1.8vw,1.65rem)] font-extrabold tracking-tight">Halo, {{ $warga->nama_lengkap }}</h1>
            <p class="mt-1 text-xs text-[#6B665C] dark:text-[#9E988A]">{{ $warga->alamat_dusun ?: 'Warga BUMDes' }} · ID Pelanggan {{ $warga->kode_pelanggan ?: '—' }}</p>
        </div>
        <a href="#layanan-tagihan" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#E09F09] px-4 py-2.5 text-xs font-bold text-[#1A1302] hover:bg-[#C78A05]"><i data-lucide="receipt" class="h-4 w-4"></i>Periksa layanan & tagihan</a>
    </section>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200" role="status"><i data-lucide="circle-check" class="mr-1 inline h-4 w-4"></i>{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs font-medium text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200" role="alert">
            <p class="font-bold">Periksa kembali pengajuan Anda:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section aria-label="Ringkasan tagihan warga" class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article class="butter-kpi-card relative min-w-0 overflow-hidden rounded-2xl border border-[#F0C13A] bg-gradient-to-br from-[#FEF3C7] via-[#FDE68A] to-[#FBD34D]/75 p-4 dark:border-[#614B19] dark:from-[#211B0E] dark:via-[#2C2310] dark:to-[#382C13] sm:p-5"><span class="pointer-events-none absolute -right-7 -top-8 h-24 w-24 rounded-full bg-[#D99B06]/15 dark:bg-[#F5B316]/10"></span><div class="relative flex items-center justify-between gap-3"><p class="min-w-0 text-xs font-semibold text-[#594108] dark:text-[#D4B86A]">Tagihan Belum Dibayar</p><i data-lucide="receipt" class="h-4 w-4 shrink-0 text-[#9A6200] dark:text-[#FCD34D]"></i></div><p class="relative mt-3 break-words text-[clamp(1.15rem,2vw,1.65rem)] font-extrabold leading-tight tracking-tight tabular-nums text-[#1C1402] dark:text-[#FFF8E7]">Rp {{ number_format($totalPiutang,0,',','.') }}</p><p class="relative mt-2 text-[10px] text-[#594108] dark:text-[#D4B86A]">{{ $tagihanAktif->where('status','BELUM_DIBAYAR')->count() }} tagihan menunggu pembayaran · {{ $tagihanAktif->where('status','MENUNGGU_KONFIRMASI')->count() }} menunggu konfirmasi</p></article>
        <article class="butter-kpi-card relative min-w-0 overflow-hidden rounded-2xl border border-[#F0C13A] bg-gradient-to-br from-[#FEF3C7] via-[#FDE68A] to-[#FBD34D]/75 p-4 dark:border-[#614B19] dark:from-[#211B0E] dark:via-[#2C2310] dark:to-[#382C13] sm:p-5"><span class="pointer-events-none absolute -right-7 -top-8 h-24 w-24 rounded-full bg-[#D99B06]/15 dark:bg-[#F5B316]/10"></span><div class="relative flex items-center justify-between gap-3"><p class="min-w-0 text-xs font-semibold text-[#594108] dark:text-[#D4B86A]">Total Pembayaran Lunas</p><i data-lucide="circle-check" class="h-4 w-4 shrink-0 text-[#9A6200] dark:text-[#FCD34D]"></i></div><p class="relative mt-3 break-words text-[clamp(1.15rem,2vw,1.65rem)] font-extrabold leading-tight tracking-tight tabular-nums text-[#1C1402] dark:text-[#FFF8E7]">Rp {{ number_format($totalLunas,0,',','.') }}</p><p class="relative mt-2 text-[10px] text-[#594108] dark:text-[#D4B86A]">Akumulasi pembayaran terkonfirmasi</p></article>
        <article class="butter-kpi-card relative min-w-0 overflow-hidden rounded-2xl border border-[#F0C13A] bg-gradient-to-br from-[#FEF3C7] via-[#FDE68A] to-[#FBD34D]/75 p-4 dark:border-[#614B19] dark:from-[#211B0E] dark:via-[#2C2310] dark:to-[#382C13] sm:col-span-2 sm:p-5 xl:col-span-1"><span class="pointer-events-none absolute -right-7 -top-8 h-24 w-24 rounded-full bg-[#D99B06]/15 dark:bg-[#F5B316]/10"></span><div class="relative flex items-center justify-between gap-3"><p class="min-w-0 text-xs font-semibold text-[#594108] dark:text-[#D4B86A]">Langganan Aktif</p><i data-lucide="building-2" class="h-4 w-4 shrink-0 text-[#9A6200] dark:text-[#FCD34D]"></i></div><p class="relative mt-3 text-[clamp(1.15rem,2vw,1.65rem)] font-extrabold leading-tight tracking-tight tabular-nums text-[#1C1402] dark:text-[#FFF8E7]">{{ $layananAktif }} Layanan</p><p class="relative mt-2 text-[10px] text-[#594108] dark:text-[#D4B86A]">Layanan berkala yang disetujui</p></article>
    </section>

    <section id="layanan-tagihan" class="scroll-mt-24">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold sm:text-base">Layanan & Servis BUMDes</h2>
                <p class="mt-1 text-xs text-[#6B665C] dark:text-[#9E988A]">Pilih layanan atau cek tagihan Anda.</p>
            </div>
            <span class="text-[10px] text-[#6B665C] dark:text-[#9E988A]">{{ $layanan->count() }} layanan</span>
        </div>
        <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse($layanan as $item)
                @php($langgananItem = $langgananAktif->get($item->id))
                <article class="warga-surface flex min-w-0 flex-col rounded-2xl border border-[#ECE8DA] bg-white p-4 transition hover:border-[#E09F09] sm:p-5">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-[#F3C846] bg-[#FDE68A] text-[#9A6200] dark:border-[#F5B316]/35 dark:bg-[#F5B316]/20 dark:text-[#FCD34D]"><i data-lucide="{{ str_contains(strtolower($item->nama_layanan),'air') ? 'droplets' : (str_contains(strtolower($item->nama_layanan),'sampah') ? 'recycle' : ($item->isTagihanVariabel() ? 'zap' : 'shopping-bag')) }}" class="h-4 w-4"></i></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <p class="truncate text-[10px] text-[#6B665C] dark:text-[#9E988A]">{{ $item->unitUsaha->nama_unit }}</p>
                                <span class="shrink-0 rounded-full bg-[#F7F3E7] px-2 py-0.5 text-[10px] font-semibold text-[#624300] dark:bg-[#24211B] dark:text-[#FCD34D]">{{ $item->labelJenis() }}</span>
                            </div>
                            <h3 class="mt-1 break-words text-xs font-bold">{{ $item->nama_layanan }}</h3>
                        </div>
                    </div>

                    @if($item->deskripsi)
                        <p class="mt-3 line-clamp-2 text-xs leading-relaxed text-[#6B665C] dark:text-[#9E988A]">{{ $item->deskripsi }}</p>
                    @endif

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-t border-[#ECE8DA] pt-3 dark:border-[#302C23]">
                        @if($item->isTagihanVariabel())
                            <span class="text-[10px] text-[#6B665C] dark:text-[#9E988A]">{{ $item->mendukungPpobOtomatis() ? 'Margin Rp '.number_format($item->marginBumdesEfektif(),0,',','.') : 'Cek manual' }}</span>
                            <strong class="text-xs text-[#624300] dark:text-[#FCD34D]">Sesuai tagihan provider</strong>
                        @elseif($item->isSekaliBeli())
                            <span class="text-[10px] text-[#6B665C] dark:text-[#9E988A]">Sekali bayar</span>
                            <strong class="text-xs tabular-nums">Rp {{ number_format((float)$item->tarif_dasar,0,',','.') }}</strong>
                        @else
                            <span class="text-[10px] text-[#6B665C] dark:text-[#9E988A]">Tarif berkala</span>
                            <strong class="text-xs tabular-nums">Rp {{ number_format((float)$item->tarif_dasar,0,',','.') }} / {{ $item->satuan ?: 'Bulan' }}</strong>
                        @endif
                    </div>

                    <div class="mt-auto pt-3">
                        @if($item->isSekaliBeli())
                            <form method="POST" action="{{ route('warga.katalog.pesan', $item) }}" class="space-y-2.5">
                                @csrf
                                <label class="flex cursor-pointer items-center gap-2 text-[11px] text-[#6B665C] dark:text-[#9E988A]">
                                    <input type="checkbox" name="setuju_layanan" value="1" required class="accent-[#E09F09]">
                                    <span>Setuju harga sekali beli</span>
                                </label>
                                <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#E09F09] px-3 py-2 text-xs font-bold text-[#1A1302] hover:bg-[#C78A05]">Pesan Sekarang<i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i></button>
                            </form>
                        @elseif($item->isTagihanVariabel())
                            <form method="POST" action="{{ route('warga.katalog.pesan', $item) }}" class="space-y-2.5">
                                @csrf
                                <div>
                                    <label for="nomor-objek-{{ $item->id }}" class="sr-only">ID Pelanggan / Nomor Meter / NOP</label>
                                    <input id="nomor-objek-{{ $item->id }}" type="text" name="nomor_objek" maxlength="100" required placeholder="ID Pelanggan / No. Meter / NOP" class="w-full rounded-lg border border-[#ECE8DA] bg-[#FAF8F1] px-3 py-2 text-xs text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#302C23] dark:bg-[#24211B] dark:text-[#F5F2EA]">
                                </div>
                                <label class="flex cursor-pointer items-center gap-2 text-[11px] text-[#6B665C] dark:text-[#9E988A]">
                                    <input type="checkbox" name="setuju_layanan" value="1" required class="accent-[#E09F09]">
                                    <span>{{ $item->mendukungPpobOtomatis() ? 'Setuju cek tagihan otomatis' : 'Ajukan pengecekan tagihan' }}</span>
                                </label>
                                <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#E09F09] px-3 py-2 text-xs font-bold text-[#1A1302] hover:bg-[#C78A05]">{{ $item->mendukungPpobOtomatis() ? 'Cek Tagihan Otomatis' : 'Ajukan Cek Tagihan' }}<i data-lucide="search" class="h-3.5 w-3.5"></i></button>
                            </form>
                        @else
                            @if($langgananItem)
                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"><i data-lucide="circle-check" class="h-3 w-3"></i>Langganan Aktif</span>
                                        <span class="text-[10px] text-[#6B665C] dark:text-[#9E988A]">{{ $langgananItem->disetujui_pada->locale('id')->translatedFormat('d M Y') }}</span>
                                    </div>
                                    <div class="flex gap-2">
                                        <form method="POST" action="{{ route('warga.katalog.pesan', $item) }}" class="flex-1">
                                            @csrf
                                            <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#E09F09] px-3 py-2 text-[11px] font-bold text-[#1A1302] hover:bg-[#C78A05]">Tagihan Bulan Ini<i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i></button>
                                        </form>
                                        <form method="POST" action="{{ route('warga.langganan.berhenti', $langgananItem) }}" onsubmit="return confirm('Hentikan langganan layanan ini? Tagihan baru tidak akan dibuat untuk periode berikutnya.');">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-rose-200 px-2.5 py-2 text-[11px] font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/30">Berhenti</button>
                                        </form>
                                    </div>
                                </div>
                            @else
                                <form method="POST" action="{{ route('warga.katalog.pesan', $item) }}" class="space-y-2.5">
                                    @csrf
                                    <label class="flex cursor-pointer items-center gap-2 text-[11px] text-[#6B665C] dark:text-[#9E988A]">
                                        <input type="checkbox" name="setuju_langganan" value="1" required class="accent-[#E09F09]">
                                        <span>Setuju langganan Rp {{ number_format((float)$item->tarif_dasar,0,',','.') }} / {{ $item->satuan ?: 'Bulan' }}</span>
                                    </label>
                                    <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#E09F09] px-3 py-2 text-xs font-bold text-[#1A1302] hover:bg-[#C78A05]">Setujui & Berlangganan<i data-lucide="check-circle-2" class="h-3.5 w-3.5"></i></button>
                                </form>
                            @endif
                        @endif
                    </div>
                </article>
            @empty
                <div class="warga-surface rounded-2xl border border-[#ECE8DA] bg-white p-6 text-sm text-[#6B665C] dark:text-[#9E988A]">Belum ada layanan yang tersedia.</div>
            @endforelse
        </div>
    </section>

    @if($permintaanVariabel->isNotEmpty())
        <section id="pengajuan-variabel" class="scroll-mt-24">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold sm:text-base">Pengajuan Pengecekan Tagihan Pihak Lain</h2>
                    <p class="mt-1 text-xs text-[#6B665C] dark:text-[#9E988A]">Status pengecekan nominal tagihan variabel (PLN, PDAM, PBB, dll.) oleh Pengelola BUMDes.</p>
                </div>
                <span class="text-[10px] text-[#6B665C] dark:text-[#9E988A]">{{ $permintaanVariabel->count() }} pengajuan terakhir</span>
            </div>
            <div class="grid min-w-0 gap-3 lg:grid-cols-2">
                @foreach($permintaanVariabel as $req)
                    <article class="warga-surface min-w-0 rounded-2xl border border-[#ECE8DA] bg-white p-4 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold text-[#6B665C] dark:text-[#9E988A]">{{ $req->kode_permintaan }} · {{ $req->layanan->unitUsaha->nama_unit }}</p>
                                <h3 class="mt-1 break-words text-xs font-bold">{{ $req->layanan->nama_layanan }}</h3>
                                <p class="mt-1 text-xs text-[#6B665C] dark:text-[#9E988A]">ID Pelanggan: <strong class="text-[#1C1917] dark:text-[#F5F2EA]">{{ $req->nomor_objek }}</strong></p>
                            </div>
                            @php($badgeLabel = match($req->status) { 'MENUNGGU_PENGECEKAN' => ['bg-[#F7F3E7] text-[#624300] border-[#ECE8DA] dark:bg-amber-950/30 dark:text-amber-200 dark:border-amber-900', 'Menunggu Pengecekan'], 'TAGIHAN_DITERBITKAN' => ['bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-300 dark:border-emerald-900', 'Tagihan Terbit'], 'DITOLAK' => ['bg-[#FCEAEA] text-[#A83838] border-[#F2DADA] dark:bg-red-950/30 dark:text-red-300 dark:border-red-900', 'Ditolak'], default => ['bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700', 'Dibatalkan'] })
                            <span class="inline-flex shrink-0 items-center rounded-lg border px-2.5 py-1 text-[10px] font-semibold {{ $badgeLabel[0] }}">{{ $badgeLabel[1] }}</span>
                        </div>
                        @if($req->nominal)
                            <p class="mt-3 text-xs font-bold tabular-nums">Nominal aktual: Rp {{ number_format((float)$req->nominal,0,',','.') }}@if($req->referensi_provider) <span class="font-normal text-[#6B665C] dark:text-[#9E988A]">· Ref {{ $req->referensi_provider }}</span>@endif</p>
                        @endif
                        @if($req->catatan)
                            <p class="mt-2 text-xs text-[#6B665C] dark:text-[#9E988A]">Catatan: {{ $req->catatan }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#ECE8DA] pt-3 dark:border-[#302C23]">
                            <span class="text-[10px] text-[#6B665C] dark:text-[#9E988A]">Diajukan {{ $req->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                            @if($req->status === 'TAGIHAN_DITERBITKAN' && $req->tagihan)
                                <a href="{{ route('warga.tagihan.detail', $req->tagihan) }}" class="inline-flex items-center gap-1 rounded-lg bg-[#E09F09] px-3 py-1.5 text-[11px] font-bold text-[#1A1302] hover:bg-[#C78A05]">Lihat & Bayar<i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></a>
                            @elseif($req->status === 'MENUNGGU_PENGECEKAN')
                                <form method="POST" action="{{ route('warga.variabel.batal', $req) }}" onsubmit="return confirm('Batalkan pengajuan pengecekan tagihan ini?');">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-200 px-3 py-1.5 text-[11px] font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300">Batalkan</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section id="tagihan-anda" class="scroll-mt-24">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold sm:text-base">Tagihan Anda</h2>
                <p class="mt-1 text-xs text-[#6B665C] dark:text-[#9E988A]">Tagihan belum dibayar dan menunggu verifikasi.</p>
            </div>
            <span class="rounded-full bg-[#FDE68A] px-3 py-1.5 text-[10px] font-semibold text-[#624300] dark:bg-[#F5B316]/20 dark:text-[#FCD34D]">{{ $tagihanAktif->count() }} tagihan aktif</span>
        </div>
        @if($tagihanAktif->isEmpty())
            <div class="warga-surface rounded-2xl border border-[#ECE8DA] bg-white p-8 text-center"><i data-lucide="circle-check" class="mx-auto h-6 w-6 text-emerald-600"></i><h3 class="mt-3 font-bold">Tidak ada tagihan aktif</h3><p class="mt-1 text-xs text-[#6B665C] dark:text-[#9E988A]">Seluruh tagihan Anda telah lunas atau belum diterbitkan.</p></div>
        @else
            <div class="grid min-w-0 gap-3 lg:grid-cols-2">
                @foreach($tagihanAktif as $tagihan)
                    <article class="warga-surface min-w-0 rounded-2xl border border-[#ECE8DA] bg-white p-4 sm:p-5">
                        <div class="flex min-w-0 flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-unit-badge :unit-code="$tagihan->layanan->unitUsaha->kode_unit">{{ $tagihan->layanan->unitUsaha->nama_unit }}</x-unit-badge>
                                    <span class="rounded-full bg-[#F7F3E7] px-2 py-0.5 text-[10px] font-semibold text-[#624300] dark:bg-[#24211B] dark:text-[#FCD34D]">{{ $tagihan->labelJenis() }}</span>
                                </div>
                                <h3 class="mt-2 break-words font-bold">{{ $tagihan->namaLayananTampil() }}</h3>
                                <p class="mt-1 break-words text-xs text-[#6B665C] dark:text-[#9E988A]">{{ $tagihan->rincian_pemakaian }}</p>
                            </div>
                            <x-payment-status-badge :status="$tagihan->status" />
                        </div>
                        <div class="mt-4 flex flex-wrap items-end justify-between gap-3 border-t border-[#ECE8DA] pt-3 dark:border-[#302C23]">
                            <div class="min-w-0 text-[10px] leading-relaxed text-[#6B665C] dark:text-[#9E988A]">
                                <p>{{ $tagihan->labelPeriode() }}</p>
                                <p>Jatuh tempo {{ $tagihan->jatuh_tempo->locale('id')->translatedFormat('d F Y') }}</p>
                            </div>
                            <strong class="text-sm tabular-nums">Rp {{ number_format((float)$tagihan->nominal,0,',','.') }}</strong>
                        </div>
                        <a href="{{ route('warga.tagihan.detail',$tagihan) }}" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl {{ $tagihan->status==='BELUM_DIBAYAR' ? 'bg-[#E09F09] text-[#1A1302] hover:bg-[#C78A05]' : 'border border-[#ECE8DA] bg-[#FAF8F1] text-[#1C1917] dark:border-[#302C23] dark:bg-[#24211B] dark:text-[#F5F2EA]' }} px-4 py-2.5 text-xs font-bold">{{ $tagihan->status==='BELUM_DIBAYAR' ? 'Konfirmasi & Bayar' : 'Lihat Rincian' }}<i data-lucide="arrow-right" class="h-4 w-4"></i></a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section id="riwayat-pembayaran" class="scroll-mt-24">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold sm:text-base">Riwayat Pembayaran & Kuitansi Digital</h2>
                <p class="mt-1 text-xs text-[#6B665C] dark:text-[#9E988A]">Transaksi pembayaran dan bukti lunas yang sudah dikonfirmasi.</p>
            </div>
            <a href="{{ route('warga.riwayat') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#624300] dark:text-[#FCD34D]">Semua riwayat<i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></a>
        </div>
        <div class="warga-surface overflow-hidden rounded-2xl border border-[#ECE8DA] bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] border-collapse text-left text-xs">
                    <thead class="bg-[#F7F3E7] dark:bg-[#24211B]">
                        <tr><th class="px-4 py-3 font-semibold">Layanan & Keterangan</th><th class="px-4 py-3 font-semibold">Tanggal</th><th class="px-4 py-3 font-semibold">Nominal</th><th class="px-4 py-3 font-semibold">Status</th><th class="px-4 py-3 text-right font-semibold">Bukti</th></tr>
                    </thead>
                    <tbody>
                        @forelse($transaksiTerbaru as $item)
                            <tr class="border-t border-[#ECE8DA] dark:border-[#302C23]">
                                <td class="px-4 py-3"><p class="font-semibold">{{ $item->tagihan->namaLayananTampil() }}</p><p class="mt-1 text-[10px] text-[#6B665C] dark:text-[#9E988A]">{{ $item->tagihan->periodeRingkas() }}</p></td>
                                <td class="px-4 py-3 text-[#6B665C] dark:text-[#9E988A]">{{ $item->waktu_bayar->locale('id')->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3 font-bold tabular-nums">Rp {{ number_format((float)$item->nominal_dibayar,0,',','.') }}</td>
                                <td class="px-4 py-3"><x-payment-status-badge :status="$item->status" /></td>
                                <td class="px-4 py-3 text-right">@if($item->status==='SELESAI')<a href="{{ route('warga.bukti-pembayaran',$item) }}" class="inline-flex items-center gap-1 rounded-lg bg-[#FDE68A] px-3 py-2 text-[10px] font-bold text-[#1C1402] dark:bg-[#F5B316]/20 dark:text-[#FCD34D]"><i data-lucide="file-text" class="h-3.5 w-3.5"></i>Lihat kuitansi</a>@else<span class="text-[10px] text-[#8A8275]">—</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-xs text-[#6B665C] dark:text-[#9E988A]">Belum ada riwayat pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
