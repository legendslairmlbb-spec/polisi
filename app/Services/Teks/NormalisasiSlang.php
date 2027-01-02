<?php

namespace App\Services\Teks;

/**
 * Mengubah bahasa gaul, singkatan, huruf berulang, angka pengganti huruf, dan plesetan umum
 * menjadi kata baku supaya sentimen, entitas, dan topik dapat dikenali. Teks asli tidak diubah;
 * hasil ini hanya dipakai untuk analisis. Daftar ini baseline dan mudah diperluas.
 */
class NormalisasiSlang
{
    /** Plesetan dan frasa. Dicocokkan lebih dulu daripada kata tunggal. @var array<string, string> */
    private const FRASA = [
        'wani piro' => 'pungli',
        'damai di tempat' => 'pungli',
        'tilang damai' => 'pungli',
        'uang damai' => 'pungli',
        'uang rokok' => 'pungli',
        'percuma lapor' => 'laporan tidak ditanggapi',
        'lapor tidak digubris' => 'laporan tidak ditanggapi',
        'cuma bisa nunggu' => 'lambat',
        'nvnj' => 'no viral no justice',
        'baru viral baru jalan' => 'no viral no justice',
        'viral dulu baru diproses' => 'no viral no justice',
        'bapak polisi' => 'polisi',
        'pak pol' => 'polisi',
        'pak polisi' => 'polisi',
        'bang polisi' => 'polisi',
        'pak ogah' => 'pengatur lalu lintas liar',
        'polisi tidur' => 'polisi tidur',
        'sat set' => 'cepat tanggap',
    ];

    /**
     * Hanya satu kata per entri; bentuk berspasi masuk ke FRASA. "bobrok" sengaja tidak di sini karena sudah ada di HUJATAN
     * (SentimenLeksikon), dan "sampah" karena umumnya berarti sampah sungguhan
     * (yang berupa hinaan ditangani tandaiHinaanSampah).
     *
     * @var array<string, string>
     */
    private const KATA = [
        'bgt' => 'banget', 'bngt' => 'banget', 'bgd' => 'banget',
        'gak' => 'tidak', 'ga' => 'tidak', 'gk' => 'tidak', 'nggak' => 'tidak', 'ngga' => 'tidak', 'enggak' => 'tidak',
        'tdk' => 'tidak', 'tak' => 'tidak', 'blm' => 'belum', 'udh' => 'sudah', 'sdh' => 'sudah', 'udah' => 'sudah',
        'yg' => 'yang', 'dgn' => 'dengan', 'dg' => 'dengan', 'utk' => 'untuk', 'krn' => 'karena',
        'sy' => 'saya', 'gw' => 'saya', 'gue' => 'saya', 'aku' => 'saya', 'lu' => 'kamu', 'lo' => 'kamu',
        'jg' => 'juga', 'jgn' => 'jangan', 'org' => 'orang', 'dr' => 'dari', 'pd' => 'pada', 'tp' => 'tapi',
        'polsi' => 'polisi', 'pulisi' => 'polisi', 'polis' => 'polisi', 'plisi' => 'polisi', 'pol' => 'polisi',
        'kepolisian' => 'polisi', 'bhabin' => 'polisi', 'aparat' => 'polisi',
        'mantul' => 'mantap', 'mantep' => 'mantap', 'mantab' => 'mantap', 'josss' => 'bagus', 'jos' => 'bagus',
        'kece' => 'bagus', 'keren' => 'bagus', 'gercep' => 'cepat tanggap',
        'lemot' => 'lambat', 'lelet' => 'lambat', 'molor' => 'lambat', 'ngaret' => 'lambat', 'zonk' => 'buruk',
        'payah' => 'buruk', 'ngawur' => 'buruk', 'ancur' => 'buruk',
        'ngeselin' => 'mengecewakan', 'kzl' => 'kesal', 'sebel' => 'kesal', 'emosi' => 'marah',
        'pungutan' => 'pungli', 'nyogok' => 'pungli', 'suap' => 'pungli', 'sogok' => 'pungli', 'palak' => 'pemerasan',
        'malak' => 'pemerasan', 'nodong' => 'begal', 'jambret' => 'begal', 'kriminalitas' => 'kejahatan',
        'cepu' => 'pelapor', 'tks' => 'terima kasih', 'makasih' => 'terima kasih', 'thanks' => 'terima kasih',
        'trims' => 'terima kasih', 'trmksh' => 'terima kasih',
        'knalpot' => 'knalpot', 'brong' => 'brong', 'tilangin' => 'tilang', 'ditilang' => 'tilang', 'mlh' => 'malah',
    ];

