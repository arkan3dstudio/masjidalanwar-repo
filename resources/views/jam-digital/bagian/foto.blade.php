{{--
    Gambar dari tab Latar, penuh layar di belakang semua isi (Klasik & Desain 1–10). Berganti otomatis; hanya
    gambar aktif & berikutnya yang dimuat. Bisa diburamkan (buramLatar, px) dan diberi lapisan dengan kepekatan
    gelapLatar (%). $lapisan: warna/gradasi lapisan (bawaan hitam).
--}}
<template x-if="latar.length">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
        <div class="absolute inset-0" :style="buramLatar ? { filter: `blur(${buramLatar}px)`, transform: 'scale(1.08)' } : {}">
            <template x-for="(src, i) in latar" :key="src">
                <img :src="perluMuatLatar(i) ? src : null" alt="" x-show="indeksLatar === i" x-transition.opacity.duration.1500ms
                     class="absolute inset-0 size-full object-cover">
            </template>
        </div>
        <div class="absolute inset-0" style="background: {{ $lapisan ?? '#000' }}" :style="{ opacity: gelapLatar / 100 }"></div>
    </div>
</template>
