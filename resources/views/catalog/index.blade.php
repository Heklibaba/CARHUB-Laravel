@extends('layouts.app')
@section('title', 'Autókatalógus – CARHUB')
@section('content')
<section class="page-section"><div class="wrap">
    <div class="page-heading"><div><p class="eyebrow">Válassz kiindulópontot</p><h1>Autókatalógus<span class="title-dot">.</span></h1><p>Gyári alapadatok, amelyekre felépítheted a saját tervedet.</p></div><span class="page-count">{{ $cars->total() }} autóváltozat</span></div>
    <form class="filter-bar" method="get" action="{{ route('cars.index') }}">
        <x-field name="q" label="Márka, modell vagy kivitel" :value="$filters['q'] ?? ''" maxlength="100"/>
        <x-field name="brand" label="Márka" :options="['' => 'Minden márka'] + $brands->pluck('name','id')->all()" :value="$filters['brand'] ?? ''"/>
        <x-field name="year" label="Évjárat" type="number" :value="$filters['year'] ?? ''" min="1886" max="2100"/>
        <x-field name="body" label="Karosszéria" :options="[''=>'Mindegy','Ferdehátú'=>'Ferdehátú','SUV'=>'SUV','Kupé'=>'Kupé','Kombi'=>'Kombi','Szedán'=>'Szedán','Kabrió'=>'Kabrió','Személyautó'=>'Személyautó','Pickup'=>'Pickup','Furgon'=>'Furgon']" :value="$filters['body'] ?? ''"/>
        <button class="button" type="submit">Autók szűrése</button><a class="text-link" href="{{ route('cars.index') }}">Alaphelyzet</a>
    </form>
    <p class="notice">A „Demómodell” jelölésű autók műszaki adatai oktatási minták; a fotók illusztrációk.</p>
    <div class="car-grid">@forelse($cars as $car)<x-car-card :car="$car"/>@empty<div class="empty-state"><h2>Nincs ilyen autó a katalógusban.</h2><p>Próbálj kevesebb szűrőt használni.</p><a class="button" href="{{ route('cars.index') }}">Összes autó mutatása</a></div>@endforelse</div>
    <div class="pagination-wrap">{{ $cars->links() }}</div>
</div></section>
@endsection
