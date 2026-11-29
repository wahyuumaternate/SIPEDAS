<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\DesaKelurahan;
use App\Models\ImporBerkas;
use App\Models\Kecamatan;
use App\Models\Keluarga;
use App\Models\User;
use Carbon\Carbon;
use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;

/**
 * Membaca, memvalidasi per baris, dan menyimpan impor DTSEN (keluarga) / ePPGBM (anak).
 */
class ImporData
{
    /**
     * Kolom template per tipe.
     *
     * @var array<string, array<int, string>>
     */
    public const KOLOM = [
        'dtsen' => ['nomor_kk', 'nik_kepala_keluarga', 'nama_kepala_keluarga', 'alamat', 'rt', 'rw', 'kecamatan', 'desa_kelurahan', 'desil', 'nomor_hp', 'jumlah_anggota'],
        'eppgbm' => ['nomor_kk', 'nik_anak', 'nama_anak', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'nama_ayah', 'nama_ibu', 'alamat', 'kecamatan', 'desa_kelurahan', 'nomor_hp_orang_tua', 'tanggal_ukur', 'berat_badan', 'tinggi_badan'],
    ];

    private const CONTOH_GALAT_MAKS = 20;

    /** @var array<string, int> */
    private array $kecamatan = [];

    /** @var array<string, int> */
    private array $desa = [];

    /** @var array<string, true> */
    private array $sudahAda = [];

    /**
     * Validasi seluruh baris. Bila $simpan, baris valid disimpan dan hasilnya dicatat.
     */
    public function proses(ImporBerkas $berkas, bool $simpan): void
    {
        $this->muatReferensi($berkas);
        $user = $berkas->user;

        $galat = fopen('php://temp', 'w+');
        fputcsv($galat, [...self::KOLOM[$berkas->tipe], 'keterangan_galat']);

        $total = $valid = $jumlahGalat = $tersimpan = 0;
        $contoh = [];
        $antrian = [];

        foreach ($this->bacaBaris($berkas) as $nomor => $baris) {
            $total++;
            [$data, $pesan] = $this->validasi($berkas->tipe, $baris, $user);

            if ($pesan !== []) {
                $jumlahGalat++;
                fputcsv($galat, [...array_map(fn ($k) => $baris[$k] ?? '', self::KOLOM[$berkas->tipe]), implode('; ', $pesan)]);
                if (count($contoh) < self::CONTOH_GALAT_MAKS) {
                    $contoh[] = ['baris' => $nomor, 'pesan' => implode('; ', $pesan)];
                }

                continue;
            }

            $valid++;
            if ($simpan) {
                $antrian[] = $data;
                if (count($antrian) >= 200) {
                    $tersimpan += $this->simpanKelompok($berkas, $antrian);
                    $antrian = [];
                }
            }
        }

        if ($simpan && $antrian !== []) {
            $tersimpan += $this->simpanKelompok($berkas, $antrian);
        }

        $pathGalat = null;
        if ($jumlahGalat > 0) {
            $pathGalat = "impor/galat-{$berkas->id}.csv";
            rewind($galat);
            Storage::disk('local')->put($pathGalat, stream_get_contents($galat));
        }
        fclose($galat);

        $berkas->update([
            'total_baris' => $total,
            'baris_valid' => $valid,
            'baris_galat' => $jumlahGalat,
            'baris_tersimpan' => $simpan ? $tersimpan : ($berkas->baris_tersimpan ?? 0),
            'contoh_galat' => $contoh,
            'path_galat' => $pathGalat,
        ]);
    }

