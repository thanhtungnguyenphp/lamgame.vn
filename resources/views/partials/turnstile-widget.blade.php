{{-- T-003: Cloudflare Turnstile widget (only when TURNSTILE_SITE_KEY is set). Checked by App\Http\Middleware\GuardAuthAbuse.
     The script is pushed to the layout so it also renders inside Bagisto's Vue <x-shop::form>. --}}
@if (config('services.turnstile.site_key'))
    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="auto" style="margin:12px 0"></div>
    @once
        @push('scripts')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce
@endif
