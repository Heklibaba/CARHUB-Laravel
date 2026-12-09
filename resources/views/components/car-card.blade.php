@props(['car'])
<article class="car-card card">
    <a class="car-card-image m-zoom" href="{{ route('cars.show', $car) }}" aria-label="{{ $car->title() }} adatlapja">
        @if($car->image_path)<img src="{{ asset($car->image_path) }}" alt="{{ $car->is_demo ? 'Autós illusztráció a demómodellhez' : $car->title() }}" width="800" height="550" loading="lazy">@else<div class="no-photo">Még nincs fotó</div>@endif
    </a>
    <div class="car-card-content">
        <div class="card-meta"><span>{{ $car->production_year }} · {{ $car->body_type }}</span>@if($car->is_demo)<span class="tag">Demómodell</span>@endif</div>
        <h2><a href="{{ route('cars.show', $car) }}">{{ $car->model->name }}</a></h2>
        <p>{{ $car->model->brand->name }} · {{ $car->trim_name }}</p>
        <div class="card-specs"><span>@if($car->base_horsepower !== null){{ $car->base_horsepower }} LE @elseif($car->engine_liters){{ number_format($car->engine_liters, 1, ',', ' ') }} l @else Műszaki adatlap @endif</span><span>{{ $car->fuel }}</span></div>
    </div>
</article>
