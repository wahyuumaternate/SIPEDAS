@php
    $keluarga = $keluarga ?? null;
    $isEdit = (bool) $keluarga;
    $kunciDraft = $keluarga ? 'kemiskinan.edit.' . $keluarga->id : 'kemiskinan.create';

    $anggotaRows = old(
        'anggota',
        $isEdit
            ? $keluarga->anggotaKeluarga
                ->map(
                    fn($a) => [
                        'nik' => $a->nik,
                        'nama_lengkap' => $a->nama_lengkap,
                        'jenis_kelamin' => $a->jenis_kelamin,
                        'tempat_lahir' => $a->tempat_lahir,
                        'tanggal_lahir' => optional($a->tanggal_lahir)->format('Y-m-d'),
                        'hubungan_keluarga' => $a->hubungan_keluarga,
                        'status_perkawinan' => $a->status_perkawinan,
                        'pendidikan_terakhir' => $a->pendidikan_terakhir,
                        'status_sekolah' => $a->status_sekolah,
                        'status_pekerjaan' => $a->status_pekerjaan,
                        'pekerjaan_lainnya' => $a->pekerjaan_lainnya,
                        'disabilitas' => $a->disabilitas,
                        'jenis_disabilitas' => $a->jenis_disabilitas,
                        'penyakit_kronis' => $a->penyakit_kronis,
                        'jenis_penyakit_kronis' => $a->jenis_penyakit_kronis,
                    ],
                )
                ->all()
            : [[]],
    );

    $ekonomi = old('kondisi_ekonomi', $isEdit ? $keluarga->kondisiEkonomi?->toArray() ?? [] : []);
    $rumah = old('kondisi_rumah', $isEdit ? $keluarga->kondisiRumah?->toArray() ?? [] : []);
    $sosial = old('kondisi_sosial', $isEdit ? $keluarga->kondisiSosial?->toArray() ?? [] : []);

    $asetRows = old(
        'aset',
        $isEdit
            ? $keluarga->asetKeluarga
                ->map(
                    fn($a) => $a->only(['jenis_aset', 'jenis_aset_lainnya', 'jumlah', 'status_kepemilikan', 'perkiraan_nilai', 'keterangan']),
                )
                ->all()
            : [],
    );

    $programRows = old(
        'program',
        $isEdit
            ? $keluarga->kepesertaanProgram
                ->map(
                    fn($p) => $p->only([
                        'nama_program',
                        'status_penerima',
                        'tahun_menerima',
                        'sumber_instansi',
                        'keterangan',
                    ]),
                )
                ->all()
            : [],
    );
@endphp


