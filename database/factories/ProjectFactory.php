<?php

namespace Database\Factories;

use App\Modules\Customer\Models\Customer;
use App\Modules\Project\Enums\ProjectPriority;
use App\Modules\Project\Enums\ProjectStatus;
use App\Modules\Project\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-3 months', '+1 month');

        return [
            'customer_id' => Customer::factory(),
            'name' => fake()->catchPhrase(),
            'description' => fake()->optional()->paragraph(),
            'status' => fake()->randomElement(ProjectStatus::cases()),
            'priority' => fake()->randomElement(ProjectPriority::cases()),
            'start_date' => $start,
            'due_date' => fake()->dateTimeBetween($start, '+4 months'),
            'budget' => fake()->randomFloat(2, 500, 50000),
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn () => ['status' => ProjectStatus::InProgress]);
    }
}
