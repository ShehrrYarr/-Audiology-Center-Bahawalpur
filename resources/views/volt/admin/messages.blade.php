<?php

use App\Models\ContactMessage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Messages')] class extends Component
{
    use WithPagination;

    #[Url(except: 'all')]
    public string $show = 'all';

    public function toggleRead(int $id): void
    {
        $message = ContactMessage::findOrFail($id);
        $message->update(['read_at' => $message->read_at ? null : now()]);
    }

    public function markAllRead(): void
    {
        ContactMessage::unread()->update(['read_at' => now()]);
    }

    public function updatedShow(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'messages' => ContactMessage::query()
                ->when($this->show === 'unread', fn ($q) => $q->unread())
                ->latest()
                ->paginate(20),
            'unread' => ContactMessage::unread()->count(),
        ];
    }
}; ?>

<div class="max-w-3xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Messages</h1>
            <p class="mt-1 text-sm text-ink/55">Sent from the Contact us page. {{ $unread }} unread.</p>
        </div>
        <div class="flex items-center gap-2">
            <div class="flex rounded-full bg-white p-1 ring-1 ring-ink/10">
                @foreach (['all' => 'All', 'unread' => 'Unread'] as $value => $label)
                    <button type="button" wire:click="$set('show', '{{ $value }}')"
                            @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold transition', 'bg-ink text-paper' => $show === $value, 'text-ink/60 hover:text-ink' => $show !== $value])>{{ $label }}</button>
                @endforeach
            </div>
            @if ($unread)
                <button type="button" wire:click="markAllRead" class="btn-ghost !py-2 text-sm">Mark all read</button>
            @endif
        </div>
    </div>

    <div class="mt-6 grid gap-3">
        @forelse ($messages as $m)
            <article wire:key="msg-{{ $m->id }}" @class(['card p-5', 'ring-2 !ring-coral-300' => ! $m->read_at])>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="flex items-center gap-2 font-semibold">
                            @unless ($m->read_at) <span class="size-2 rounded-full bg-coral-500" aria-label="Unread"></span> @endunless
                            {{ $m->name }}
                            @if ($m->locale === 'ur') <span class="rounded-full bg-sand px-2 py-0.5 text-[11px] font-semibold text-ink/60">Urdu</span> @endif
                        </p>
                        <p class="mt-0.5 text-sm text-ink/55">
                            <a href="tel:+{{ $m->phoneDigits() }}" class="hover:text-sea-700">{{ $m->phone }}</a>
                            · <time datetime="{{ $m->created_at->toIso8601String() }}" title="{{ $m->created_at->format('d M Y, g:i a') }}">{{ $m->created_at->diffForHumans() }}</time>
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <a href="https://wa.me/{{ $m->phoneDigits() }}" target="_blank" rel="noopener" class="grid size-9 place-items-center rounded-full bg-[#1faa53] text-white" aria-label="WhatsApp {{ $m->name }}"><x-icon name="whatsapp" class="size-4" /></a>
                        <a href="tel:+{{ $m->phoneDigits() }}" class="grid size-9 place-items-center rounded-full bg-ink text-paper" aria-label="Call {{ $m->name }}"><x-icon name="phone" class="size-4" /></a>
                        <button type="button" wire:click="toggleRead({{ $m->id }})" class="rounded-full px-3 text-xs font-semibold text-ink/60 ring-1 ring-ink/10 hover:bg-white hover:text-ink">
                            {{ $m->read_at ? 'Mark unread' : 'Mark read' }}
                        </button>
                    </div>
                </div>
                <p class="mt-3 leading-relaxed whitespace-pre-line text-ink/80" @if ($m->locale === 'ur') dir="rtl" @endif>{{ $m->message }}</p>
            </article>
        @empty
            <div class="card p-10 text-center">
                <x-icon name="message" class="mx-auto size-8 text-ink/30" />
                <p class="mt-3 font-semibold">{{ $show === 'unread' ? 'No unread messages.' : 'No messages yet.' }}</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $messages->links() }}</div>
</div>
