{{-- Password show/hide toggle (eye icon). Place inside a `relative`
     wrapper directly after a password input; the input needs `pr-11`
     so its text never runs under the button. The click handler lives
     in the bundled resources/js/app.js (the CSP blocks inline
     scripts). The button swaps the input type password <-> text and
     swaps the eye / eye-off icon, updating aria-pressed and the
     aria-label from the data-show-label / data-hide-label strings. --}}
<button type="button" data-password-toggle
        data-show-label="{{ __('ui.auth.show_password') }}"
        data-hide-label="{{ __('ui.auth.hide_password') }}"
        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-stone-500 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-emerald-700"
        aria-label="{{ __('ui.auth.show_password') }}" aria-pressed="false" title="{{ __('ui.auth.show_password') }}">
    <span data-password-icon-show>@include('partials.icon', ['name' => 'eye'])</span>
    <span data-password-icon-hide class="hidden">@include('partials.icon', ['name' => 'eye-off'])</span>
</button>