    /**
     * @param  array<string, mixed>  $baris
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function validasi(string $tipe, array $baris, ?User $user): array
    {
        return $tipe === 'dtsen' ? $this->validasiKeluarga($baris, $user) : $this->validasiAnak($baris, $user);
    }

    /**
     * @param  array<string, mixed>  $baris
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function validasiKeluarga(array $baris, ?User $user): array
    {
        $v = Validator::make($baris, [
            'nomor_kk' => ['required', 'digits:16'],
            'nik_kepala_keluarga' => ['required', 'digits:16'],
            'nama_kepala_keluarga' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string'],
            'rt' => ['required', 'string', 'max:5'],
            'rw' => ['required', 'string', 'max:5'],
            'desil' => ['nullable', 'integer', 'between:1,10'],
            'nomor_hp' => ['nullable', 'string', 'max:20'],
            'jumlah_anggota' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $pesan = $v->errors()->all();

        [$kecamatanId, $desaId, $pesanWilayah] = $this->wilayah($baris, $user);
        $pesan = [...$pesan, ...$pesanWilayah];

        $kk = (string) ($baris['nomor_kk'] ?? '');
        if ($kk !== '' && isset($this->sudahAda["kk:{$kk}"])) {
            $pesan[] = 'No. KK sudah terdaftar atau duplikat di dalam file.';
        }

        if ($pesan === []) {
            $this->sudahAda["kk:{$kk}"] = true;
        }

        return [[
            'nomor_kk' => $kk,
            'nik_kepala_keluarga' => $baris['nik_kepala_keluarga'] ?? null,
            'nama_kepala_keluarga' => $baris['nama_kepala_keluarga'] ?? null,
            'alamat' => $baris['alamat'] ?? null,
            'rt' => $baris['rt'] ?? null,
            'rw' => $baris['rw'] ?? null,
            'desil' => ($baris['desil'] ?? '') !== '' ? (int) $baris['desil'] : null,
            'nomor_hp' => ($baris['nomor_hp'] ?? '') !== '' ? $baris['nomor_hp'] : null,
            'jumlah_anggota_keluarga' => ($baris['jumlah_anggota'] ?? '') !== '' ? (int) $baris['jumlah_anggota'] : 1,
            'kecamatan_id' => $kecamatanId,
            'desa_kelurahan_id' => $desaId,
        ], $pesan];
    }

    /**
     * @param  array<string, mixed>  $baris
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function validasiAnak(array $baris, ?User $user): array
    {
        $jk = match (strtolower(trim((string) ($baris['jenis_kelamin'] ?? '')))) {
            'l', 'laki-laki', 'laki laki', 'lk' => 'laki-laki',
            'p', 'perempuan', 'pr' => 'perempuan',
            default => null,
        };
        $tanggalLahir = $this->tanggal($baris['tanggal_lahir'] ?? null);
        $tanggalUkur = $this->tanggal($baris['tanggal_ukur'] ?? null);

        $v = Validator::make($baris, [
            'nomor_kk' => ['required', 'digits:16'],
            'nik_anak' => ['nullable', 'digits:16'],
            'nama_anak' => ['required', 'string', 'max:255'],
            'tempat_lahir' => ['required', 'string', 'max:255'],
            'nama_ayah' => ['required', 'string', 'max:255'],
            'nama_ibu' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string'],
            'nomor_hp_orang_tua' => ['nullable', 'string', 'max:20'],
            'berat_badan' => ['nullable', 'numeric', 'min:0.5', 'max:60'],
            'tinggi_badan' => ['nullable', 'numeric', 'min:30', 'max:150'],
        ]);
        $pesan = $v->errors()->all();

        if ($jk === null) {
            $pesan[] = 'Jenis kelamin harus L/P (laki-laki/perempuan).';
        }
        if ($tanggalLahir === null || $tanggalLahir->isFuture()) {
            $pesan[] = 'Tanggal lahir tidak valid.';
        }
        $adaUkur = ($baris['berat_badan'] ?? '') !== '' || ($baris['tinggi_badan'] ?? '') !== '' || ($baris['tanggal_ukur'] ?? '') !== '';
        if ($adaUkur && ($tanggalUkur === null || $tanggalUkur->isFuture() || ($baris['berat_badan'] ?? '') === '' || ($baris['tinggi_badan'] ?? '') === '')) {
            $pesan[] = 'Pengukuran harus lengkap: tanggal_ukur, berat_badan, dan tinggi_badan.';
        }

        [$kecamatanId, $desaId, $pesanWilayah] = $this->wilayah($baris, $user);
        $pesan = [...$pesan, ...$pesanWilayah];

        $nik = (string) ($baris['nik_anak'] ?? '');
        $kunci = $nik !== ''
            ? "nik:{$nik}"
            : 'anak:'.($baris['nomor_kk'] ?? '').'|'.strtolower((string) ($baris['nama_anak'] ?? '')).'|'.$tanggalLahir?->toDateString();
        if (isset($this->sudahAda[$kunci])) {
            $pesan[] = 'Anak sudah terdaftar atau duplikat di dalam file.';
        }
        if ($pesan === []) {
            $this->sudahAda[$kunci] = true;
        }

        return [[
            'nomor_kk' => $baris['nomor_kk'] ?? null,
            'nik_anak' => $nik !== '' ? $nik : null,
            'nama_anak' => $baris['nama_anak'] ?? null,
            'jenis_kelamin' => $jk,
            'tempat_lahir' => $baris['tempat_lahir'] ?? null,
            'tanggal_lahir' => $tanggalLahir?->toDateString(),
            'nama_ayah' => $baris['nama_ayah'] ?? null,
            'nama_ibu' => $baris['nama_ibu'] ?? null,
            'alamat' => $baris['alamat'] ?? null,
            'nomor_hp_orang_tua' => ($baris['nomor_hp_orang_tua'] ?? '') !== '' ? $baris['nomor_hp_orang_tua'] : null,
            'kecamatan_id' => $kecamatanId,
            'desa_kelurahan_id' => $desaId,
            'ukur' => $adaUkur ? [
                'tanggal' => $tanggalUkur?->toDateString(),
                'berat' => (float) ($baris['berat_badan'] ?? 0),
                'tinggi' => (float) ($baris['tinggi_badan'] ?? 0),
            ] : null,
        ], $pesan];
    }

    /**
     * @param  array<string, mixed>  $baris
     * @return array{0: ?int, 1: ?int, 2: array<int, string>}
     */
    private function wilayah(array $baris, ?User $user): array
    {
        $namaKec = mb_strtolower(trim((string) ($baris['kecamatan'] ?? '')));
        $namaDesa = mb_strtolower(trim((string) ($baris['desa_kelurahan'] ?? '')));
        $kecamatanId = $this->kecamatan[$namaKec] ?? null;
        $desaId = $kecamatanId ? ($this->desa["{$kecamatanId}|{$namaDesa}"] ?? null) : null;
        $pesan = [];

        if ($kecamatanId === null) {
            $pesan[] = "Kecamatan \"{$baris['kecamatan']}\" tidak ditemukan.";
        } elseif ($desaId === null) {
            $pesan[] = "Desa/kelurahan \"{$baris['desa_kelurahan']}\" tidak ditemukan di kecamatan tersebut.";
        } elseif ($user?->membatasiWilayah()
            && (($user->kecamatan_id && $user->kecamatan_id !== $kecamatanId) || ($user->desa_kelurahan_id && $user->desa_kelurahan_id !== $desaId))) {
            $pesan[] = 'Wilayah di luar wilayah tugas Anda.';
        }

        return [$kecamatanId, $desaId, $pesan];
    }

