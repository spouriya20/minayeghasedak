@foreach ($products as $product)
    @include('partials.shop-product-card', ['product' => $product])
@endforeach