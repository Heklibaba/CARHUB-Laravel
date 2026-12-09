@props(['part'])

<div class="part-links">
    @if($part->product_url)
        <a class="text-link" href="{{ $part->product_url }}" target="_blank" rel="noopener noreferrer">Gyártói adatlap ↗</a>
    @endif
    @if($part->part_number && !$part->is_demo)
        @php($term = rawurlencode(trim($part->manufacturer.' '.$part->part_number)))
        <a class="text-link" href="https://www.arukereso.hu/CategorySearch.php?st={{ $term }}" target="_blank" rel="noopener noreferrer">Árukereső ↗</a>
        <a class="text-link" href="https://www.google.com/search?tbm=shop&amp;q={{ $term }}" target="_blank" rel="noopener noreferrer">Google Shopping ↗</a>
    @endif
</div>
