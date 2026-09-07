<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Pillar;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition()
    {
        return [
            'so_number' => $this->faker->unique()->numerify('SO#####'),
            'do_number' => $this->faker->optional()->numerify('DO#####'),
            'sales_organization' => '1000',
            'pillar_id' => Pillar::query()->value('id') ?? Pillar::factory(),
            'transaction_code' => 'XFRO',
            'customer_id' => Customer::query()->value('id') ?? Customer::factory(),
            'ship_to_customer_id' => Customer::query()->value('id') ?? Customer::factory(),
            'storage_location' => '1001',
            'status' => Booking::STATUS_PENDING,
            'created_by' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
