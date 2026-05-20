<!doctype html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body{font-family:Inter,system-ui,sans-serif}</style>
</head>
<body class="h-full bg-slate-100">
<div class="min-h-full flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center">
            <div class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 text-white text-xl font-serif mb-2">§</div>
            <h1 class="text-lg font-bold text-slate-900">AI Legal Document Generator</h1>
            <p class="text-sm text-slate-500">Draft contracts and policies in minutes — explained in plain English.</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800">
                    <ul class="space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </div>

        <p class="mt-6 text-center text-[11px] text-slate-400">
            Drafts are AI-generated and are not legal advice.
        </p>
    </div>
</div>
</body>
</html>
