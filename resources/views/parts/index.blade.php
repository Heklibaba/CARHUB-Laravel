@extends('layouts.app')
@section('title', 'Alkatrészárlista – CARHUB')
@section('content')
<section class="page-section"><div class="wrap"><div class="page-heading"><div><p class="eyebrow">A következő módosításod</p><h1>Alkatrészárlista<span class="title-dot">.</span></h1><p>Referenciaárak és kompatibilitás. A build tényleges kiadásait külön vezetheted.</p></div></div>
    <form class="filter-bar" method="get" action="{{ route('parts.index') }}"><x-field name="q" label="Alkatrész neve" :value="$filters['q'] ?? ''" maxlength="100"/><x-field name="category" label="Kategória" :options="[''=>'Minden kategória'] + $categories->pluck('name','id')->all()" :value="$filters['category'] ?? ''"/><x-field name="car" label="Kompatibilis autó" :options="[''=>'Minden autó'] + $cars->mapWithKeys(fn($car)=>[$car->id=>$car->title().' · '.$car->trim_name])->all()" :value="$filters['car'] ?? ''"/><button class="button" type="submit">Alkatrészek szűrése</button></form>
    <div class="parts-list">@forelse($parts as $part)<article class="part-row"><div><span class="small-text">{{ $part->category->name }} @if($part->is_demo) · Demóadat @endif</span><h2>{{ $part->name }}</h2><p>{{ $part->manufacturer }}</p></div><div class="part-price">{{ number_format($part->reference_price_huf,0,',',' ') }} Ft<span>Tájékoztató referenciaár</span></div>@if($part->product_url)<a class="text-link" href="{{ $part->product_url }}" target="_blank" rel="noopener noreferrer">Termékoldal ↗</a>@else<a class="text-link" href="{{ route('garage.index') }}">Terv készítése ↗</a>@endif</article>@empty<div class="empty-state"><h2>Nincs találat.</h2><p>Módosítsd a keresést vagy a kiválasztott autót.</p></div>@endforelse</div>
    {{ $parts->links() }}
</div></section>
@endsection
