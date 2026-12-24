import './bootstrap';
import './certificates';

// Count page views on the public site for the admin dashboard. Fires on the first
// load and after every wire:navigate; pages that are only prefetched don't count.
document.addEventListener('livewire:navigated', () => {
    if (! /^\/admin(\/|$)/.test(location.pathname)) {
        window.axios.post('/visit').catch(() => {});
    }
});
