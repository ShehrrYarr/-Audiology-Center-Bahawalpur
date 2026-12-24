<?php

use App\Models\NewsPost;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('News')] class extends Component
{
    use WithPagination;

    public function with(): array
    {
        return ['posts' => NewsPost::published()->with('images')->orderByDesc('is_pinned')->latest('published_at')->latest('id')->paginate(9)];
    }

    public function rendering($view): void
    {
        $view->layoutData(['description' => __('Updates, hearing tips and announcements from our centre.')]);
    }
}; ?>

<div class="container-x pt-8 pb-32 sm:pt-14 sm:pb-24">
    <p class="eyebrow animate-pop">{{ __('News') }}</p>
    <h1 class="font-display mt-4 max-w-3xl text-4xl leading-tight font-semibold tracking-tight text-balance animate-pop sm:text-6xl" style="animation-delay:.08s">{{ __('News and updates') }}</h1>
    <p class="mt-5 max-w-2xl text-lg leading-relaxed text-ink/65 animate-pop" style="animation-delay:.16s">{{ __('Updates, hearing tips and announcements from our centre.') }}</p>

    <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($posts as $post)
            <x-news-card :post="$post" :delay="($loop->index % 3) * 90" wire:key="news-{{ $post->id }}" />
        @empty
            <div class="card p-10 text-center sm:col-span-2 lg:col-span-3">
                <x-icon name="news" class="mx-auto size-9 text-ink/30" />
                <p class="mt-3 font-semibold">{{ __('No news yet. Please check back soon.') }}</p>
            </div>
        @endforelse
    </div>

    <div class="mt-10">{{ $posts->links() }}</div>
</div>
