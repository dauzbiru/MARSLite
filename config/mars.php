<?php

return [
    'default_employee' => env('MARS_DEFAULT_EMPLOYEE', 'elyas'),

    'petugas_order' => [
        'Elyas' => 0,
        'Juniadi' => 1,
        'Khonita' => 2,
        'Virdauzy' => 3,
    ],

    'wa_templates' => [
        'reminder' => "*Kepada,*\n*{franchisee}*\n\n*REMINDER:*\nJadwal Monitoring Periode {periode} akan dilaksanakan pada:\n\n*{jadwal}*\n\nMohon pendampingan langsung dari Franchisee/PG sesuai SK yang telah dikirim via email.\nKoordinasikan juga kepada semua karyawan agar mengetahui dan bersiap.\n\nTerima kasih\n{petugas}\n*Virdauzy*",
        'pendampingan' => "*{kode_gerai} - {nama_gerai}*\nPeriode: {periode}\nGrade: {grade}\nNilai: {nilai}",
    ],

    'penjelasan_groups' => [
        ['name' => 'Keramah-tamahan, Kesigapan, Konsistensi, Kerjasama Tim', 'item_ids' => [1, 2, 5, 6, 3, 7, 8, 9, 10, 11]],
        ['name' => 'Kedisiplinan', 'item_ids' => [12, 13, 14]],
        ['name' => 'Kebersihan diri, Sikap dan tingkah laku, Bahasa, tutur kata dan bahasa tubuh', 'item_ids' => [15, 16, 17, 18, 19, 20, 21, 22, 23, 24]],
        ['name' => 'Keterlibatan Pimpinan Gerai', 'item_ids' => [25, 26, 27, 28, 29, 30, 31]],
        ['name' => 'Kebersihan dan kondisi pelataran parkir', 'item_ids' => [32, 33, 34, 35]],
        ['name' => 'Kebersihan ruang toko', 'item_ids' => [36, 37, 38, 39, 40, 41]],
        ['name' => 'Kebersihan lemari pengisian, barang dagangan, identitas perusahaan & merek', 'item_ids' => [42, 43, 44, 45, 46, 47, 48]],
        ['name' => 'Kebersihan ruang tandon', 'item_ids' => [49, 50, 51, 52, 53, 54, 55]],
        ['name' => 'Kebersihan peralatan kerja dan gerai', 'item_ids' => [56, 57, 58, 59]],
        ['name' => 'Kualitas air baku', 'item_ids' => [60, 61, 62, 63, 64]],
        ['name' => 'Kualitas air minum', 'item_ids' => [65, 66, 67]],
        ['name' => 'Standar kegiatan di ruang toko', 'item_ids' => [68, 69, 70, 71, 72, 73, 74, 75]],
        ['name' => 'Standar kegiatan di ruang tandon', 'item_ids' => [76, 77, 78]],
        ['name' => 'Kelengkapan formulir operasional & dokumen', 'item_ids' => [79, 80, 81, 82, 83]],
    ],
];
