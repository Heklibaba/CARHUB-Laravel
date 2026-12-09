@props(['label', 'estimate'])

<div>
    <dt>{{ $label }}</dt>
    <dd>{{ $estimate['power'] === null ? '— LE' : $estimate['power'].' LE' }} · {{ $estimate['torque'] === null ? '— Nm' : $estimate['torque'].' Nm' }} · {{ $estimate['weight'] === null ? '— kg' : $estimate['weight'].' kg' }}</dd>
</div>
