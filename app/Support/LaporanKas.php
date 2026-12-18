<?php

namespace App\Support;

/**
 * Laporan kas / infaq masjid sebagai slide Jam Digital. Diisi admin di tab "Laporan Kas"
 * (saldo awal + rincian pemasukan & pengeluaran); saldo akhir dihitung otomatis.
 */
class LaporanKas
{
    /** Rincian per kelompok yang tampil di layar; sisanya digabung menjadi "Lainnya". */
    public const MAKS_RINCIAN = 4;

    /**
     * Slide laporan kas, atau null bila fitur dimatikan.
     *
     * @param  array<string, mixed>  $pengaturan  pengaturan Jam Digital
     * @return array{jenis: string, label: ?string, judul: ?string, keterangan: ?string, isi: ?string, gambar: ?string, poster: bool, kas: array<string, mixed>}|null
     */
    public static function slide(array $pengaturan): ?array
    {
        if (! ($pengaturan['kas_aktif'] ?? false)) {
            return null;
        }

        $masuk = self::rincian((array) ($pengaturan['kas_pemasukan'] ?? []));
        $keluar = self::rincian((array) ($pengaturan['kas_pengeluaran'] ?? []));
        $saldoAwal = (int) ($pengaturan['kas_saldo_awal'] ?? 0);
        $totalMasuk = array_sum(array_column($masuk, 'jumlah'));
        $totalKeluar = array_sum(array_column($keluar, 'jumlah'));

        return [
            'jenis' => 'kas',
            'label' => null,
            'judul' => tr($pengaturan['kas_judul'] ?? null) ?: tr(JadwalSholat::bawaan()['kas_judul']),
            'keterangan' => filled($pengaturan['kas_periode'] ?? null) ? trim((string) $pengaturan['kas_periode']) : null,
            'isi' => null,
            'gambar' => null,
            'poster' => false,
            'kas' => [
                'saldoAwal' => self::rupiah($saldoAwal),
                'pemasukan' => self::ringkas($masuk),
                'totalMasuk' => self::rupiah($totalMasuk),
                'pengeluaran' => self::ringkas($keluar),
                'totalKeluar' => self::rupiah($totalKeluar),
                'saldoAkhir' => self::rupiah($saldoAwal + $totalMasuk - $totalKeluar),
                'label' => __('situs.jam.kas'),
            ],
        ];
    }

    /** 1250000 → "Rp 1.250.000"; negatif → "-Rp 50.000". */
    public static function rupiah(int $jumlah): string
    {
        return ($jumlah < 0 ? '-' : '').'Rp '.number_format(abs($jumlah), 0, ',', '.');
    }

    /**
     * Baris berisi (keterangan boleh kosong, jumlah > 0).
     *
     * @param  array<int, mixed>  $baris
     * @return list<array{keterangan: string, jumlah: int}>
     */
    private static function rincian(array $baris): array
    {
        $hasil = [];
        foreach ($baris as $item) {
            $jumlah = (int) preg_replace('/\D/', '', (string) ($item['jumlah'] ?? ''));
            if ($jumlah > 0) {
                $hasil[] = ['keterangan' => trim((string) ($item['keterangan'] ?? '')) ?: '-', 'jumlah' => $jumlah];
            }
        }

        return $hasil;
    }

    /**
     * Maksimal MAKS_RINCIAN baris; kelebihannya dijumlahkan menjadi "Lainnya".
     *
     * @param  list<array{keterangan: string, jumlah: int}>  $baris
     * @return list<array{keterangan: string, jumlah: string}>
     */
    private static function ringkas(array $baris): array
    {
        if (count($baris) > self::MAKS_RINCIAN) {
            $sisa = array_slice($baris, self::MAKS_RINCIAN - 1);
            $baris = [
                ...array_slice($baris, 0, self::MAKS_RINCIAN - 1),
                ['keterangan' => __('situs.jam.kas.lainnya'), 'jumlah' => array_sum(array_column($sisa, 'jumlah'))],
            ];
        }

        return array_map(fn (array $b): array => ['keterangan' => $b['keterangan'], 'jumlah' => self::rupiah($b['jumlah'])], $baris);
    }
}
