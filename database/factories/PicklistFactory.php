<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Picklist;
use Illuminate\Database\Eloquent\Factories\Factory;

class PicklistFactory extends Factory
{
    protected $model = Picklist::class;

    public function definition()
    {
        return [
            'picklist_number' => 'PL-' . $this->faker->date('Ymd') . '-' . $this->faker->unique()->numerify('######'),
            'booking_id' => Booking::factory(),
            'do_number' => 'DO-' . $this->faker->numerify('##########'),
            'status' => 'draft',
            'created_by' => 1,
            'notes' => $this->faker->sentence(),
        ];
    }
}