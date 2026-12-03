<?php

return [

    // Jumlah produk per halaman katalog (FR-05).
    'per_page' => 12,

    // Kurir yang ditawarkan di checkout; tarif diambil dari API ongkir (FR-21).
    'couriers' => ['jnt', 'lion'],

    // ID tujuan RajaOngkir untuk gudang: Rajeg, Kab. Tangerang, Banten 15540.
    'shipping_origin_id' => env('SHIPPING_ORIGIN_ID'),

    // Batas waktu bayar; stok ditahan selama ini (FR-24).
    'payment_expiry_hours' => 24,

];
