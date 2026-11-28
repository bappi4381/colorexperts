<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;

class VideoEmbedBlock extends Block
{
    public function type(): string
    {
        return 'video_embed';
    }

    public function label(): string
    {
        return 'Video embed';
    }

    public function icon(): string
    {
        return 'heroicon-o-play-circle';
    }

    public function description(): string
    {
        return 'Embed a YouTube, Vimeo, or MP4 video.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'url' => '',
            'poster' => null,
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('url')
                ->label('Video URL')
                ->url()
                ->required()
                ->helperText('Paste a YouTube, Vimeo, or direct MP4 link.'),
            FileUpload::make('poster')
                ->label('Poster image')
                ->image()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->helperText('Optional thumbnail shown before play.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.video-embed';
    }
}
