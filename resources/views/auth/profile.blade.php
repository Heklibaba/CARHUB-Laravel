@extends('layouts.app')
@section('title', 'Profil – CARHUB')
@section('content')
<section class="page-section"><div class="wrap narrow"><p class="eyebrow">Saját fiók</p><h1>A profilod<span class="title-dot">.</span></h1><form class="panel" action="{{ route('profile.update') }}" method="post">@csrf @method('PUT')<x-field name="name" label="Név" :value="$user->name" required maxlength="100"/><p class="small-text">E-mail-cím: {{ $user->email }}</p><button class="button" type="submit">Profil mentése</button></form><a class="text-link" href="{{ route('garage.index') }}">Garázs megnyitása →</a></div></section>
@endsection
