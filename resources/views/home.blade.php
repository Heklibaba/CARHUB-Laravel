@extends('layouts.app')

@section('content')
<section class="hero" id="top" data-enter aria-labelledby="hero-title">
    <div class="wrap hero-inner">
        <div class="hero-copy">
            <p class="eyebrow"><span class="status-dot" aria-hidden="true"></span> Virtuális garázs és tuningnapló</p>
            <h1 id="hero-title">Saját garázs.<br>Minden autódnak.</h1>
            <p class="hero-lead">A gyári adatoktól a következő alkatrészig. Tervezd meg az autód építését, mentsd el az összeállításokat, és kövesd, mi került már a helyére.</p>
            <div class="button-row"><a class="button" href="{{ route('garage.index') }}">Garázs megnyitása <span aria-hidden="true">↗</span></a><a class="text-link" href="{{ route('cars.index') }}">Autók böngészése <span aria-hidden="true">→</span></a></div>
            <p class="hero-note">4 kiindulópont: gyári, utcai, sport és verseny.</p>
        </div>
        <div class="hero-art" data-enter-media><img src="{{ asset('assets/images/hero-road.jpg') }}" alt="Fekete sportos szedán egy úton" width="1400" height="1600" fetchpriority="high"><span class="image-corner" aria-hidden="true">CH / 01</span></div>
    </div>
</section>
<section class="feature-section" id="features" aria-labelledby="features-title">
    <div class="wrap feature-layout">
        <div class="feature-copy"><p class="eyebrow">A tervtől a beszerelésig</p><h2 id="features-title">Az autód építése,<br>lépésről lépésre.</h2><p>A mentett terv és a kész autó két külön dolog. A CARHUB-ban külön látod a referenciaáras összeállítást és a build során ténylegesen kifizetett összegeket.</p>
            <div class="feature-rows"><a href="{{ route('cars.index') }}"><span>01</span><div><h3>Autókatalógus</h3><p>Válassz típust, majd adj neki saját nevet.</p></div><b aria-hidden="true">↗</b></a><a href="{{ route('garage.index') }}"><span>02</span><div><h3>Tuningműhely</h3><p>Kompatibilis alkatrészek és mentett buildtervek.</p></div><b aria-hidden="true">↗</b></a><a href="{{ route('garage.index') }}"><span>03</span><div><h3>Build Tracker</h3><p>Tervezettől a beszereltig, eseményről eseményre.</p></div><b aria-hidden="true">↗</b></a></div>
        </div>
        <figure class="feature-photo" data-moment="picture-develops" data-moment-opts='{"look":"film"}'><img src="{{ asset('assets/images/garage-road.jpg') }}" alt="Autó az országút mellett" width="1200" height="1500" loading="lazy"></figure>
    </div>
</section>
@endsection
