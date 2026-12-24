<?php

use App\Models\Certificate;
use App\Support\Settings;
use App\Support\Team;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.admin')] #[Title('Certificates')] class extends Component
{
    public ?int $editing = null;

    public string $title = '';

    public string $person = '';

    public function edit(int $id): void
    {
        $certificate = Certificate::findOrFail($id);
        $this->resetValidation();
        [$this->editing, $this->title, $this->person] = [$id, $certificate->title, $certificate->person];
    }

    public function update(): void
    {
        $this->title = trim($this->title);
        $data = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'person' => ['required', Rule::in(array_column(Team::founders(), 'slug'))],
        ], ['title.required' => 'Write a title for this certificate.']);

        $certificate = Certificate::findOrFail($this->editing);
        if ($certificate->person !== $data['person']) {
            $data['sort'] = (int) Certificate::where('person', $data['person'])->max('sort') + 1;
        }
        $certificate->update($data);
        $this->reset('editing', 'title', 'person');
    }

    public function move(int $id, string $to): void
    {
        Certificate::findOrFail($id)->move($to);
    }

    public function delete(int $id): void
    {
        Certificate::findOrFail($id)->delete();
    }

    public function with(): array
    {
        return [
            'groups' => Certificate::byPerson(),
            'names' => collect(Team::founders())->mapWithKeys(fn ($p) => [$p['slug'] => $p['name']['en']]),
            'mark' => Settings::labName(),
        ];
    }
}; ?>

