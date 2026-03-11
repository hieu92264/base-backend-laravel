<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    protected $model = Permission::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);
        $key = Str::snake($name);

        return [
            'is_active' => 'Y',
            'name' => Str::title($name),
            'key' => $key,
            'url' => '/'.str_replace('_', '/', $key),
            'remark' => fake()->optional()->sentence(),
            'parent_id' => null,
        ];
    }
}
