<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum PageTemplate: string implements HasDescription, HasLabel
{
    case Home = 'home';
    case Service = 'service';
    case ImageService = 'image_service';
    case ImageSubService = 'image_sub_service';
    case VideoService = 'video_service';
    case ItService = 'it_service';
    case Pricing = 'pricing';
    case Form = 'form';
    case Content = 'content';
    case Standard = 'standard';
    case Contact = 'contact';

    public function getLabel(): string
    {
        return match ($this) {
            self::Home => 'Home',
            self::Service => 'Service (legacy)',
            self::ImageService => 'Image service',
            self::ImageSubService => 'Image sub-service',
            self::VideoService => 'Video service',
            self::ItService => 'IT service',
            self::Pricing => 'Pricing',
            self::Form => 'Form',
            self::Content => 'Content',
            self::Standard => 'Standard',
            self::Contact => 'Contact',
        };
    }

    /**
     * Normalize form/model state that may already be a PageTemplate instance.
     */
    public static function resolve(mixed $value, self $default = self::Standard): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null || $value === '') {
            return $default;
        }

        return self::tryFrom((string) $value) ?? $default;
    }

    /**
     * Like resolve(), but returns null when the value is empty or unrecognized.
     */
    public static function tryResolve(mixed $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return self::tryFrom((string) $value);
    }

    public function getDescription(): ?string
    {
        return match ($this) {
            self::Home => 'Landing page for a division — free block stack.',
            self::Service => 'Legacy alias for Image service. Prefer Image service for new pages.',
            self::ImageService => 'Image parent service: header or hero, intro, price list, steps, FAQ, CTA.',
            self::ImageSubService => 'Image sub-service under a parent: breadcrumb, siblings, price list, FAQ, CTA.',
            self::Pricing => 'Pricing Plan layout: division Pricing Builder tree of plan cards.',
            self::Form => 'Narrow centered form (quote, payment, upload, contact).',
            self::Content => 'General prose content (About, Terms, Career).',
            self::Standard => 'Legacy general content page (renders as Content).',
            self::Contact => 'Contact details and contact form.',
        };
    }

    /**
     * Blade view name under resources/views/front/templates.
     */
    public function viewName(): string
    {
        return match ($this) {
            self::Home => 'home',
            self::Service, self::ImageService, self::VideoService, self::ItService => 'image_service',
            self::ImageSubService => 'image_sub_service',
            self::Pricing => 'pricing',
            self::Form, self::Contact => 'form',
            self::Content, self::Standard => 'content',
        };
    }

    /**
     * Block types editors may add for this template.
     * Existing saved blocks outside this list still render on the front.
     *
     * @return list<string>
     */
    public function allowedBlocks(): array
    {
        return match ($this) {
            self::Home => [
                'hero',
                'services_grid',
                'steps',
                'before_after_grid',
                'pricing_cards',
                'service_price_cards',
                'faq',
                'testimonials',
                'clients_logos',
                'cta_banner',
                'latest_posts',
                'quote_form',
                'feature_list',
                'feature_showcase',
                'stats',
                'rich_text',
                'image_text',
                'gallery',
                'video_embed',
                'html',
            ],
            self::Service, self::ImageService, self::VideoService, self::ItService => [
                'hero',
                'rich_text',
                'image_text',
                'before_after',
                'before_after_grid',
                'pricing_cards',
                'service_price_cards',
                'steps',
                'faq',
                'cta_banner',
                'feature_list',
                'gallery',
                'video_embed',
                'html',
            ],
            self::ImageSubService => [
                'hero',
                'rich_text',
                'image_text',
                'before_after',
                'before_after_grid',
                'steps',
                'faq',
                'cta_banner',
                'gallery',
                'video_embed',
                'html',
            ],
            self::Pricing => [
                'faq',
                'cta_banner',
                'rich_text',
                'html',
            ],
            self::Form, self::Contact => [
                'quote_form',
                'faq',
                'rich_text',
                'html',
            ],
            self::Content, self::Standard => [
                'rich_text',
                'image_text',
                'gallery',
                'faq',
                'feature_list',
                'stats',
                'html',
                'video_embed',
            ],
        };
    }

    /**
     * Block types never offered or rendered for IT Services.
     *
     * @return list<string>
     */
    public static function itBlockedBlocks(): array
    {
        return [
            'quote_form',
            'pricing_table',
            'pricing_cards',
            'service_price_cards',
        ];
    }

    public function isServiceTemplate(): bool
    {
        return match ($this) {
            self::Service,
            self::ImageService,
            self::ImageSubService,
            self::VideoService,
            self::ItService => true,
            default => false,
        };
    }
}
