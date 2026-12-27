<section class="mx-auto max-w-2xl rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-10" aria-labelledby="error-heading">
    <p class="text-sm font-extrabold tracking-wide text-emerald-800"><bdi dir="ltr">{{ $status }}</bdi></p>
    <h1 id="error-heading" class="mt-3 text-3xl font-extrabold leading-tight text-slate-950">{{ __('storefront.errors.'.$status.'.title') }}</h1>
    <p class="mx-auto mt-4 max-w-xl leading-8 text-slate-600">{{ __('storefront.errors.'.$status.'.body') }}</p>
    <div class="mt-7 flex flex-wrap justify-center gap-3">
        <a class="button button-primary" href="{{ route('index') }}">{{ __('storefront.errors.back_home') }}</a>
        <a class="button button-quiet" href="{{ route('products.index') }}">{{ __('storefront.errors.browse_products') }}</a>
    </div>
</section>
