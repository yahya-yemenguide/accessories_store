@extends('layouts.front')

{{-- The catalog sections are omitted individually by their own views.
    Use the same server-side data to choose the layout; no empty placeholders,
    client-side visibility polling, or artificial page height. --}}
@php
    $storeReviewsVisible=(bool)(app(\App\Services\Shared\Sales\SalesRules::class)->setting('marketing.reviews',[])['visible']??false);
    $catalogSectionsEmpty = !$storeReviewsVisible && empty($storeCategories)
        && empty($featured)
        && empty($royalBestSellers)
        && empty($liveOffers);
@endphp

@section('main_class', $catalogSectionsEmpty ? 'dar-home dar-home--catalog-empty' : 'dar-home')

@section('title', 'الرئيسية | '.app(\App\Services\Shared\System\StoreIdentity::class)->data()['name'])

@section('content')
    @include('front.home.hero')
    @include('front.home.categories')
    @include('front.home.featured-products')
    @include('front.home.best-sellers')
    @include('front.home.offers')
    @include('front.home.why-choose')
    @if($storeReviewsVisible) @include('front.home.reviews') @endif
    @include('front.home.contact')
    @include('front.home.footer')
@endsection

{{-- تنسيقات الأقسام مستقلة حتى تعمل مباشرة مع XAMPP بدون Vite --}}
@push('styles')
    @foreach (['featured-products.css' => 'home/featured-products.css','best-sellers.css' => 'home/best-sellers.css','offers.css' => 'home/offers.css','why-choose.css' => 'home/why-choose.css','reviews.css' => 'home/reviews.css','contact.css' => 'home/contact.css','footer.css' => 'home/footer.css','balanced-home.css' => 'home/balanced-home.css'] as $styleFile => $styleFilePath)
        @if (is_file(resource_path('css/front/' . $styleFilePath)))
            @php
                $homeCss = file_get_contents(resource_path('css/front/' . $styleFilePath));
                if ($styleFile === 'best-sellers.css') {
                    $homeCss = str_replace(
                        '/accessories_store/public/assets/images/front/best-sellers/',
                        rtrim(asset('assets/images/front/best-sellers'), '/') . '/',
                        $homeCss
                    );
                }
            @endphp
            <style data-front-home-css="{{ $styleFile }}">{!! $homeCss !!}</style>
        @endif
    @endforeach
@endpush

@push('scripts')
    @foreach (['featured-products.js' => 'home/featured-products.js','best-sellers.js' => 'home/best-sellers.js','offers.js' => 'home/offers.js','why-choose.js' => 'home/why-choose.js','reviews.js' => 'home/reviews.js','footer.js' => 'home/footer.js'] as $scriptFile => $scriptFilePath)
        @if (is_file(resource_path('js/front/' . $scriptFilePath)))
            <script data-front-home-js="{{ $scriptFile }}">{!! file_get_contents(resource_path('js/front/' . $scriptFilePath)) !!}</script>
        @endif
    @endforeach
@endpush

