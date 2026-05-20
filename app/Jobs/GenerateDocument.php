<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\LegalDocumentGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Draft one legal document with the AI.
 *
 * With QUEUE_CONNECTION=sync (the demo default) this runs inline during the
 * request, so the document is ready by the time the page reloads. In
 * production set QUEUE_CONNECTION=database and run a worker so a slow model
 * call never blocks the browser.
 *
 * Failures are recorded on the Document itself (status = failed, plus the
 * error message) rather than re-thrown — the UI surfaces them and offers a
 * "Re-draft" button, so the user is never left staring at a 500 page.
 */
class GenerateDocument implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 200;

    public function __construct(public int $documentId)
    {
    }

    public function handle(LegalDocumentGenerator $generator): void
    {
        // Jobs run with no auth context — bypass the tenant scope.
        $document = Document::withoutCompanyScope()->find($this->documentId);

        if (! $document) {
            return;
        }

        $document->update([
            'status' => Document::STATUS_GENERATING,
            'generation_error' => null,
        ]);

        try {
            $result = $generator->generate($document);

            $document->update([
                'status' => Document::STATUS_GENERATED,
                'title' => $result['document_title'] ?: $document->title,
                'generation' => $result,
                'generated_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('GenerateDocument failed', [
                'document_id' => $this->documentId,
                'error' => $e->getMessage(),
            ]);

            $document->update([
                'status' => Document::STATUS_FAILED,
                'generation_error' => $e->getMessage(),
            ]);
        }
    }
}
