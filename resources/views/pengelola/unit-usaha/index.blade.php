@extends('layouts.app')
@section('title', 'Manajemen Unit Usaha — Bumcash')
@section('content')
<section class="mx-auto w-full min-w-0 max-w-[1600px] pb-10" x-data="unitUsahaManager()" x-on:keydown.escape.window="unitModal = false; layananModal = false">
    <div class="mb-6 flex min-w-0 flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#6B665C] dark:text-[#9E988A]">Pengaturan Operasional</p><h2 class="mt-2 text-[clamp(1.05rem,1.6vw,1.375rem)] font-bold leading-snug text-[#1C1917] dark:text-[#F5F2EA] sm:text-lg lg:text-xl xl:text-2xl">Manajemen Unit Usaha BUMDes</h2><p class="mt-2 max-w-2xl text-xs leading-relaxed text-[#6B665C] dark:text-[#9E988A] sm:text-[13px] lg:text-sm">Kelola unit layanan, penanggung jawab, serta tarif bulanan, sekali beli, dan tagihan variabel warga.</p></div>
        <button type="button" x-on:click="buatUnit()" class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-xl bg-[#E09F09] px-4 py-3 text-sm font-semibold leading-none text-[#1A1302] transition hover:bg-[#C78A05] dark:bg-[#F5B316] dark:hover:bg-[#E09F09]"><i data-lucide="plus" stroke-width="1.75" class="h-4 w-4 shrink-0"></i>Tambah Unit Usaha</button>
    </div>

    @if(session('success'))<div class="mb-5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200" role="status"><i data-lucide="circle-check" stroke-width="1.75" class="h-4 w-4 shrink-0"></i><span>{{ session('success') }}</span></div>@endif
    @if($errors->any())<div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200" role="alert"><p class="font-semibold">Periksa kembali data yang dimasukkan.</p><ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="mb-6 grid min-w-0 grid-cols-1 gap-4 md:grid-cols-3">
        <x-stat-kpi-card title="Total Unit Usaha" :amount="$totalUnit.' unit'" comparison="Unit aktif dan nonaktif" icon-class="store" />
        <x-stat-kpi-card title="Unit dengan Surplus Tertinggi" :amount="$unitSurplusTertinggi?->nama_unit ?? 'Belum ada surplus'" :comparison="$unitSurplusTertinggi ? 'Laba bersih Rp '.number_format($unitSurplusTertinggi->laba_bersih, 0, ',', '.') : 'Belum ada laba positif pada unit aktif'" icon-class="chart-no-axes-combined" :trend-positive="true" />
        <x-stat-kpi-card title="Total Layanan Warga Aktif" :amount="$totalLayananAktif.' layanan'" comparison="Pada seluruh unit aktif" icon-class="hand-coins" />
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-2"><div><h3 class="text-[13px] font-semibold leading-snug text-[#1C1917] dark:text-[#F5F2EA] sm:text-sm lg:text-[15px] xl:text-base">Rapor Performa & Layanan</h3><p class="mt-1 text-[10px] leading-tight text-[#6B665C] dark:text-[#9E988A] sm:text-[11px] lg:text-xs">Nilai dihitung dari seluruh catatan buku kas pada setiap unit.</p></div><span class="rounded-full border border-[#ECE8DA] bg-white px-3 py-1 text-[10px] font-semibold text-[#6B665C] dark:border-[#2D2A22] dark:bg-[#1B1915] dark:text-[#9E988A]">{{ $unitUsaha->count() }} unit terdaftar</span></div>

    <div class="grid min-w-0 grid-cols-1 gap-5 lg:grid-cols-2">
        @forelse($unitUsaha as $unit)
            <article class="min-w-0 rounded-2xl border border-[#ECE8DA] bg-white p-4 dark:border-[#2D2A22] dark:bg-[#1B1915] sm:p-5">
                <div class="flex min-w-0 flex-wrap items-start justify-between gap-3">
                    <div class="flex min-w-0 flex-1 items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-[#F3C846] bg-[#FDE68A] text-[#8A5A00] dark:border-[#F5B316]/35 dark:bg-[#F5B316]/20 dark:text-[#FCD34D]"><i data-lucide="store" stroke-width="1.75" class="h-5 w-5 shrink-0"></i></span>
                        <div class="min-w-0 flex-1"><div class="flex min-w-0 flex-wrap items-center gap-2"><h4 class="min-w-0 break-words text-sm font-bold leading-snug text-[#1C1917] dark:text-[#F5F2EA] sm:text-base">{{ $unit->nama_unit }}</h4><span @class(['shrink-0 rounded-full border px-2.5 py-1 text-[10px] font-semibold', 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200' => $unit->status_aktif, 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' => ! $unit->status_aktif])>{{ $unit->status_aktif ? 'Aktif' : 'Non-Aktif' }}</span></div><p class="mt-1 break-words text-[10px] text-[#6B665C] dark:text-[#9E988A] sm:text-[11px]">{{ $unit->kode_unit }} · PIC {{ $unit->penanggung_jawab }}</p>@if($unit->deskripsi)<p class="mt-2 break-words text-xs leading-relaxed text-[#6B665C] dark:text-[#9E988A]">{{ $unit->deskripsi }}</p>@endif</div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <button type="button" x-on:click="ubahUnit(JSON.parse($el.dataset.unit))" data-unit="{{ json_encode($unit->only(['id', 'nama_unit', 'penanggung_jawab', 'deskripsi', 'status_aktif'])) }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#ECE8DA] px-2.5 py-2 text-xs font-semibold text-[#6B665C] hover:bg-[#FAF8F1] dark:border-[#302C23] dark:text-[#D4CDBF] dark:hover:bg-[#24211B]"><i data-lucide="pencil" stroke-width="1.75" class="h-3.5 w-3.5 shrink-0"></i>Edit</button>
                        <form method="POST" action="{{ route('pengelola.unit-usaha.destroy', $unit) }}" onsubmit="return confirm('Hapus unit usaha ini? Unit dengan catatan terkait tidak dapat dihapus.');">@csrf @method('DELETE')<button type="submit" aria-label="Hapus {{ $unit->nama_unit }}" class="grid h-9 w-9 place-items-center rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/40"><i data-lucide="trash-2" stroke-width="1.75" class="h-4 w-4 shrink-0"></i></button></form>
                    </div>
                </div>

                @php($pemasukanUnit = (float) ($unit->total_pemasukan ?? 0))
                @php($pengeluaranUnit = (float) ($unit->total_pengeluaran ?? 0))
                @php($labaUnit = $pemasukanUnit - $pengeluaranUnit)
                <div class="mt-5 grid min-w-0 grid-cols-3 gap-2 rounded-xl border border-[#ECE8DA] bg-[#FAF8F1] p-3 dark:border-[#302C23] dark:bg-[#12110E] sm:gap-3 sm:p-4">
                    <div class="min-w-0"><p class="text-[10px] leading-tight text-[#6B665C] dark:text-[#9E988A] sm:text-[11px]">Pemasukan</p><p class="mt-1 break-words text-xs font-bold tabular-nums text-[#1C1917] dark:text-[#F5F2EA] sm:text-sm">Rp {{ number_format($pemasukanUnit, 0, ',', '.') }}</p></div>
                    <div class="min-w-0 border-l border-[#ECE8DA] pl-2 dark:border-[#302C23] sm:pl-3"><p class="text-[10px] leading-tight text-[#6B665C] dark:text-[#9E988A] sm:text-[11px]">Pengeluaran</p><p class="mt-1 break-words text-xs font-bold tabular-nums text-[#1C1917] dark:text-[#F5F2EA] sm:text-sm">Rp {{ number_format($pengeluaranUnit, 0, ',', '.') }}</p></div>
                    <div class="min-w-0 border-l border-[#ECE8DA] pl-2 dark:border-[#302C23] sm:pl-3"><p class="text-[10px] leading-tight text-[#6B665C] dark:text-[#9E988A] sm:text-[11px]">Laba / Rugi</p><div class="mt-1 flex min-w-0 flex-wrap items-center gap-1.5"><p class="min-w-0 break-words text-xs font-bold tabular-nums text-[#1C1917] dark:text-[#F5F2EA] sm:text-sm">Rp {{ number_format(abs($labaUnit), 0, ',', '.') }}</p><span @class(['shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200' => $labaUnit > 0, 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-200' => $labaUnit < 0, 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' => $labaUnit === 0.0])>{{ $labaUnit > 0 ? 'Surplus' : ($labaUnit < 0 ? 'Defisit' : 'Impas') }}</span></div></div>
                </div>

                <div class="mt-5 flex min-w-0 flex-wrap items-center justify-between gap-x-3 gap-y-2"><div class="min-w-0"><h5 class="text-xs font-bold text-[#1C1917] dark:text-[#F5F2EA] sm:text-sm">Layanan & Tarif Warga</h5><p class="mt-1 text-[10px] text-[#6B665C] dark:text-[#9E988A] sm:text-[11px]">{{ $unit->layanan->where('status_aktif', true)->count() }} aktif · {{ $unit->layanan->count() }} total</p></div>@if($unit->status_aktif)<button type="button" x-on:click="buatLayanan({{ $unit->id }}, @js($unit->nama_unit))" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#E09F09] px-3 py-2 text-xs font-semibold leading-none text-[#1A1302] hover:bg-[#C78A05] dark:bg-[#F5B316] dark:hover:bg-[#E09F09]"><i data-lucide="plus" stroke-width="1.75" class="h-3.5 w-3.5 shrink-0"></i>Tambah Layanan</button>@endif</div>
                <div class="mt-3 divide-y divide-[#ECE8DA] rounded-xl border border-[#ECE8DA] dark:divide-[#302C23] dark:border-[#302C23]">
                    @forelse($unit->layanan as $layanan)
                        <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-3 gap-y-2 p-3 {{ $layanan->status_aktif ? '' : 'opacity-65' }}">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="break-words text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">{{ $layanan->nama_layanan }}</p>
                                    <span class="rounded-full bg-[#F7F3E7] px-2 py-0.5 text-[9px] font-semibold text-[#624300] dark:bg-[#24211B] dark:text-[#FCD34D]">{{ $layanan->labelJenis() }}</span>
                                    @if(! $layanan->status_aktif)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Diarsipkan</span>@endif
                                    @if($layanan->status_aktif && ! $layanan->tampil_di_katalog)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Tersembunyi di katalog</span>@endif
                                </div>
                                <p class="mt-1 text-[10px] text-[#6B665C] dark:text-[#9E988A] sm:text-[11px]">
                                    @if($layanan->isTagihanVariabel())
                                        @if($layanan->mendukungPpobOtomatis())
                                            Otomatis ({{ strtoupper($layanan->kode_produk_ppob) }}) · Margin Rp {{ number_format($layanan->marginBumdesEfektif(), 0, ',', '.') }}
                                        @else
                                            Cek manual
                                        @endif
                                    @elseif($layanan->isSekaliBeli())
                                        Rp {{ number_format((float) $layanan->tarif_dasar, 0, ',', '.') }} · Sekali beli
                                    @else
                                        Rp {{ number_format((float) $layanan->tarif_dasar, 0, ',', '.') }} / {{ $layanan->satuan ?: 'Bulan' }}
                                    @endif
                                </p>
                                @if($layanan->deskripsi)<p class="mt-1 break-words text-[10px] leading-relaxed text-[#6B665C] dark:text-[#9E988A] sm:text-[11px]">{{ $layanan->deskripsi }}</p>@endif
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <button type="button" x-on:click="ubahLayanan($el.dataset.unitId, $el.dataset.unitNama, JSON.parse($el.dataset.layanan))" data-unit-id="{{ $unit->id }}" data-unit-nama="{{ $unit->nama_unit }}" data-layanan="{{ json_encode($layanan->only(['id', 'nama_layanan', 'jenis_layanan', 'kode_produk_ppob', 'satuan', 'tarif_dasar', 'margin_bumdes', 'deskripsi', 'status_aktif', 'tampil_di_katalog'])) }}" aria-label="Edit {{ $layanan->nama_layanan }}" class="grid h-8 w-8 place-items-center rounded-lg text-[#6B665C] hover:bg-[#FDE68A] dark:text-[#C9C2B5] dark:hover:bg-[#F5B316]/20"><i data-lucide="pencil" stroke-width="1.75" class="h-3.5 w-3.5 shrink-0"></i></button>
                                <form method="POST" action="{{ route('pengelola.unit-usaha.layanan.destroy', [$unit, $layanan]) }}" onsubmit="return confirm('Hapus atau arsipkan layanan ini? Layanan yang sudah memiliki riwayat tagihan akan diarsipkan agar data warga tetap utuh.');">@csrf @method('DELETE')<button type="submit" aria-label="Hapus atau arsipkan {{ $layanan->nama_layanan }}" class="grid h-8 w-8 place-items-center rounded-lg text-rose-700 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-950/40"><i data-lucide="trash-2" stroke-width="1.75" class="h-3.5 w-3.5 shrink-0"></i></button></form>
                            </div>
                        </div>
                    @empty
                        <p class="px-3 py-4 text-center text-xs text-[#6B665C] dark:text-[#9E988A]">Belum ada layanan pada unit ini.</p>
                    @endforelse
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-[#D8CCAA] bg-white p-8 text-center dark:border-[#42381C] dark:bg-[#1B1915] lg:col-span-2"><span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-[#FDE68A] text-[#8A5A00] dark:bg-[#F5B316]/20 dark:text-[#FCD34D]"><i data-lucide="store" stroke-width="1.75" class="h-5 w-5"></i></span><h3 class="mt-4 text-sm font-bold text-[#1C1917] dark:text-[#F5F2EA]">Belum ada Unit Usaha</h3><p class="mt-1 text-xs text-[#6B665C] dark:text-[#9E988A]">Tambahkan unit pertama untuk mulai mengatur layanan warga.</p><button type="button" x-on:click="buatUnit()" class="mt-4 inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#E09F09] px-4 py-2.5 text-xs font-semibold text-[#1A1302] hover:bg-[#C78A05]"><i data-lucide="plus" stroke-width="1.75" class="h-4 w-4"></i>Tambah Unit Usaha</button></div>
        @endforelse
    </div>

    <div x-cloak x-show="unitModal" x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-black/50 p-4" x-on:click.self="unitModal=false" role="presentation">
        <section class="my-auto w-full max-w-xl rounded-2xl border border-[#ECE8DA] bg-white p-5 shadow-2xl dark:border-[#2D2A22] dark:bg-[#1B1915] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="unit-modal-title">
            <div class="flex items-start justify-between gap-3"><div class="min-w-0"><h3 id="unit-modal-title" class="text-base font-bold text-[#1C1917] dark:text-[#F5F2EA]" x-text="editingUnit ? 'Edit Unit Usaha' : 'Tambah Unit Usaha'"></h3><p class="mt-1 text-xs text-[#6B665C] dark:text-[#9E988A]">Kode unit dibuat otomatis saat unit baru disimpan.</p></div><button type="button" x-on:click="unitModal=false" aria-label="Tutup formulir unit" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-[#F7F3E7] text-[#6B665C] dark:bg-[#24211B] dark:text-[#D4CDBF]"><i data-lucide="x" stroke-width="1.75" class="h-4 w-4"></i></button></div>
            <form method="POST" x-bind:action="unitAction" class="mt-5 space-y-4">@csrf<input type="hidden" name="_method" value="PUT" x-bind:disabled="!editingUnit">
                <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Nama Unit Usaha<input type="text" name="nama_unit" maxlength="100" required x-model="unitNama" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-3 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"></label>
                <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Penanggung Jawab / PIC<input type="text" name="penanggung_jawab" maxlength="100" required x-model="unitPic" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-3 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"></label>
                <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Deskripsi<textarea name="deskripsi" rows="3" maxlength="2000" x-model="unitDeskripsi" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-3 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"></textarea></label>
                <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Status<select name="status_aktif" required x-model="unitAktif" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-3 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"><option value="1">Aktif</option><option value="0">Non-Aktif</option></select></label>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end"><button type="button" x-on:click="unitModal=false" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-[#ECE8DA] px-4 py-3 text-sm font-semibold text-[#6B665C] dark:border-[#302C23] dark:text-[#D4CDBF]">Batal</button><button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#E09F09] px-4 py-3 text-sm font-semibold text-[#1A1302] hover:bg-[#C78A05] dark:bg-[#F5B316] dark:hover:bg-[#E09F09]"><i data-lucide="save" stroke-width="1.75" class="h-4 w-4 shrink-0"></i>Simpan Unit</button></div>
            </form>
        </section>
    </div>

    <div x-cloak x-show="layananModal" x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-black/50 p-4" x-on:click.self="layananModal=false" role="presentation">
        <section class="my-auto w-full max-w-xl rounded-2xl border border-[#ECE8DA] bg-white p-5 shadow-2xl dark:border-[#2D2A22] dark:bg-[#1B1915] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="layanan-modal-title">
            <div class="flex items-start justify-between gap-3"><div class="min-w-0"><h3 id="layanan-modal-title" class="text-base font-bold text-[#1C1917] dark:text-[#F5F2EA]" x-text="editingLayanan ? 'Edit Layanan & Tarif' : 'Tambah Layanan & Tarif'"></h3><p class="mt-1 truncate text-xs text-[#6B665C] dark:text-[#9E988A]" x-text="layananUnitNama"></p></div><button type="button" x-on:click="layananModal=false" aria-label="Tutup formulir layanan" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-[#F7F3E7] text-[#6B665C] dark:bg-[#24211B] dark:text-[#D4CDBF]"><i data-lucide="x" stroke-width="1.75" class="h-4 w-4"></i></button></div>
            <form method="POST" x-bind:action="layananAction" class="mt-5 space-y-4">@csrf<input type="hidden" name="_method" value="PUT" x-bind:disabled="!editingLayanan">
                <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Nama Layanan<input type="text" name="nama_layanan" maxlength="100" required x-model="layananNama" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-3 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"></label>
                <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Jenis Layanan
                    <select name="jenis_layanan" required x-model="layananJenis" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-3 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]">
                        <option value="BULANAN">Berkala / Bulanan (perlu persetujuan langganan)</option>
                        <option value="SEKALI_BELI">Sekali Beli (selesai setelah dibayar, tidak berulang)</option>
                        <option value="TAGIHAN_VARIABEL">Tagihan Variabel / Pihak Lain (nominal sesuai cek provider)</option>
                    </select>
                </label>
                <div class="grid gap-4 sm:grid-cols-2" x-show="layananJenis !== 'TAGIHAN_VARIABEL'">
                    <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Tarif / Harga (Rp)<input type="number" name="tarif_dasar" min="0.01" max="9999999999.99" step="0.01" x-bind:required="layananJenis !== 'TAGIHAN_VARIABEL'" x-bind:disabled="layananJenis === 'TAGIHAN_VARIABEL'" x-model="layananTarif" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-3 text-sm tabular-nums text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"></label>
                    <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]" x-show="layananJenis === 'BULANAN'">Satuan Periode<input type="text" name="satuan" maxlength="30" x-bind:required="layananJenis === 'BULANAN'" x-bind:disabled="layananJenis !== 'BULANAN'" x-model="layananSatuan" placeholder="Bulan, Minggu, Triwulan" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-3 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"></label>
                </div>
                <div x-show="layananJenis === 'TAGIHAN_VARIABEL'" class="space-y-3 rounded-xl border border-[#ECE8DA] bg-[#FAF8F1] p-3.5 dark:border-[#302C23] dark:bg-[#24211B]">
                    <p class="text-xs text-[#6B665C] dark:text-[#9E988A]">Isi kode produk PPOB (mis. <strong>pln</strong>, <strong>pdam</strong>, <strong>bpjs</strong>, <strong>pbb</strong>) untuk cek & pelunasan otomatis. Kosongkan jika ingin pengecekan manual oleh pengelola.</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Kode Produk PPOB<input type="text" name="kode_produk_ppob" maxlength="50" x-bind:disabled="layananJenis !== 'TAGIHAN_VARIABEL'" x-model="layananKodePpob" placeholder="pln, pdam, bpjs, pbb" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-white px-3.5 py-2.5 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#1B1915] dark:text-[#F5F2EA]"></label>
                        <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Margin BUMDes (Rp)<input type="number" name="margin_bumdes" min="0" max="1000000" step="100" x-bind:disabled="layananJenis !== 'TAGIHAN_VARIABEL'" x-model="layananMargin" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-white px-3.5 py-2.5 text-sm tabular-nums text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#1B1915] dark:text-[#F5F2EA]"></label>
                    </div>
                </div>
                <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Keterangan Layanan<textarea name="deskripsi" rows="3" maxlength="2000" x-model="layananDeskripsi" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-3 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"></textarea></label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]">Tampilkan di Katalog Warga<select name="tampil_di_katalog" x-model="layananKatalog" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-2.5 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"><option value="1">Ya, tampil di katalog</option><option value="0">Tidak (sembunyikan)</option></select></label>
                    <label class="block text-xs font-semibold text-[#1C1917] dark:text-[#F5F2EA]" x-show="editingLayanan">Status Layanan<select name="status_aktif" x-model="layananAktif" x-bind:disabled="!editingLayanan" class="mt-1.5 w-full rounded-xl border border-[#E2DDD0] bg-[#FAF8F1] px-3.5 py-2.5 text-sm text-[#1C1917] outline-none focus:border-[#E09F09] dark:border-[#363126] dark:bg-[#24211B] dark:text-[#F5F2EA]"><option value="1">Aktif</option><option value="0">Diarsipkan</option></select></label>
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end"><button type="button" x-on:click="layananModal=false" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-[#ECE8DA] px-4 py-3 text-sm font-semibold text-[#6B665C] dark:border-[#302C23] dark:text-[#D4CDBF]">Batal</button><button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#E09F09] px-4 py-3 text-sm font-semibold text-[#1A1302] hover:bg-[#C78A05] dark:bg-[#F5B316] dark:hover:bg-[#E09F09]"><i data-lucide="save" stroke-width="1.75" class="h-4 w-4 shrink-0"></i>Simpan Layanan</button></div>
            </form>
        </section>
    </div>
</section>

<script>
function unitUsahaManager() {
    const unitUpdateTemplate = @js(route('pengelola.unit-usaha.update', ['unitUsaha' => '__UNIT__']));
    const layananStoreTemplate = @js(route('pengelola.unit-usaha.layanan.store', ['unitUsaha' => '__UNIT__']));
    const layananUpdateTemplate = @js(route('pengelola.unit-usaha.layanan.update', ['unitUsaha' => '__UNIT__', 'layanan' => '__LAYANAN__']));
    return {
        unitModal: false, editingUnit: false, unitAction: @js(route('pengelola.unit-usaha.store')),
        unitNama: '', unitPic: '', unitDeskripsi: '', unitAktif: '1',
        layananModal: false, editingLayanan: false, layananAction: '', layananUnitNama: '', layananNama: '', layananJenis: 'BULANAN', layananKodePpob: '', layananTarif: '', layananMargin: @js((string) config('ppob.default_margin', 500)), layananSatuan: 'Bulan', layananDeskripsi: '', layananKatalog: '1', layananAktif: '1',
        buatUnit() { this.editingUnit=false; this.unitAction=@js(route('pengelola.unit-usaha.store')); this.unitNama=''; this.unitPic=''; this.unitDeskripsi=''; this.unitAktif='1'; this.unitModal=true; },
        ubahUnit(unit) { this.editingUnit=true; this.unitAction=unitUpdateTemplate.replace('__UNIT__', unit.id); this.unitNama=unit.nama_unit; this.unitPic=unit.penanggung_jawab; this.unitDeskripsi=unit.deskripsi || ''; this.unitAktif=unit.status_aktif ? '1' : '0'; this.unitModal=true; },
        buatLayanan(unitId, namaUnit) { this.editingLayanan=false; this.layananAction=layananStoreTemplate.replace('__UNIT__', unitId); this.layananUnitNama=namaUnit; this.layananNama=''; this.layananJenis='BULANAN'; this.layananKodePpob=''; this.layananTarif=''; this.layananMargin=@js((string) config('ppob.default_margin', 500)); this.layananSatuan='Bulan'; this.layananDeskripsi=''; this.layananKatalog='1'; this.layananAktif='1'; this.layananModal=true; },
        ubahLayanan(unitId, namaUnit, layanan) { this.editingLayanan=true; this.layananAction=layananUpdateTemplate.replace('__UNIT__', unitId).replace('__LAYANAN__', layanan.id); this.layananUnitNama=namaUnit; this.layananNama=layanan.nama_layanan; this.layananJenis=layanan.jenis_layanan || 'BULANAN'; this.layananKodePpob=layanan.kode_produk_ppob || ''; this.layananTarif=layanan.tarif_dasar; this.layananMargin=(layanan.margin_bumdes !== null && layanan.margin_bumdes !== undefined) ? String(layanan.margin_bumdes) : @js((string) config('ppob.default_margin', 500)); this.layananSatuan=layanan.satuan || 'Bulan'; this.layananDeskripsi=layanan.deskripsi || ''; this.layananKatalog=layanan.tampil_di_katalog ? '1' : '0'; this.layananAktif=layanan.status_aktif ? '1' : '0'; this.layananModal=true; }
    };
}
</script>
@endsection
