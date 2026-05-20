@extends('layouts.app')
@section('title', $doc['name'])

@section('content')
    <div class="mb-6">
        <a href="{{ route('documents.create') }}" class="text-sm text-slate-500 hover:text-slate-900">← Document types</a>
        <div class="mt-2 flex items-center gap-2">
            <span class="text-2xl">{{ $doc['icon'] }}</span>
            <h1 class="text-xl font-bold text-slate-900">{{ $doc['name'] }}</h1>
        </div>
        <p class="text-sm text-slate-500">{{ $doc['tagline'] }}</p>
    </div>

    <form method="POST" action="{{ route('documents.store') }}"
          onsubmit="var b=this.querySelector('#draft-btn'); b.disabled=true; b.textContent='Drafting… this can take up to a minute';"
          class="rounded-xl border border-slate-200 bg-white p-6 space-y-5">
        @csrf
        <input type="hidden" name="doc_type" value="{{ $type }}">

        @foreach ($fields as $field)
            @php $name = 'intake.'.$field['key']; @endphp
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">
                    {{ $field['label'] }}
                    @unless ($field['required'] ?? false)
                        <span class="font-normal text-slate-400">· optional</span>
                    @endunless
                </label>

                @if (($field['type'] ?? 'text') === 'textarea')
                    <textarea name="intake[{{ $field['key'] }}]" rows="3"
                              placeholder="{{ $field['placeholder'] ?? '' }}"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">{{ old($name) }}</textarea>
                @elseif (($field['type'] ?? '') === 'select')
                    <select name="intake[{{ $field['key'] }}]"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
                        @foreach ($field['options'] as $option)
                            <option value="{{ $option }}" @selected(old($name) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                @elseif (($field['type'] ?? '') === 'date')
                    <input type="date" name="intake[{{ $field['key'] }}]" value="{{ old($name) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
                @else
                    <input type="text" name="intake[{{ $field['key'] }}]" value="{{ old($name) }}"
                           placeholder="{{ $field['placeholder'] ?? '' }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
                @endif

                @if (! empty($field['help']))
                    <p class="mt-1 text-xs text-slate-400">{{ $field['help'] }}</p>
                @endif
                @error($name)
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        @endforeach

        <div class="flex items-center justify-between gap-4 border-t border-slate-100 pt-4">
            <p class="text-xs text-slate-400">The AI drafts every clause, explains it, and runs a risk review.</p>
            <button id="draft-btn" type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                Draft with AI
            </button>
        </div>
    </form>
@endsection
