<?php

namespace App\Services;

use App\Models\Division;
use App\Models\QuoteRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class QuoteUploadService
{
    private const CHUNK_SIZE_MARGIN_BYTES = 65536;

    public function diskRoot(): string
    {
        return storage_path('app/quote-uploads');
    }

    public function directoryFor(string $uuid): string
    {
        return $this->diskRoot().DIRECTORY_SEPARATOR.$uuid;
    }

    /**
     * @return array{uuid: string, filename: string, extension: string, size: int, max_file_mb: int, chunk_size_mb: int, total_chunks: int}
     */
    public function init(Division $division, string $filename, int $size): array
    {
        $this->assertDivisionAllowsQuotes($division);

        $extension = $this->extensionFromFilename($filename);
        $this->assertExtensionAllowed($extension);
        $this->assertFileSizeAllowed($division, $size);

        $chunkSizeMb = $this->chunkSizeMb();
        $uuid = (string) Str::uuid();
        $dir = $this->directoryFor($uuid);
        File::ensureDirectoryExists($dir);

        $meta = [
            'uuid' => $uuid,
            'filename' => $this->safeFilename($filename),
            'extension' => $extension,
            'size' => $size,
            'chunk_size_mb' => $chunkSizeMb,
            'total_chunks' => $this->expectedTotalChunks($size, $chunkSizeMb),
            'division_id' => $division->id,
            'division_slug' => $division->slug,
            'chunks_received' => [],
            'received_bytes' => 0,
            'created_at' => now()->toIso8601String(),
            'completed' => false,
        ];

        $this->writeMeta($uuid, $meta);

        return [
            'uuid' => $uuid,
            'filename' => $meta['filename'],
            'extension' => $extension,
            'size' => $size,
            'max_file_mb' => $this->maxFileMb($division),
            'chunk_size_mb' => $chunkSizeMb,
            'total_chunks' => $meta['total_chunks'],
        ];
    }

    public function appendChunk(
        string $uuid,
        int $chunkIndex,
        int $totalChunks,
        UploadedFile $chunk,
    ): array {
        return $this->withMetaLock($uuid, function (array $meta) use ($uuid, $chunkIndex, $totalChunks, $chunk): array {
            if ($meta['completed'] ?? false) {
                return $meta;
            }

            $chunkSizeMb = (int) ($meta['chunk_size_mb'] ?? $this->chunkSizeMb());
            $chunkSizeBytes = $chunkSizeMb * 1024 * 1024;
            $declaredSize = (int) ($meta['size'] ?? 0);
            $expectedTotalChunks = $this->expectedTotalChunks($declaredSize, $chunkSizeMb);

            if ($totalChunks !== $expectedTotalChunks) {
                throw new HttpException(422, 'Invalid total chunk count.');
            }

            if (isset($meta['total_chunks']) && (int) $meta['total_chunks'] !== $totalChunks) {
                throw new HttpException(422, 'Total chunk count does not match the upload session.');
            }

            if ($chunkIndex < 0 || $chunkIndex >= $totalChunks) {
                throw new HttpException(422, 'Invalid chunk index.');
            }

            $chunkBytes = (int) $chunk->getSize();
            $maxChunkBytes = $chunkSizeBytes + self::CHUNK_SIZE_MARGIN_BYTES;

            if ($chunkBytes <= 0 || $chunkBytes > $maxChunkBytes) {
                throw new HttpException(422, 'Chunk exceeds the maximum allowed size.');
            }

            $alreadyReceived = in_array($chunkIndex, $meta['chunks_received'] ?? [], true);
            $receivedBytes = (int) ($meta['received_bytes'] ?? 0);

            if (! $alreadyReceived) {
                $receivedBytes += $chunkBytes;

                if ($receivedBytes > $declaredSize) {
                    throw new HttpException(422, 'Upload exceeds the declared file size.');
                }
            }

            $dir = $this->directoryFor($uuid);
            $chunkPath = $dir.DIRECTORY_SEPARATOR.'chunk-'.$chunkIndex;
            File::put($chunkPath, File::get($chunk->getRealPath()));

            $received = collect($meta['chunks_received'] ?? [])
                ->push($chunkIndex)
                ->unique()
                ->sort()
                ->values()
                ->all();

            $meta['chunks_received'] = $received;
            $meta['total_chunks'] = $totalChunks;
            $meta['chunk_size_mb'] = $chunkSizeMb;
            $meta['received_bytes'] = $receivedBytes;

            if (count($received) === $totalChunks) {
                $this->assemble($uuid, $meta, $totalChunks);
                $meta['completed'] = true;
            }

            return $meta;
        });
    }

    /**
     * @param  list<string>  $uuids
     */
    public function attachCompletedUploads(QuoteRequest $quote, array $uuids): void
    {
        $division = $quote->division;
        $maxFiles = $this->maxFiles($division);

        if (count($uuids) > $maxFiles) {
            throw new InvalidArgumentException("A maximum of {$maxFiles} files is allowed.");
        }

        foreach ($uuids as $uuid) {
            if (! Str::isUuid($uuid)) {
                throw new InvalidArgumentException('Invalid upload id.');
            }

            $meta = $this->readMeta($uuid);

            if (! ($meta['completed'] ?? false)) {
                throw new InvalidArgumentException('Upload is incomplete: '.$uuid);
            }

            if ((int) ($meta['division_id'] ?? 0) !== (int) $quote->division_id) {
                throw new InvalidArgumentException('Upload does not belong to this division.');
            }

            $assembled = $this->assembledPath($uuid);

            if (! File::exists($assembled)) {
                throw new InvalidArgumentException('Assembled upload missing: '.$uuid);
            }

            $quote
                ->addMedia($assembled)
                ->usingFileName($meta['filename'] ?? basename($assembled))
                ->toMediaCollection('attachments');

            $this->forget($uuid);
        }
    }

    public function forget(string $uuid): void
    {
        $dir = $this->directoryFor($uuid);

        if (File::isDirectory($dir)) {
            File::deleteDirectory($dir);
        }
    }

    public function purgeOlderThanHours(int $hours = 24): int
    {
        $root = $this->diskRoot();

        if (! File::isDirectory($root)) {
            return 0;
        }

        $cutoff = now()->subHours($hours)->getTimestamp();
        $deleted = 0;

        foreach (File::directories($root) as $directory) {
            $mtime = File::lastModified($directory);

            if ($mtime !== false && $mtime < $cutoff) {
                File::deleteDirectory($directory);
                $deleted++;
            }
        }

        return $deleted;
    }

    public function assembledPath(string $uuid): string
    {
        return $this->directoryFor($uuid).DIRECTORY_SEPARATOR.'assembled';
    }

    public function maxFiles(Division $division): int
    {
        return (int) config('quote.divisions.'.$division->slug.'.max_files', 5);
    }

    public function maxFileMb(Division $division): int
    {
        return (int) config('quote.divisions.'.$division->slug.'.max_file_mb', 500);
    }

    public function chunkSizeMb(): int
    {
        return max(1, (int) config('quote.chunk_size_mb', 5));
    }

    /**
     * @return list<string>
     */
    public function allowedExtensions(): array
    {
        return array_map(
            static fn (string $ext): string => strtolower($ext),
            config('quote.allowed_extensions', []),
        );
    }

    public function assertExtensionAllowed(string $extension): void
    {
        if (! in_array(strtolower($extension), $this->allowedExtensions(), true)) {
            throw new HttpException(422, 'File extension is not allowed.');
        }
    }

    public function assertFileSizeAllowed(Division $division, int $size): void
    {
        $maxBytes = $this->maxFileMb($division) * 1024 * 1024;

        if ($size <= 0 || $size > $maxBytes) {
            throw new HttpException(422, 'File exceeds the maximum allowed size.');
        }
    }

    public function assertDivisionAllowsQuotes(Division $division): void
    {
        if (! $division->has_quote) {
            throw new HttpException(404, 'Quotes are not available for this division.');
        }
    }

    public function extensionFromFilename(string $filename): string
    {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    }

    public function safeFilename(string $filename): string
    {
        $basename = basename(str_replace(["\0", '/', '\\'], '', $filename));

        return $basename !== '' ? $basename : 'upload.bin';
    }

    public function expectedTotalChunks(int $size, ?int $chunkSizeMb = null): int
    {
        $chunkSizeBytes = max(1, ($chunkSizeMb ?? $this->chunkSizeMb()) * 1024 * 1024);

        return max(1, (int) ceil($size / $chunkSizeBytes));
    }

    /**
     * @template TReturn
     *
     * @param  callable(array<string, mixed>): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    private function withMetaLock(string $uuid, callable $callback): array
    {
        $dir = $this->directoryFor($uuid);
        File::ensureDirectoryExists($dir);

        $lockPath = $dir.DIRECTORY_SEPARATOR.'meta.lock';
        $lockHandle = fopen($lockPath, 'c+');

        if ($lockHandle === false) {
            throw new HttpException(500, 'Unable to lock upload session.');
        }

        try {
            if (! flock($lockHandle, LOCK_EX)) {
                throw new HttpException(500, 'Unable to lock upload session.');
            }

            $meta = $callback($this->readMeta($uuid));
            $this->writeMeta($uuid, $meta);

            return $meta;
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function assemble(string $uuid, array $meta, int $totalChunks): void
    {
        $dir = $this->directoryFor($uuid);
        $assembled = $this->assembledPath($uuid);
        $handle = fopen($assembled, 'wb');

        if ($handle === false) {
            throw new HttpException(500, 'Unable to assemble upload.');
        }

        try {
            for ($i = 0; $i < $totalChunks; $i++) {
                $chunkPath = $dir.DIRECTORY_SEPARATOR.'chunk-'.$i;

                if (! File::exists($chunkPath)) {
                    throw new HttpException(422, 'Missing chunk '.$i);
                }

                $chunkHandle = fopen($chunkPath, 'rb');

                if ($chunkHandle === false) {
                    throw new HttpException(500, 'Unable to read chunk '.$i);
                }

                stream_copy_to_stream($chunkHandle, $handle);
                fclose($chunkHandle);
            }
        } finally {
            fclose($handle);
        }

        $expected = (int) ($meta['size'] ?? 0);
        $actual = File::size($assembled);

        if ($expected > 0 && $actual !== $expected) {
            File::delete($assembled);
            throw new HttpException(422, 'Assembled file size mismatch.');
        }

        for ($i = 0; $i < $totalChunks; $i++) {
            File::delete($dir.DIRECTORY_SEPARATOR.'chunk-'.$i);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function readMeta(string $uuid): array
    {
        $path = $this->directoryFor($uuid).DIRECTORY_SEPARATOR.'meta.json';

        if (! File::exists($path)) {
            throw new HttpException(404, 'Upload session not found.');
        }

        /** @var array<string, mixed> $meta */
        $meta = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        return $meta;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function writeMeta(string $uuid, array $meta): void
    {
        File::put(
            $this->directoryFor($uuid).DIRECTORY_SEPARATOR.'meta.json',
            json_encode($meta, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
        );
    }
}
