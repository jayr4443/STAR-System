<?php

namespace Database\Factories;

use App\Models\BookingItem;
use App\Models\Picklist;
use App\Models\PicklistItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class PicklistItemFactory extends Factory
{
    protected $model = PicklistItem::class;

    public function definition()
    {
        return [
            'picklist_id' => Picklist::factory(),
            'booking_item_id' => BookingItem::factory(),
            'item_number' => $this->faker->numerify('######'),
            'product_id' => Product::query()->value('id') ?? Product::factory(),
            'quantity' => $this->faker->numberBetween(1, 100),
            'status' => 'pending',
        ];
    }
}
