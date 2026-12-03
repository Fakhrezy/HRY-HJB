<?php

// Hanya aturan yang dipakai aplikasi; tambahkan saat aturan baru dipakai.
return [
    'accepted' => ':Attribute wajib disetujui.',
    'confirmed' => 'Konfirmasi :attribute tidak sama.',
    'email' => 'Format email tidak valid.',
    'lowercase' => ':Attribute harus huruf kecil.',
    'max' => ['string' => ':Attribute maksimal :max karakter.', 'numeric' => ':Attribute maksimal :max.'],
    'min' => ['string' => ':Attribute minimal :min karakter.', 'numeric' => ':Attribute minimal :min.'],
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah terdaftar.',

    'custom' => [
        'phone' => ['regex' => 'Nomor telepon tidak valid. Contoh: 081234567890.'],
        'terms' => ['accepted' => 'Anda harus menyetujui Syarat & Ketentuan.'],
    ],

    'attributes' => [
        'name' => 'nama lengkap',
        'email' => 'email',
        'phone' => 'nomor telepon',
        'address' => 'alamat',
        'password' => 'kata sandi',
        'terms' => 'syarat & ketentuan',
    ],
];
