<?php

return [
    'notification_email' => env('QUOTE_NOTIFICATION_EMAIL'),

    'chunk_size_mb' => 5,

    /** Days to keep attachments after a quote is paid or rejected. */
    'attachment_retention_days' => (int) env('QUOTE_ATTACHMENT_RETENTION_DAYS', 90),

    'allowed_extensions' => [
        'jpg', 'jpeg', 'png', 'tif', 'tiff', 'psd', 'ai', 'eps', 'pdf', 'mp4', 'mov', 'zip',
    ],

    'divisions' => [
        'image' => [
            'max_files' => 10,
            'max_file_mb' => 500,
            'steps' => 1,
            'fields' => [
                [
                    'name' => 'uploads',
                    'label' => 'Upload Your Files',
                    'type' => 'files',
                    'required' => true,
                    'step' => 1,
                ],
                [
                    'name' => 'name',
                    'label' => 'Full Name',
                    'type' => 'text',
                    'required' => true,
                    'step' => 1,
                ],
                [
                    'name' => 'phone',
                    'label' => 'Phone',
                    'type' => 'text',
                    'required' => false,
                    'step' => 1,
                ],
                [
                    'name' => 'website',
                    'label' => 'Website',
                    'type' => 'url',
                    'required' => false,
                    'step' => 1,
                ],
                [
                    'name' => 'return_file_type',
                    'label' => 'Return file type',
                    'type' => 'text',
                    'required' => false,
                    'step' => 1,
                    'details_key' => 'return_file_type',
                ],
                [
                    'name' => 'service',
                    'label' => 'Services',
                    'type' => 'pricing_plans',
                    'required' => false,
                    'step' => 1,
                ],
                [
                    'name' => 'email',
                    'label' => 'Email',
                    'type' => 'email',
                    'required' => true,
                    'step' => 1,
                ],
                [
                    'name' => 'instructions',
                    'label' => 'Your Instructions',
                    'type' => 'textarea',
                    'required' => true,
                    'step' => 1,
                ],
            ],
        ],
        'video' => [
            'max_files' => 5,
            'max_file_mb' => 500,
            'steps' => 2,
            'fields' => [
                [
                    'name' => 'uploads',
                    'label' => 'Upload Your Files',
                    'type' => 'files',
                    'required' => true,
                    'step' => 1,
                ],
                [
                    'name' => 'name',
                    'label' => 'Full Name',
                    'type' => 'text',
                    'required' => true,
                    'step' => 2,
                ],
                [
                    'name' => 'email',
                    'label' => 'Email',
                    'type' => 'email',
                    'required' => true,
                    'step' => 2,
                ],
                [
                    'name' => 'phone',
                    'label' => 'Phone',
                    'type' => 'text',
                    'required' => false,
                    'step' => 2,
                ],
                [
                    'name' => 'website',
                    'label' => 'Website',
                    'type' => 'url',
                    'required' => false,
                    'step' => 2,
                ],
                [
                    'name' => 'looking_for',
                    'label' => "I'm Looking For",
                    'type' => 'checkbox_group',
                    'required' => true,
                    'step' => 2,
                    'details_key' => 'services',
                    'options' => [
                        'Video Background removal',
                        'Rotoscoping Service',
                        'Music Video Editing',
                        'Video Masking',
                        'Story Boarding',
                        'Animation',
                        'Audio Enhancement',
                        'Noise reduction',
                        'Video Color Grading',
                        'Others',
                    ],
                ],
                [
                    'name' => 'instructions',
                    'label' => 'Your Instructions',
                    'type' => 'textarea',
                    'required' => true,
                    'step' => 2,
                ],
            ],
        ],
    ],
];
