<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateDocument;
use App\Models\Document;
use App\Support\DocumentCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DocumentController extends Controller
{
    /** Every document in the workspace, newest first. */
    public function index(): View
    {
        $documents = Document::with('user')->latest()->get();

        return view('documents.index', ['documents' => $documents]);
    }

    /** Step 1 — choose a document type from the catalog. */
    public function create(): View
    {
        return view('documents.create', ['catalog' => DocumentCatalog::all()]);
    }

    /** Step 2 — fill in the intake form for the chosen type. */
    public function build(string $type): View
    {
        abort_unless(DocumentCatalog::exists($type), 404);

        return view('documents.intake', [
            'type' => $type,
            'doc' => DocumentCatalog::find($type),
            'fields' => DocumentCatalog::fieldsFor($type),
        ]);
    }

    /** Step 3 — persist the intake and kick off AI drafting. */
    public function store(Request $request): RedirectResponse
    {
        $type = (string) $request->input('doc_type');
        abort_unless(DocumentCatalog::exists($type), 404);

        // Validation rules are derived straight from the catalog, so the form
        // and the rules can never drift apart.
        $rules = [];
        $attributes = [];
        foreach (DocumentCatalog::fieldsFor($type) as $field) {
            $key = 'intake.'.$field['key'];
            $rules[$key] = [
                ($field['required'] ?? false) ? 'required' : 'nullable',
                'string',
                'max:4000',
            ];
            $attributes[$key] = mb_strtolower((string) $field['label']);
        }

        $validated = $request->validate($rules, [], $attributes);

        $document = Document::create([
            'user_id' => Auth::id(),
            'doc_type' => $type,
            'title' => DocumentCatalog::name($type),
            'status' => Document::STATUS_DRAFT,
            'intake' => $validated['intake'] ?? [],
        ]);

        GenerateDocument::dispatch($document->id);

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Draft ready. Review it carefully — and have a lawyer check it before anyone signs.');
    }

    public function show(Document $document): View
    {
        return view('documents.show', ['document' => $document]);
    }

    public function regenerate(Document $document): RedirectResponse
    {
        GenerateDocument::dispatch($document->id);

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Document re-drafted from your original answers.');
    }

    public function destroy(Document $document): RedirectResponse
    {
        $document->delete();

        return redirect()
            ->route('documents.index')
            ->with('status', 'Document deleted.');
    }
}
