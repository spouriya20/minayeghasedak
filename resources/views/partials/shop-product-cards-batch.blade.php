@foreach ($products as $product)
    @include('partials.shop-product-card', ['product' => $product, 'giftCards' => $giftCards ?? false, 'giftBadge' => $giftBadge ?? null])
@endforeach