<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Visit;
use App\Services\BookingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.admin')] #[Title('Dashboard')] class extends Component
{
    public function setStatus(int $id, string $status): void
    {
        Appointment::findOrFail($id)->update(['status' => AppointmentStatus::from($status)]);
    }

    public function with(): array
    {
        $today = CarbonImmutable::today();
        $calendar = app(BookingCalendar::class);

        $load = collect($calendar->range($today, $today->addDays(13)))
            ->map(fn ($d, $date) => $d + ['date' => CarbonImmutable::parse($date)])
            ->values();

        $topServices = DB::table('appointment_service')
            ->join('appointments', 'appointments.id', '=', 'appointment_service.appointment_id')
            ->join('services', 'services.id', '=', 'appointment_service.service_id')
            ->where('appointments.preferred_date', '>=', $today->subDays(30)->toDateString())
            ->whereIn('appointments.status', AppointmentStatus::counting())
            ->groupBy('services.id', 'services.name')
            ->selectRaw('services.id, services.name, count(*) as total')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($r) => ['name' => json_decode($r->name, true)['en'] ?? '', 'total' => (int) $r->total]);

        $visitDays = Visit::daily(14);

        return [
            'today' => $today,
            'visitStats' => [
                ['label' => 'Today'] + Visit::totals($today),
                ['label' => 'Last 7 days'] + Visit::totals($today->subDays(6)),
                ['label' => 'Last 30 days'] + Visit::totals($today->subDays(29)),
                ['label' => 'All time'] + Visit::totals(),
            ],
            'visitDays' => $visitDays,
            'visitMax' => max(1, $visitDays->max('visitors')),
            'visitsSince' => ($first = Visit::min('visited_on')) ? CarbonImmutable::parse($first) : null,
            'stats' => [
                ['label' => 'Today', 'value' => Appointment::counting()->whereDate('preferred_date', $today)->count(), 'hint' => $today->format('D j M'), 'icon' => 'calendar-check'],
                ['label' => 'Awaiting call', 'value' => Appointment::where('status', AppointmentStatus::Pending)->whereDate('preferred_date', '>=', $today)->count(), 'hint' => 'Pending, upcoming', 'icon' => 'phone'],
                ['label' => 'Next 7 days', 'value' => Appointment::counting()->whereBetween('preferred_date', [$today->toDateString(), $today->addDays(6)->toDateString()])->count(), 'hint' => 'Booked visits', 'icon' => 'users'],
                ['label' => 'Seen this month', 'value' => Appointment::where('status', AppointmentStatus::Completed)->whereBetween('preferred_date', [$today->startOfMonth()->toDateString(), $today->toDateString()])->count(), 'hint' => $today->format('F'), 'icon' => 'check'],
            ],
            'load' => $load,
            'loadMax' => max(1, $load->max(fn ($d) => max($d['booked'], $d['capacity'] ?? 0))),
            'topServices' => $topServices,
            'todayList' => Appointment::with('services')->counting()->whereDate('preferred_date', $today)->orderBy('created_at')->get(),
            'recent' => Appointment::with('services')->latest()->limit(6)->get(),
        ];
    }
}; ?>

