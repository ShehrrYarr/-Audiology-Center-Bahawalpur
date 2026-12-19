<?php

use App\Support\HearingScreen;
use App\Support\Settings;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Free online hearing test')] class extends Component
{
    /** The finished result, shown on this page only. Nothing is stored unless the visitor books. */
    public ?array $result = null;

    public function finish(array $answers, array $tones): void
    {
        $this->result = HearingScreen::evaluate($answers, $tones);

        if (! $this->result) {
            $this->addError('test', __('Something went wrong with the test. Please take it again.'));
        }
    }

    public function restart(): void
    {
        $this->result = null;
        $this->resetErrorBag();
    }

    /** Keep the result for the booking form, then open it with suggested tests ticked. */
    public function bookFullTest()
    {
        // Re-score from the raw answers so a tampered result can't be attached.
        $result = $this->result ? HearingScreen::evaluate($this->result['answers'] ?? [], $this->result['tones'] ?? []) : null;
        if (! $result) {
            return $this->restart();
        }

        session()->put('hearing_screen', $result);

        return $this->redirectRoute('book', ['tests' => implode(',', HearingScreen::suggestedServices($result))], navigate: true);
    }

    public function with(): array
    {
        $whatsapp = null;
        if ($this->result) {
            $whatsapp = Settings::whatsappLink(__('Hello, I took the free online hearing test on your website. :summary. I would like to book a full hearing test.', ['summary' => HearingScreen::summary($this->result)]));
        }

        return [
            'questions' => collect(HearingScreen::QUESTIONS)->map(fn ($q, $key) => ['key' => $key, 'text' => __($q)])->values(),
            'frequencies' => HearingScreen::FREQUENCIES,
            'whatsapp' => $whatsapp,
            'phone' => Settings::get('lab_phone'),
        ];
    }
}; ?>