    /**
     * @param  array<int, array<string, mixed>>  $kelompok
     */
    private function simpanKelompok(ImporBerkas $berkas, array $kelompok): int
    {
        return DB::transaction(function () use ($berkas, $kelompok) {
            foreach ($kelompok as $data) {
                if ($berkas->tipe === 'dtsen') {
                    Keluarga::create([
                        ...$data,
                        'kode_pendataan' => $this->kode('KK', Keluarga::class),
                        'status_dtsen' => 'aktif',
                        'petugas_id' => $berkas->user_id,
                        'tanggal_input' => now(),
                        'status_data' => 'dalam_verifikasi',
                        'tanggal_pendataan' => now(),
                    ]);

                    continue;
                }

                $ukur = $data['ukur'];
                unset($data['ukur']);
                $anak = Anak::create([
                    ...$data,
                    'kode_pendataan' => $this->kode('ST', Anak::class),
                    'usia_bulan' => (int) Carbon::parse($data['tanggal_lahir'])->diffInMonths(now()),
                    'petugas_id' => $berkas->user_id,
                    'tanggal_input' => now(),
                    'status_data' => 'dalam_verifikasi',
                    'tanggal_pendataan' => now(),
                ]);

                if ($ukur) {
                    $anak->pengukurans()->create([
                        'tanggal_pengukuran' => $ukur['tanggal'],
                        'berat_badan' => $ukur['berat'],
                        'panjang_tinggi_badan' => $ukur['tinggi'],
                        'petugas_pengukur_id' => $berkas->user_id,
                        'indikator_antropometri' => 'BB/U, TB/U, BB/TB',
                    ]);
                }
            }

            return count($kelompok);
        });
    }

