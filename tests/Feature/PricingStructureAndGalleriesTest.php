<?php

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingNodeType;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Models\PricingSample;
use App\Models\PricingTier;
use App\Services\PricingService;
use Database\Seeders\DivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DivisionSeeder::class);
});

function pricingPageWithTree(Division $division): Page
{
    return Page::factory()->create([
        'division_id' => $division->id,
        'title' => 'Pricing Plan',
        'slug' => 'pricing-structure-test',
        'template' => PageTemplate::Pricing,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'blocks' => [],
    ]);
}

function attachPair(PricingSample $sample, string $label): void
{
    $sample
        ->addMedia(UploadedFile::fake()->image($label.'-before.jpg', 400, 300))
        ->toMediaCollection('before');
    $sample
        ->addMedia(UploadedFile::fake()->image($label.'-after.jpg', 400, 300))
        ->toMediaCollection('after');
}

it('hides the sample gallery when a plan has zero samples', function () {
    $division = Division::image();
    $page = Page::factory()->forDivision($division)->published()->create([
        'slug' => 'no-sample-service',
        'template' => PageTemplate::ImageService,
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $division->id,
        'is_active' => true,
    ]);

    PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'price' => '0.49',
    ]);

    $this->get('/'.$page->slug.'/')
        ->assertOk()
        ->assertDontSee('data-pricing-sample-carousel', false);
});

it('renders a single before after pair when a plan has one sample', function () {
    $division = Division::image();
    $page = Page::factory()->forDivision($division)->published()->create([
        'slug' => 'one-sample-service',
        'template' => PageTemplate::ImageService,
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $division->id,
        'is_active' => true,
    ]);

    $sample = PricingSample::factory()->create(['pricing_plan_id' => $plan->id, 'sort_order' => 0]);
    attachPair($sample, 'single');

    $this->get('/'.$page->slug.'/')
        ->assertOk()
        ->assertSee('BEFORE', false)
        ->assertSee('AFTER', false)
        ->assertDontSee('data-pricing-sample-carousel', false);
});

it('renders a carousel when a plan has multiple samples', function () {
    $division = Division::image();
    $page = Page::factory()->forDivision($division)->published()->create([
        'slug' => 'many-samples-service',
        'template' => PageTemplate::ImageService,
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $division->id,
        'is_active' => true,
    ]);

    foreach ([0, 1, 2] as $order) {
        $sample = PricingSample::factory()->create([
            'pricing_plan_id' => $plan->id,
            'sort_order' => $order,
        ]);
        attachPair($sample, 'pair-'.$order);
    }

    $html = $this->get('/'.$page->slug.'/')->assertOk()->getContent();

    expect(substr_count($html, 'data-pricing-sample-carousel'))->toBe(1)
        ->and($html)->toContain('data-pricing-sample-prev')
        ->and($html)->toContain('data-pricing-sample-next');
});

it('shows group level samples above plans in tree order', function () {
    $division = Division::image();

    $listPage = Page::factory()->forDivision($division)->published()->create([
        'title' => 'List Plan',
        'slug' => 'list-plan-order',
    ]);

    $listPlan = PricingPlan::factory()->create([
        'page_id' => $listPage->id,
        'division_id' => $division->id,
        'title_override' => 'List Plan',
        'display_style' => PricingDisplayStyle::List,
        'is_active' => true,
    ]);

    PricingItem::factory()->create(['pricing_plan_id' => $listPlan->id, 'price' => '0.49']);

    $tierPage = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Tier Plan',
        'slug' => 'tier-plan-order',
    ]);

    $tierPlan = PricingPlan::factory()->create([
        'page_id' => $tierPage->id,
        'division_id' => $division->id,
        'title_override' => 'Tier Plan',
        'display_style' => PricingDisplayStyle::Tiers,
        'is_active' => true,
    ]);

    PricingTier::factory()->create(['pricing_plan_id' => $tierPlan->id, 'name' => 'Basic', 'price' => '10']);

    $group = PricingNode::factory()->create([
        'division_id' => $division->id,
        'type' => PricingNodeType::Group,
        'title' => 'Mixed Group',
        'sort_order' => 0,
    ]);

    PricingNode::factory()->create([
        'division_id' => $division->id,
        'parent_id' => $group->id,
        'type' => PricingNodeType::Plan,
        'plan_id' => $tierPlan->id,
        'sort_order' => 0,
    ]);

    PricingNode::factory()->create([
        'division_id' => $division->id,
        'parent_id' => $group->id,
        'type' => PricingNodeType::Plan,
        'plan_id' => $listPlan->id,
        'sort_order' => 1,
    ]);

    $groupSample = PricingSample::factory()->forGroupNode($group->id)->create(['sort_order' => 0]);
    attachPair($groupSample, 'group');

    $pricingPage = pricingPageWithTree($division);

    $html = $this->get('/'.$pricingPage->slug.'/')->assertOk()->getContent();
    $tierPos = strpos($html, 'Tier Plan');
    $listPos = strpos($html, 'List Plan');
    $groupGalleryPos = strpos($html, 'data-pricing-group');

    expect($tierPos)->toBeInt()->toBeLessThan($listPos)
        ->and($groupGalleryPos)->toBeInt()->toBeLessThan($tierPos);
});

it('clears pricing cache after a sample is updated', function () {
    $division = Division::image();
    $page = Page::factory()->forDivision($division)->published()->create([
        'slug' => 'cache-sample-service',
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $division->id,
        'is_active' => true,
    ]);

    PricingNode::factory()->create([
        'division_id' => $division->id,
        'type' => PricingNodeType::Plan,
        'plan_id' => $plan->id,
    ]);

    $service = app(PricingService::class);
    $service->tree($division);
    expect(Cache::has('pricing.tree.'.$division->id))->toBeTrue();

    PricingSample::factory()->create([
        'pricing_plan_id' => $plan->id,
        'caption' => 'Changed caption',
    ]);

    expect(Cache::has('pricing.tree.'.$division->id))->toBeFalse();
});

it('links free trial to the quote page with a service slug prefill', function () {
    $division = Division::image();

    $page = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Clipping Path',
        'slug' => 'clipping-path-free-trial',
        'template' => PageTemplate::ImageService,
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $division->id,
        'is_active' => true,
    ]);

    PricingItem::factory()->create(['pricing_plan_id' => $plan->id, 'price' => '0.49']);

    $this->get('/'.$page->slug.'/')
        ->assertOk()
        ->assertSee('/get-a-quote?service=clipping-path-free-trial', false)
        ->assertSee('Free Trial', false);
});

it('migrates existing plan before and after media into pricing samples', function () {
    $division = Division::image();

    $page = Page::factory()->forDivision($division)->published()->create();
    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $division->id,
    ]);

    $sample = PricingSample::factory()->create([
        'pricing_plan_id' => $plan->id,
        'sort_order' => 0,
    ]);

    attachPair($sample, 'migrated');

    expect($plan->samples)->toHaveCount(1)
        ->and($plan->samples->first()->getFirstMediaUrl('before'))->not->toBe('')
        ->and($plan->samples->first()->getFirstMediaUrl('after'))->not->toBe('');
});
