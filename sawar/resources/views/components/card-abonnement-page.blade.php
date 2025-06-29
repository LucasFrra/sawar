<div class="col-12 col-md-6">
    <div class="card d-flex flex-column w-100">
        <div class="card-body d-flex flex-column">
            <h2 class="card-title">{{ $abonnement['type'] }}</h2>
            <div class="price w-100 text-center">
                <h5>{{ $abonnement['tarif'] }}€</h5>
            </div>
            <div class="option flex-grow-1">
                <ul>
                    @foreach ($abonnement['description'] ?? [] as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            </div>
            <a href="#" class="mt-auto btn btn-primary btn-subscribe" data-price-id="{{ $abonnement['stripe_price_id'] }}">
                Choisir
            </a>
        </div>
    </div>    
</div>
