<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        $name = fake()->unique()->jobTitle();

        return [
            'is_active' => 'Y',
            'name' => $name,
            'slug' => Str::slug($name),
            'remark' => fake()->optional()->sentence(),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'is_active' => 'Y',
            'name' => 'Administrator',
            'slug' => 'admin',
            'remark' => 'System administrator role',
        ]);
    }
}
