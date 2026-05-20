@extends('layouts.app')
@section('title', $document->documentTitle())

@section('content')
    <style>@media print{header,.no-print{display:none!important}main{max-width:100%!important;padding:0!important}}</style>

    {{-- Action bar --}}
    <div class="mb-4 flex items-center justify-between gap-4 no-print">
        <a href="{{ route('documents.index') }}" class="text-sm text-slate-500 hover:text-slate-900">← All documents</a>
        <div class="flex flex-wrap items-center justify-end gap-2">
            @if ($document->isGenerated())
                <button type="button" onclick="window.print()"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                    Print / PDF
                </button>
                <button type="button"
                        onclick="navigator.clipboard.writeText(document.getElementById('doc-source').value).then(()=>{this.textContent='Copied ✓'})"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                    Copy text
                </button>
            @endif
            <form method="POST" action="{{ route('documents.regenerate', $document) }}">
                @csrf
                <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                    {{ $document->isGenerated() ? 'Re-draft' : 'Draft with AI' }}
                </button>
            </form>
            <form method="POST" action="{{ route('documents.destroy', $document) }}"
                  onsubmit="return confirm('Delete this document?')">
                @csrf @method('DELETE')
                <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">
                    Delete
                </button>
            </form>
        </div>
    </div>

    {{-- Title --}}
    <div class="mb-6 flex items-center gap-3 no-print">
        <span class="text-2xl">{{ $document->typeIcon() }}</span>
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ $document->documentTitle() }}</h1>
            <p class="text-sm text-slate-500">{{ $document->typeName() }} · created {{ $document->created_at->diffForHumans() }}</p>
        </div>
    </div>

    @if ($document->isFailed())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-800">
            <strong>Drafting failed.</strong>
            <p class="mt-1">{{ $document->generation_error }}</p>
            <p class="mt-2 text-xs">
                Check your <code>ANTHROPIC_API_KEY</code> in <code>.env</code>, then use “Draft with AI” above to try again.
            </p>
        </div>
    @elseif (! $document->isGenerated())
        <div class="rounded-xl border border-slate-200 bg-white p-12 text-center">
            <p class="text-sm font-medium text-slate-900">Not drafted yet</p>
            <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                Your answers are saved, but the AI has not drafted this document yet. Use the
                “Draft with AI” button above — drafting takes up to a minute.
            </p>
        </div>
    @else
        <div class="grid lg:grid-cols-[1fr_320px] gap-6 items-start">
            {{-- ── The document ── --}}
            <article class="rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-100 px-6 py-5">
                    <h2 class="text-lg font-bold text-slate-900">{{ $document->documentTitle() }}</h2>
                    @if ($document->summary())
                        <p class="mt-1.5 text-sm text-slate-500 no-print">{{ $document->summary() }}</p>
                    @endif
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($document->clauses() as $clause)
                        <section class="px-6 py-5">
                            <h3 class="text-sm font-bold text-slate-900">{{ $clause['heading'] ?? '' }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-700 whitespace-pre-line">{{ $clause['text'] ?? '' }}</p>
                            @if (! empty($clause['plain_english']))
                                <div class="mt-3 flex gap-2 rounded-lg border border-blue-100 bg-blue-50 px-3 py-2 no-print">
                                    <span class="mt-0.5 shrink-0 text-[10px] font-bold uppercase tracking-wide text-blue-600">In plain English</span>
                                    <p class="text-xs leading-relaxed text-slate-600">{{ $clause['plain_english'] }}</p>
                                </div>
                            @endif
                        </section>
                    @empty
                        <div class="px-6 py-8 text-sm text-slate-400">The draft contains no clauses. Try re-drafting.</div>
                    @endforelse
                </div>
            </article>

            {{-- ── Review sidebar ── --}}
            <aside class="space-y-4 no-print">
                {{-- Disclaimer — the responsible-AI guardrail --}}
                <div class="rounded-xl border-2 border-amber-300 bg-amber-50 p-4">
                    <h2 class="mb-1 text-sm font-bold text-amber-900">⚠ A draft, not legal advice</h2>
                    <p class="text-xs leading-relaxed text-amber-800/90">
                        This document was generated by AI from the answers you entered. It has not been
                        reviewed by a lawyer and may be incomplete or invalid in your jurisdiction. Have a
                        qualified legal professional review it before anyone relies on it or signs.
                    </p>
                </div>

                {{-- AI risk review --}}
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    @php [$riskLabel, $riskColor] = $document->riskLevel(); @endphp
                    <div class="mb-1 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900">AI risk review</h2>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold bg-{{ $riskColor }}-100 text-{{ $riskColor }}-700">
                            {{ $riskLabel }}
                        </span>
                    </div>
                    <p class="mb-3 text-xs text-slate-500">The AI re-read its own draft and flagged the points below.</p>
                    @forelse ($document->riskFlags() as $flag)
                        @php
                            $severity = $flag['severity'] ?? 'low';
                            $sevColor = match ($severity) {
                                'high' => 'rose', 'medium' => 'amber', default => 'sky',
                            };
                        @endphp
                        <div class="mb-2 rounded-lg border border-{{ $sevColor }}-200 bg-{{ $sevColor }}-50 p-2.5 last:mb-0">
                            <div class="flex items-center gap-1.5">
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase bg-{{ $sevColor }}-200 text-{{ $sevColor }}-800">
                                    {{ $severity }}
                                </span>
                                <span class="text-xs font-semibold text-slate-800">{{ $flag['title'] ?? '' }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-600">{{ $flag['detail'] ?? '' }}</p>
                            <p class="mt-1 text-[11px] italic text-slate-500">→ {{ $flag['recommendation'] ?? '' }}</p>
                        </div>
                    @empty
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                            ✓ No weak or one-sided clauses were flagged.
                        </div>
                    @endforelse
                </div>

                {{-- Placeholders / assumptions --}}
                @if (count($document->assumptions()))
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Placeholders &amp; assumptions</h3>
                        <ul class="space-y-1.5">
                            @foreach ($document->assumptions() as $assumption)
                                <li class="flex gap-2 text-xs text-slate-600">
                                    <span class="text-slate-300">▪</span><span>{{ $assumption }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-[11px] text-slate-400">Fill these in before the document is used.</p>
                    </div>
                @endif

                {{-- Intake answers --}}
                <details class="rounded-xl border border-slate-200 bg-white p-4">
                    <summary class="cursor-pointer text-xs font-semibold uppercase tracking-wide text-slate-400">
                        Your intake answers
                    </summary>
                    <dl class="mt-3 space-y-2">
                        @foreach (\App\Support\DocumentCatalog::fieldsFor($document->doc_type) as $field)
                            @php $value = trim((string) ($document->intake[$field['key']] ?? '')); @endphp
                            <div>
                                <dt class="text-[11px] font-medium text-slate-400">{{ $field['label'] }}</dt>
                                <dd class="text-xs text-slate-700">{{ $value !== '' ? $value : '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </details>
            </aside>
        </div>

        {{-- Hidden plain-text source for the "Copy text" button --}}
        <textarea id="doc-source" class="hidden" aria-hidden="true">{{ $document->documentTitle() }}
@foreach ($document->clauses() as $clause)
{{ $clause['heading'] ?? '' }}
{{ $clause['text'] ?? '' }}
@endforeach
------------------------------------------------------------
Generated by AI. This is not legal advice — have a qualified lawyer review it before signing.</textarea>
    @endif
@endsection
