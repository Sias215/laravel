@switch($icon)
    @case('home')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3.75 10.5 12 3.75l8.25 6.75V20.25a.75.75 0 0 1-.75.75h-4.5v-6h-6v6H4.5a.75.75 0 0 1-.75-.75V10.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
        @break
    @case('house')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 10.5 12 4.5l7.5 6V19.5a.75.75 0 0 1-.75.75H15v-4.5h-6V20.25H5.25A.75.75 0 0 1 4.5 19.5v-9Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
        @break
    @case('building')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 20.25h15M6 20.25V5.25A1.5 1.5 0 0 1 7.5 3.75h9A1.5 1.5 0 0 1 18 5.25v15" stroke="currentColor" stroke-width="1.6"/><path d="M9 7.5h1.5M9 11.25h1.5M9 15h1.5M13.5 7.5H15M13.5 11.25H15M13.5 15H15" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        @break
    @case('store')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 9.75 6.75 4.5h10.5l2.25 5.25M4.5 9.75h15M4.5 9.75V19.5h15V9.75" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9.75 19.5v-4.5h4.5v4.5" stroke="currentColor" stroke-width="1.6"/></svg>
        @break
    @case('car')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 15.75h15M6.75 15.75v1.5M17.25 15.75v1.5M5.25 15.75l1.2-4.2A1.5 1.5 0 0 1 7.89 10.5h8.22a1.5 1.5 0 0 1 1.44 1.05l1.2 4.2" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="7.5" cy="16.5" r="1.25" stroke="currentColor" stroke-width="1.6"/><circle cx="16.5" cy="16.5" r="1.25" stroke="currentColor" stroke-width="1.6"/></svg>
        @break
    @case('banknotes')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="1.5" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="2.25" stroke="currentColor" stroke-width="1.6"/></svg>
        @break
    @case('calendar')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.75" y="4.5" width="16.5" height="15.75" rx="1.5" stroke="currentColor" stroke-width="1.6"/><path d="M8 3.75v3M16 3.75v3M3.75 9.75h16.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        @break
    @case('card')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5.25" width="18" height="13.5" rx="1.5" stroke="currentColor" stroke-width="1.6"/><path d="M3 9.75h18M7 14.25h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        @break
    @case('users')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15.75 8.25a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 19.5a5.25 5.25 0 0 1 10.5 0M17.25 11.25a3 3 0 1 0-1.2-5.75M18.75 19.5a4.5 4.5 0 0 0-3-4.24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        @break
    @case('scroll')
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7.5 4.5h9A1.5 1.5 0 0 1 18 6v12.75l-1.5-1.125L15 18.75l-1.5-1.125L12 18.75l-1.5-1.125L9 18.75l-1.5-1.125L6 18.75V6a1.5 1.5 0 0 1 1.5-1.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 8.25h6M9 11.25h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        @break
    @default
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8.25 4.5h7.5A1.5 1.5 0 0 1 17.25 6v13.5L12 16.5l-5.25 3V6a1.5 1.5 0 0 1 1.5-1.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
@endswitch