<form method="POST" action="{{ $isEdit ? route('kemiskinan.update', $keluarga) : route('kemiskinan.store') }}"
    enctype="multipart/form-data" id="form-kemiskinan" class="form-bertahap">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @php
        $langkahForm = [
            'identitas' => ['Identitas', 'bi-person-vcard', 'Data kartu keluarga, status DTSEN, dan alamat domisili.'],
            'anggota' => ['Anggota Keluarga', 'bi-people', 'Seluruh anggota keluarga sesuai kartu keluarga.'],
            'ekonomi' => ['Ekonomi', 'bi-wallet2', 'Pekerjaan, pendapatan, dan pengeluaran keluarga per bulan.'],
            'rumah' => ['Rumah', 'bi-house-door', 'Kondisi fisik bangunan, sanitasi, dan fasilitas rumah.'],
            'aset' => ['Aset', 'bi-box-seam', 'Aset bergerak maupun tidak bergerak yang dimiliki keluarga.'],
            'sosial' => ['Pendidikan & Kesehatan', 'bi-heart-pulse', 'Akses pendidikan, jaminan kesehatan, dan dokumen kependudukan.'],
            'program' => ['Program Perlindungan Sosial', 'bi-shield-check', 'Kepesertaan keluarga pada program perlindungan sosial.'],
            'dokumen' => ['Dokumentasi', 'bi-camera', 'Foto rumah, lingkungan, atau dokumen pendukung.'],
        ];
        $nomorLangkah = array_flip(array_keys($langkahForm));
    @endphp

    <div class="panel form-stepper">
        <ul class="nav form-tabs" id="formTab" role="tablist">
            @foreach ($langkahForm as $kunci => [$label])
                <li class="nav-item" role="presentation">
                    <button class="nav-link @if ($loop->first) active @endif" data-bs-toggle="tab"
                        data-bs-target="#tab-{{ $kunci }}" type="button" role="tab">
                        <span class="step-num">{{ $loop->iteration }}</span>
                        <span>{{ $label }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="tab-content">
        {{-- ========== 1. IDENTITAS KELUARGA (PRD Bagian 9) ========== --}}
        <div class="tab-pane fade show active panel" id="tab-identitas">
            @include('partials.form-pane-header', ['kunci' => 'identitas'])
            <div class="form-hint mb-3">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>NIK, nama, dan status perkawinan kepala keluarga diisi di langkah
                    <strong>Anggota Keluarga</strong> (anggota dengan hubungan "Kepala Keluarga").</span>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Nomor KK <span class="text-danger">*</span></label>
                    <input type="text" name="nomor_kk" maxlength="16"
                        class="form-control @error('nomor_kk') is-invalid @enderror"
                        value="{{ old('nomor_kk', $keluarga?->nomor_kk) }}" required>
                    @error('nomor_kk')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nomor HP</label>
                    <input type="text" inputmode="tel" name="nomor_hp" class="form-control"
                        value="{{ old('nomor_hp', $keluarga?->nomor_hp) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Desil DTSEN</label>
                    <select name="desil" class="form-select @error('desil') is-invalid @enderror">
                        <option value="">Belum Pemeringkatan</option>
                        @foreach (range(1, 5) as $desil)
                            <option value="{{ $desil }}" @selected((string) old('desil', $keluarga?->desil) === (string) $desil)>Desil {{ $desil }}
                            </option>
                        @endforeach
                    </select>
                    @error('desil')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status DTSEN</label>
                    <select name="status_dtsen" class="form-select @error('status_dtsen') is-invalid @enderror">
                        <option value="aktif" @selected(old('status_dtsen', $keluarga?->status_dtsen ?? 'aktif') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(old('status_dtsen', $keluarga?->status_dtsen) === 'nonaktif')>Nonaktif</option>
                    </select>
                    @error('status_dtsen')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Alamat <span class="text-danger">*</span></label>
                    <textarea name="alamat" class="form-control @error('alamat') is-invalid @enderror" rows="2" required>{{ old('alamat', $keluarga?->alamat) }}</textarea>
                    @error('alamat')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label">RT <span class="text-danger">*</span></label>
                    <input type="text" name="rt" maxlength="5" class="form-control"
                        value="{{ old('rt', $keluarga?->rt) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">RW <span class="text-danger">*</span></label>
                    <input type="text" name="rw" maxlength="5" class="form-control"
                        value="{{ old('rw', $keluarga?->rw) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kecamatan <span class="text-danger">*</span></label>
                    <select name="kecamatan_id" id="kecamatan_id"
                        class="form-select @error('kecamatan_id') is-invalid @enderror" required>
                        <option value="">Pilih Kecamatan</option>
                        @foreach ($kecamatans as $kecamatan)
                            <option value="{{ $kecamatan->id }}" @selected(old('kecamatan_id', $keluarga?->kecamatan_id) == $kecamatan->id)>{{ $kecamatan->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('kecamatan_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Desa/Kelurahan <span class="text-danger">*</span></label>
                    <select name="desa_kelurahan_id" id="desa_kelurahan_id"
                        class="form-select @error('desa_kelurahan_id') is-invalid @enderror" required>
                        <option value="">Pilih Kecamatan Terlebih Dahulu</option>
                    </select>
                    @error('desa_kelurahan_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        {{-- ========== 2. ANGGOTA KELUARGA (PRD Bagian 10) ========== --}}
        <div class="tab-pane fade panel" id="tab-anggota">
            @include('partials.form-pane-header', ['kunci' => 'anggota'])
            <div class="form-hint mb-3">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Minimal satu anggota keluarga harus diisi. Usia dihitung otomatis dari tanggal lahir.</span>
            </div>
            @if ($errors->has('anggota') || $errors->has('anggota.*'))
                <div class="alert alert-danger py-2" data-error-tab>
                    <ul class="mb-0 ps-3">
                        @foreach (array_unique([...$errors->get('anggota'), ...collect($errors->get('anggota.*'))->flatten()->all()]) as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div id="anggota-container" class="repeatable-container" style="--label-baris: 'Anggota Keluarga'" data-kosong="Belum ada anggota keluarga."></div>
            <button type="button" class="btn btn-outline-primary btn-add-row" id="btn-add-anggota">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Anggota
            </button>
        </div>

        {{-- ========== 3. KONDISI EKONOMI (PRD Bagian 11) ========== --}}
        <div class="tab-pane fade panel" id="tab-ekonomi">
            @include('partials.form-pane-header', ['kunci' => 'ekonomi'])
            <h3 class="form-section-title"><i class="bi bi-briefcase" aria-hidden="true"></i> Pekerjaan</h3>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Pekerjaan Utama <span class="text-danger">*</span></label>
                    <select name="kondisi_ekonomi[pekerjaan_utama]" id="pekerjaan_utama"
                        class="form-select @error('kondisi_ekonomi.pekerjaan_utama') is-invalid @enderror" required>
                        <option value="">Pilih</option>
                        @foreach ($refStatusPekerjaan as $kode => $label)
                            <option value="{{ $kode }}" @selected(($ekonomi['pekerjaan_utama'] ?? null) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('kondisi_ekonomi.pekerjaan_utama')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4" data-tampil-nama="kondisi_ekonomi[pekerjaan_utama]" data-tampil-nilai="lainnya">
                    <label class="form-label">Pekerjaan Utama Lainnya <span class="text-danger">*</span></label>
                    <input type="text" name="kondisi_ekonomi[pekerjaan_utama_lainnya]"
                        class="form-control @error('kondisi_ekonomi.pekerjaan_utama_lainnya') is-invalid @enderror"
                        value="{{ $ekonomi['pekerjaan_utama_lainnya'] ?? '' }}" placeholder="Tuliskan pekerjaan">
                    @error('kondisi_ekonomi.pekerjaan_utama_lainnya')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Pekerjaan Tambahan</label>
                    <input type="text" name="kondisi_ekonomi[pekerjaan_tambahan]" class="form-control"
                        value="{{ $ekonomi['pekerjaan_tambahan'] ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Peralatan/Bahan Bakar Memasak</label>
                    <select name="kondisi_ekonomi[bahan_bakar_memasak]" class="form-select">
                        <option value="">Pilih</option>
                        @foreach ($refBahanBakarMasak as $kode => $label)
                            <option value="{{ $kode }}" @selected(($ekonomi['bahan_bakar_memasak'] ?? null) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 align-self-end">
                    <div class="form-check form-check-card">
                        <input type="hidden" name="kondisi_ekonomi[perlindungan_ketenagakerjaan]" value="0">
                        <input type="checkbox" class="form-check-input"
                            name="kondisi_ekonomi[perlindungan_ketenagakerjaan]" value="1"
                            id="perlindungan_ketenagakerjaan" @checked($ekonomi['perlindungan_ketenagakerjaan'] ?? false)>
                        <label class="form-check-label" for="perlindungan_ketenagakerjaan">Memiliki Perlindungan
                            Ketenagakerjaan (BPJS Ketenagakerjaan)</label>
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-hint">
                        <i class="bi bi-magic" aria-hidden="true"></i>
                        <span>Status pekerjaan kepala keluarga dan jumlah anggota (tidak) bekerja dihitung otomatis dari
                            Status Pekerjaan tiap anggota keluarga.</span>
                    </div>
                </div>
            </div>

            <h3 class="form-section-title"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Pendapatan per
                Bulan</h3>
            <div class="row g-3 mb-3">
                @foreach ([
        'pendapatan_kepala_keluarga' => 'Pendapatan Kepala Keluarga',
        'pendapatan_pasangan' => 'Pendapatan Pasangan',
        'pendapatan_anggota_lainnya' => 'Pendapatan Anggota Lainnya',
    ] as $field => $label)
                    <div class="col-md-4">
                        <label class="form-label">{{ $label }}</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" autocomplete="off" data-rupiah name="kondisi_ekonomi[{{ $field }}]"
                                class="form-control" data-hitung="pendapatan" value="{{ $ekonomi[$field] ?? 0 }}">
                        </div>
                    </div>
                @endforeach
            </div>

            <h3 class="form-section-title"><i class="bi bi-cart3" aria-hidden="true"></i> Pengeluaran Keluarga per
                Bulan</h3>
            <div class="row g-3">
                @foreach ([
        'pengeluaran_makanan' => 'Makanan',
        'pengeluaran_pendidikan' => 'Pendidikan',
        'pengeluaran_kesehatan' => 'Kesehatan',
        'pengeluaran_listrik' => 'Listrik',
        'pengeluaran_air' => 'Air',
        'pengeluaran_transportasi' => 'Transportasi',
        'pengeluaran_pakaian' => 'Pakaian',
        'pengeluaran_lainnya' => 'Lainnya',
    ] as $field => $label)
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label">{{ $label }}</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" autocomplete="off" data-rupiah name="kondisi_ekonomi[{{ $field }}]"
                                class="form-control" data-hitung="pengeluaran" value="{{ $ekonomi[$field] ?? 0 }}">
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="ringkasan-keuangan" aria-live="polite">
                <div><span>Total Pendapatan</span><strong data-total="pendapatan">Rp 0</strong></div>
                <div><span>Total Pengeluaran</span><strong data-total="pengeluaran">Rp 0</strong></div>
                <div><span>Selisih</span><strong data-total="selisih">Rp 0</strong></div>
            </div>
            <p class="text-muted small mt-2 mb-0">Pratinjau saja — total resmi dihitung ulang oleh sistem saat data
                disimpan.</p>
        </div>

        {{-- ========== 4. KONDISI RUMAH (PRD Bagian 12) ========== --}}
        <div class="tab-pane fade panel" id="tab-rumah">
            @include('partials.form-pane-header', ['kunci' => 'rumah'])
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Status Kepemilikan <span class="text-danger">*</span></label>
                    <select name="kondisi_rumah[status_kepemilikan]" id="status_kepemilikan_rumah" class="form-select" data-required-kirim="1">
                        <option value="">Pilih</option>
                        @foreach (['milik_sendiri' => 'Milik Sendiri', 'sewa' => 'Sewa', 'menumpang' => 'Menumpang', 'lainnya' => 'Lainnya'] as $val => $label)
                            <option value="{{ $val }}" @selected(($rumah['status_kepemilikan'] ?? null) === $val)>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kondisi Bangunan <span class="text-danger">*</span></label>
                    <select name="kondisi_rumah[kondisi_bangunan]" class="form-select" data-required-kirim="1">
                        <option value="">Pilih</option>
                        @foreach (['permanen' => 'Permanen', 'semi_permanen' => 'Semi Permanen', 'tidak_layak_huni' => 'Tidak Layak Huni'] as $val => $label)
                            <option value="{{ $val }}" @selected(($rumah['kondisi_bangunan'] ?? null) === $val)>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @foreach ([
        'jenis_atap' => ['Jenis Atap', $refJenisAtap],
        'jenis_dinding' => ['Jenis Dinding', $refJenisDinding],
        'jenis_lantai' => ['Jenis Lantai', $refJenisLantai],
        'sumber_listrik' => ['Sumber Listrik', $refSumberListrik],
        'sumber_air' => ['Sumber Air', $refSumberAir],
        'pengelolaan_sampah' => ['Pengelolaan Sampah', $refPengelolaanSampah],
    ] as $field => [$label, $refs])
                    <div class="col-md-4">
                        <label class="form-label">{{ $label }}</label>
                        <select name="kondisi_rumah[{{ $field }}]" class="form-select">
                            <option value="">Pilih</option>
                            @foreach ($refs as $kode => $refLabel)
                                <option value="{{ $kode }}" @selected(($rumah[$field] ?? null) === $kode)>{{ $refLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="col-md-4" data-tampil-nama="kondisi_rumah[status_kepemilikan]" data-tampil-nilai="milik_sendiri">
                    <label class="form-label">Kapasitas Daya Listrik</label>
                    <select name="kondisi_rumah[daya_listrik]" class="form-select">
                        <option value="">Pilih</option>
                        @foreach ($refDayaListrik as $kode => $label)
                            <option value="{{ $kode }}" @selected((string) ($rumah['daya_listrik'] ?? '') === (string) $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jamban</label>
                    <select name="kondisi_rumah[jenis_jamban]" class="form-select">
                        <option value="">Pilih</option>
                        @foreach ($refJenisJamban as $kode => $label)
                            <option value="{{ $kode }}" @selected(($rumah['jenis_jamban'] ?? null) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Septic Tank / Pembuangan Tinja</label>
                    <select name="kondisi_rumah[jenis_septic_tank]" class="form-select">
                        <option value="">Pilih</option>
                        @foreach ($refJenisSepticTank as $kode => $label)
                            <option value="{{ $kode }}" @selected(($rumah['jenis_septic_tank'] ?? null) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <h3 class="form-section-title mt-2 mb-0"><i class="bi bi-rulers" aria-hidden="true"></i> Ukuran &amp;
                        Penghuni</h3>
                </div>
                @foreach ([
        'luas_tanah' => ['Luas Tanah', 'm²', '0.01'],
        'luas_bangunan' => ['Luas Bangunan', 'm²', '0.01'],
        'jumlah_kamar' => ['Jumlah Kamar', 'kamar', '1'],
        'jumlah_penghuni' => ['Jumlah Penghuni', 'orang', '1'],
    ] as $field => [$label, $satuan, $step])
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label">{{ $label }}</label>
                        <div class="input-group">
                            <input type="number" min="0" step="{{ $step }}"
                                name="kondisi_rumah[{{ $field }}]" class="form-control"
                                value="{{ $rumah[$field] ?? '' }}">
                            <span class="input-group-text">{{ $satuan }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ========== 5. KEPEMILIKAN ASET (PRD Bagian 13) ========== --}}
        <div class="tab-pane fade panel" id="tab-aset">
            @include('partials.form-pane-header', ['kunci' => 'aset'])
            <div id="aset-container" class="repeatable-container" style="--label-baris: 'Aset'"
                data-kosong="Belum ada aset dicatat. Lewati langkah ini bila keluarga tidak memiliki aset."></div>
            <button type="button" class="btn btn-outline-primary btn-add-row" id="btn-add-aset">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Aset
            </button>
        </div>

        {{-- ========== 6. PENDIDIKAN & KESEHATAN (PRD Bagian 14) ========== --}}
        <div class="tab-pane fade panel" id="tab-sosial">
            @include('partials.form-pane-header', ['kunci' => 'sosial'])
            <h3 class="form-section-title"><i class="bi bi-mortarboard" aria-hidden="true"></i> Pendidikan</h3>
            <div class="row g-3 mb-3">
                <div class="col-12">
                    <div class="form-hint">
                        <i class="bi bi-magic" aria-hidden="true"></i>
                        <span>Jumlah anak bersekolah, putus sekolah, dan usia sekolah (7–18 th) dihitung otomatis dari
                            <strong>Status Sekolah</strong> anggota keluarga berhubungan "Anak".</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Bantuan Pendidikan</label>
                    <select name="kondisi_sosial[bantuan_pendidikan]" id="bantuan_pendidikan" class="form-select">
                        <option value="">Tidak Ada</option>
                        @foreach ($refBantuanPendidikan as $kode => $label)
                            <option value="{{ $kode }}" @selected(($sosial['bantuan_pendidikan'] ?? null) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4" data-tampil-nama="kondisi_sosial[bantuan_pendidikan]" data-tampil-nilai="lainnya">
                    <label class="form-label">Bantuan Pendidikan Lainnya <span class="text-danger">*</span></label>
                    <input type="text" name="kondisi_sosial[bantuan_pendidikan_lainnya]"
                        class="form-control @error('kondisi_sosial.bantuan_pendidikan_lainnya') is-invalid @enderror"
                        value="{{ $sosial['bantuan_pendidikan_lainnya'] ?? '' }}" placeholder="Tuliskan jenis bantuan">
                    @error('kondisi_sosial.bantuan_pendidikan_lainnya')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jarak Sekolah</label>
                    <div class="input-group">
                        <input type="number" min="0" step="0.01" name="kondisi_sosial[jarak_sekolah_km]"
                            class="form-control" value="{{ $sosial['jarak_sekolah_km'] ?? '' }}">
                        <span class="input-group-text">km</span>
                    </div>
                </div>
            </div>

            <h3 class="form-section-title"><i class="bi bi-hospital" aria-hidden="true"></i> Kesehatan</h3>
            <div class="row g-3">
                <div class="col-md-6 col-lg-3">
                    <div class="form-check form-check-card">
                        <input type="hidden" name="kondisi_sosial[memiliki_jkn]" value="0">
                        <input type="checkbox" class="form-check-input" name="kondisi_sosial[memiliki_jkn]"
                            value="1" id="memiliki_jkn" @checked($sosial['memiliki_jkn'] ?? false)>
                        <label class="form-check-label" for="memiliki_jkn">Memiliki JKN/BPJS Kesehatan</label>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="form-check form-check-card">
                        <input type="hidden" name="kondisi_sosial[memiliki_pbi]" value="0">
                        <input type="checkbox" class="form-check-input" name="kondisi_sosial[memiliki_pbi]"
                            value="1" id="memiliki_pbi" @checked($sosial['memiliki_pbi'] ?? false)>
                        <label class="form-check-label" for="memiliki_pbi">Peserta PBI (Penerima Bantuan Iuran
                            JKN)</label>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="form-check form-check-card">
                        <input type="checkbox" class="form-check-input"
                            name="kondisi_sosial[akses_fasilitas_kesehatan]" value="1" id="akses_faskes"
                            @checked($sosial['akses_fasilitas_kesehatan'] ?? false)>
                        <label class="form-check-label" for="akses_faskes">Memiliki Akses Layanan Kesehatan</label>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="form-check form-check-card">
                        <input type="checkbox" class="form-check-input"
                            name="kondisi_sosial[kepemilikan_dokumen_kependudukan]" value="1" id="dok_kependudukan"
                            @checked($sosial['kepemilikan_dokumen_kependudukan'] ?? false)>
                        <label class="form-check-label" for="dok_kependudukan">Memiliki Dokumen Kependudukan
                            Lengkap</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jarak Fasilitas Kesehatan</label>
                    <div class="input-group">
                        <input type="number" min="0" step="0.01"
                            name="kondisi_sosial[jarak_fasilitas_kesehatan_km]" class="form-control"
                            value="{{ $sosial['jarak_fasilitas_kesehatan_km'] ?? '' }}">
                        <span class="input-group-text">km</span>
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-hint">
                        <i class="bi bi-magic" aria-hidden="true"></i>
                        <span>Jumlah lansia (≥ 60 th), penyandang disabilitas, dan anggota berpenyakit kronis dihitung
                            otomatis dari data anggota keluarga. Peserta PBI otomatis tercatat memiliki JKN.</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ========== 7. PROGRAM PERLINDUNGAN SOSIAL (PRD Bagian 15) ========== --}}
        <div class="tab-pane fade panel" id="tab-program">
            @include('partials.form-pane-header', ['kunci' => 'program'])
            <div class="form-hint mb-3">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Contoh: PKH, BPNT/Sembako, BLT. Pendataan status kepesertaan saja, bukan pengajuan atau
                    penyaluran bantuan.</span>
            </div>
            <div id="program-container" class="repeatable-container" style="--label-baris: 'Program'"
                data-kosong="Belum ada program perlindungan sosial dicatat."></div>
            <button type="button" class="btn btn-outline-primary btn-add-row" id="btn-add-program">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Program Perlindungan Sosial
            </button>
        </div>

        {{-- ========== 8. DOKUMENTASI (PRD Bagian 16) ========== --}}
        <div class="tab-pane fade panel" id="tab-dokumen">
            @include('partials.form-pane-header', ['kunci' => 'dokumen'])
            @if ($isEdit && $keluarga->dokumen->isNotEmpty())
                <h3 class="form-section-title"><i class="bi bi-images" aria-hidden="true"></i> Dokumentasi Tersimpan
                </h3>
                <div class="row g-3 mb-3">
                    @foreach ($keluarga->dokumen as $dok)
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="dokumen-thumb">
                                <img src="{{ Storage::url($dok->path_file) }}" alt="{{ $dok->nama_file }}">
                                <div class="d-flex align-items-center gap-2 p-2">
                                    <p class="small mb-0 text-truncate flex-grow-1" title="{{ $dok->nama_file }}">
                                        {{ $dok->nama_file }}</p>
                                    <button type="submit" form="hapus-dokumen-{{ $dok->id }}"
                                        class="btn btn-outline-danger btn-sm" aria-label="Hapus {{ $dok->nama_file }}">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="form-hint">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Untuk menambah dokumentasi baru, simpan form ini terlebih dahulu lalu unggah dari halaman
                        detail.</span>
                </div>
            @else
                <div id="dokumen-container" class="repeatable-container" style="--label-baris: 'Dokumentasi'"
                    data-kosong="Belum ada foto. Tambahkan foto rumah, lingkungan, atau dokumen pendukung."></div>
                <button type="button" class="btn btn-outline-primary btn-add-row" id="btn-add-dokumen">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Dokumentasi
                </button>
            @endif
        </div>
    </div>

    <div class="form-aksi-lapangan">
        <div class="d-flex justify-content-between gap-2 mt-3">
            <button type="button" class="btn btn-outline-secondary" id="btn-tab-prev">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Sebelumnya
            </button>
            <button type="button" class="btn btn-outline-primary" id="btn-tab-next">
                Selanjutnya <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </div>

        <div class="d-flex justify-content-end align-items-center gap-2 mt-3 flex-wrap">
            <span id="status-draft" class="small text-muted me-auto ms-md-2" aria-live="polite"></span>
            <a href="{{ $isEdit ? route('kemiskinan.show', $keluarga) : route('kemiskinan.index') }}"
                class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i> Simpan Data
            </button>
        </div>
    </div>
</form>

@if ($isEdit)
    @foreach ($keluarga->dokumen as $dok)
        <form id="hapus-dokumen-{{ $dok->id }}" method="POST"
            action="{{ route('kemiskinan.dokumen.destroy', [$keluarga, $dok]) }}" class="d-none">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/form-lapangan.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/form-bertahap.css') }}?v={{ filemtime(public_path('assets/css/form-bertahap.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/draft-formulir.js') }}?v={{ filemtime(public_path('assets/js/draft-formulir.js')) }}"></script>
    <script src="{{ asset('assets/js/input-rupiah.js') }}?v={{ filemtime(public_path('assets/js/input-rupiah.js')) }}"></script>
    <script src="{{ asset('assets/js/kelengkapan-form.js') }}"></script>
    <script>
        (function() {
            // ===== Navigasi Sebelumnya / Selanjutnya antar tab =====
            const tabButtons = Array.from(document.querySelectorAll('#formTab button[data-bs-toggle="tab"]'));
            const btnPrev = document.getElementById('btn-tab-prev');
            const btnNext = document.getElementById('btn-tab-next');

            function activeTabIndex() {
                return tabButtons.findIndex((btn) => btn.classList.contains('active'));
            }

            function goToTab(index) {
                if (index < 0 || index >= tabButtons.length) return;
                bootstrap.Tab.getOrCreateInstance(tabButtons[index]).show();
            }

            function updatePrevNextState() {
                const index = activeTabIndex();
                btnPrev.disabled = index <= 0;
                btnNext.classList.toggle('d-none', index >= tabButtons.length - 1);
            }

            btnPrev.addEventListener('click', () => goToTab(activeTabIndex() - 1));
            btnNext.addEventListener('click', () => goToTab(activeTabIndex() + 1));
            tabButtons.forEach((btn) => btn.addEventListener('shown.bs.tab', function() {
                updatePrevNextState();
                const daftar = btn.closest('.form-tabs');
                daftar.scrollTo({
                    left: btn.offsetLeft - (daftar.clientWidth - btn.offsetWidth) / 2,
                    behavior: 'smooth'
                });
            }));
            updatePrevNextState();

            const form = document.getElementById('form-kemiskinan');

            // ===== Pratinjau total pendapatan & pengeluaran =====
            const formatRupiah = (angka) => (angka < 0 ? '−' : '') + 'Rp ' + Math.abs(angka).toLocaleString('id-ID', {
                maximumFractionDigits: 0
            });

            function jumlahkan(jenis) {
                return Array.from(form.querySelectorAll('[data-hitung="' + jenis + '"]'))
                    .reduce((total, el) => total + (InputRupiah.nilai(el) || 0), 0);
            }

            function perbaruiRingkasanKeuangan() {
                const pendapatan = jumlahkan('pendapatan');
                const pengeluaran = jumlahkan('pengeluaran');
                const selisih = form.querySelector('[data-total="selisih"]');
                form.querySelector('[data-total="pendapatan"]').textContent = formatRupiah(pendapatan);
                form.querySelector('[data-total="pengeluaran"]').textContent = formatRupiah(pengeluaran);
                selisih.textContent = formatRupiah(pendapatan - pengeluaran);
                selisih.classList.toggle('text-danger', pendapatan - pengeluaran < 0);
                selisih.classList.toggle('text-success', pendapatan - pengeluaran > 0);
            }

            ['input', 'change'].forEach((jenisEvent) => form.addEventListener(jenisEvent, function(event) {
                if (event.target.dataset.hitung) {
                    perbaruiRingkasanKeuangan();
                }
            }));
            // Draft yang dipulihkan mengisi nilai tanpa memicu event, jadi hitung ulang setelah halaman siap.
            window.addEventListener('load', () => setTimeout(perbaruiRingkasanKeuangan, 600));
            perbaruiRingkasanKeuangan();

            // Buka langkah yang berisi field tidak valid agar pesan error terlihat.
            function bukaTabDari(el) {
                const pane = el.closest('.tab-pane');
                const tombol = pane && tabButtons.find((btn) => btn.dataset.bsTarget === `#${pane.id}`);
                if (tombol && !pane.classList.contains('active')) {
                    bootstrap.Tab.getOrCreateInstance(tombol).show();
                }
            }

            form.addEventListener('invalid', (event) => bukaTabDari(event.target), true);
            const errorServer = form.querySelector('.is-invalid, [data-error-tab]');
            if (errorServer) {
                bukaTabDari(errorServer);
            }

            const kecamatanData = @json($kecamatans->keyBy('id')->map->desaKelurahans);
            const kecamatanSelect = document.getElementById('kecamatan_id');
            const desaSelect = document.getElementById('desa_kelurahan_id');
            const selectedDesaId = '{{ old('desa_kelurahan_id', $keluarga?->desa_kelurahan_id) }}';

            function renderDesaOptions() {
                const list = kecamatanData[kecamatanSelect.value] || [];
                desaSelect.innerHTML = '<option value="">Pilih Desa/Kelurahan</option>';
                list.forEach(function(desa) {
                    const opt = document.createElement('option');
                    opt.value = desa.id;
                    opt.textContent = desa.nama;
                    if (String(desa.id) === selectedDesaId) opt.selected = true;
                    desaSelect.appendChild(opt);
                });
            }

            kecamatanSelect.addEventListener('change', renderDesaOptions);
            if (kecamatanSelect.value) renderDesaOptions();

            const refs = {
                statusPerkawinan: @json($refStatusPerkawinan),
                hubunganKeluarga: @json($refHubunganKeluarga),
                statusSekolah: @json($refStatusSekolah),
                penyakitKronis: @json($refPenyakitKronis),
                pendidikan: @json($refPendidikanTerakhir),
                pekerjaan: @json($refStatusPekerjaan),
                jenisAset: @json($refJenisAset),
            };

            // ===== Field yang tampil sesuai pilihan lain (data-tampil-nama / -nilai / -kecuali) =====
            function perbaruiTampilan() {
                form.querySelectorAll('[data-tampil-nama]').forEach(function(wadah) {
                    const sumber = form.querySelector('[name="' + wadah.dataset.tampilNama + '"]');
                    const nilai = (wadah.dataset.tampilNilai || '').split(',');
                    const cocok = !!sumber && nilai.includes(sumber.value);
                    const tampil = wadah.dataset.tampilKecuali === '1' ? !cocok : cocok;
                    wadah.classList.toggle('d-none', !tampil);
                    wadah.querySelectorAll('input, select, textarea').forEach(function(el) {
                        el.disabled = !tampil;
                    });
                });
            }

            form.addEventListener('change', perbaruiTampilan);

            // Pekerjaan utama keluarga terisi dari pekerjaan kepala keluarga bila masih kosong.
            form.addEventListener('change', function(event) {
                const cocok = event.target.name && event.target.name.match(/^anggota\[(\d+)\]\[status_pekerjaan\]$/);
                const pekerjaanUtama = document.getElementById('pekerjaan_utama');
                if (!cocok || !pekerjaanUtama || pekerjaanUtama.value) {
                    return;
                }
                const hubungan = form.querySelector('[name="anggota[' + cocok[1] + '][hubungan_keluarga]"]');
                if (hubungan && hubungan.value === 'kepala_keluarga') {
                    pekerjaanUtama.value = event.target.value;
                    perbaruiTampilan();
                }
            });

            function selectOptions(map, selected, labelKosong) {
                return '<option value="">' + (labelKosong || 'Pilih') + '</option>' + Object.entries(map).map(function([kode, label]) {
                    return '<option value="' + kode + '"' + (String(selected) === kode ? ' selected' : '') +
                        '>' + label + '</option>';
                }).join('');
            }

            // ===== Anggota Keluarga =====
            const anggotaData = @json($anggotaRows);
            const anggotaContainer = document.getElementById('anggota-container');
            let anggotaIndex = 0;

            function addAnggotaRow(data) {
                data = data || {};
                const i = anggotaIndex++;
                const div = document.createElement('div');
                div.className = 'repeatable-row';
                div.innerHTML = `
                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="bi bi-trash"></i></button>
                    <div class="row g-2">
                        <div class="col-md-3"><label class="form-label small">NIK</label>
                            <input type="text" inputmode="numeric" maxlength="16" name="anggota[${i}][nik]" class="form-control form-control-sm" value="${data.nik || ''}"></div>
                        <div class="col-md-4"><label class="form-label small">Nama Lengkap *</label>
                            <input type="text" name="anggota[${i}][nama_lengkap]" class="form-control form-control-sm" value="${data.nama_lengkap || ''}" data-required-kirim="1"></div>
                        <div class="col-md-2"><label class="form-label small">Jenis Kelamin *</label>
                            <select name="anggota[${i}][jenis_kelamin]" class="form-select form-select-sm" data-required-kirim="1">
                                <option value="laki-laki" ${data.jenis_kelamin === 'laki-laki' ? 'selected' : ''}>Laki-laki</option>
                                <option value="perempuan" ${data.jenis_kelamin === 'perempuan' ? 'selected' : ''}>Perempuan</option>
                            </select></div>
                        <div class="col-md-3"><label class="form-label small">Hubungan Keluarga *</label>
                            <select name="anggota[${i}][hubungan_keluarga]" class="form-select form-select-sm" data-required-kirim="1">${selectOptions(refs.hubunganKeluarga, data.hubungan_keluarga)}</select></div>
                        <div class="col-md-3"><label class="form-label small">Tempat Lahir</label>
                            <input type="text" name="anggota[${i}][tempat_lahir]" class="form-control form-control-sm" value="${data.tempat_lahir || ''}"></div>
                        <div class="col-md-3"><label class="form-label small">Tanggal Lahir *</label>
                            <input type="date" name="anggota[${i}][tanggal_lahir]" class="form-control form-control-sm" value="${data.tanggal_lahir || ''}" data-required-kirim="1"></div>
                        <div class="col-md-3"><label class="form-label small">Status Perkawinan</label>
                            <select name="anggota[${i}][status_perkawinan]" class="form-select form-select-sm">${selectOptions(refs.statusPerkawinan, data.status_perkawinan)}</select></div>
                        <div class="col-md-3"><label class="form-label small">Pendidikan Terakhir</label>
                            <select name="anggota[${i}][pendidikan_terakhir]" class="form-select form-select-sm">${selectOptions(refs.pendidikan, data.pendidikan_terakhir)}</select></div>
                        <div class="col-md-3" data-tampil-nama="anggota[${i}][hubungan_keluarga]" data-tampil-nilai="anak"><label class="form-label small">Status Sekolah</label>
                            <select name="anggota[${i}][status_sekolah]" class="form-select form-select-sm">${selectOptions(refs.statusSekolah, data.status_sekolah)}</select></div>
                        <div class="col-md-3"><label class="form-label small">Pekerjaan *</label>
                            <select name="anggota[${i}][status_pekerjaan]" class="form-select form-select-sm" data-required-kirim="1" required>${selectOptions(refs.pekerjaan, data.status_pekerjaan)}</select></div>
                        <div class="col-md-3" data-tampil-nama="anggota[${i}][status_pekerjaan]" data-tampil-nilai="lainnya"><label class="form-label small">Pekerjaan Lainnya *</label>
                            <input type="text" name="anggota[${i}][pekerjaan_lainnya]" class="form-control form-control-sm" value="${data.pekerjaan_lainnya || ''}" placeholder="Tuliskan pekerjaan"></div>
                        <div class="col-md-3"><label class="form-label small">Penyakit Kronis</label>
                            <select name="anggota[${i}][jenis_penyakit_kronis]" class="form-select form-select-sm">${selectOptions(refs.penyakitKronis, data.jenis_penyakit_kronis, 'Tidak Ada')}</select></div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check"><input type="hidden" name="anggota[${i}][disabilitas]" value="0"><input type="checkbox" class="form-check-input" name="anggota[${i}][disabilitas]" value="1" ${data.disabilitas ? 'checked' : ''}><label class="form-check-label small">Disabilitas</label></div>
                        </div>
                    </div>`;
                div.querySelector('.btn-remove-row').addEventListener('click', function() {
                    div.remove();
                });
                anggotaContainer.appendChild(div);
                perbaruiTampilan();
            }

            (anggotaData.length ? anggotaData : [{
                hubungan_keluarga: 'kepala_keluarga'
            }]).forEach(addAnggotaRow);
            document.getElementById('btn-add-anggota').addEventListener('click', function() {
                addAnggotaRow();
            });

            // ===== Aset Keluarga =====
            const asetData = @json($asetRows);
            const asetContainer = document.getElementById('aset-container');
            let asetIndex = 0;

            function addAsetRow(data) {
                data = data || {};
                const i = asetIndex++;
                const div = document.createElement('div');
                div.className = 'repeatable-row';
                div.innerHTML = `
                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="bi bi-trash"></i></button>
                    <div class="row g-2">
                        <div class="col-md-3"><label class="form-label small">Jenis Aset</label>
                            <select name="aset[${i}][jenis_aset]" class="form-select form-select-sm">${selectOptions(refs.jenisAset, data.jenis_aset)}</select></div>
                        <div class="col-md-3" data-tampil-nama="aset[${i}][jenis_aset]" data-tampil-nilai="lainnya"><label class="form-label small">Nama Aset Lainnya *</label>
                            <input type="text" name="aset[${i}][jenis_aset_lainnya]" class="form-control form-control-sm" value="${data.jenis_aset_lainnya || ''}" placeholder="Tuliskan nama aset"></div>
                        <div class="col-md-2"><label class="form-label small">Jumlah</label>
                            <input type="number" min="1" name="aset[${i}][jumlah]" class="form-control form-control-sm" value="${data.jumlah || ''}"></div>
                        <div class="col-md-3"><label class="form-label small">Status Kepemilikan</label>
                            <select name="aset[${i}][status_kepemilikan]" class="form-select form-select-sm">
                                <option value="milik_sendiri" ${data.status_kepemilikan === 'milik_sendiri' ? 'selected' : ''}>Milik Sendiri</option>
                                <option value="sewa" ${data.status_kepemilikan === 'sewa' ? 'selected' : ''}>Sewa</option>
                                <option value="lainnya" ${data.status_kepemilikan === 'lainnya' ? 'selected' : ''}>Lainnya</option>
                            </select></div>
                        <div class="col-md-4"><label class="form-label small">Perkiraan Nilai</label>
                            <div class="input-group input-group-sm"><span class="input-group-text">Rp</span><input type="text" inputmode="numeric" autocomplete="off" data-rupiah name="aset[${i}][perkiraan_nilai]" class="form-control" value="${data.perkiraan_nilai || ''}"></div></div>
                        <div class="col-12"><label class="form-label small">Keterangan</label>
                            <input type="text" name="aset[${i}][keterangan]" class="form-control form-control-sm" value="${data.keterangan || ''}"></div>
                    </div>`;
                div.querySelector('.btn-remove-row').addEventListener('click', function() {
                    div.remove();
                });
                asetContainer.appendChild(div);
                perbaruiTampilan();
            }

            asetData.forEach(addAsetRow);
            document.getElementById('btn-add-aset').addEventListener('click', function() {
                addAsetRow();
            });

            // ===== Program Perlindungan Sosial =====
            const programData = @json($programRows);
            const programContainer = document.getElementById('program-container');
            let programIndex = 0;

            function addProgramRow(data) {
                data = data || {};
                const i = programIndex++;
                const div = document.createElement('div');
                div.className = 'repeatable-row';
                div.innerHTML = `
                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="bi bi-trash"></i></button>
                    <div class="row g-2">
                        <div class="col-md-4"><label class="form-label small">Nama Program</label>
                            <input type="text" name="program[${i}][nama_program]" class="form-control form-control-sm" value="${data.nama_program || ''}"></div>
                        <div class="col-md-3"><label class="form-label small">Status Penerima</label>
                            <select name="program[${i}][status_penerima]" class="form-select form-select-sm">
                                <option value="">Pilih</option>
                                <option value="penerima" ${data.status_penerima === 'penerima' ? 'selected' : ''}>Penerima</option>
                                <option value="bukan_penerima" ${data.status_penerima === 'bukan_penerima' ? 'selected' : ''}>Bukan Penerima</option>
                                <option value="pernah_menerima" ${data.status_penerima === 'pernah_menerima' ? 'selected' : ''}>Pernah Menerima</option>
                            </select></div>
                        <div class="col-md-2"><label class="form-label small">Tahun Menerima</label>
                            <input type="number" name="program[${i}][tahun_menerima]" class="form-control form-control-sm" value="${data.tahun_menerima || ''}"></div>
                        <div class="col-md-3"><label class="form-label small">Sumber/Instansi</label>
                            <input type="text" name="program[${i}][sumber_instansi]" class="form-control form-control-sm" value="${data.sumber_instansi || ''}"></div>
                        <div class="col-12"><label class="form-label small">Keterangan</label>
                            <input type="text" name="program[${i}][keterangan]" class="form-control form-control-sm" value="${data.keterangan || ''}"></div>
                    </div>`;
                div.querySelector('.btn-remove-row').addEventListener('click', function() {
                    div.remove();
                });
                programContainer.appendChild(div);
            }

            programData.forEach(addProgramRow);
            document.getElementById('btn-add-program').addEventListener('click', function() {
                addProgramRow();
            });

            // ===== Dokumentasi (hanya untuk data baru) =====
            const dokumenContainer = document.getElementById('dokumen-container');
            if (dokumenContainer) {
                let dokumenIndex = 0;

                function addDokumenRow() {
                    const i = dokumenIndex++;
                    const div = document.createElement('div');
                    div.className = 'repeatable-row';
                    div.innerHTML = `
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="bi bi-trash"></i></button>
                        <div class="row g-2">
                            <div class="col-md-5"><label class="form-label small">File Foto</label>
                                <input type="file" accept="image/*" name="dokumen[${i}][file]" class="form-control form-control-sm"></div>
                            <div class="col-md-3"><label class="form-label small">Jenis Dokumentasi</label>
                                <select name="dokumen[${i}][jenis_dokumentasi]" class="form-select form-select-sm">
                                    <option value="foto_rumah">Foto Rumah</option>
                                    <option value="foto_lingkungan">Foto Lingkungan</option>
                                    <option value="foto_dokumen_pendukung">Foto Dokumen Pendukung</option>
                                    <option value="lainnya">Lainnya</option>
                                </select></div>
                            <div class="col-md-4"><label class="form-label small">Keterangan</label>
                                <input type="text" name="dokumen[${i}][keterangan]" class="form-control form-control-sm"></div>
                        </div>`;
                    div.querySelector('.btn-remove-row').addEventListener('click', function() {
                        div.remove();
                    });
                    dokumenContainer.appendChild(div);
                }

                document.getElementById('btn-add-dokumen').addEventListener('click', addDokumenRow);
            }

            perbaruiTampilan();

            // ===== Draft otomatis =====
            DraftFormulir.pasang(form, {
                kunci: @json($kunciDraft),
                url: @json(route('draft-formulir.update', $kunciDraft)),
                userId: @json(auth()->id()),
                status: document.getElementById('status-draft'),
                abaikan: /^dokumen\[/,
                adaInputLama: @json($errors->any() || session()->hasOldInput()),
                diperbaruiPada: @json($keluarga?->updated_at?->toIso8601String()),
                langsungPulihkan: @json(request()->boolean('lanjutkan')),
                repeaters: {
                    anggota: {
                        container: anggotaContainer,
                        add: addAnggotaRow
                    },
                    aset: {
                        container: asetContainer,
                        add: addAsetRow
                    },
                    program: {
                        container: programContainer,
                        add: addProgramRow
                    }
                },
            });
        })();
    </script>
@endpush
