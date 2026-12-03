@extends('layouts.app')
@section('title', 'Tuningműhely – CARHUB')
@section('content')
<section class="page-section"><div class="wrap"><div class="page-heading"><div><p class="eyebrow">A következő összeállítás</p><h1>Tuningműhely<span class="title-dot">.</span></h1><p>Válaszd ki, melyik autódhoz szeretnél tervet készíteni.</p></div></div><div class="plan-grid">@forelse($garageCars as $garageCar)<article class="panel"><span class="small-text">{{ $garageCar->title() }}</span><h2>{{ $garageCar->custom_name }}</h2><p>{{ $garageCar->spec('production_year') }} · {{ $garageCar->spec('base_horsepower') }} LE</p><a class="button" href="{{ route('workshop.index',$garageCar) }}">Terv készítése ↗</a></article>@empty<div class="empty-state"><h2>Először válassz egy autót.</h2><p>A katalógusból felvett autóidhoz itt készíthetsz tuningtervet.</p><a class="button" href="{{ route('cars.index') }}">Autók böngészése ↗</a></div>@endforelse</div></div></section>
@endsection
