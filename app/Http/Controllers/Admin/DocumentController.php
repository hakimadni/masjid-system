<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Mosque;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Response;
use Inertia\Inertia;

class DocumentController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    private function resolveMosqueId(Request $request): int
    {
        return (int) ($request->user()?->mosque_id ?: Mosque::query()->where('is_active', true)->value('id'));
    }

    public function index(Request $request): Response
    {
        $mosqueId = $this->resolveMosqueId($request);

        $query = Document::query()
            ->where('mosque_id', $mosqueId)
            ->with('creator:id,name')
            ->latest();

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $query->search($request->string('search')->toString());
        }

        $documents = $query->paginate(20)->withQueryString();

        return Inertia::render('Admin/Documents/Index', [
            'documents' => $documents,
            'filters' => $request->only(['category', 'status', 'search']),
            'categories' => Document::query()
                ->where('mosque_id', $mosqueId)
                ->distinct()
                ->pluck('category'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'document_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,txt,csv', 'max:10240'],
            'status' => ['required', 'in:draft,published,archived'],
        ]);

        unset($validated['file']);
        $mosqueId = $this->resolveMosqueId($request);

        $fileData = [];
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileData = [
                'file_path' => $file->store('documents', 'public'),
                'file_name' => $file->getClientOriginalName(),
                'file_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ];
        }

        $document = Document::query()->create([
            'mosque_id' => $mosqueId,
            'created_by' => $request->user()->id,
            ...$validated,
            ...$fileData,
        ]);

        $this->auditLogService->log('document.created', $document, null, $document->toArray());

        return back()->with('success', 'Dokumen berhasil disimpan.');
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->mosque_id === $this->resolveMosqueId($request), 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'document_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,txt,csv', 'max:10240'],
            'status' => ['required', 'in:draft,published,archived'],
        ]);

        unset($validated['file']);
        $before = $document->toArray();

        $fileData = [];
        if ($request->hasFile('file')) {
            if ($document->file_path) {
                Storage::disk('public')->delete($document->file_path);
            }
            $file = $request->file('file');
            $fileData = [
                'file_path' => $file->store('documents', 'public'),
                'file_name' => $file->getClientOriginalName(),
                'file_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ];
        }

        $document->update([
            ...$validated,
            ...$fileData,
        ]);

        $this->auditLogService->log('document.updated', $document, $before, $document->fresh()?->toArray());

        return back()->with('success', 'Dokumen berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->mosque_id === $this->resolveMosqueId($request), 404);

        $validated = $request->validate([
            'status' => ['required', 'in:draft,published,archived'],
        ]);

        $before = $document->toArray();
        $document->update(['status' => $validated['status']]);

        $this->auditLogService->log('document.status-updated', $document, $before, $document->fresh()?->toArray());

        return back()->with('success', 'Status dokumen berhasil diperbarui.');
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->mosque_id === $this->resolveMosqueId($request), 404);

        $before = $document->toArray();
        if ($document->file_path) {
            Storage::disk('public')->delete($document->file_path);
        }
        $document->delete();

        $this->auditLogService->log('document.deleted', $document, $before, null);

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }

    public function show(Request $request, Document $document): Response
    {
        abort_unless($document->mosque_id === $this->resolveMosqueId($request), 404);

        return Inertia::render('Admin/Documents/Show', [
            'document' => [
                'id' => $document->id,
                'title' => $document->title,
                'category' => $document->category,
                'document_number' => $document->document_number,
                'document_date' => $document->document_date,
                'description' => $document->description,
                'file_path' => $document->file_path ? Storage::url($document->file_path) : null,
                'file_name' => $document->file_name,
                'file_size' => $document->file_size,
                'status' => $document->status,
                'creator' => $document->creator ? ['name' => $document->creator->name] : null,
            ],
        ]);
    }

    public function download(Request $request, Document $document): \Symfony\Component\HttpFoundation\StreamedResponse|RedirectResponse
    {
        abort_unless($document->mosque_id === $this->resolveMosqueId($request), 404);

        if (! $document->file_path) {
            return back()->with('error', 'File tidak ditemukan.');
        }

        $safeName = preg_replace('/[^\w.\-\s]/', '_', basename((string) ($document->file_name ?: $document->file_path))) ?: 'dokumen';

        if (Storage::disk('public')->exists($document->file_path)) {
            return Storage::disk('public')->download($document->file_path, $safeName);
        }

        if (Storage::disk('local')->exists($document->file_path)) {
            return Storage::disk('local')->download($document->file_path, $safeName);
        }

        return back()->with('error', 'File tidak ditemukan.');
    }
}