    /**
     * @param  class-string  $model
     */
    private function kode(string $awalan, string $model): string
    {
        do {
            $kode = $awalan.'-'.now()->format('Ymd').'-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        } while ($model::withoutGlobalScopes()->where('kode_pendataan', $kode)->exists());

        return $kode;
    }

    private function muatReferensi(ImporBerkas $berkas): void
    {
        $this->kecamatan = [];
        $this->desa = [];
        $this->sudahAda = [];

        foreach (Kecamatan::all(['id', 'nama']) as $k) {
            $this->kecamatan[mb_strtolower(trim($k->nama))] = $k->id;
        }
        foreach (DesaKelurahan::all(['id', 'kecamatan_id', 'nama']) as $d) {
            $this->desa["{$d->kecamatan_id}|".mb_strtolower(trim($d->nama))] = $d->id;
        }

        if ($berkas->tipe === 'dtsen') {
            Keluarga::withoutGlobalScopes()->pluck('nomor_kk')->each(function ($kk) {
                $this->sudahAda["kk:{$kk}"] = true;
            });

            return;
        }

        Anak::withoutGlobalScopes()->get(['nik_anak', 'nomor_kk', 'nama_anak', 'tanggal_lahir'])->each(function (Anak $a) {
            $kunci = $a->nik_anak
                ? "nik:{$a->nik_anak}"
                : "anak:{$a->nomor_kk}|".strtolower($a->nama_anak).'|'.$a->tanggal_lahir?->toDateString();
            $this->sudahAda[$kunci] = true;
        });
    }

    /**
     * Membaca berkas (xlsx/xls/csv) sebagai baris asosiatif dengan nomor baris Excel.
     *
     * @return Generator<int, array<string, mixed>>
     */
    private function bacaBaris(ImporBerkas $berkas): Generator
    {
        $path = Storage::disk('local')->path($berkas->path);
        $ekstensi = strtolower(pathinfo($berkas->nama_file, PATHINFO_EXTENSION));

        if ($ekstensi === 'csv') {
            $handle = fopen($path, 'r');
            $awal = fread($handle, 3);
            if ($awal !== "\xEF\xBB\xBF") {
                rewind($handle);
            }
            $header = null;
            $nomor = 0;
            while (($row = fgetcsv($handle)) !== false) {
                $nomor++;
                if ($header === null) {
                    $header = array_map($this->normalisasiHeader(...), $row);

                    continue;
                }
                if (array_filter($row, fn ($c) => trim((string) $c) !== '') === []) {
                    continue;
                }
                yield $nomor => $this->gabung($header, $row);
            }
            fclose($handle);

            return;
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $header = null;
        foreach ($reader->load($path)->getActiveSheet()->toArray(null, false, false, false) as $i => $row) {
            if ($header === null) {
                $header = array_map($this->normalisasiHeader(...), $row);

                continue;
            }
            if (array_filter($row, fn ($c) => trim((string) $c) !== '') === []) {
                continue;
            }
            yield $i + 1 => $this->gabung($header, $row);
        }
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, mixed>  $row
     * @return array<string, mixed>
     */
    private function gabung(array $header, array $row): array
    {
        $hasil = [];
        foreach ($header as $i => $nama) {
            if ($nama === '') {
                continue;
            }
            $nilai = $row[$i] ?? null;
            $hasil[$nama] = is_string($nilai) ? trim($nilai) : (is_float($nilai) && floor($nilai) == $nilai && ! in_array($nama, ['berat_badan', 'tinggi_badan', 'tanggal_lahir', 'tanggal_ukur'], true) ? number_format($nilai, 0, '', '') : $nilai);
        }

        return $hasil;
    }

    private function normalisasiHeader(mixed $nama): string
    {
        return str_replace([' ', '-', '/'], '_', strtolower(trim((string) $nama)));
    }

    private function tanggal(mixed $nilai): ?Carbon
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        try {
            if (is_numeric($nilai) && (float) $nilai > 20000) {
                return Carbon::instance(TanggalExcel::excelToDateTimeObject((float) $nilai));
            }

            $teks = trim((string) $nilai);

            return preg_match('#^\d{1,2}[/-]\d{1,2}[/-]\d{4}$#', $teks)
                ? Carbon::createFromFormat('d/m/Y', str_replace('-', '/', $teks))->startOfDay()
                : Carbon::parse($teks)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
