@extends('layouts.app')
@section('title', 'Autó hozzáadása – CARHUB')
@section('content')
<section class="page-section">
    <div class="wrap">
        <a class="text-link back-link" href="{{ route('garage.index') }}">← Saját garázs</a>
        <div class="page-heading"><h1>Autó hozzáadása</h1></div>
        <nav class="section-nav" aria-label="Autófelvitel módja">
            <a href="{{ route('garage.create', ['source' => 'catalog']) }}" @if(!$manual) aria-current="location" @endif>Katalógusból</a>
            <a href="{{ route('garage.create', ['source' => 'manual']) }}" @if($manual) aria-current="location" @endif>Kézi felvitel</a>
        </nav>
        <form class="panel garage-create-form" method="post" action="{{ route('garage.store') }}" data-car-form>
            @csrf
            <input type="hidden" name="source" value="{{ $manual ? 'manual' : 'catalog' }}">
            @unless($manual)
                <x-field name="car_id" label="Autó a katalógusból" :options="['' => 'Válassz autót'] + $catalog->mapWithKeys(fn ($car) => [$car->id => $car->title().' · '.$car->production_year.' · '.$car->trim_name])->all()" :value="$selected?->id" required data-catalog-car/>
                <script type="application/json" id="catalog-specs">{!! json_encode($catalog->mapWithKeys(fn ($car) => [$car->id => $car->only(array_keys(\App\Models\GarageCar::SPEC_LABELS))]), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
                <p class="small-text">A katalógusértékeket módosíthatod a saját autódhoz. A hiányzó teljesítményt, nyomatékot és tömeget megadhatod az autó dokumentációjából.</p>
            @endunless
            <div class="form-grid garage-fields">
                @if($manual)
                    <x-field name="manual_brand" label="Márka" required maxlength="80"/>
                    <x-field name="manual_model" label="Modell" required maxlength="100"/>
                @endif
                <x-field name="custom_name" label="Saját becenév" required maxlength="100"/>
                @include('garage.fields', ['garageCar' => null, 'manual' => $manual, 'selected' => $selected])
            </div>
            <button type="submit" class="button">Autó mentése</button>
        </form>
    </div>
</section>
@endsection
