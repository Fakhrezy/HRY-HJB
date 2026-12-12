<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => Order::newNumber(),
            'email' => fake()->safeEmail(),
            'access_token' => Str::random(32),
            'recipient_name' => fake()->name(),
            'phone' => '6281234567890',
            'address' => 'Jl. Melati 1',
            'destination_id' => '31555',
            'destination_label' => 'KEBAYORAN BARU, JAKARTA SELATAN',
            'total_weight_grams' => 600,
            'courier_code' => 'jnt',
            'courier_service' => 'EZ',
            'courier_name' => 'J&T Express',
            'shipping_cost' => 18000,
            'subtotal' => 258000,
            'total' => 276000,
            'status' => 'pending_payment',
            'payment_expires_at' => now()->addDay(),
            'midtrans_snap_token' => 'snap-token',
            'payment_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token',
        ];
    }
}
