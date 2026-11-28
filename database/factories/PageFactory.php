<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Models\Division;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'division_id' => Division::factory(),
            'parent_id' => null,
            'title' => $title,
            'slug' => Str::slug($title),
            'template' => PageTemplate::Standard,
            'is_home' => false,
            'blocks' => [],
            'excerpt' => fake()->optional()->paragraph(),
            'status' => PageStatus::Draft,
            'published_at' => null,
            'show_in_menu' => true,
            'sort_order' => 0,
            'meta_title' => null,
            'meta_description' => null,
            'canonical_url' => null,
            'robots' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function home(): static
    {
        return $this->state(fn (array $attributes): array => [
            'template' => PageTemplate::Home,
            'is_home' => true,
            'show_in_menu' => false,
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function forDivision(Division $division): static
    {
        return $this->state(fn (array $attributes): array => [
            'division_id' => $division->id,
        ]);
    }

    public function createdBy(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
    }
}
