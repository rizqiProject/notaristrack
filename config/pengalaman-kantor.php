<?php

return [
    'versi' => '20261011-1',
    'kelompok' => [
        'notaris' => ['label' => 'Notaris', 'icon' => 'document', 'ringkasan' => 'Akta badan usaha, perjanjian, dan dokumen sesuai kewenangan Notaris.'],
        'ppat' => ['label' => 'PPAT', 'icon' => 'home', 'ringkasan' => 'Akta perbuatan hukum atas tanah dan satuan rumah susun.'],
        'pertanahan' => ['label' => 'Administrasi pertanahan', 'icon' => 'pin', 'ringkasan' => 'Informasi pemecahan, pemisahan, penggabungan bidang, dan pengurusan sertipikat.'],
        'usaha' => ['label' => 'Administrasi usaha', 'icon' => 'grid', 'ringkasan' => 'Informasi pendaftaran usaha dan pengurusan administrasi yang terkait.'],
        'internasional' => ['label' => 'Dokumen untuk luar negeri', 'icon' => 'shield', 'ringkasan' => 'Informasi apostille, legalisasi, dan persiapan dokumen lintas negara.'],
    ],
    'pilihan_awal' => [
        ['slug' => 'pendirian-pt', 'label' => 'Mendirikan PT', 'icon' => 'grid'],
        ['slug' => 'akta-jual-beli-ajb', 'label' => 'Jual beli tanah', 'icon' => 'home'],
        ['slug' => 'pemecahan-bidang-tanah', 'label' => 'Memecah bidang tanah', 'icon' => 'pin'],
        ['slug' => 'apostille-dokumen-indonesia', 'label' => 'Dokumen untuk luar negeri', 'icon' => 'document'],
    ],
    'rujukan_resmi' => [
        ['label' => 'Administrasi Hukum Umum', 'url' => 'https://ahu.go.id/'],
        ['label' => 'Apostille dan legalisasi AHU', 'url' => 'https://layanan.ahu.go.id/'],
        ['label' => 'Kementerian ATR/BPN', 'url' => 'https://www.atrbpn.go.id/'],
    ],
];
