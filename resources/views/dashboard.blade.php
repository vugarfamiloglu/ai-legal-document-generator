@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Dashboard</h1>
            <p class="text-sm text-slate-500">{{ auth()->user()->company->name }}</p>
        </div>
        <a href="{{ route('documents.create') }}"
           class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            New document
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        @php
            $cards = [
                ['Documents', $stats['total'], 'slate'],
                ['Ready', $stats['ready'], 'emerald'],
                ['Drafts', $stats['drafts'], 'blue'],
                ['Failed', $stats['failed'], 'rose'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $color])
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-medium uppercase tracking-wide text-slate-400">{{ $label }}</div>
                <div class="mt-1 text-2xl font-bold text-{{ $color }}-600">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100">
            <h2 class="text-sm font-semibold text-slate-900">Recent documents</h2>
            <a href="{{ route('documents.index') }}" class="text-sm text-blue-600 hover:underline">View all →</a>
        </div>
        @forelse ($recent as $document)
            @php [$statLabel, $statColor] = $document->statusBadge(); @endphp
            <a href="{{ route('documents.show', $document) }}"
               class="flex items-center justify-between gap-4 px-4 py-3 border-b border-slate-50 last:border-0 hover:bg-slate-50">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="text-lg shrink-0">{{ $document->typeIcon() }}</span>
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-slate-900 truncate">{{ $document->documentTitle() }}</div>
                        <div class="text-xs text-slate-400">
                            {{ $document->typeName() }} · {{ $document->created_at->diffForHumans() }}
                        </div>
                    </div>
                </div>
                <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium bg-{{ $statColor }}-100 text-{{ $statColor }}-700">
                    {{ $statLabel }}
                </span>
            </a>
        @empty
            <div class="px-4 py-12 text-center">
                <p class="text-sm font-medium text-slate-900">No documents yet</p>
                <p class="mt-1 text-xs text-slate-500">
                    <a href="{{ route('documents.create') }}" class="text-blue-600 hover:underline">Draft your first document</a>
                    — pick a type, answer a short form, the AI writes it.
                </p>
            </div>
        @endforelse
    </div>
@endsection
