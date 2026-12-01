<?php

use App\Enums\PageStatus;
use App\Enums\PricingNodeType;
use App\Filament\Pages\PricingBuilder;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::query()->where('email', 'admin@example.com')->first();
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('renders the pricing builder for an admin', function () {
    Livewire::test(PricingBuilder::class)
        ->assertSuccessful();
});

it('creates a page and pricing plan from the builder', function () {
    $image = Division::image();

    Livewire::test(PricingBuilder::class, ['division' => $image->id])
        ->callAction('createPlan', [
            'title' => 'New Clip Path Service',
            'display_style' => 'list',
        ])
        ->assertRedirect();

    $plan = PricingPlan::query()->where('title_override', 'New Clip Path Service')->first();

    expect($plan)->not->toBeNull()
        ->and($plan->page?->title)->toBe('New Clip Path Service')
        ->and($plan->division_id)->toBe($image->id)
        ->and(PricingNode::query()->where('plan_id', $plan->id)->exists())->toBeTrue();
});

it('keeps groups at top level (max depth 2)', function () {
    $image = Division::image();

    $page = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $image->id,
        'is_active' => true,
    ]);
    PricingItem::factory()->create(['pricing_plan_id' => $plan->id, 'price' => '1.00']);

    $component = Livewire::test(PricingBuilder::class, ['division' => $image->id]);

    $component->call('addGroup');
    $component->call('addPlanForPage', $page->id);

    $groupKey = collect($component->get('items'))->firstWhere('type', PricingNodeType::Group->value)['key'];
    $planKey = collect($component->get('items'))->firstWhere('type', PricingNodeType::Plan->value)['key'];

    $component->call('indent', $planKey);
    expect(collect($component->get('items'))->firstWhere('key', $planKey)['parent_key'])->toBe($groupKey);

    // Groups cannot nest under plans / other groups
    $component->call('indent', $groupKey);
    expect(collect($component->get('items'))->firstWhere('key', $groupKey)['parent_key'])->toBeNull();
});

it('persists a plan node under a group on save', function () {
    $image = Division::image();

    $page = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'title' => 'Builder Service',
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $image->id,
        'is_active' => true,
        'title_override' => 'Builder Service',
    ]);
    PricingItem::factory()->create(['pricing_plan_id' => $plan->id, 'price' => '0.49']);

    $component = Livewire::test(PricingBuilder::class, ['division' => $image->id]);
    $component->call('addGroup');

    $groupKey = collect($component->get('items'))
        ->last(fn ($i) => $i['type'] === PricingNodeType::Group->value && blank($i['id'] ?? null))['key'];

    $items = $component->get('items');
    $renameIndex = collect($items)->search(fn ($i) => $i['key'] === $groupKey);
    $items[$renameIndex]['title'] = 'Builder nest group';
    $items[$renameIndex]['resolved_title'] = 'Builder nest group';
    $component->set('items', $items);

    $component->call('addPlanForPage', $page->id);
    $planKey = collect($component->get('items'))
        ->firstWhere('plan_id', $plan->id)['key'];
    $component->call('indent', $planKey);
    $component->call('save');

    $group = PricingNode::query()
        ->where('division_id', $image->id)
        ->where('type', PricingNodeType::Group)
        ->where('title', 'Builder nest group')
        ->first();

    expect($group)->not->toBeNull();

    $planNode = PricingNode::query()
        ->where('division_id', $image->id)
        ->where('type', PricingNodeType::Plan)
        ->where('plan_id', $plan->id)
        ->where('parent_id', $group->id)
        ->first();

    expect($planNode)->not->toBeNull();
});
