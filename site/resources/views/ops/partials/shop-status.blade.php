{{-- The shop status on /ops: the status now in its colour with the time left, and one button per status.
     Busy opens the picker for the extra wait and how long it lasts. --}}
@php($state = $status->state)
<div @class(['ops-status', 'is-'.$state->value]) role="group" aria-label="{{ __('status.title') }}">
  <p class="ops-status-now" role="status">
    <span class="dot" aria-hidden="true"></span>
    <b>{{ $state === \App\Enums\ShopState::Busy ? __('status.busy_label', ['n' => $status->extraMinutes]) : $state->label() }}</b>
    @if ($state === \App\Enums\ShopState::Busy)
      <small>{{ $status->minutesLeft() ? __('status.left', ['n' => $status->minutesLeft()]) : __('status.until_off') }}</small>
    @endif
  </p>
  <div class="ops-status-btns">
    <button type="button" class="ops-st open" aria-pressed="{{ $state === \App\Enums\ShopState::Open ? 'true' : 'false' }}" wire:click="setOpen">{{ __('status.state.open') }}</button>
    <button type="button" class="ops-st busy" aria-pressed="{{ $state === \App\Enums\ShopState::Busy ? 'true' : 'false' }}" wire:click="openBusy">{{ __('status.state.busy') }}</button>
    <button type="button" class="ops-st paused" aria-pressed="{{ $state === \App\Enums\ShopState::Paused ? 'true' : 'false' }}" wire:click="pause" wire:confirm="{{ __('status.pause_confirm') }}">{{ __('status.state.paused') }}</button>
  </div>
  @if ($status->changedBy)
    <small class="ops-status-by">{{ __('status.changed_by', ['name' => $status->changedBy, 'time' => $status->changedAt?->timezone(config('app.timezone'))->format('H:i')]) }}</small>
  @endif
</div>
