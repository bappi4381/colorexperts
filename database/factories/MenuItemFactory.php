<?php

namespace Database\Factories;

use App\Enums\MenuItemType;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'menu_id' => Menu::factory(),
            'parent_id' => null,
            'type' => MenuItemType::Label,
            'page_id' => null,
            'title' => fake()->words(2, true),
            'url' => null,
            'icon' => null,
            'badge' => null,
            'target' => '_self',
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function page(?Page $page = null): static
    {
        return $this->state(function (array $attributes) use ($page): array {
            $resolved = $page ?? Page::factory()->published()->create();

            return [
                'type' => MenuItemType::Page,
                'page_id' => $resolved->id,
                'title' => null,
                'url' => null,
            ];
        });
    }

    public function link(?string $url = null, ?string $title = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => MenuItemType::Link,
            'page_id' => null,
            'title' => $title ?? fake()->words(2, true),
            'url' => $url ?? fake()->url(),
        ]);
    }

    public function label(?string $title = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => MenuItemType::Label,
            'page_id' => null,
            'title' => $title ?? fake()->words(2, true),
            'url' => null,
        ]);
    }

    public function mega(?string $title = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => MenuItemType::Mega,
            'page_id' => null,
            'title' => $title ?? fake()->words(2, true),
            'url' => null,
        ]);
    }

    public function group(?string $title = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => MenuItemType::Group,
            'page_id' => null,
            'title' => $title ?? fake()->words(2, true),
            'url' => null,
        ]);
    }
}
