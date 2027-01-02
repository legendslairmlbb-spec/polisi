<?php

namespace Tests\Feature;

use App\Services\Sentimen\SentimenLeksikon;
use App\Services\Teks\NormalisasiSlang;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Tidak butuh basis data, jadi bisa dijalankan sendiri. */
class KamusSlangSentimenTest extends TestCase
{
    /** @return array<string, array{string, string, int}> */
    public static function contoh(): array
    {
        return [
            'sampah sebagai benda' => ['Polisi kerja bakti membersihkan sampah', 'netral', 0],
            'sat set' => ['Pelayanan polisi sat set', 'positif', 1],
            'sat-set bertanda hubung' => ['Pelayanan polisi Sat-Set!', 'positif', 1],
            'tidak sat set' => ['Pelayanan polisi tidak sat set', 'negatif', -1],
            'bobrok adalah hujatan' => ['Polisi bobrok', 'negatif', -2],
            'satu pujian tidak menutup bobrok' => ['Mantap, polisi bobrok', 'negatif', -1],
            'hinaan' => ['Polisi sampah', 'negatif', -2],
            'hinaan di tengah kalimat' => ['Dasar polisi sampah! Saya sudah capek', 'negatif', -2],
            'hinaan dengan angka pengganti huruf' => ['P0lisi sampah', 'negatif', -2],
            'hinaan dengan kata penegas' => ['Polisi emang sampah bgt kerjanya', 'negatif', -2],
            'hinaan semua' => ['polisi sampah semua', 'negatif', -2],
            'satu pujian tidak menutup hinaan' => ['Mantap, polisi sampah', 'negatif', -1],
            'hinaan kepada pimpinan' => ['Kapolres sampah', 'negatif', -2],
            'dipisah koma' => ['Kata polisi, sampah menumpuk', 'netral', 0],
            'dipisah koma di akhir' => ['Diangkut polisi, sampah.', 'netral', 0],
            'dipisah baris' => ["Info polisi\nSampah", 'netral', 0],
            'tanpa koma' => ['Polisi sampah menumpuk di jalan', 'netral', 0],
            'menyapa polisi' => ['Pak polisi sampah di depan rumah belum diangkut', 'netral', 0],
            'sampah-sampah' => ['Bersama polisi sampah-sampah dibersihkan', 'netral', 0],
            'kata lain tetap jadi buruk' => ['Pelayanan polisi payah', 'negatif', -1],
        ];
    }

    #[DataProvider('contoh')]
    public function test_sentimen_setelah_kata_dirapikan(string $teks, string $label, int $skor): void
    {
        $hasil = (new SentimenLeksikon)->nilai((new NormalisasiSlang)->normalisasi($teks));

        $this->assertSame(['label' => $label, 'skor' => $skor], $hasil);
    }

    public function test_kamus_tambahan_tetap_menimpa_bawaan(): void
    {
        $slang = new NormalisasiSlang;
        $slang->muat(['sat set' => 'lambat', 'sampah' => 'buruk']);

        $this->assertSame('polisi lambat', $slang->normalisasi('Polisi sat set'));
        $this->assertSame('polisi buruk', $slang->normalisasi('Polisi sampah'));
    }

    public function test_kamus_tambahan_untuk_polisi_sampah_didahulukan(): void
    {
        $slang = new NormalisasiSlang;
        $slang->muat(['polisi sampah' => 'petugas kebersihan']);

        $this->assertSame('petugas kebersihan', $slang->normalisasi('Polisi sampah'));
    }
}
