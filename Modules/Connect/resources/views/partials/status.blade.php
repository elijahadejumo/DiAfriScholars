@if (session('status'))
    <div class="mb-6 rounded-md border border-forest-200 bg-forest-50 px-4 py-3 text-sm text-forest-800" role="status">{{ session('status') }}</div>
@endif
