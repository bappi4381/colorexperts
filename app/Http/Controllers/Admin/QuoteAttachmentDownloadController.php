<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuoteAttachmentDownloadController extends Controller
{
    public function __invoke(QuoteRequest $quoteRequest, Media $media): StreamedResponse
    {
        Gate::authorize('view', $quoteRequest);

        abort_unless(
            $media->model_type === $quoteRequest->getMorphClass()
            && (int) $media->model_id === (int) $quoteRequest->id
            && $media->collection_name === 'attachments',
            404,
        );

        return response()->streamDownload(
            static function () use ($media): void {
                $stream = $media->stream();

                if (is_resource($stream)) {
                    fpassthru($stream);
                    fclose($stream);

                    return;
                }

                echo $media->get();
            },
            $media->file_name,
            [
                'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            ],
        );
    }
}
