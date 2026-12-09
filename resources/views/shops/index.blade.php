@extends('layouts.app')
@section('title', 'Tuningműhelyek a közelben – CARHUB')
@section('content')
<section class="page-section">
    <div class="wrap">
        <div class="page-heading"><div><h1>Tuningműhelyek a közelben<span class="title-dot">.</span></h1><p>Keress település vagy kerület alapján, és nézd meg a műhelyek értékeléseit.</p></div></div>
        <form class="filter-bar compact-filter" method="get" action="{{ route('shops.index') }}">
            <x-field name="city" label="Település vagy kerület" :value="$city" maxlength="80" placeholder="Például Vác"/>
            <button type="submit" class="button">Műhelyek keresése</button>
        </form>
        @if($places !== null)
            <ul class="list-unstyled">
                @forelse($places as $place)
                    <li class="panel">
                        <h2>{{ $place['displayName']['text'] }}</h2>
                        <p>{{ number_format($place['rating'], 1, ',', ' ') }} / 5 · {{ $place['userRatingCount'] ?? 0 }} értékelés</p>
                        <a class="text-link" href="{{ $place['googleMapsUri'] }}" target="_blank" rel="noopener noreferrer">Megnyitás a Google Térképen</a>
                        @foreach($place['attributions'] ?? [] as $attribution)
                            @if(!empty($attribution['provider']))<p class="small-text">{{ $attribution['provider'] }}</p>@endif
                        @endforeach
                    </li>
                @empty
                    <li class="notice">A kereséshez nincs legalább 4 csillagos találat.</li>
                @endforelse
            </ul>
            <p class="small-text">Értékelések forrása · <span translate="no">Google Maps</span></p>
        @elseif($city !== '')
            <p class="notice">Az értékeléseket a Google Térképen tudod megnézni. Ott a műhelyeket értékelés szerint is szűrheted, ahol elérhető a szűrő.</p>
        @endif
        <a class="button button-secondary" href="{{ $maps }}" target="_blank" rel="noopener noreferrer">Keresés a Google Térképen ↗</a>
    </div>
</section>
@endsection
