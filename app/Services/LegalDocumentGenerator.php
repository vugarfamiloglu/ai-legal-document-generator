<?php

namespace App\Services;

use App\Models\Document;
use App\Support\DocumentCatalog;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Drafts a legal document with Claude.
 *
 * The model is forced (tool_use) to fill the `submit_document` schema, so the
 * app always receives structured clauses — not a wall of prose. Two parts of
 * that schema are what make this more than a mail-merge template:
 *
 *   • every clause carries a `plain_english` explanation, and
 *   • the model must return a `risk_flags` review of weak, one-sided or
 *     missing terms in the draft it just produced.
 *
 * The system prompt is deliberately strict: produce a clear DRAFT, never claim
 * to give legal advice, and never invent specific statute numbers or case law.
 */
class LegalDocumentGenerator
{
    private string $key;
    private string $model;
    private string $baseUrl;
    private string $version;

    public function __construct()
    {
        $this->key = (string) config('services.anthropic.key');
        $this->model = (string) config('services.anthropic.model');
        $this->baseUrl = rtrim((string) config('services.anthropic.base_url'), '/');
        $this->version = (string) config('services.anthropic.version');
    }

    public function configured(): bool
    {
        return $this->key !== '';
    }

    /**
     * @return array{
     *   document_title:string, summary:string,
     *   clauses:array, risk_flags:array, assumptions:array
     * }
     */
    public function generate(Document $document): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('ANTHROPIC_API_KEY is not configured. Add it to your .env file.');
        }

        $response = Http::withHeaders([
            'x-api-key' => $this->key,
            'anthropic-version' => $this->version,
        ])
            ->timeout(180)
            ->acceptJson()
            ->post($this->baseUrl.'/v1/messages', [
                'model' => $this->model,
                'max_tokens' => 4096,
                'system' => $this->systemPrompt(),
                'tools' => [$this->tool()],
                'tool_choice' => ['type' => 'tool', 'name' => 'submit_document'],
                'messages' => [
                    ['role' => 'user', 'content' => $this->userPrompt($document)],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Anthropic request failed: '.$response->status().' '.$response->body()
            );
        }

        foreach ($response->json('content', []) as $block) {
            if (($block['type'] ?? null) === 'tool_use' && ($block['name'] ?? null) === 'submit_document') {
                return $this->normalise($block['input'] ?? []);
            }
        }

        throw new RuntimeException('Claude did not return a submit_document tool call.');
    }

    private function systemPrompt(): string
    {
        return implode(PHP_EOL, [
            'You are a legal drafting assistant that produces clear, well-structured DRAFT documents for review.',
            'You will call the `submit_document` tool exactly once. Do not write any prose outside the tool call.',
            '',
            '── HOW TO DRAFT ──',
            ' • Write in plain, modern legal English. Avoid archaic words ("hereinafter", "witnesseth") where a',
            '   clearer word works just as well.',
            ' • Break the document into numbered clauses, each with a short heading (e.g. "1. Definitions").',
            ' • Identify and define the parties once, then use the defined terms consistently throughout.',
            ' • Use ONLY the facts the user supplied. Where a needed detail is missing, insert a clearly marked',
            '   placeholder such as [INSERT NOTICE PERIOD] — never silently invent it — and list every such gap',
            '   under `assumptions`.',
            ' • Fit the document to the stated governing law in tone and structure, but do NOT cite specific statute',
            '   numbers, section codes, or case names — you may misremember them. Speak in general legal terms.',
            '',
            '── PLAIN-ENGLISH EXPLANATIONS ──',
            ' For every clause, also write `plain_english`: one or two sentences explaining what that clause means',
            ' for the parties, written for a non-lawyer. This is the most useful part of the output — make it',
            ' genuinely clear, not a restatement of the legal text.',
            '',
            '── RISK REVIEW (risk_flags) ──',
            ' After drafting, re-read your own draft critically, the way a cautious lawyer reviewing it would.',
            ' Flag clauses that are one-sided, ambiguous, unusually aggressive, or missing entirely (for example:',
            ' no liability cap, no termination clause, an indemnity that runs only one way, an unbounded',
            ' confidentiality term). For each flag give: severity (high | medium | low), a short title, the detail',
            ' of the issue, and a concrete recommendation. An honest review of 2-6 items is far more useful than',
            ' claiming the draft is perfect. Only return an empty list if the draft is genuinely sound.',
            '',
            '── BOUNDARIES ──',
            ' • This is a drafting aid, NOT legal advice, and you are NOT the user\'s lawyer. Never write "I advise".',
            ' • Do not promise that the document is enforceable, valid, or compliant in any jurisdiction.',
            ' • The application shows the user a prominent "have a qualified lawyer review this" notice — draft in a',
            '   way that is consistent with that and surface uncertainty honestly in the risk review.',
        ]);
    }

    private function userPrompt(Document $document): string
    {
        $type = (string) $document->doc_type;
        $intake = $document->intake ?? [];

        $lines = [
            '── DOCUMENT TO DRAFT ──',
            'Type: '.DocumentCatalog::name($type),
            '',
            'The user supplied the following details. Each field label is shown so you understand the value:',
            '',
        ];

        foreach (DocumentCatalog::fieldsFor($type) as $field) {
            $value = trim((string) ($intake[$field['key']] ?? ''));
            $lines[] = '• '.$field['label'].': '.($value !== '' ? $value : '(not provided)');
        }

        $lines[] = '';
        $lines[] = 'Draft this document now by calling submit_document.';

        return implode(PHP_EOL, $lines);
    }

    private function tool(): array
    {
        return [
            'name' => 'submit_document',
            'description' => 'Submit the drafted legal document: clause by clause, with a plain-English explanation per clause and a risk review.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'document_title' => [
                        'type' => 'string',
                        'description' => 'The title of the document, e.g. "Mutual Non-Disclosure Agreement".',
                    ],
                    'summary' => [
                        'type' => 'string',
                        'description' => '2-3 plain-English sentences: what this document does and who it protects.',
                    ],
                    'clauses' => [
                        'type' => 'array',
                        'description' => 'The body of the document, in order.',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'heading' => ['type' => 'string', 'description' => 'Clause heading, e.g. "1. Definitions".'],
                                'text' => ['type' => 'string', 'description' => 'The full legal text of the clause.'],
                                'plain_english' => ['type' => 'string', 'description' => '1-2 sentence plain-English explanation of the clause for a non-lawyer.'],
                            ],
                            'required' => ['heading', 'text', 'plain_english'],
                        ],
                    ],
                    'risk_flags' => [
                        'type' => 'array',
                        'description' => 'A cautious review of weak, one-sided, ambiguous or missing terms in the draft above.',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'severity' => ['type' => 'string', 'enum' => ['high', 'medium', 'low']],
                                'title' => ['type' => 'string', 'description' => 'Short label for the issue.'],
                                'detail' => ['type' => 'string', 'description' => 'What the issue is and why it matters.'],
                                'recommendation' => ['type' => 'string', 'description' => 'A concrete suggestion to fix or check it.'],
                            ],
                            'required' => ['severity', 'title', 'detail', 'recommendation'],
                        ],
                    ],
                    'assumptions' => [
                        'type' => 'array',
                        'description' => 'Details the user did not provide that were left as a placeholder or assumed.',
                        'items' => ['type' => 'string'],
                    ],
                ],
                'required' => ['document_title', 'summary', 'clauses', 'risk_flags', 'assumptions'],
            ],
        ];
    }

    /**
     * @return array{
     *   document_title:string, summary:string,
     *   clauses:array, risk_flags:array, assumptions:array
     * }
     */
    private function normalise(array $input): array
    {
        return [
            'document_title' => trim((string) ($input['document_title'] ?? '')) ?: 'Untitled Document',
            'summary' => trim((string) ($input['summary'] ?? '')),
            'clauses' => array_values(array_filter(
                $input['clauses'] ?? [],
                fn ($clause) => is_array($clause) && ! empty($clause['text']),
            )),
            'risk_flags' => array_values(array_filter(
                $input['risk_flags'] ?? [],
                fn ($flag) => is_array($flag) && ! empty($flag['title']),
            )),
            'assumptions' => array_values(array_filter(
                array_map(fn ($a) => trim((string) $a), $input['assumptions'] ?? []),
                fn ($a) => $a !== '',
            )),
        ];
    }
}