<div class="max-w-4xl">
    <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Certificates</h1>
    <p class="mt-1 text-sm text-ink/55">Shown on the <a href="{{ route('about') }}#certificates-title" target="_blank" class="font-semibold underline underline-offset-2 hover:text-ink">About us page</a> of your website.</p>

    {{-- Add --}}
    <section class="card mt-5 p-4 sm:p-6" wire:ignore aria-labelledby="add-title"
             x-data="certificateUploader({ url: '{{ route('admin.certificates.store', absolute: false) }}', mark: {{ Js::from($mark) }}, person: '', maxTitle: 150 })"
             @beforeunload.window="if (items.length) $event.preventDefault()">
        <h2 id="add-title" class="text-lg font-semibold">Add certificates</h2>

        <fieldset class="mt-4" :disabled="busy">
            <legend class="field-label">Whose certificates are these?</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($names as $slug => $name)
                    <label class="cursor-pointer rounded-full px-4 py-2.5 text-sm font-semibold ring-1 transition has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-sea-500"
                           :class="person === '{{ $slug }}' ? 'bg-ink text-paper ring-ink' : 'bg-white text-ink/70 ring-ink/15 hover:ring-ink/40'">
                        <input type="radio" x-model="person" value="{{ $slug }}" class="sr-only"> {{ $name }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <label class="mt-4 flex cursor-pointer flex-col items-center gap-1 rounded-2xl border-2 border-dashed px-4 py-7 text-center transition has-focus-visible:outline-2 has-focus-visible:outline-sea-500"
               :class="[dragging ? 'border-sea-500 bg-sea-50' : 'border-ink/15 hover:border-sea-400 hover:bg-sea-50/50', saving && 'pointer-events-none opacity-50']"
               @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; add($event.dataTransfer.files)">
            <x-icon name="upload" class="size-6 text-sea-600" />
            <span class="text-sm font-semibold">Choose pictures</span>
            <span class="text-xs text-ink/55">You can pick several at once. They’re made smaller and get a faint “{{ $mark }}” watermark.</span>
            <input type="file" accept="image/*" multiple class="sr-only" :disabled="saving" @change="add($event.target.files); $event.target.value = ''">
        </label>
        <p x-cloak x-show="preparing" class="mt-3 text-sm text-ink/60" role="status">Preparing pictures…</p>

        <ul class="mt-4 grid gap-3" x-show="items.length" x-cloak>
            <template x-for="(item, i) in items" :key="item.key">
                <li class="flex gap-3 rounded-2xl bg-paper/70 p-3 ring-1 ring-ink/5 sm:gap-4">
                    <a :href="item.preview" target="_blank" class="block h-20 w-28 shrink-0 overflow-hidden rounded-lg bg-white ring-1 ring-ink/10 sm:h-24 sm:w-32" title="Open full size">
                        <img :src="item.preview" alt="" class="size-full object-contain">
                    </a>
                    <div class="min-w-0 flex-1">
                        <label class="field-label !text-xs" :for="'title-' + item.key">Title</label>
                        <input type="text" :id="'title-' + item.key" x-model="item.title" @input="item.error = ''" maxlength="150" placeholder="For example: Cochlear implant mapping course" :disabled="saving" class="field !rounded-xl !px-3 !py-2.5 !text-sm">
                        <p x-show="item.error" x-text="item.error" class="field-error" role="alert"></p>
                    </div>
                    <button type="button" @click="remove(item.key)" :disabled="saving" class="grid size-9 shrink-0 place-items-center rounded-full text-ink/45 hover:bg-ink/5 hover:text-coral-600" aria-label="Remove this picture"><x-icon name="x" class="size-4" /></button>
                </li>
            </template>
        </ul>

        <template x-for="message in errors"><p x-text="message" class="field-error" role="alert"></p></template>
        <p x-cloak x-show="notice" x-text="notice" class="mt-4 rounded-2xl bg-sea-50 px-4 py-3 text-sm font-semibold text-sea-800 ring-1 ring-sea-100" role="status"></p>

        <button type="button" x-cloak x-show="items.length" @click="save()" :disabled="busy" class="btn-primary mt-4 w-full sm:w-auto">
            <span x-text="saving ? 'Adding…' : (items.length === 1 ? 'Add certificate' : `Add ${items.length} certificates`)"></span>
        </button>
    </section>

    {{-- Existing --}}
    @php $icon = 'grid size-9 place-items-center rounded-full text-ink/60 ring-1 ring-ink/10 transition hover:text-ink hover:ring-ink/30 disabled:pointer-events-none disabled:opacity-30'; @endphp
    @foreach ($groups as $slug => $list)
        <section class="mt-8" wire:key="group-{{ $slug }}">
            <h2 class="text-lg font-semibold">{{ $names[$slug] }} <span class="text-sm font-normal text-ink/50">{{ $list->count() }}</span></h2>
            @if ($list->count() > 1)
                <p class="mt-0.5 text-sm text-ink/55">Put the most important ones first. Visitors see the first few before pressing “Show all”.</p>
            @endif
            <ul class="mt-3 grid gap-2.5">
                @forelse ($list as $c)
                    <li wire:key="certificate-{{ $c->id }}" class="card flex flex-wrap items-center gap-3 p-3 sm:flex-nowrap sm:gap-4">
                        <a href="{{ $c->url() }}" target="_blank" class="block h-16 w-22 shrink-0 overflow-hidden rounded-lg bg-white ring-1 ring-ink/10" title="Open full size">
                            <img src="{{ $c->thumbUrl() }}" alt="" loading="lazy" class="size-full object-contain">
                        </a>
                        @if ($editing === $c->id)
                            <form wire:submit="update" class="min-w-0 flex-1 basis-52">
                                <label class="sr-only" for="edit-title">Title</label>
                                <input id="edit-title" type="text" wire:model="title" maxlength="150" autofocus class="field !rounded-xl !px-3 !py-2 !text-sm">
                                @error('title') <p class="field-error">{{ $message }}</p> @enderror
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <label class="sr-only" for="edit-person">Belongs to</label>
                                    <select id="edit-person" wire:model="person" class="rounded-full border-0 bg-white py-1.5 ps-3 pe-8 text-sm ring-1 ring-ink/10">
                                        @foreach ($names as $value => $name) <option value="{{ $value }}">{{ $name }}</option> @endforeach
                                    </select>
                                    <button class="btn-dark !px-4 !py-1.5">Save</button>
                                    <button type="button" wire:click="$set('editing', null)" class="px-2 text-sm font-semibold text-ink/60 hover:text-ink">Cancel</button>
                                </div>
                            </form>
                        @else
                            <p class="min-w-0 flex-1 text-sm font-semibold break-words" dir="auto">{{ $c->title }}</p>
                            <div class="flex w-full justify-end gap-1.5 sm:w-auto">
                                <button type="button" wire:click="move({{ $c->id }}, 'first')" @disabled($loop->first) class="{{ $icon }} !w-auto px-3 text-xs font-semibold">First</button>
                                <button type="button" wire:click="move({{ $c->id }}, '-1')" @disabled($loop->first) class="{{ $icon }}" aria-label="Move up"><x-icon name="chevron-down" class="size-4 rotate-180" /></button>
                                <button type="button" wire:click="move({{ $c->id }}, '1')" @disabled($loop->last) class="{{ $icon }}" aria-label="Move down"><x-icon name="chevron-down" class="size-4" /></button>
                                <button type="button" wire:click="edit({{ $c->id }})" class="{{ $icon }}" aria-label="Edit title or person"><x-icon name="edit" class="size-4" /></button>
                                <button type="button" wire:click="delete({{ $c->id }})" wire:confirm="Delete “{{ $c->title }}”? This can’t be undone." class="{{ $icon }} hover:!text-coral-600" aria-label="Delete"><x-icon name="trash" class="size-4" /></button>
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="rounded-2xl border border-dashed border-ink/15 px-4 py-6 text-center text-sm text-ink/55">No certificates yet.</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</div>