<div>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-ink/50">{{ $today->format('l, j F Y') }}</p>
            <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}</h1>
        </div>
        <a href="{{ route('admin.appointments') }}" wire:navigate class="btn-dark !py-2.5">All bookings <x-icon name="arrow-right" class="size-4" /></a>
    </div>

    {{-- Stat tiles --}}
    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($stats as $i => $s)
            <div class="card p-4 animate-pop sm:p-5" style="animation-delay: {{ $i * 60 }}ms">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-ink/55">{{ $s['label'] }}</p>
                    <span class="grid size-8 place-items-center rounded-xl bg-sea-50 text-sea-700"><x-icon :name="$s['icon']" class="size-4" /></span>
                </div>
                <p class="font-display mt-2 text-4xl font-semibold tabular-nums">{{ $s['value'] }}</p>
                <p class="mt-0.5 text-xs text-ink/45">{{ $s['hint'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Website visitors --}}
    <section class="card mt-4 p-5" aria-labelledby="visitors-title">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="visitors-title" class="font-semibold">Website visitors</h2>
            <p class="text-xs text-ink/45">{{ $visitsSince ? 'Counting since '.$visitsSince->format('j M Y') : 'No visits counted yet' }}</p>
        </div>

        <div class="mt-4 grid gap-6 xl:grid-cols-[1fr_1.4fr] xl:items-end">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-5 sm:grid-cols-4 xl:grid-cols-2">
                @foreach ($visitStats as $v)
                    <div>
                        <dt class="text-sm font-semibold text-ink/55">{{ $v['label'] }}</dt>
                        <dd class="font-display mt-1 text-3xl font-semibold tabular-nums">{{ number_format($v['visitors']) }}</dd>
                        <dd class="text-xs text-ink/45">{{ number_format($v['views']) }} page {{ Str::plural('view', $v['views']) }}</dd>
                    </div>
                @endforeach
            </dl>

            <div x-data="{ hover: null }">
                <p class="text-xs font-semibold text-ink/55">Visitors per day, last 14 days</p>
                <div class="mt-8 grid h-28 items-end gap-[2px] border-b border-ink/10 sm:gap-1.5" style="grid-template-columns: repeat({{ $visitDays->count() }}, minmax(0, 1fr))" @mouseleave="hover = null">
                    @foreach ($visitDays as $i => $d)
                        @php $tip = $d['date']->format('D j M').' — '.$d['visitors'].' '.Str::plural('visitor', $d['visitors']).', '.$d['views'].' '.Str::plural('view', $d['views']); @endphp
                        <div class="relative flex h-full cursor-default items-end justify-center" @mouseenter="hover = {{ $i }}" @focus="hover = {{ $i }}" @blur="hover = null" tabindex="0" role="img" aria-label="{{ $tip }}">
                            <div class="w-full max-w-7 rounded-t-[4px] bg-sea-600 transition-opacity"
                                 :class="hover !== null && hover !== {{ $i }} && 'opacity-50'"
                                 style="height: {{ $d['visitors'] ? max(3, $d['visitors'] / $visitMax * 100) : 0 }}%"></div>
                            <div x-show="hover === {{ $i }}" x-cloak class="pointer-events-none absolute bottom-full z-10 mb-2 w-max rounded-lg bg-ink px-2.5 py-1.5 text-xs font-semibold text-paper shadow-lg {{ $i < 4 ? 'start-0' : ($i > 9 ? 'end-0' : '') }}">{{ $tip }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 grid gap-[2px] text-center text-[10px] text-ink/45 sm:gap-1.5" style="grid-template-columns: repeat({{ $visitDays->count() }}, minmax(0, 1fr))">
                    @foreach ($visitDays as $d)
                        <span @class(['font-bold text-ink' => $loop->last])>{{ $d['date']->format('j') }}</span>
                    @endforeach
                </div>
            </div>
        </div>
        <p class="mt-4 text-xs text-ink/45">Each phone or computer counts as one visitor. Search engine bots and your own visits while logged in here are left out.</p>
    </section>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-[1.6fr_1fr]">
        {{-- 14-day load chart --}}
        <section class="card p-5" x-data="{ hover: null }">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="font-semibold">Bookings — next 14 days</h2>
                <p class="flex items-center gap-3 text-xs text-ink/50">
                    <span class="flex items-center gap-1.5"><span class="h-3 w-2 rounded-sm bg-sea-600"></span>Booked</span>
                    <span class="flex items-center gap-1.5"><span class="h-3 w-2 rounded-sm bg-ink/[.06]"></span>Daily limit</span>
                </p>
            </div>

            <div class="relative mt-5 h-48" @mouseleave="hover = null">
                <div class="absolute inset-0 grid grid-cols-14 items-end gap-[2px] sm:gap-1.5" style="grid-template-columns: repeat({{ $load->count() }}, minmax(0, 1fr))">
                    @foreach ($load as $i => $d)
                        @php
                            $closed = $d['status'] === 'closed';
                            $trackH = $d['capacity'] ? ($d['capacity'] / $loadMax) * 100 : 0;
                            $barH = ($d['booked'] / $loadMax) * 100;
                            $tip = $d['date']->format('D j M').' — '.($closed ? 'Closed' : $d['booked'].($d['capacity'] ? ' of '.$d['capacity'] : '').' booked');
                        @endphp
                        <div class="relative flex h-full cursor-default items-end justify-center" @mouseenter="hover = {{ $i }}" @focus="hover = {{ $i }}" tabindex="0" aria-label="{{ $tip }}">
                            @if ($closed)
                                <div class="h-full w-full max-w-7 rounded-t-[4px] bg-[repeating-linear-gradient(135deg,transparent_0_4px,rgba(15,36,39,.07)_4px_6px)]"></div>
                            @else
                                <div class="absolute bottom-0 w-full max-w-7 rounded-t-[4px] bg-ink/[.06]" style="height: {{ $trackH }}%"></div>
                                <div class="relative w-full max-w-7 rounded-t-[4px] transition-all duration-700 {{ $d['status'] === 'full' ? 'bg-coral-500' : 'bg-sea-600' }}"
                                     :class="hover !== null && hover !== {{ $i }} && 'opacity-50'"
                                     style="height: {{ max($barH, $d['booked'] ? 2 : 0) }}%"></div>
                            @endif
                            <div x-show="hover === {{ $i }}" x-cloak class="pointer-events-none absolute bottom-full z-10 mb-2 w-max rounded-lg bg-ink px-2.5 py-1.5 text-xs font-semibold text-paper shadow-lg">{{ $tip }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-2 grid gap-[2px] text-center text-[10px] text-ink/45 sm:gap-1.5" style="grid-template-columns: repeat({{ $load->count() }}, minmax(0, 1fr))">
                @foreach ($load as $i => $d)
                    <span @class(['font-bold text-ink' => $i === 0])>{{ $d['date']->format('j') }}<span class="hidden sm:block">{{ $d['date']->format('D') }}</span></span>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-ink/45">Hatched = closed day. Coral = fully booked.</p>

            <details class="mt-2 text-xs text-ink/60">
                <summary class="cursor-pointer font-semibold">Show as table</summary>
                <table class="mt-2 w-full text-start">
                    <thead><tr class="text-ink/45"><th class="py-1 text-start">Date</th><th class="text-start">Booked</th><th class="text-start">Limit</th><th class="text-start">Status</th></tr></thead>
                    <tbody>
                        @foreach ($load as $d)
                            <tr class="border-t border-ink/5"><td class="py-1">{{ $d['date']->format('D j M') }}</td><td>{{ $d['booked'] }}</td><td>{{ $d['capacity'] ?? '—' }}</td><td class="capitalize">{{ $d['status'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>

        {{-- Most booked --}}
        <section class="card p-5">
            <h2 class="font-semibold">Most booked · last 30 days</h2>
            @php $topMax = max(1, $topServices->max('total') ?? 1); @endphp
            <ul class="mt-4 grid gap-3">
                @forelse ($topServices as $row)
                    <li>
                        <div class="flex justify-between gap-3 text-sm"><span class="truncate font-medium">{{ $row['name'] }}</span><span class="font-semibold tabular-nums">{{ $row['total'] }}</span></div>
                        <div class="mt-1 h-2 rounded-full bg-ink/[.05]"><div class="h-full rounded-full bg-sea-600" style="width: {{ $row['total'] / $topMax * 100 }}%"></div></div>
                    </li>
                @empty
                    <li class="text-sm text-ink/50">No bookings yet.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-2">
        {{-- Today --}}
        <section class="card p-5">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Today’s patients</h2>
                <span class="rounded-full bg-sea-50 px-2.5 py-0.5 text-xs font-bold text-sea-800">{{ $todayList->count() }}</span>
            </div>
            <ul class="mt-3 divide-y divide-ink/5">
                @forelse ($todayList as $a)
                    <li class="flex items-center gap-3 py-3" wire:key="today-{{ $a->id }}">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $a->patient_name }} <span class="font-normal text-ink/45">· {{ $a->ageLabel('en') }}</span></p>
                            <p class="truncate text-xs text-ink/55">{{ $a->services->map(fn ($s) => $s->code ?: $s->tr('name', 'en'))->implode(', ') }}</p>
                        </div>
                        <a href="tel:{{ $a->phoneDigits() }}" class="grid size-9 shrink-0 place-items-center rounded-full bg-paper text-ink/60 hover:text-sea-700" aria-label="Call {{ $a->patient_name }}"><x-icon name="phone" class="size-4" /></a>
                        @if ($a->status !== \App\Enums\AppointmentStatus::Completed)
                            <button wire:click="setStatus({{ $a->id }}, 'completed')" class="rounded-full bg-sea-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sea-700">Done</button>
                        @else
                            <span class="rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $a->status->badge() }}">{{ $a->status->label('en') }}</span>
                        @endif
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-ink/50">No patients booked for today.</li>
                @endforelse
            </ul>
        </section>

        {{-- Recent --}}
        <section class="card p-5">
            <h2 class="font-semibold">Latest bookings</h2>
            <ul class="mt-3 divide-y divide-ink/5">
                @foreach ($recent as $a)
                    <li wire:key="recent-{{ $a->id }}">
                        <a href="{{ route('admin.appointments', ['open' => $a->id]) }}" wire:navigate class="flex items-center gap-3 py-3 hover:opacity-80">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold">{{ $a->patient_name }}</p>
                                <p class="text-xs text-ink/55">For {{ $a->preferred_date->format('D j M') }} · booked {{ $a->created_at->locale('en')->diffForHumans() }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $a->status->badge() }}">{{ $a->status->label('en') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>
