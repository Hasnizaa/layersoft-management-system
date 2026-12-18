<?php

namespace App\Services;

use App\Models\Memo;
use App\Models\User;
use App\Notifications\MemoPublishedNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MemoService
{
    public function __construct(
        private readonly NumberSequenceService $numberSequenceService,
        private readonly HtmlSanitizer $htmlSanitizer,
        private readonly UploadStorage $uploadStorage,
    ) {}

    /**
     * Paginate memos with search, category, and year filters sorted newest first.
     */
    public function paginateMemos(?string $search = null, ?string $category = null, ?int $year = null, int $perPage = 15): LengthAwarePaginator
    {
        $keyword = is_string($search) ? trim($search) : '';
        $categories = array_keys(config('memo.categories', []));

        return Memo::query()
            ->with('uploader')
            ->when($keyword !== '', function (Builder $query) use ($keyword): void {
                $query->where(function (Builder $subQuery) use ($keyword): void {
                    $subQuery->where('title', 'like', "%{$keyword}%")
                        ->orWhere('ref_no', 'like', "%{$keyword}%");
                });
            })
            ->when(
                is_string($category) && in_array($category, $categories, true),
                fn (Builder $query) => $query->where('category', $category)
            )
            ->when(
                $year !== null && $year > 0,
                fn (Builder $query) => $query->whereBetween('memo_date', [
                    sprintf('%04d-01-01', $year),
                    sprintf('%04d-12-31', $year),
                ])
            )
            ->orderByDesc('memo_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, int>
     */
    public function availableYears(): Collection
    {
        return Memo::query()
            ->orderByDesc('memo_date')
            ->pluck('memo_date')
            ->map(fn ($date): int => (int) $date->year)
            ->unique()
            ->values();
    }

    public function generateReference(?string $date = null): string
    {
        return $this->numberSequenceService->generate('MEMO', $date ?? now()->toDateString());
    }

    /**
     * Store an uploaded memo (existing flow).
     *
     * @param  array<string, mixed>  $data
     */
    public function createUploadedMemo(User $uploader, array $data, UploadedFile $file): Memo
    {
        $filePath = $this->uploadStorage->store($file, 'memos');

        $memo = Memo::create([
            'ref_no' => $data['ref_no'],
            'title' => $data['title'],
            'memo_date' => $data['memo_date'],
            'category' => $data['category'],
            'source' => Memo::SOURCE_UPLOADED,
            'description' => $data['description'] ?? null,
            'file_path' => $filePath,
            'uploaded_by' => $uploader->id,
        ]);

        $this->notifyPublished($memo, $uploader);

        return $memo;
    }

    /**
     * Create a system-composed memo and generate its PDF.
     *
     * @param  array<string, mixed>  $data
     */
    public function createComposedMemo(User $uploader, array $data): Memo
    {
        $data['source'] = Memo::SOURCE_CREATED;
        $data['body'] = $this->htmlSanitizer->sanitize($data['body'] ?? '');
        $data['uploaded_by'] = $uploader->id;
        $data['ref_no'] = $data['ref_no'] ?: $this->generateReference($data['memo_date'] ?? null);
        $data['file_path'] = null;

        $memo = Memo::create([
            'ref_no' => $data['ref_no'],
            'title' => $data['title'],
            'memo_date' => $data['memo_date'],
            'category' => $data['category'],
            'source' => Memo::SOURCE_CREATED,
            'description' => $data['description'] ?? null,
            'to' => $data['to'] ?? null,
            'from' => $data['from'] ?? null,
            'body' => $data['body'],
            'file_path' => null,
            'uploaded_by' => $uploader->id,
        ]);

        $memo->file_path = $this->generatePdf($memo);
        $memo->save();

        $memo = $memo->refresh();
        $this->notifyPublished($memo, $uploader);

        return $memo;
    }

    /**
     * Notify every active user with memo access, excluding the publisher.
     */
    private function notifyPublished(Memo $memo, User $uploader): void
    {
        $recipients = User::query()
            ->where('is_active', true)
            ->where('id', '!=', $uploader->id)
            ->where(function (Builder $query): void {
                $query->where('is_admin', true)
                    ->orWhereHas('modulePermissions', function (Builder $permission): void {
                        $permission->where('module', 'memo')->where('can_view', true);
                    });
            })
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new MemoPublishedNotification($memo));
        }
    }

    /**
     * Update a memo. Regenerates PDF for composed memos when content changes.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMemo(Memo $memo, array $data, ?UploadedFile $file = null): Memo
    {
        if ($memo->isCreated()) {
            $memo->fill([
                'ref_no' => $data['ref_no'],
                'title' => $data['title'],
                'memo_date' => $data['memo_date'],
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
                'to' => $data['to'] ?? null,
                'from' => $data['from'] ?? null,
                'body' => $this->htmlSanitizer->sanitize($data['body'] ?? ''),
            ]);
            $memo->save();

            $oldPath = $memo->file_path;
            $newPath = $this->generatePdf($memo->refresh());
            $memo->file_path = $newPath;
            $memo->save();

            if ($oldPath && $oldPath !== $newPath) {
                $this->uploadStorage->delete($oldPath);
            }

            return $memo->refresh();
        }

        $filePath = $memo->file_path;
        if ($file instanceof UploadedFile) {
            $this->uploadStorage->delete($filePath);
            $filePath = $this->uploadStorage->store($file, 'memos');
        }

        $memo->update([
            'ref_no' => $data['ref_no'],
            'title' => $data['title'],
            'memo_date' => $data['memo_date'],
            'category' => $data['category'],
            'description' => $data['description'] ?? null,
            'file_path' => $filePath,
        ]);

        return $memo->refresh();
    }

    public function generatePdf(Memo $memo): string
    {
        $filename = 'memos/'.Str::slug($memo->ref_no).'-'.Str::random(6).'.pdf';
        $pdf = Pdf::loadView('memos.pdf', [
            'memo' => $memo,
            'company' => config('company'),
        ])->setPaper('a4');

        try {
            $written = Storage::disk('local')->put($filename, $pdf->output());
        } catch (Throwable $exception) {
            Log::error('upload.memo_pdf_failed', ['path' => $filename, 'error' => $exception->getMessage()]);
            throw ValidationException::withMessages([
                'file' => __('uploads.storage_failed'),
            ]);
        }

        if ($written === false) {
            Log::error('upload.memo_pdf_failed', ['path' => $filename]);
            throw ValidationException::withMessages([
                'file' => __('uploads.storage_failed'),
            ]);
        }

        return $filename;
    }

    public function deleteMemo(Memo $memo): void
    {
        $this->uploadStorage->delete($memo->file_path);

        $memo->delete();
    }
}
