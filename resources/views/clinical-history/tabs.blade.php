@php
    $tabs = ['historia' => 'Historia', 'receta' => 'Receta', 'auxiliares' => 'Ex. auxiliares', 'descanso' => 'Descanso médico', 'dieta' => 'Dieta', 'referencia' => 'Referencia', 'historial' => 'Historial'];
    $requestedTab = request()->query('tab');
    $activeTab = is_string($requestedTab) && array_key_exists($requestedTab, $tabs) ? $requestedTab : 'historia';
@endphp
<nav class="nav nav-tabs flex-wrap mb-3" aria-label="Documentos de la atención">
    @foreach ($tabs as $key => $label)
        <a class="nav-link {{ $activeTab === $key ? 'active' : '' }}"
            href="{{ route('clinical-history.index', ['order' => $order->id, 'tab' => $key]) }}"
            @if ($activeTab === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
