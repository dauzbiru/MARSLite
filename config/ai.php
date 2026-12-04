<?php

return [
    // Urutan = prioritas. Model yang tidak stabil (hang/503) sengaja tidak dipakai:
    // gemini-4-hydrogen (tidak pernah menjawab) dan gemini-3.8-flash (503/timeout).
    'models' => [
        'gemini-3.5-flash-lite',
        'gemini-flash-lite-latest',
        'gemini-3-flash-preview',
    ],

    // Cold start Gemini bisa 7-10 detik. Timeout 8 detik membuat percobaan pertama
    // hampir selalu terbuang, lalu total menembus batas tunggu browser (dulu 25 detik).
    'connect_timeout' => (int) env('GEMINI_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('GEMINI_TIMEOUT', 20),

    // Batasi jumlah model yang dicoba agar total tunggu terkendali (2 x 20 detik).
    'max_attempts' => (int) env('GEMINI_MAX_ATTEMPTS', 2),

    // Satu permintaan untuk puluhan temuan membuat output terpotong (JSON invalid),
    // jadi temuan dikirim per batch dan anggaran token output dinaikkan.
    'findings_batch' => (int) env('GEMINI_FINDINGS_BATCH', 10),
    'findings_max_output_tokens' => (int) env('GEMINI_FINDINGS_MAX_TOKENS', 4096),
    'typo_max_output_tokens' => (int) env('GEMINI_TYPO_MAX_TOKENS', 4096),
    'max_candidate_standards' => (int) env('GEMINI_MAX_CANDIDATE_STANDARDS', 60),
    'per_finding_candidates' => (int) env('GEMINI_PER_FINDING_CANDIDATES', 15),

    'typo_prompt' => 'HANYA perbaiki salah ketik huruf (typo), spasi ganda, huruf kapital awal kalimat, tanda baca, dan penomoran yang tidak berurutan pada teks berikut. DILARANG memparafrase, mengubah susunan kata, mengganti pilihan kata dengan sinonim/bahasa yang lebih formal, menambah, atau menghapus kata. Pertahankan makna asli, angka ukuran, serta istilah teknis gerai air minum (seperti TDS, AJ, MO, Ozon, RO, UV, Housing, Filter, Tandon, Kran, Flowmeter, Pressure Gauge, pH, ppm, LPM, GPM). Jika tidak ada typo, kembalikan teks persis sama.',

    'finding_prompt' => 'HANYA perbaiki salah ketik huruf (typo), huruf kapital awal kalimat, dan tanda titik akhir pada setiap temuan. DILARANG memparafrase, mengubah bahasa atau susunan kata, mengganti pilihan kata, menambah/menghapus kata, atau menyalin kalimat dari daftar MASTER. Pertahankan fakta, angka, serta istilah teknis (TDS, AJ, MO, Ozon, RO, UV, Housing, Filter, Tandon, dll.). Cocokkan setiap temuan dengan satu id standar dari daftar MASTER yang maknanya paling sesuai. Jika tidak ada standar yang cukup sesuai secara makna, isi standard_id dengan null.',
];
