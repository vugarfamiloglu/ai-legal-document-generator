@extends('layouts.app')
@section('title', 'Documents')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Documents</h1>
            <p class="text-sm text-slate-500">{{ $documents->count() }} document(s) in this workspace</p>
        </div>
        <a href="{{ route('documents.create') }}"
           class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            New document
        </a>
    </div>

    @if ($documents->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-12 text-center">
            <div class="text-3xl font-serif text-slate-300">§</div>
            <p class="mt-2 text-sm font-medium text-slate-900">No documents yet</p>
            <p class="mt-1 text-xs text-slate-500">Pick a document type and the AI drafts it for you.</p>
            <a href="{{ route('documents.create') }}"
               class="mt-4 inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Draft a document
            </a>
        </div>
    @else
        <div class="rounded-xl border border-slate-200 bg-white divide-y divide-slate-100">
            @foreach ($documents as $document)
                @php [$statLabel, $statColor] = $document->statusBadge(); @endphp
                <a href="{{ route('documents.show', $document) }}"
                   class="flex items-center justify-between gap-4 px-4 py-3 hover:bg-slate-50">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="text-xl shrink-0">{{ $document->typeIcon() }}</span>
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-slate-900 truncate">{{ $document->documentTitle() }}</div>
                            <div class="text-xs text-slate-400">
                                {{ $document->typeName() }} · {{ $document->created_at->format('j M Y') }}
                                @if ($document->user) · {{ $document->user->name }} @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($document->isGenerated() && count($document->riskFlags()))
                            @php [$riskLabel, $riskColor] = $document->riskLevel(); @endphp
                            <span class="hidden sm:inline rounded-full px-2 py-0.5 text-xs font-medium bg-{{ $riskColor }}-100 text-{{ $riskColor }}-700">
                                {{ $riskLabel }}
                            </span>
                        @endif
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium bg-{{ $statColor }}-100 text-{{ $statColor }}-700">
                            {{ $statLabel }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
@endsection
