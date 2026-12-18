{{--
    Isi slide Laporan Kas (dipakai Klasik & Desain 1–10), di dalam <template x-for="slide ...">; wadahnya flex kolom.
    Ringkasan (saldo awal, total masuk/keluar, saldo akhir) selalu tampil; rincian dua kolom di bawahnya
    mengisi sisa ruang dan terpotong rapi bila area slide sempit. Portrait: tanpa rincian, saldo akhir paling atas.
    slide.kas dari App\Support\LaporanKas::slide(). $aksenTeks / $sorot: warna aksen & lencana; $garis: warna garis pemisah.
--}}
<div class="shrink-0 portrait:flex portrait:items-center portrait:justify-between portrait:gap-[2vw]">
    <p class="inline-block whitespace-nowrap rounded-full px-[1.1vw] py-[0.25vw] text-[1.1vw] font-bold uppercase tracking-wide {{ $sorot }} portrait:px-[2.4vw] portrait:text-[2.2vw]" x-text="slide.judul"></p>
    <p x-show="slide.keterangan" class="mt-[0.3vw] text-[1vw] opacity-80 portrait:mt-0 portrait:text-[2vw]" x-text="slide.keterangan"></p>
</div>

<dl class="mt-[0.6vw] flex shrink-0 flex-col gap-[0.2vw] text-[1.3vw] tabular-nums portrait:mt-[0.6vh] portrait:gap-0 portrait:text-[2.6vw]">
    <div class="flex justify-between gap-[1vw]">
        <dt x-text="slide.kas.label.saldo_awal"></dt>
        <dd class="font-semibold" x-text="slide.kas.saldoAwal"></dd>
    </div>
    <div class="flex justify-between gap-[1vw]">
        <dt x-text="slide.kas.label.pemasukan"></dt>
        <dd class="font-semibold" x-text="'+ ' + slide.kas.totalMasuk"></dd>
    </div>
    <div class="flex justify-between gap-[1vw]">
        <dt x-text="slide.kas.label.pengeluaran"></dt>
        <dd class="font-semibold" x-text="'− ' + slide.kas.totalKeluar"></dd>
    </div>
    <div class="flex items-baseline justify-between gap-[1vw] border-t-2 pt-[0.4vw] {{ $garis }} portrait:order-first portrait:border-t-0 portrait:border-b-2 portrait:pb-[0.4vh] portrait:pt-0">
        <dt class="font-bold" x-text="slide.kas.label.saldo_akhir"></dt>
        <dd class="font-jam text-[2vw] font-bold {{ $aksenTeks }} portrait:text-[3.8vw]" x-text="slide.kas.saldoAkhir"></dd>
    </div>
</dl>

<div class="mt-[0.8vw] grid min-h-0 flex-1 grid-cols-2 portrait:!hidden gap-[1.2vw] overflow-hidden text-[0.95vw] tabular-nums portrait:mt-[0.8vh] portrait:gap-[3vw] portrait:text-[2vw]"
     x-show="slide.kas.pemasukan.length || slide.kas.pengeluaran.length">
    <template x-for="kelompok in [
        { judul: slide.kas.label.pemasukan, rincian: slide.kas.pemasukan },
        { judul: slide.kas.label.pengeluaran, rincian: slide.kas.pengeluaran },
    ]" :key="kelompok.judul">
        <div class="min-w-0">
            <p class="font-bold uppercase tracking-wide {{ $aksenTeks }}" x-show="kelompok.rincian.length" x-text="kelompok.judul"></p>
            <template x-for="(baris, j) in kelompok.rincian" :key="j">
                <div class="mt-[0.15vw] flex justify-between gap-[0.6vw] opacity-90">
                    <span class="truncate" x-text="baris.keterangan"></span>
                    <span class="shrink-0" x-text="baris.jumlah"></span>
                </div>
            </template>
        </div>
    </template>
</div>
