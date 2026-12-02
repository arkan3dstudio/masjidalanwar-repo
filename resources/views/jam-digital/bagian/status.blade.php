{{-- Status ringkas seperti Klasik: "Menuju Dzuhur 57:54". $kelas: tambahan (mis. self-center). --}}
<div class="inline-flex items-center gap-[0.8vw] rounded-full px-[1.4vw] py-[0.6vw] {{ $kartu }} {{ $kelas ?? 'self-start' }} portrait:self-center portrait:gap-[2vw] portrait:px-[4vw] portrait:py-[0.8vh]">
    <svg class="size-[1.8vw] shrink-0 {{ $aksenTeks }} portrait:size-[5vw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13.5" r="7.5" /><path d="M12 9.5v4l2.5 2M9.5 2.5h5M12 2.5v3.5" /></svg>
    <span class="text-[1.7vw] portrait:text-[3.8vw]" x-text="teksStatus"></span>
    <span class="font-jam text-[2.6vw] font-bold tabular-nums {{ $aksenTeks }} portrait:text-[5.4vw]" x-text="sisa"></span>
</div>
