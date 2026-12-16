<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Satu titik masuk untuk semua muat naik fail.
 *
 * Nama fail dijana sendiri dan kandungan ditulis melalui writeStream() daripada
 * getPathname() — getRealPath() tidak digunakan kerana ia boleh bernilai false
 * pada Windows (folder temporari tidak dapat di-resolve).
 */
class UploadStorage
{
    /** Sambungan yang dibenarkan sebagai nama fail janaan. */
    private const EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf',
        'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip',
    ];

    public function store(UploadedFile $file, string $directory, string $disk = 'local'): string
    {
        $source = $file->getPathname();
        if (! is_string($source) || $source === '') {
            $this->failUnreadable($file);
        }

        // @suppress amaran fopen() — kegagalan ditangani di bawah sebagai ValidationException.
        $stream = @fopen($source, 'rb');
        if (! is_resource($stream)) {
            $this->failUnreadable($file);
        }

        $path = trim(str_replace('\\', '/', $directory), '/')
            .'/'.Str::uuid()->toString().'.'.$this->extension($file);

        try {
            $written = Storage::disk($disk)->writeStream($path, $stream);
        } catch (Throwable $exception) {
            $this->logFailure('upload.store_failed', $path, $disk, $exception);
            throw ValidationException::withMessages([
                'file' => __('uploads.storage_failed'),
            ]);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if ($written === false) {
            $this->logFailure('upload.store_returned_false', $path, $disk);
            throw ValidationException::withMessages([
                'file' => __('uploads.storage_failed'),
            ]);
        }

        return $path;
    }

    /**
     * Padam fail lama melalui Storage. Kegagalan dilog supaya operasi utama
     * tidak berubah menjadi ralat 500.
     */
    public function delete(?string $path, string $disk = 'local'): void
    {
        if (! $path) {
            return;
        }

        try {
            Storage::disk($disk)->delete($path);
        } catch (Throwable $exception) {
            $this->logFailure('upload.delete_failed', $path, $disk, $exception);
        }
    }

    private function extension(UploadedFile $file): string
    {
        $client = strtolower(preg_replace('/[^a-z0-9]/i', '', $file->clientExtension()) ?: '');
        if (in_array($client, self::EXTENSIONS, true)) {
            return $client;
        }

        // guessExtension() bergantung pada finfo dan getPathname(); sesetengah
        // persekitaran Windows gagal di sini walaupun strim boleh dibaca.
        try {
            $guessed = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $file->guessExtension()) ?: '');
        } catch (Throwable) {
            $guessed = '';
        }

        return in_array($guessed, self::EXTENSIONS, true) ? $guessed : 'bin';
    }

    private function failUnreadable(UploadedFile $file): never
    {
        Log::warning('upload.unreadable_file', [
            'original_name' => $file->getClientOriginalName(),
        ]);

        throw ValidationException::withMessages([
            'file' => __('uploads.unreadable_file'),
        ]);
    }

    private function logFailure(string $event, string $path, string $disk, ?Throwable $exception = null): void
    {
        Log::error($event, [
            'path' => $path,
            'disk' => $disk,
            'error' => $exception?->getMessage(),
        ]);
    }
}
