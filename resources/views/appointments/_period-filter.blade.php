@php
    $filterRoute = $filterRoute ?? 'appointments.index';
    $query = request()->except(['view', 'date']);
@endphp
<div class="px-6 py-4 border-b space-y-3">
    <div class="flex flex-wrap gap-2">
        @foreach([
            'daily' => 'Daily',
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
        ] as $key => $label)
            <a href="{{ route($filterRoute, array_merge($query, ['view' => $key])) }}"
               class="px-4 py-2 rounded-lg text-sm font-medium transition {{ $view === $key ? 'bg-fuchsia-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
    <div class="flex flex-wrap justify-between items-center gap-3">
        <form method="GET" id="list-date-form" class="flex flex-wrap gap-2 items-center">
            @foreach($query as $key => $value)
                @if(is_array($value))
                    @foreach($value as $v)
                        <input type="hidden" name="{{ $key }}[]" value="{{ $v }}">
                    @endforeach
                @else
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <input type="hidden" name="view" value="{{ $view }}">
            <input type="hidden" name="picked" value="1">
            @if($view === 'monthly')
                <input type="month" name="date" value="{{ substr($date, 0, 7) }}" class="rounded-lg border-slate-300 text-sm" onchange="this.form.submit()">
            @else
                <input type="date" name="date" id="list-date" value="{{ $date }}" class="rounded-lg border-slate-300 text-sm" onchange="this.form.submit()">
            @endif
            <span class="text-sm text-slate-600">{{ $periodLabel }}</span>
            @if($view === 'daily' && !$periodIsToday)
                <a href="{{ route($filterRoute, array_merge($query, ['view' => 'daily'])) }}"
                   class="text-xs font-medium text-fuchsia-600 hover:underline">Today</a>
            @endif
        </form>
        @if($filterRoute === 'appointments.index')
            <a href="{{ route('appointments.calendar', ['view' => $view]) }}" class="text-sm text-fuchsia-600">Calendar view</a>
        @else
            <a href="{{ route('appointments.index', ['view' => $view]) }}" class="text-sm text-fuchsia-600">← List & book</a>
        @endif
    </div>
</div>
