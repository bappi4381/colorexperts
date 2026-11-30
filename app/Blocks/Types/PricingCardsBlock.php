<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;

class PricingCardsBlock extends Block
{
    public function type(): string
    {
        return 'pricing_cards';
    }

    public function label(): string
    {
        return 'Pricing cards';
    }

    public function icon(): string
    {
        return 'heroicon-o-credit-card';
    }

    public function description(): string
    {
        return 'Pricing plan cards from the Pricing Builder (IDs/mode only — never embedded prices).';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'eyebrow' => '',
            'section_title' => '',
            'intro_text' => '',
            'source' => 'division_tree',
            'layout' => 'cards',
            'pricing_plan_ids' => [],
            'group_node_id' => null,
            'max_count' => null,
            'bulk_discount_note' => '',
            'view_all_label' => 'View all pricing',
            'view_all_url' => '',
            'free_trial_label' => 'Free Trial',
            'contact_label' => 'Contact Us',
            'quote_label' => 'Get a Quote',
            'details_label' => 'View Details',
            'background' => 'light_gray',
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Optional small label above the title, e.g. Pricing.'),
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the pricing cards.'),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2)
                ->helperText('Short introduction under the title.'),
            Select::make('source')
                ->label('Source')
                ->options([
                    'this_page' => 'This page plan',
                    'child_pages' => 'Child page plans (rolled-up starts from)',
                    'picked' => 'Picked plans',
                    'division_tree' => 'Division Pricing Builder tree',
                    'featured' => 'Featured plans',
                ])
                ->required()
                ->default('division_tree')
                ->live()
                ->helperText('Blocks store mode/IDs only — prices always come from the Pricing library.'),
            Select::make('layout')
                ->label('Layout')
                ->options([
                    'cards' => 'Cards (list or tiers by plan style)',
                    'matrix' => 'How we quote matrix (Video home)',
                ])
                ->required()
                ->default('cards')
                ->live(),
            TextInput::make('bulk_discount_note')
                ->label('Bulk discount note')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => $get('layout') === 'matrix')
                ->helperText('Shown under the matrix, e.g. 20% Off on Bulk Video Editing Services.'),
            TextInput::make('view_all_label')
                ->label('View all pricing label')
                ->maxLength(60)
                ->visible(fn (Get $get): bool => $get('layout') === 'matrix'),
            TextInput::make('view_all_url')
                ->label('View all pricing URL')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => $get('layout') === 'matrix'),
            Select::make('pricing_plan_ids')
                ->label('Plans')
                ->multiple()
                ->searchable()
                ->options(fn (): array => PricingPlan::query()
                    ->with('page')
                    ->orderBy('id')
                    ->get()
                    ->mapWithKeys(fn (PricingPlan $plan): array => [$plan->id => $plan->title()])
                    ->all())
                ->helperText('Only plan IDs are saved.')
                ->visible(fn (Get $get): bool => $get('source') === 'picked'),
            Select::make('group_node_id')
                ->label('Filter to group')
                ->searchable()
                ->nullable()
                ->options(fn (): array => PricingNode::query()
                    ->where('type', 'group')
                    ->orderBy('title')
                    ->pluck('title', 'id')
                    ->all())
                ->helperText('Optional. Limit the division tree to one group.')
                ->visible(fn (Get $get): bool => $get('source') === 'division_tree'),
            TextInput::make('max_count')
                ->label('Maximum count')
                ->numeric()
                ->minValue(1)
                ->maxValue(50)
                ->helperText('Optional. Leave blank to show all matching plans.'),
            TextInput::make('free_trial_label')
                ->label('Free trial button label')
                ->maxLength(60),
            TextInput::make('contact_label')
                ->label('Contact button label')
                ->maxLength(60),
            TextInput::make('quote_label')
                ->label('Quote button label')
                ->maxLength(60),
            TextInput::make('details_label')
                ->label('Details button label')
                ->maxLength(60),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.pricing-cards';
    }
}
