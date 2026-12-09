<form class="card crm-filter-bar border-0 shadow-sm mb-3" method="GET" action="{{ $url }}"
    x-data="{ period: @js($dates->period), apply() { this.$nextTick(() => this.$el.requestSubmit()) } }"
    @input.debounce.400ms="if (['search', 'text'].includes($event.target.type)) apply()" @change="apply()">
    @foreach ($preserve ?? [] as $key => $value)
        @if (is_scalar($value) && $value !== '')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <div class="card-body crm-filter-fields">
        @if (isset($searchField))
            <div class="crm-filter-search">
                <label class="form-label" for="filter-query">{{ $searchField['label'] }}</label>
                <input class="form-control" type="search" name="q" id="filter-query" value="{{ $searchField['value'] }}"
                    maxlength="{{ $searchField['max'] ?? 100 }}" placeholder="{{ $searchField['placeholder'] }}">
            </div>
        @endif
        @if (isset($statusField))
            <div>
                <label class="form-label" for="filter-status">Estado</label>
                <select class="form-select" id="filter-status" name="status">
                    @foreach ($statusField['options'] as $key => $description)
                        <option value="{{ $key }}" @selected($statusField['value'] === $key)>{{ $description }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @foreach($extraFields ?? [] as $extraField)
            <div>
                <label class="form-label" for="{{ $extraField['id'] }}">{{ $extraField['label'] }}</label>
                <select class="form-select" id="{{ $extraField['id'] }}" name="{{ $extraField['name'] }}"
                    @if($extraField['searchable'] ?? false) data-catalog-picker data-live-search="true" title="{{ $extraField['label'] }}" @endif>
                    @foreach($extraField['options'] as $key => $description)<option value="{{ $key }}" @selected($extraField['value'] === $key)>{{ $description }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <div>
            <label for="filter-period" class="form-label fw-semibold">{{ $label ?? 'Filtrar por fecha' }}</label>
            <select class="form-select" name="period" id="filter-period" x-model="period">
                @foreach (\App\Support\DateRange::PERIODS as $value => $option)
                    <option value="{{ $value }}" @selected($dates->period === $value)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div class="crm-filter-date" x-show="period === 'date'" x-cloak>
            <label class="form-label" for="filter-date">Fecha</label>
            <input class="form-control" type="date" name="date" id="filter-date" :disabled="period !== 'date'"
                :required="period === 'date'" value="{{ $dates->parameters()['date'] ?? '' }}">
        </div>
        <div class="crm-filter-date" x-show="period === 'calendar_month'" x-cloak>
            <label class="form-label" for="filter-month">Mes</label>
            <input class="form-control" type="month" name="month" id="filter-month" :disabled="period !== 'calendar_month'"
                :required="period === 'calendar_month'" value="{{ $dates->parameters()['month'] ?? '' }}">
        </div>
        <div class="crm-filter-date" x-show="period === 'custom'" x-cloak>
            <label class="form-label" for="filter-from">Desde</label>
            <input class="form-control" type="date" name="from" id="filter-from" :disabled="period !== 'custom'"
                :required="period === 'custom'" value="{{ $dates->parameters()['from'] ?? '' }}">
        </div>
        <div class="crm-filter-date" x-show="period === 'custom'" x-cloak>
            <label class="form-label" for="filter-to">Hasta</label>
            <input class="form-control" type="date" name="to" id="filter-to" :disabled="period !== 'custom'"
                :required="period === 'custom'" value="{{ $dates->parameters()['to'] ?? '' }}">
        </div>
        @if ($dates->from && !in_array($dates->period, ['date', 'custom'], true))
            <small class="text-body-secondary pb-2" x-show="period === @js($dates->period)">{{ $dates->from->format('d/m/Y') }} – {{ $dates->to->format('d/m/Y') }}</small>
        @endif
    </div>
</form>
