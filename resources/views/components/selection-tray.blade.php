{{-- Bottom tray listing the services picked with +; needs `picked` and `bookUrl()` in the parent x-data. --}}
<div x-show="picked.length" x-cloak
     x-transition:enter="transition duration-500 ease-[cubic-bezier(.22,1,.36,1)]" x-transition:enter-start="translate-y-[150%]"
     x-transition:leave="transition duration-300" x-transition:leave-end="translate-y-[150%]"
     class="safe-bottom fixed inset-x-0 bottom-0 z-40 px-4 pt-3">
    <div class="mx-auto flex max-w-xl items-center gap-3 rounded-full bg-ink p-1.5 ps-5 text-paper shadow-2xl shadow-ink/40">
        <p class="flex-1 text-sm font-semibold">
            <span x-text="picked.length" class="latin inline-grid size-6 place-items-center rounded-full bg-coral-500 text-xs font-bold"></span>
            <span x-text="picked.length === 1 ? @js(__('service selected')) : @js(__('services selected'))"></span>
        </p>
        <button type="button" @click="picked = []" class="hidden rounded-full px-3 py-2 text-xs font-semibold text-paper/60 hover:text-paper sm:block">{{ __('Clear') }}</button>
        <a :href="bookUrl()" wire:navigate class="btn-primary !py-3">{{ __('Continue') }} <x-icon name="arrow-right" class="size-4 flip-rtl" /></a>
    </div>
</div>
