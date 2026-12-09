@props(['car'])
<article class="car-card card">
    @if($car->image_path)
        <a class="car-card-image" href="{{ route('cars.show', $car) }}" aria-label="{{ $car->title() }} adatlapja">
            <img src="{{ asset($car->image_path) }}" alt="{{ $car->is_demo ? 'Autós illusztráció a demómodellhez' : $car->title() }}" width="800" height="550" loading="lazy">
        </a>
    @endif
    <div class="car-card-content">
        <div class="card-meta"><span>{{ $car->production_year }} · {{ $car->body_type }}</span>@if($car->is_demo)<span class="tag">Demómodell</span>@endif</div>
        <h2><a @class(['stretched-link' => !$car->image_path]) href="{{ route('cars.show', $car) }}">{{ $car->model->name }}</a></h2>
        <p>{{ $car->model->brand->name }} · {{ $car->trim_name }}</p>
        <div class="card-specs"><span>@if($car->base_horsepower !== null){{ $car->base_horsepower }} LE @elseif($car->engine_liters){{ number_format($car->engine_liters, 1, ',', ' ') }} l @else Műszaki adatlap @endif</span><span>{{ $car->fuel }}</span></div>
    </div>
</article>
