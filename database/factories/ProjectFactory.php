<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'repository_url' => 'https://github.com/example/project',
            'preview_images' => [
                'desktop_1' => 'project-previews/one.png',
                'desktop_2' => 'project-previews/two.png',
                'desktop_3' => 'project-previews/three.png',
                'desktop_4' => 'project-previews/four.png',
                'desktop_5' => 'project-previews/five.png',
                'desktop_6' => 'project-previews/six.png',
            ],
        ];
    }
}