<div class="container-x pt-8 pb-28 sm:pt-14"
     x-data="hearingTest({
        questions: @js($questions),
        frequencies: @js($frequencies),
        finished: @js((bool) $result),
     })"
     @hearing-test-restart.window="reset()">

    {{-- Heading --}}
    <div class="mx-auto max-w-2xl text-center">
        <p class="eyebrow animate-pop justify-center">{{ __('Free · about 3 minutes') }}</p>
        <h1 class="font-display mt-4 text-4xl leading-tight font-semibold tracking-tight text-balance animate-pop sm:text-5xl" style="animation-delay:.08s">
            {{ __('Free online hearing test') }}
        </h1>
        <p class="mx-auto mt-3 max-w-md text-ink/65 animate-pop" style="animation-delay:.16s">
            {{ __('A quick screening to see if a full hearing test would help. No sign-up, and nothing is saved unless you book.') }}
        </p>
    </div>

    <div class="mx-auto mt-10 max-w-xl">
        @error('test')
            <p class="mb-4 rounded-2xl bg-coral-100 px-4 py-3 text-sm font-semibold text-coral-600">{{ $message }}</p>
        @enderror

        {{-- ───────────── The test (runs entirely in the browser) ───────────── --}}
        <div x-show="!finished" x-ref="box" class="card scroll-mt-24 overflow-hidden p-6 sm:p-8">
            {{-- Progress --}}
            <div x-show="stage !== 'intro'" class="mb-6 h-1.5 overflow-hidden rounded-full bg-ink/5" aria-hidden="true">
                <div class="h-full rounded-full bg-sea-600 transition-all duration-500" :style="`width: ${progress()}%`"></div>
            </div>

            {{-- Intro --}}
            <div x-show="stage === 'intro'">
                <div class="mx-auto grid size-16 place-items-center rounded-2xl bg-sea-100 text-sea-700">
                    <x-icon name="ear" class="size-8" />
                </div>
                <h2 class="font-display mt-5 text-center text-2xl font-semibold">{{ __('Before you start') }}</h2>
                <ul class="mt-5 grid gap-3 text-sm">
                    @foreach ([
                        ['icon' => 'home', 'text' => __('Find a quiet room, away from TV and traffic.')],
                        ['icon' => 'wave', 'text' => __('Wear headphones or earphones — both ears, the right way round.')],
                        ['icon' => 'phone', 'text' => __('On an iPhone, turn off silent mode so the beeps can play.')],
                        ['icon' => 'user', 'text' => __('One person takes the test at a time.')],
                    ] as $tip)
                        <li class="flex items-start gap-3 rounded-2xl bg-paper px-4 py-3">
                            <x-icon :name="$tip['icon']" class="mt-0.5 size-5 shrink-0 text-sea-600" />
                            <span>{{ $tip['text'] }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-5 text-center text-sm text-ink/55">{{ __('First 7 short questions, then soft beeps in each ear.') }}</p>
                <button type="button" class="btn-primary mt-6 w-full !py-4 text-base" @click="stage = 'questions'">
                    {{ __('Start the test') }} <x-icon name="arrow-right" class="size-4 flip-rtl" />
                </button>
            </div>

            {{-- Questions --}}
            <div x-show="stage === 'questions'" x-cloak>
                <p class="text-sm font-semibold text-ink/50">
                    {{ __('Question') }} <span class="latin" x-text="q + 1"></span> / <span class="latin" x-text="questions.length"></span>
                </p>
                <h2 class="font-display mt-2 min-h-[4rem] text-2xl leading-snug font-semibold" x-text="questions[q]?.text"></h2>
                <div class="mt-6 grid gap-2.5">
                    @foreach ([[0, __('No')], [1, __('Sometimes')], [2, __('Often')]] as [$value, $label])
                        <button type="button" @click="answer({{ $value }})"
                                class="flex items-center justify-between rounded-2xl bg-white px-5 py-4 text-start font-semibold ring-1 ring-ink/10 transition hover:-translate-y-0.5 hover:ring-sea-500"
                                :class="answers[questions[q]?.key] === {{ $value }} ? '!ring-2 !ring-sea-600 bg-sea-50' : ''">
                            {{ $label }}
                            <x-icon name="chevron-right" class="size-5 text-ink/30 flip-rtl" />
                        </button>
                    @endforeach
                </div>
                <button type="button" x-show="q > 0" @click="q--" class="btn-ghost mt-4 !px-0 text-sm">
                    <x-icon name="arrow-left" class="size-4 flip-rtl" /> {{ __('Back') }}
                </button>
            </div>

            {{-- Volume --}}
            <div x-show="stage === 'volume'" x-cloak class="text-center">
                <div class="mx-auto grid size-16 place-items-center rounded-2xl bg-coral-100 text-coral-600">
                    <x-icon name="wave" class="size-8" />
                </div>
                <h2 class="font-display mt-5 text-2xl font-semibold">{{ __('Set your volume') }}</h2>
                <p class="mx-auto mt-2 max-w-sm text-sm text-ink/65">
                    {{ __('Put your headphones on and press play. Change your phone volume until the beep is easy to hear but still soft. Keep it there until the end.') }}
                </p>
                <button type="button" @click="playCalibration()" :disabled="playing"
                        class="mx-auto mt-6 grid size-24 place-items-center rounded-full bg-sea-600 text-white shadow-lg transition hover:scale-105 disabled:opacity-70"
                        :class="playing && 'animate-pulse'" aria-label="{{ __('Play') }}">
                    <svg viewBox="0 0 24 24" class="size-10 translate-x-0.5" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>
                </button>
                <p class="mt-3 text-sm font-semibold text-ink/50">{{ __('Play') }}</p>
                <button type="button" @click="startTones()" :disabled="!calibrated"
                        class="btn-primary mt-6 w-full !py-4 text-base disabled:opacity-40">
                    {{ __('The volume is set') }}
                </button>
                <p x-show="!calibrated" class="mt-2 text-xs text-ink/45">{{ __('Press play at least once first.') }}</p>
            </div>

            {{-- Tones --}}
            <div x-show="stage === 'tones'" x-cloak class="text-center">
                <div class="flex justify-center gap-2">
                    <template x-for="ear in ['right', 'left']" :key="ear">
                        <span class="rounded-full px-4 py-1.5 text-sm font-semibold transition"
                              :class="current().ear === ear ? 'bg-sea-600 text-white' : 'bg-ink/5 text-ink/40'"
                              x-text="ear === 'right' ? @js(__('Right ear')) : @js(__('Left ear'))"></span>
                    </template>
                </div>
                <p class="mt-5 text-sm font-semibold text-ink/50">
                    {{ __('Beep') }} <span class="latin" x-text="t + 1"></span> / <span class="latin" x-text="steps.length"></span>
                </p>
                <h2 class="font-display mt-1 text-2xl font-semibold">{{ __('Press play and listen closely') }}</h2>
                <p class="mt-1 text-sm text-ink/55">{{ __('Each beep lasts 3 seconds and may be very quiet.') }}</p>

                <button type="button" @click="playStep()" :disabled="playing"
                        class="mx-auto mt-6 grid size-24 place-items-center rounded-full bg-sea-600 text-white shadow-lg transition hover:scale-105 disabled:opacity-70"
                        :class="playing && 'animate-pulse'" aria-label="{{ __('Play') }}">
                    <svg viewBox="0 0 24 24" class="size-10 translate-x-0.5" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>
                </button>
                <p class="mt-3 text-xs text-ink/45" x-show="plays > 0 && plays < 3">{{ __('You can play it again if you were not sure.') }}</p>

                <div class="mt-6 grid grid-cols-2 gap-2.5">
                    <button type="button" @click="heard(true)" :disabled="plays === 0 || playing" class="btn-primary !py-4 disabled:opacity-40">
                        <x-icon name="check" class="size-5" /> {{ __('I heard it') }}
                    </button>
                    <button type="button" @click="heard(false)" :disabled="plays === 0 || playing" class="btn-ghost bg-white !py-4 ring-1 ring-ink/10 disabled:opacity-40">
                        <x-icon name="x" class="size-5" /> {{ __('I did not') }}
                    </button>
                </div>
            </div>

            {{-- Sending --}}
            <div x-show="stage === 'sending'" x-cloak class="py-10 text-center text-sm font-semibold text-ink/55">
                {{ __('Working out your result…') }}
            </div>
        </div>

        {{-- ───────────── Result ───────────── --}}
        @if ($result)
            @php
                $tone = match ($result['level']) {
                    \App\Support\HearingScreen::CLEAR => ['bg-sea-100 text-sea-800', 'check'],
                    \App\Support\HearingScreen::CHECK => ['bg-amber-100 text-amber-800', 'eye'],
                    default => ['bg-coral-100 text-coral-600', 'ear'],
                };
            @endphp
            <div class="card animate-pop overflow-hidden">
                <div class="{{ $tone[0] }} p-6 sm:p-8">
                    <x-icon :name="$tone[1]" class="size-8" />
                    <h2 class="font-display mt-3 text-2xl leading-snug font-semibold">{{ \App\Support\HearingScreen::levelLabel($result['level']) }}</h2>
                    <p class="mt-2 text-sm leading-relaxed opacity-90">
                        @switch($result['level'])
                            @case(\App\Support\HearingScreen::CLEAR)
                                {{ __('You heard every beep and noticed few everyday difficulties. A check-up every few years is still a good idea, sooner if anything changes.') }}
                                @break
                            @case(\App\Support\HearingScreen::CHECK)
                                {{ __('Your answers show a few signs that your hearing may not be fully normal. A full hearing test will give you a clear answer.') }}
                                @break
                            @default
                                {{ __('You missed several beeps or noticed many everyday difficulties. We recommend a full hearing test with our audiologist soon.') }}
                        @endswitch
                    </p>
                    @if ($result['tinnitus'] || $result['dizzy'])
                        <p class="mt-3 text-sm leading-relaxed opacity-90">
                            {{ $result['dizzy']
                                ? __('You also mentioned ringing or dizziness. Our audiologist can look into this at your visit.')
                                : __('You also mentioned ringing in your ears. Our audiologist can assess this with a tinnitus evaluation.') }}
                        </p>
                    @endif
                </div>

                <div class="p-6 sm:p-8">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-ink/50">
                                <th class="pb-2 text-start font-semibold">{{ __('Pitch') }}</th>
                                <th class="pb-2 text-center font-semibold">{{ __('Right ear') }}</th>
                                <th class="pb-2 text-center font-semibold">{{ __('Left ear') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/5">
                            @foreach (collect($frequencies)->sort() as $hz)
                                <tr>
                                    <td class="latin py-2.5 font-semibold tabular-nums">{{ number_format($hz) }} Hz</td>
                                    @foreach (['right', 'left'] as $ear)
                                        <td class="py-2.5 text-center">
                                            @if ($result['tones'][$ear][$hz])
                                                <span class="inline-flex items-center gap-1 font-semibold text-sea-700"><x-icon name="check" class="size-4" />{{ __('Heard') }}</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 font-semibold text-coral-600"><x-icon name="x" class="size-4" />{{ __('Missed') }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="mt-6 grid gap-2.5">
                        <button type="button" wire:click="bookFullTest" class="btn-primary w-full !py-4 text-base">
                            <x-icon name="calendar-check" /> {{ __('Book a full hearing test') }}
                        </button>
                        <p class="text-center text-xs text-ink/45">{{ __('Your result will be shared with our audiologist with your booking.') }}</p>
                        @if ($whatsapp || $phone)
                            <div class="mt-1 grid gap-2.5 {{ $whatsapp && $phone ? 'sm:grid-cols-2' : '' }}">
                                @if ($whatsapp)
                                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn-whatsapp w-full !py-3.5"><x-icon name="whatsapp" /> {{ __('Ask on WhatsApp') }}</a>
                                @endif
                                @if ($phone)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="btn-dark w-full !py-3.5"><x-icon name="phone" /> <span class="latin">{{ $phone }}</span></a>
                                @endif
                            </div>
                        @endif
                        <button type="button" wire:click="restart" @click="$dispatch('hearing-test-restart')" class="btn-ghost mt-1 w-full text-sm">
                            {{ __('Take the test again') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <p class="mt-6 text-center text-xs leading-relaxed text-ink/45">
            {{ __('This screening is not a medical test. Phones and headphones vary, so it cannot measure your exact hearing level or replace a full test by an audiologist. If you have sudden hearing loss, ear pain, discharge or severe dizziness, see a doctor today.') }}
        </p>
    </div>
</div>

@script
<script>
    Alpine.data('hearingTest', ({ questions, frequencies, finished }) => ({
        questions,
        stage: 'intro',
        finished,
        q: 0,
        answers: {},
        steps: ['right', 'left'].flatMap(ear => frequencies.map(hz => ({ ear, hz }))),
        t: 0,
        tones: { right: {}, left: {} },
        plays: 0,
        playing: false,
        calibrated: false,
        ctx: null,

        // Calibration is at a comfortable soft level; test beeps play 12 dB quieter.
        CAL_GAIN: 0.08,
        TEST_GAIN: 0.02,

        init() {
            // Each step is shorter or taller than the last, so bring the card back into view on phones.
            this.$watch('stage', () => this.$nextTick(() => {
                const top = this.$refs.box.getBoundingClientRect().top;
                if (top < 64 || top > window.innerHeight * 0.45) this.$refs.box.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }));
        },
        reset() {
            Object.assign(this, { stage: 'intro', finished: false, q: 0, answers: {}, t: 0, tones: { right: {}, left: {} }, plays: 0, calibrated: false });
        },
        progress() {
            const total = this.questions.length + 1 + this.steps.length;
            const done = this.stage === 'questions' ? this.q
                : this.stage === 'volume' ? this.questions.length
                : this.stage === 'tones' ? this.questions.length + 1 + this.t
                : total;
            return Math.round((done / total) * 100);
        },
        answer(value) {
            this.answers[this.questions[this.q].key] = value;
            setTimeout(() => {
                if (this.q < this.questions.length - 1) { this.q++; } else { this.stage = 'volume'; }
            }, 180);
        },
        current() { return this.steps[this.t] ?? this.steps[0]; },

        audio() {
            if (!this.ctx) { this.ctx = new (window.AudioContext || window.webkitAudioContext)(); }
            if (this.ctx.state === 'suspended') { this.ctx.resume(); }
            return this.ctx;
        },
        // One continuous tone, sent only to the chosen ear (or both).
        BEEP_SECONDS: 3,
        beep(hz, ear, gain) {
            const ctx = this.audio();
            const merger = ctx.createChannelMerger(2);
            merger.connect(ctx.destination);
            const start = ctx.currentTime + 0.08;
            const end = start + this.BEEP_SECONDS;
            const osc = ctx.createOscillator();
            const env = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = hz;
            // Short fade in and out so the tone starts and stops without a click.
            env.gain.setValueAtTime(0, start);
            env.gain.linearRampToValueAtTime(gain, start + 0.05);
            env.gain.setValueAtTime(gain, end - 0.05);
            env.gain.linearRampToValueAtTime(0, end);
            osc.connect(env);
            if (ear !== 'right') env.connect(merger, 0, 0);
            if (ear !== 'left') env.connect(merger, 0, 1);
            osc.start(start);
            osc.stop(end + 0.02);
            this.playing = true;
            setTimeout(() => { this.playing = false; }, (this.BEEP_SECONDS + 0.15) * 1000);
        },
        playCalibration() {
            this.beep(1000, 'both', this.CAL_GAIN);
            this.calibrated = true;
        },
        startTones() { this.t = 0; this.plays = 0; this.stage = 'tones'; },
        playStep() {
            const s = this.current();
            this.beep(s.hz, s.ear, this.TEST_GAIN);
            this.plays++;
        },
        heard(yes) {
            const s = this.current();
            this.tones[s.ear][s.hz] = yes;
            this.plays = 0;
            if (this.t < this.steps.length - 1) {
                this.t++;
            } else {
                this.stage = 'sending';
                $wire.finish(this.answers, this.tones).then(() => {
                    if ($wire.result) { this.finished = true; } else { this.reset(); }
                    this.stage = this.finished ? 'intro' : this.stage;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            }
        },
    }));
</script>
@endscript
