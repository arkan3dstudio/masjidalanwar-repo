{{-- Desain 2 — Panel Samping: kiri = kepala, jam, slide, teks berjalan; kanan = panel berwarna berisi jadwal tegak.
     Portrait: panel jadwal pindah ke bawah. --}}
<div class="relative z-10 flex min-h-0 flex-1 portrait:flex-col">
    <div class="flex min-w-0 flex-1 flex-col portrait:flex-none">
        @include('jam-digital.bagian.kepala')
        <div class="flex items-center gap-[2vw] px-[3vw] pt-[1.2vw] portrait:flex-col portrait:gap-[0.8vh] portrait:pt-[0.8vh]">
            @include('jam-digital.bagian.jam', ['ukuran' => 10])
            @include('jam-digital.bagian.status', ['kelas' => 'self-center'])
        </div>
        <section class="min-h-0 flex-1 px-[3vw] py-[1.2vw] portrait:h-[13vh] portrait:flex-none portrait:py-[0.8vh]">
            @include('jam-digital.bagian.slide')
        </section>
        @include('jam-digital.bagian.teks-berjalan')
    </div>
    <aside class="flex w-[27vw] flex-col bg-brand-800 px-[1.6vw] py-[1.8vw] text-white shadow-2xl portrait:min-h-0 portrait:w-full portrait:flex-1 portrait:px-[4vw] portrait:py-[1.4vh]">
        <p class="mb-[1vw] text-[1.3vw] font-semibold uppercase tracking-[0.2em] text-gold-300 portrait:mb-[0.8vh] portrait:text-center portrait:text-[3vw]">{{ __('situs.jam.jadwal_hari_ini') }}</p>
        @include('jam-digital.bagian.jadwal', [
            'model' => 'daftar',
            'kelas' => 'min-h-0 flex-1',
            'kartuSel' => 'bg-white/10',
            'sorotSel' => 'bg-gold-500 text-brand-900',
            'aksenTeks' => 'text-gold-300',
        ])
    </aside>
</div>
