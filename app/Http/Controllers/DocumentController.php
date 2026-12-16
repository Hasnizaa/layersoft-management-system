<?php

namespace App\Http\Controllers;

use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Http\Requests\Document\VoidDocumentRequest;
use App\Models\Customer;
use App\Models\Document;
use App\Services\DocumentExportService;
use App\Services\DocumentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly DocumentService $documentService,
        private readonly DocumentExportService $exportService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Document::class);

        $user = $request->user();
        $activeType = strtoupper((string) $request->query('type', 'ALL'));
        if (! in_array($activeType, array_merge(['ALL'], Document::TYPES), true)) {
            $activeType = 'ALL';
        }

        $search = trim((string) $request->query('search', ''));
        $year = $request->query('year');
        $status = (string) $request->query('status', '');
        $showAllRevisions = $request->boolean('all_revisions');

        $baseQuery = Document::query()
            ->when(! $user->is_admin, fn ($q) => $q->where('created_by', $user->id));

        $documents = (clone $baseQuery)
            ->with(['customer', 'creator'])
            ->when($activeType !== 'ALL', fn ($q) => $q->where('doc_type', $activeType))
            ->when(! $showAllRevisions, fn ($q) => $q->where('is_latest', true))
            ->when($status !== '' && in_array($status, Document::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($year !== null && $year !== '' && is_numeric($year), fn ($q) => $q->whereYear('doc_date', (int) $year))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('base_number', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")
                        ->orWhere('reference_no', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('doc_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $years = (clone $baseQuery)
            ->select('doc_date')
            ->get()
            ->map(fn (Document $doc): int => $doc->doc_date->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('documents.index', [
            'documents' => $documents,
            'activeType' => $activeType,
            'search' => $search,
            'selectedYear' => $year,
            'selectedStatus' => $status,
            'showAllRevisions' => $showAllRevisions,
            'years' => $years,
            'currency' => config('documents.currency', 'RM'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Document::class);

        $docType = strtoupper((string) $request->query('type', Document::TYPE_QUO));
        if (! in_array($docType, Document::TYPES, true)) {
            $docType = Document::TYPE_QUO;
        }

        $customers = Customer::query()->orderBy('name')->get();

        return view('documents.create', [
            'docType' => $docType,
            'customers' => $customers,
            'defaultTaxRate' => config('documents.default_tax_rate', 0.00),
            'defaultNotes' => config('documents.default_notes', ''),
            'defaultTerms' => config("documents.default_terms.{$docType}", ''),
            'defaultTermsByType' => config('documents.default_terms', []),
            'currency' => config('documents.currency', 'RM'),
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $document = $this->documentService->create($request->user(), $request->validated());

        return redirect()
            ->route('documents.show', $document)
            ->with('status', __('documents.created', ['number' => $document->full_number]));
    }

    public function show(Document $document): View
    {
        $this->authorize('view', $document);

        $document->load(['customer', 'items', 'creator', 'voider']);

        $revisions = Document::query()
            ->where('doc_type', $document->doc_type)
            ->where('base_number', $document->base_number)
            ->orderByDesc('revision')
            ->get();

        return view('documents.show', [
            'document' => $document,
            'revisions' => $revisions,
            'company' => config('company'),
            'currency' => config('documents.currency', 'RM'),
        ]);
    }

    public function edit(Document $document): View
    {
        $this->authorize('update', $document);

        $document->load('items');
        $customers = Customer::query()->orderBy('name')->get();

        return view('documents.edit', [
            'document' => $document,
            'customers' => $customers,
            'currency' => config('documents.currency', 'RM'),
        ]);
    }

    public function update(UpdateDocumentRequest $request, Document $document): RedirectResponse
    {
        $document = $this->documentService->update($document, $request->validated());

        return redirect()
            ->route('documents.show', $document)
            ->with('status', __('documents.updated', ['number' => $document->full_number]));
    }

    public function issue(Document $document): RedirectResponse
    {
        $this->authorize('issue', $document);

        $document = $this->documentService->issue($document);

        return redirect()
            ->route('documents.show', $document)
            ->with('status', __('documents.issued', ['number' => $document->full_number]));
    }

    public function revise(Document $document): RedirectResponse
    {
        $this->authorize('revise', $document);

        $revised = $this->documentService->revise($document);

        return redirect()
            ->route('documents.edit', $revised)
            ->with('status', __('documents.revised', ['number' => $revised->full_number]));
    }

    public function void(VoidDocumentRequest $request, Document $document): RedirectResponse
    {
        $document = $this->documentService->void(
            $document,
            $request->user(),
            (string) $request->validated('void_reason'),
        );

        return redirect()
            ->route('documents.show', $document)
            ->with('status', __('documents.voided', ['number' => $document->full_number]));
    }

    public function downloadPdf(Document $document): Response
    {
        $this->authorize('view', $document);

        $pdf = $this->exportService->generatePdf($document);
        $filename = $this->exportService->filename($document, 'pdf');

        return $pdf->download($filename);
    }

    public function downloadDocx(Document $document): BinaryFileResponse
    {
        $this->authorize('view', $document);

        $path = $this->exportService->generateDocxPath($document);
        $filename = $this->exportService->filename($document, 'docx');

        return response()
            ->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])
            ->deleteFileAfterSend(true);
    }
}
