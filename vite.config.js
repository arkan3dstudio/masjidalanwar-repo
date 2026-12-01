import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import postcssPresetEnv from 'postcss-preset-env';

/**
 * Chromium < 88 (LG webOS 6 & 22) tidak mengenal :where() → seluruh aturan dibuang.
 * Plugin ini membuka :where(a, b) menjadi selektor biasa (a, b dipecah) untuk kasus sederhana
 * (paling banyak satu tingkat kurung di dalamnya). Selektor rumit (mis. milik .prose) dibiarkan apa adanya.
 */
const bukaWhere = () => ({
    postcssPlugin: 'buka-where',
    Rule(rule) {
        if (!rule.selector.includes(':where(')) {
            return;
        }
        // :not(:where(a, b)) berarti "bukan a DAN bukan b" → :not(a):not(b), bukan dipecah jadi dua selektor.
        rule.selector = rule.selector.replace(/:not\(:where\(([^()]*)\)\)/g, (_, isi) => isi.split(',').map((b) => `:not(${b.trim()})`).join(''));
        const pola = /:where\(((?:[^()]|\([^()]*\))*)\)/; // boleh satu tingkat kurung di dalamnya
        const hasil = [];
        for (const selektor of rule.selectors) {
            let antrean = [selektor];
            while (antrean.some((s) => pola.test(s))) {
                antrean = antrean.flatMap((s) => {
                    const cocok = s.match(pola);
                    if (!cocok) {
                        return [s];
                    }
                    // Koma di dalam kurung bersarang tidak boleh dipecah → biarkan :where tetap utuh.
                    const isi = cocok[1];
                    const bagian = isi.includes('(') && isi.includes(',') ? null : isi.split(',');
                    return bagian ? bagian.map((b) => s.replace(cocok[0], b.trim())) : [s.replace(':where(', ':__where(')];
                });
            }
            if (antrean.some((s) => s.includes(':__where('))) {
                return; // ada :where bersarang → biarkan aturan ini utuh
            }
            hasil.push(...antrean);
        }
        rule.selectors = [...new Set(hasil)];
    },
});

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Inter', {
                    weights: [400, 500, 600, 700],
                }),
            ],
        }),
        tailwindcss(),
    ],
    // Browser Smart TV (mis. LG webOS 6–23 = Chromium 79–94) belum mengenal @layer, oklch,
    // color-mix: CSS Tailwind 4 diterjemahkan agar tetap tampil benar di sana.
    css: {
        postcss: {
            plugins: [
                postcssPresetEnv({
                    browsers: 'chrome >= 79, safari >= 14, firefox >= 78',
                    stage: 2,
                    features: { 'cascade-layers': true },
                }),
                bukaWhere(),
            ],
        },
    },
    // JS juga diterjemahkan untuk browser lama (Smart TV, WebView TV box yang jarang diperbarui).
    build: {
        target: ['chrome79', 'safari14', 'firefox78'],
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
