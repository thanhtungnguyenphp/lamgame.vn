{{-- T-003 anti-bot fields: honeypot, signed render time, optional Cloudflare Turnstile. See App\Http\Middleware\GuardAuthAbuse --}}
<div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden" aria-hidden="true">
    <label for="company_url">Website</label>
    <input type="text" name="company_url" id="company_url" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="form_token" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) now()->timestamp) }}">
@include('partials.turnstile-widget')
