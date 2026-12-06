@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h2 mb-3">{{ $module['label'] }}</h1>
    @if (!empty($module['links']))
        <div class="list-group mb-4">
            @foreach ($module['links'] as [$routeName, $permission, $label])
                <a class="list-group-item list-group-item-action" href="{{ route($routeName) }}">{{ $label }}</a>
            @endforeach
        </div>
    @endif
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5">Funciones previstas</h2>
            <ul class="mb-0">
                @foreach ($module['planned'] as $feature)
                    <li>{{ $feature }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
