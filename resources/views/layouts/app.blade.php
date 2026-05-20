<!doctype html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body{font-family:Inter,system-ui,sans-serif}</style>
</head>
<body class="h-full bg-slate-100 text-slate-800">
<div class="min-h-full">
    <header class="bg-white border-b border-slate-200">
        <div class="mx-auto max-w-6xl px-4 flex items-center justify-between h-14">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-slate-900">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-blue-600 text-white text-base font-serif">§</span>
                Legal Drafts
            </a>
            <nav class="flex items-center gap-1 text-sm">
                @php $route = request()->route()?->getName(); @endphp
                <a href="{{ route('dashboard') }}"
                   class="px-3 py-1.5 rounded-md {{ $route === 'dashboard' ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-500 hover:text-slate-900' }}">Dashboard</a>
                <a href="{{ route('documents.index') }}"
                   class="px-3 py-1.5 rounded-md {{ str_starts_with((string) $route, 'documents') ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-500 hover:text-slate-900' }}">Documents</a>
                <div class="ml-3 flex items-center gap-2 pl-3 border-l border-slate-200">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-200 text-xs font-semibold">
                        {{ auth()->user()->initials() }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="text-slate-500 hover:text-rose-600 text-sm">Sign out</button>
                    </form>
                </div>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm text-rose-800">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
