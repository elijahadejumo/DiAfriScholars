<section class="border-b border-line bg-mist">
    <div class="container-page py-10 lg:py-14">
        <nav class="text-sm text-muted" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-forest-700">Home</a>
            <span class="mx-1.5">/</span>
            <span class="text-ink">{{ $eyebrow }}</span>
        </nav>
        <h1 class="mt-3 text-3xl font-semibold sm:text-4xl">{{ $title }}</h1>
        @isset($lede)
            <p class="mt-3 max-w-2xl text-lg text-body">{{ $lede }}</p>
        @endisset
    </div>
</section>
