@foreach(\App\Models\GarageCar::SPEC_LABELS as $field => $label)
    @php($numeric = in_array($field, ['production_year', 'base_horsepower', 'base_torque_nm', 'base_weight_kg'], true))
    <x-field :name="$field" :label="$label" :type="$numeric ? 'number' : 'text'" :value="$garageCar?->spec($field) ?? ($selected ?? null)?->getAttribute($field)" :required="$manual ?? false" :min="$numeric ? 1 : null" :maxlength="$numeric ? null : 100"/>
@endforeach
<x-field name="color" label="Szín" :value="$garageCar?->color" maxlength="60" required/>
<x-field name="odometer_km" label="Kilométeróra-állás (km)" type="number" :value="$garageCar?->odometer_km" min="0" max="9999999"/>