    /** Sebutan yang membuat "sampah" sesudahnya berarti hinaan. @var list<string> */
    private const SEBUTAN_POLISI = ['polisi', 'polisinya', 'polri', 'polda', 'polres', 'polsek', 'kapolri', 'kapolda', 'kapolres', 'kapolsek'];

    /** Pengganti angka yang lazim dipakai sebagai huruf. @var array<string, string> */
    private const ANGKA = ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a'];

    /** @var array<string, string> */
    private array $frasaTambahan = [];

    /** @var array<string, string> */
    private array $kataTambahan = [];

    /**
     * Muat entri tambahan (dari kamus Super Admin). Bentuk dengan spasi dianggap frasa.
     * Entri tambahan menimpa daftar bawaan; yang nonaktif harus sudah disaring pemanggil.
     *
     * @param  iterable<string, string>  $entri  bentuk => baku
     */
    public function muat(iterable $entri): void
    {
        $this->frasaTambahan = $this->kataTambahan = [];

        foreach ($entri as $bentuk => $baku) {
            $bentuk = mb_strtolower(trim((string) $bentuk));

            if ($bentuk === '') {
                continue;
            }

            if (str_contains($bentuk, ' ')) {
                $this->frasaTambahan[$bentuk] = mb_strtolower($baku);
            } else {
                $this->kataTambahan[$bentuk] = mb_strtolower($baku);
            }
        }
    }

    public function normalisasi(string $teks): string
    {
        $teks = mb_strtolower($teks);
        $teks = preg_replace('/(\p{L})\1{2,}/u', '$1', $teks) ?? $teks;
        // Sebelum tanda baca dibuang: koma membedakan hinaan dari "kata polisi, sampah menumpuk".
        $teks = $this->tandaiHinaanSampah($teks);
        $teks = preg_replace('/[^\p{L}\p{N}@\s]+/u', ' ', $teks) ?? $teks;

        $kata = preg_split('/\s+/u', trim($teks), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $kata = array_map(fn (string $k) => $this->angkaKeHuruf($k), $kata);
        $teks = implode(' ', $kata);

        foreach (array_merge(self::FRASA, $this->frasaTambahan) as $dari => $ke) {
            $teks = $this->ganti($teks, $dari, $ke);
        }

        $kamus = array_merge(self::KATA, $this->kataTambahan);
        $hasil = array_map(fn (string $k) => $kamus[$k] ?? $k, preg_split('/\s+/u', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return implode(' ', $hasil);
    }

    /**
     * "Sampah" adalah hinaan bila langsung menempel pada sebutan polisi dan menutup klausa ("polisi sampah!", "polisi emang sampah")
     * atau diikuti penegas ("polisi sampah banget"). Selain itu dianggap sampah sungguhan ("polisi sampah menumpuk di jalan").
     */
    private function tandaiHinaanSampah(string $teks): string
    {
        $pola = '/(?<![\p{L}\p{N}@])([\p{L}\p{N}@]+)((?:\h+(?:memang|emang|itu|kayak|seperti))?\h+)sampah'
            .'(?=\h+(?:banget|bgt|bngt|bgd|sekali)(?![\p{L}\p{N}])|(?:\h+(?:semua|masyarakat|negara))?\h*(?:$|(?!-\p{L})[^\p{L}\p{N}\h]))/u';

        return preg_replace_callback($pola, function (array $m) {
            $sebutan = $this->angkaKeHuruf($m[1]);
            $sebutan = $this->kataTambahan[$sebutan] ?? self::KATA[$sebutan] ?? $sebutan;
            $diaturAdmin = isset($this->kataTambahan['sampah']) || isset($this->frasaTambahan[$sebutan.' sampah']);

            return $diaturAdmin || ! in_array($sebutan, self::SEBUTAN_POLISI, true) ? $m[0] : $m[1].$m[2].'hinaan';
        }, $teks) ?? $teks;
    }

    /** Hanya kata campuran huruf dan angka ("p0lisi"); angka murni dibiarkan. */
    private function angkaKeHuruf(string $kata): string
    {
        if (! preg_match('/\p{L}/u', $kata) || ! preg_match('/[0-9@]/', $kata)) {
            return $kata;
        }

        return strtr($kata, self::ANGKA);
    }

    private function ganti(string $teks, string $dari, string $ke): string
    {
        return preg_replace('/(?<![\p{L}\p{N}])'.preg_quote($dari, '/').'(?![\p{L}\p{N}])/u', $ke, $teks) ?? $teks;
    }
}
