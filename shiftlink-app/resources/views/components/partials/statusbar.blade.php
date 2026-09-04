@props(['dark' => false])
<div class="statusbar{{ $dark ? ' dark' : '' }}" aria-hidden="true">
    <span>{{ now()->format('H:i') }}</span>
    <span class="sbr"><x-ic name="signal" /><x-ic name="wifi" /><x-ic name="battery" /></span>
</div>
