@extends('layouts.app')
@section('title', $car->title().' – CARHUB')
@section('content')
<section class="page-section"><div class="wrap">
    <a class="text-link back-link" href="{{ route('cars.index') }}">← Autókatalógus</a>
    <div class="detail-layout"><div><p class="eyebrow">{{ $car->model->brand->name }} · {{ $car->production_year }}</p><h1>{{ $car->model->name }}<span class="title-dot">.</span></h1><p class="lead-copy">{{ $car->trim_name }}</p>
        @if($car->is_demo)<p class="notice">Demómodell: a műszaki adatok oktatási minták, a fotó illusztráció.</p>@endif
        <dl class="spec-list"><div><dt>Gyári teljesítmény</dt><dd>{{ $car->base_horsepower }} LE</dd></div><div><dt>Gyári nyomaték</dt><dd>{{ $car->base_torque_nm === null ? 'Nincs adat' : $car->base_torque_nm.' Nm' }}</dd></div><div><dt>Gyári tömeg</dt><dd>{{ number_format($car->base_weight_kg,0,',',' ') }} kg</dd></div><div><dt>Karosszéria</dt><dd>{{ $car->body_type }}</dd></div><div><dt>Üzemanyag</dt><dd>{{ $car->fuel }}</dd></div><div><dt>Váltó</dt><dd>{{ $car->transmission }}</dd></div></dl>
        @auth<a class="button" href="{{ route('garage.create', ['car' => $car->id]) }}">Hozzáadás a garázshoz ↗</a>@else<a class="button" href="{{ route('login') }}">Belépés és autó mentése <span aria-hidden="true">↗</span></a>@endauth
    </div><div class="detail-photo">@if($car->image_path)<img src="{{ asset($car->image_path) }}" alt="{{ $car->is_demo ? 'Autós illusztráció' : $car->title() }}" width="1200" height="1000">@else<div class="no-photo">Még nincs fotó</div>@endif</div></div>
</div></section>
@endsection
