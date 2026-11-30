<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Models\Division;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $image = Division::image();
        $video = Division::video();
        $it = Division::it();

        if ($image) {
            $this->seedDivisionContentPages($image, prefix: '');
            $this->seedHome($image, 'Home', 'home', $this->imageHomeBlocks());
        }

        if ($video) {
            $this->seedDivisionContentPages($video, prefix: 'video-');
            $this->seedHome($video, 'Home', 'video-home', $this->videoHomeBlocks());
        }

        if ($it) {
            $this->seedDivisionContentPages($it, prefix: 'it-', withPricing: false);
            $this->seedHome($it, 'Home', 'it-home', $this->itHomeBlocks());
        }
    }

    private function seedHome(Division $division, string $title, string $slug, array $blocks): void
    {
        Page::query()->updateOrCreate(
            [
                'division_id' => $division->id,
                'is_home' => true,
            ],
            [
                'title' => $title,
                'slug' => $slug,
                'template' => PageTemplate::Home,
                'blocks' => $blocks,
                'status' => PageStatus::Published,
                'published_at' => now(),
                'show_in_menu' => false,
                'sort_order' => 0,
            ],
        );
    }

    private function seedDivisionContentPages(Division $division, string $prefix, bool $withPricing = true): void
    {
        $pages = [
            ['slug' => $prefix.'about', 'title' => 'About', 'template' => PageTemplate::Standard, 'sort' => 30],
            ['slug' => $prefix.'portfolio', 'title' => 'Portfolio', 'template' => PageTemplate::Standard, 'sort' => 40],
            ['slug' => $prefix.'blog', 'title' => 'Blog', 'template' => PageTemplate::Standard, 'sort' => 50],
            ['slug' => $prefix.'career', 'title' => 'Career', 'template' => PageTemplate::Standard, 'sort' => 60],
            ['slug' => $prefix.'contact', 'title' => 'Contact', 'template' => PageTemplate::Contact, 'sort' => 70],
        ];

        if ($withPricing) {
            $pages[] = [
                'slug' => $prefix === '' ? 'pricing-plan' : $prefix.'pricing',
                'title' => 'Pricing',
                'template' => PageTemplate::Pricing,
                'sort' => 20,
            ];

            $pages[] = [
                'slug' => $prefix === '' ? 'ftp-tutorial' : $prefix.'ftp-tutorial',
                'title' => 'FTP Tutorial',
                'template' => PageTemplate::Content,
                'sort' => 75,
            ];
        }

        foreach ($pages as $page) {
            Page::query()->updateOrCreate(
                ['slug' => $page['slug']],
                [
                    'division_id' => $division->id,
                    'title' => $page['title'],
                    'template' => $page['template'],
                    'is_home' => false,
                    'blocks' => [
                        [
                            'type' => 'rich_text',
                            'data' => $this->section([
                                'content' => '<p>[Replace in admin] '.$page['title'].' page content.</p>',
                            ]),
                        ],
                    ],
                    'excerpt' => '[Replace in admin]',
                    'status' => PageStatus::Published,
                    'published_at' => now(),
                    'show_in_menu' => true,
                    'sort_order' => $page['sort'],
                ],
            );
        }
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function imageHomeBlocks(): array
    {
        return [
            [
                'type' => 'hero',
                'data' => $this->section([
                    'heading' => 'Professional photo editing for e-commerce and photography brands',
                    'subheading' => 'Clipping path, retouching, masking and shadow work, delivered on time by a team with more than 30 years in the image editing industry.',
                    'buttons' => [
                        ['label' => 'Get a Quote', 'url' => '/get-a-quote'],
                        ['label' => 'Get a Free Trial', 'url' => '/free-trial'],
                    ],
                    'stats' => [
                        ['value' => '30+', 'label' => 'years of experience'],
                        ['value' => '250+', 'label' => 'creative designers'],
                        ['value' => '24/7', 'label' => 'support'],
                    ],
                    'background_type' => 'image',
                    'background_image' => null,
                    'background_video' => null,
                    'poster_image' => null,
                    'overlay' => true,
                    'overlay_opacity' => 40,
                ]),
            ],
            [
                'type' => 'clients_logos',
                'data' => $this->section([
                    'section_title' => 'Trusted by e-commerce brands worldwide',
                    'subtext' => '',
                    'source' => 'collection',
                    'division_filter' => null,
                    'max_count' => 12,
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'services_grid',
                'data' => $this->section([
                    'eyebrow' => 'Services',
                    'section_title' => 'Image editing services for every product photo',
                    'intro_text' => 'Pick a service to see samples, pricing and turnaround.',
                    'cards' => [
                        [
                            'mode' => 'manual',
                            'title' => 'Clipping Path',
                            'description' => 'Clean, hand-drawn paths that remove backgrounds from product photos.',
                            'price_from' => 'From $0.49 per image',
                            'link' => '/clipping-path',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => 'Image Masking',
                            'description' => 'Hair, fur and transparent objects separated with fine, natural edges.',
                            'price_from' => 'From $1.49 per image',
                            'link' => '#',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => 'Photo Retouching',
                            'description' => 'Skin, product and fashion retouching that keeps results natural.',
                            'price_from' => 'From $1.49 per image',
                            'link' => '#',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => 'Ghost Mannequin',
                            'description' => 'Neck joint and mannequin removal for apparel listings.',
                            'price_from' => 'From $1.49 per image',
                            'link' => '/ghost-mannequin-effect',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => 'Shadow Creation',
                            'description' => 'Drop, natural and reflection shadows for a consistent catalogue look.',
                            'price_from' => 'From $0.25 per image',
                            'link' => '/photoshop-shadow',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => 'Color Correction',
                            'description' => 'Accurate color, exposure and white balance across a full product range.',
                            'price_from' => 'From $0.99 per image',
                            'link' => '#',
                        ],
                    ],
                ]),
            ],
            [
                'type' => 'before_after_grid',
                'data' => $this->section([
                    'eyebrow' => 'Samples',
                    'section_title' => 'E-commerce product photo editing',
                    'intro_text' => 'See the difference before you order. Every sample is an original client image.',
                    'display_style' => 'side_by_side',
                    'items' => [
                        [
                            'title' => 'Shoe Photo Editing',
                            'before_image' => null,
                            'after_image' => null,
                            'link_mode' => 'url',
                            'link' => '#',
                            'caption' => '',
                        ],
                        [
                            'title' => 'Clothing Clipping Path',
                            'before_image' => null,
                            'after_image' => null,
                            'link_mode' => 'url',
                            'link' => '/clipping-path',
                            'caption' => '',
                        ],
                        [
                            'title' => 'Cosmetics Photo Editing',
                            'before_image' => null,
                            'after_image' => null,
                            'link_mode' => 'url',
                            'link' => '#',
                            'caption' => '',
                        ],
                    ],
                ]),
            ],
            [
                'type' => 'pricing_cards',
                'data' => $this->section([
                    'eyebrow' => 'Pricing',
                    'section_title' => 'Simple, transparent pricing',
                    'intro_text' => 'Prices start from $0.25 per image, with up to 40% discount on bulk orders.',
                    'source' => 'picked',
                    'pricing_plan_ids' => [],
                    'free_trial_label' => 'Free Trial',
                    'quote_label' => 'Get a Quote',
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'steps',
                'data' => $this->section([
                    'eyebrow' => 'How it works',
                    'section_title' => 'Three steps from upload to delivery',
                    'intro_text' => '',
                    'items' => [
                        [
                            'title' => 'Get a quote',
                            'text' => 'Tell us the service, volume and deadline. We reply with a price and a Job ID.',
                        ],
                        [
                            'title' => 'Upload your files',
                            'text' => 'Send images through WeTransfer or FTP. Upload size is unlimited.',
                        ],
                        [
                            'title' => 'Download edited files',
                            'text' => 'Receive finished images on time, then pay securely online with your Job ID.',
                        ],
                    ],
                ]),
            ],
            [
                'type' => 'testimonials',
                'data' => $this->section([
                    'eyebrow' => 'Clients',
                    'section_title' => 'What our clients say',
                    'subtext' => '',
                    'display_style' => 'grid',
                    'items' => [
                        [
                            'name' => '[Client name]',
                            'role' => '[Role]',
                            'company' => '[Company]',
                            'text' => '[Client testimonial text, two or three sentences about quality and turnaround.]',
                        ],
                        [
                            'name' => '[Client name]',
                            'role' => '[Role]',
                            'company' => '[Company]',
                            'text' => '[Client testimonial text, two or three sentences about quality and turnaround.]',
                        ],
                    ],
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'services_grid',
                'data' => $this->section([
                    'eyebrow' => 'More from Color Experts',
                    'section_title' => 'Need video or IT work too?',
                    'intro_text' => '',
                    'cards' => [
                        [
                            'mode' => 'manual',
                            'title' => 'Video Production',
                            'description' => 'Video editing, audio editing, storyboarding, 2D and 3D animation.',
                            'price_from' => 'Explore Video Production →',
                            'link' => '/video',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => 'IT Services',
                            'description' => '[One line summary of IT services: web, software, support. Confirm list.]',
                            'price_from' => 'Explore IT Services →',
                            'link' => '/it',
                        ],
                    ],
                ]),
            ],
            [
                'type' => 'cta_banner',
                'data' => $this->section([
                    'heading' => 'Start with a free trial',
                    'subheading' => 'Send us two images and judge the quality before you commit.',
                    'button_label' => 'Get a Free Trial',
                    'button_url' => '/free-trial',
                    'secondary_button_label' => 'Get a Quote',
                    'secondary_button_url' => '/get-a-quote',
                    'background_image' => null,
                    'text_color' => 'light',
                    'background' => 'brand_dark',
                ]),
            ],
        ];
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function videoHomeBlocks(): array
    {
        return [
            [
                'type' => 'hero',
                'data' => $this->section([
                    'heading' => '[Replace in admin] Video production headline',
                    'subheading' => '[Replace in admin] Short supporting line for Video Production.',
                    'buttons' => [
                        ['label' => 'Get a Quote', 'url' => '/video/get-a-quote'],
                        ['label' => 'Get a Free Trial', 'url' => '#'],
                    ],
                    'stats' => [
                        ['value' => '[Replace]', 'label' => 'in admin'],
                        ['value' => '[Replace]', 'label' => 'in admin'],
                        ['value' => '[Replace]', 'label' => 'in admin'],
                    ],
                    'background_type' => 'image',
                    'background_image' => null,
                    'overlay' => true,
                    'overlay_opacity' => 40,
                ]),
            ],
            [
                'type' => 'clients_logos',
                'data' => $this->section([
                    'section_title' => 'Trusted by brands worldwide',
                    'source' => 'collection',
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'services_grid',
                'data' => $this->section([
                    'eyebrow' => 'Services',
                    'section_title' => '[Replace in admin] Video services',
                    'intro_text' => '[Replace in admin] Pick a service to learn more.',
                    'cards' => [
                        [
                            'mode' => 'manual',
                            'title' => 'Video Editing',
                            'description' => '[Replace in admin]',
                            'price_from' => '[Replace in admin]',
                            'link' => '#',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => 'Audio Editing',
                            'description' => '[Replace in admin]',
                            'price_from' => '[Replace in admin]',
                            'link' => '#',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => '2D / 3D Animation',
                            'description' => '[Replace in admin]',
                            'price_from' => '[Replace in admin]',
                            'link' => '#',
                        ],
                    ],
                ]),
            ],
            [
                'type' => 'steps',
                'data' => $this->section([
                    'eyebrow' => 'How it works',
                    'section_title' => 'Three steps from quote to delivery',
                    'items' => [
                        ['title' => 'Get a quote', 'text' => '[Replace in admin] Tell us what you need.'],
                        ['title' => 'Upload your files', 'text' => '[Replace in admin] Send footage or a download link.'],
                        ['title' => 'Download edited files', 'text' => '[Replace in admin] Review and pay with your Job ID.'],
                    ],
                ]),
            ],
            [
                'type' => 'testimonials',
                'data' => $this->section([
                    'eyebrow' => 'Clients',
                    'section_title' => 'What our clients say',
                    'display_style' => 'grid',
                    'items' => [
                        [
                            'name' => '[Client name]',
                            'role' => '[Role]',
                            'company' => '[Company]',
                            'text' => '[Client testimonial text, two or three sentences about quality and turnaround.]',
                        ],
                        [
                            'name' => '[Client name]',
                            'role' => '[Role]',
                            'company' => '[Company]',
                            'text' => '[Client testimonial text, two or three sentences about quality and turnaround.]',
                        ],
                    ],
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'cta_banner',
                'data' => $this->section([
                    'heading' => '[Replace in admin] Start your video project',
                    'subheading' => '[Replace in admin] Send a brief and we will reply with a quote.',
                    'button_label' => 'Get a Quote',
                    'button_url' => '/video/get-a-quote',
                    'secondary_button_label' => 'Contact Us',
                    'secondary_button_url' => '/video/contact',
                    'background' => 'brand_dark',
                ]),
            ],
        ];
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function itHomeBlocks(): array
    {
        return [
            [
                'type' => 'hero',
                'data' => $this->section([
                    'heading' => '[Replace in admin] IT Services headline',
                    'subheading' => '[Replace in admin] Short supporting line for IT Services.',
                    'buttons' => [
                        ['label' => 'Contact Us', 'url' => '/it/contact'],
                    ],
                    'stats' => [
                        ['value' => '[Replace]', 'label' => 'in admin'],
                        ['value' => '[Replace]', 'label' => 'in admin'],
                        ['value' => '[Replace]', 'label' => 'in admin'],
                    ],
                    'background_type' => 'image',
                    'background_image' => null,
                    'overlay' => true,
                    'overlay_opacity' => 40,
                ]),
            ],
            [
                'type' => 'clients_logos',
                'data' => $this->section([
                    'section_title' => 'Trusted by teams worldwide',
                    'source' => 'collection',
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'services_grid',
                'data' => $this->section([
                    'eyebrow' => 'Services',
                    'section_title' => '[Replace in admin] IT services',
                    'intro_text' => '[Replace in admin] Confirm the service list in admin.',
                    'cards' => [
                        [
                            'mode' => 'manual',
                            'title' => 'Web development',
                            'description' => '[Replace in admin]',
                            'link' => '#',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => 'Software support',
                            'description' => '[Replace in admin]',
                            'link' => '#',
                        ],
                        [
                            'mode' => 'manual',
                            'title' => 'IT consulting',
                            'description' => '[Replace in admin]',
                            'link' => '#',
                        ],
                    ],
                ]),
            ],
            [
                'type' => 'steps',
                'data' => $this->section([
                    'eyebrow' => 'How it works',
                    'section_title' => 'Three steps to get started',
                    'items' => [
                        ['title' => 'Contact us', 'text' => '[Replace in admin] Tell us about your project.'],
                        ['title' => 'Plan the work', 'text' => '[Replace in admin] We confirm scope and timeline.'],
                        ['title' => 'Build and support', 'text' => '[Replace in admin] Delivery and ongoing support.'],
                    ],
                ]),
            ],
            [
                'type' => 'testimonials',
                'data' => $this->section([
                    'eyebrow' => 'Clients',
                    'section_title' => 'What our clients say',
                    'display_style' => 'grid',
                    'items' => [
                        [
                            'name' => '[Client name]',
                            'role' => '[Role]',
                            'company' => '[Company]',
                            'text' => '[Client testimonial text, two or three sentences about quality and turnaround.]',
                        ],
                        [
                            'name' => '[Client name]',
                            'role' => '[Role]',
                            'company' => '[Company]',
                            'text' => '[Client testimonial text, two or three sentences about quality and turnaround.]',
                        ],
                    ],
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'cta_banner',
                'data' => $this->section([
                    'heading' => '[Replace in admin] Talk to our IT team',
                    'subheading' => '[Replace in admin] No quote or payment flow — reach out and we will help.',
                    'button_label' => 'Contact Us',
                    'button_url' => '/it/contact',
                    'secondary_button_label' => '',
                    'secondary_button_url' => '',
                    'background' => 'brand_dark',
                ]),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function section(array $data): array
    {
        return array_merge([
            'background' => 'white',
            'custom_background_color' => null,
            'spacing' => 'normal',
            'hidden' => false,
        ], $data);
    }
}
