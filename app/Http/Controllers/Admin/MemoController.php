<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Memo\StoreMemoRequest;
use App\Http\Requests\Memo\UpdateMemoRequest;
use App\Models\Memo;
use App\Services\MemoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MemoController extends Controller
{
    public function __construct(
        private readonly MemoService $memoService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('create', Memo::class);

        $search = $request->string('search')->toString();
        $category = $request->string('category')->toString();
        $year = $request->filled('year') ? $request->integer('year') : null;

        return view('admin.memos.index', [
            'memos' => $this->memoService->paginateMemos($search, $category, $year),
            'categories' => config('memo.categories', []),
            'years' => $this->memoService->availableYears(),
            'search' => $search,
            'category' => $category,
            'year' => $year,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Memo::class);

        $mode = $request->string('mode', 'upload')->toString();
        if (! in_array($mode, ['upload', 'create'], true)) {
            $mode = 'upload';
        }

        return view('admin.memos.create', [
            'categories' => config('memo.categories', []),
            'mode' => $mode,
            'generatedRefNo' => $this->memoService->generateReference(),
        ]);
    }

    public function store(StoreMemoRequest $request): RedirectResponse
    {
        Gate::authorize('create', Memo::class);

        $data = $request->validated();
        $mode = $data['mode'] ?? 'upload';

        $memo = $mode === 'create'
            ? $this->memoService->createComposedMemo($request->user(), $data)
            : $this->memoService->createUploadedMemo($request->user(), $data, $request->file('file'));

        $message = $mode === 'create'
            ? __('memos.created_success', ['ref' => $memo->ref_no])
            : __('memos.uploaded_success', ['ref' => $memo->ref_no]);

        return redirect()
            ->route('memos.show', $memo)
            ->with('status', $message);
    }

    public function edit(Memo $memo): View
    {
        Gate::authorize('update', $memo);

        return view('admin.memos.edit', [
            'memo' => $memo,
            'categories' => config('memo.categories', []),
        ]);
    }

    public function update(UpdateMemoRequest $request, Memo $memo): RedirectResponse
    {
        Gate::authorize('update', $memo);

        $updated = $this->memoService->updateMemo(
            $memo,
            $request->validated(),
            $request->file('file')
        );

        return redirect()
            ->route('memos.show', $updated)
            ->with('status', __('memos.updated_success', ['ref' => $updated->ref_no]));
    }

    public function destroy(Memo $memo): RedirectResponse
    {
        Gate::authorize('delete', $memo);

        $this->memoService->deleteMemo($memo);

        return redirect()
            ->route('admin.memos.index')
            ->with('status', __('memos.deleted_success'));
    }
}
