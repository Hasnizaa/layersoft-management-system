<?php

namespace App\Http\Controllers;

use App\Models\Memo;
use App\Services\MemoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemoController extends Controller
{
    public function __construct(
        private readonly MemoService $memoService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Memo::class);

        $search = $request->string('search')->toString();
        $category = $request->string('category')->toString();
        $year = $request->filled('year') ? $request->integer('year') : null;

        return view('memos.index', [
            'memos' => $this->memoService->paginateMemos($search, $category, $year),
            'categories' => config('memo.categories', []),
            'years' => $this->memoService->availableYears(),
            'search' => $search,
            'category' => $category,
            'year' => $year,
        ]);
    }

    public function show(Memo $memo): View
    {
        Gate::authorize('view', $memo);
        $memo->load('uploader');

        return view('memos.show', [
            'memo' => $memo,
        ]);
    }

    public function download(Memo $memo): StreamedResponse
    {
        Gate::authorize('view', $memo);

        abort_unless(
            $memo->file_path && Storage::disk('local')->exists($memo->file_path),
            404
        );

        $extension = pathinfo($memo->file_path, PATHINFO_EXTENSION);
        $filename = Str::slug($memo->ref_no.'-'.$memo->title).($extension ? '.'.$extension : '');

        return Storage::disk('local')->download($memo->file_path, $filename);
    }

    public function preview(Memo $memo): BinaryFileResponse
    {
        Gate::authorize('view', $memo);

        abort_unless(
            $memo->isPdf() && $memo->file_path && Storage::disk('local')->exists($memo->file_path),
            404
        );

        return response()->file(Storage::disk('local')->path($memo->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.Str::slug($memo->ref_no).'.pdf"',
        ]);
    }
}
