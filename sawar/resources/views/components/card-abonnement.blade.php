<div class="col-12 col-sm-6 col-md-4 d-flex">
    <div class="card text-center flex-fill h-100 d-flex flex-column">
        <div class="title">
            <i class="fa fa-paper-plane" aria-hidden="true"></i>
            <h2>{{ $abonnement['type'] }}</h2>
        </div>
        <div class="price">
            <h4>{{ $abonnement['tarif'] }}€</h4>
        </div>
        <div class="option flex-grow-1">
            <ul>
                @foreach ($abonnement['description'] ?? [] as $line)
                    <li><i class="fa fa-check" aria-hidden="true"></i> {{ $line }}</li>
                @endforeach
            </ul>
        </div>
        <a href="#" class="mt-auto btn btn-primary btn-subscribe" data-price-id="{{ $abonnement['stripe_price_id'] }}">
            Choisir
        </a>
    </div>
</div>
