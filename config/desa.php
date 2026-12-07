<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Inti Portal Pemerintah Desa Satria Mekar (Phase 1)
    |--------------------------------------------------------------------------
    */

    'storage' => [
        'public_disk' => 'public',
        'private_disk' => 'private',
        'documents_dir' => 'documents',
        'imports_dir' => 'imports',
    ],

    'import' => [
        'max_file_kb' => (int) env('IMPORT_MAX_FILE_KB', 2048),
        'max_rows' => (int) env('IMPORT_MAX_ROWS', 2000),
        'chunk_size' => (int) env('IMPORT_CHUNK_SIZE', 200),
        'allowed_extensions' => ['xlsx', 'csv'],

        // Kolom data pribadi individu yang dilarang mutlak pada Phase 1 (UU PDP)
        'forbidden_headers' => [
            'nik',
            'no_nik',
            'nomor_nik',
            'kk',
            'no_kk',
            'nomor_kk',
            'ktp',
            'no_ktp',
            'foto_ktp',
            'tanggal_lahir',
            'tgl_lahir',
            'tempat_lahir',
            'alamat_rumah',
            'alamat_pribadi',
            'nama_ibu_kandung',
            'penerima_bansos',
            'dtks',
        ],
    ],

    'seo' => [
        'allow_indexing' => (bool) env('SEO_ALLOW_INDEXING', false),
    ],

    'statistics' => [
        // Rincian di bawah ambang ini digabung/disembunyikan pada tampilan publik.
        'small_cell_threshold' => max(2, (int) env('STATISTICS_SMALL_CELL_THRESHOLD', 5)),
    ],

];
