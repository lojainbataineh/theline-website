{{-- Web admin dashboard: the shop status with its colour and time left, the three buttons, the busy picker and the
     recent changes. wire:poll keeps it in step with changes made on /ops or the app. --}}
@php
    use App\Enums\ShopState;
    $state = $status->state;
    $tone = ['open' => '#007A3D', 'busy' => '#B7791F', 'paused' => '#CE1126'][$state->value];
@endphp
<x-filament-widgets::widget>
  <x-filament::section wire:poll.10s>
    <x-slot name="heading">{{ __('status.title') }}</x-slot>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px 20px">
      <div role="status" style="display:flex;align-items:center;gap:10px">
        <span aria-hidden="true" style="width:14px;height:14px;border-radius:50%;background:{{ $tone }}"></span>
        <span style="font-size:1.15rem;font-weight:700;color:{{ $tone }}">
          {{ $state === ShopState::Busy ? __('status.busy_label', ['n' => $status->extraMinutes]) : $state->label() }}
        </span>
        @if ($state === ShopState::Busy)
          <span class="fi-color-gray" style="opacity:.75">{{ $status->minutesLeft() ? __('status.left', ['n' => $status->minutesLeft()]) : __('status.until_off') }}</span>
        @endif
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:8px">
        <x-filament::button color="success" :outlined="$state !== ShopState::Open" wire:click="setOpen">{{ __('status.state.open') }}</x-filament::button>
        <x-filament::button color="warning" :outlined="$state !== ShopState::Busy" wire:click="openBusy">{{ __('status.state.busy') }}</x-filament::button>
        <x-filament::button color="danger" :outlined="$state !== ShopState::Paused" wire:click="pause" wire:confirm="{{ __('status.pause_confirm') }}">{{ __('status.state.paused') }}</x-filament::button>
      </div>
    </div>
    <p style="margin-top:6px;opacity:.75">{{ __('status.state_hint.'.$state->value) }}</p>
    {{-- Which one closes ordering now (protocol Step 10, item 10) --}}
    @if ($status->closedBy() === 'hours')
      <p role="status" style="margin-top:6px;font-weight:700;color:#CE1126">🕘 {{ __('hours.team.closed_hours') }} · {{ __('hours.team.opens', ['when' => \App\Shop\OpeningHours::opensLabel()]) }}</p>
    @elseif ($status->closedBy() === 'pause')
      <p role="status" style="margin-top:6px;font-weight:700;color:#CE1126">⏸ {{ __('hours.team.closed_pause') }}</p>
    @elseif ($closes = \App\Shop\OpeningHours::closesAt())
      <p style="margin-top:6px;opacity:.75">{{ __('hours.team.closes', ['t' => \App\Shop\OrderTimes::clock($closes)]) }}</p>
    @endif

    @if ($busyOpen)
      <form wire:submit="saveBusy" style="margin-top:16px;padding:16px;border:1px solid rgba(183,121,31,.5);border-radius:12px">
        <fieldset>
          <legend style="font-weight:700;margin-bottom:8px">{{ __('status.extra') }}</legend>
          <div style="display:flex;flex-wrap:wrap;gap:14px">
            @foreach (\App\Shop\ShopStatus::EXTRA_MINUTES as $m)
              <label style="display:flex;align-items:center;gap:6px"><input type="radio" wire:model="busyExtra" value="{{ $m }}"> {{ __('status.extra_n', ['n' => $m]) }}</label>
            @endforeach
          </div>
        </fieldset>
        <fieldset style="margin-top:14px">
          <legend style="font-weight:700;margin-bottom:8px">{{ __('status.duration') }}</legend>
          <div style="display:flex;flex-wrap:wrap;gap:14px">
            @foreach (['30', '60', '120', 'off'] as $d)
              <label style="display:flex;align-items:center;gap:6px"><input type="radio" wire:model="busyFor" value="{{ $d }}"> {{ __('status.duration_n.'.$d) }}</label>
            @endforeach
          </div>
        </fieldset>
        @error('busyExtra')<p style="color:#CE1126">{{ $message }}</p>@enderror
        @error('busyFor')<p style="color:#CE1126">{{ $message }}</p>@enderror
        <div style="display:flex;gap:8px;margin-top:16px">
          <x-filament::button type="submit" color="warning">{{ __('status.set_busy') }}</x-filament::button>
          <x-filament::button color="gray" wire:click="closeBusy">{{ __('status.cancel') }}</x-filament::button>
        </div>
      </form>
    @endif

    @if ($history->isNotEmpty())
      <details style="margin-top:14px">
        <summary style="cursor:pointer;font-weight:600">{{ __('status.history') }}</summary>
        <ul style="margin-top:8px;display:grid;gap:4px">
          @foreach ($history as $change)
            <li>
              <b>{{ $change->status->label() }}</b>@if ($change->extra_minutes) ({{ __('status.extra_n', ['n' => $change->extra_minutes]) }})@endif
              · {{ $change->user?->name ?? __('status.someone') }}
              · {{ __('status.source.'.$change->source) }}
              · <time datetime="{{ $change->created_at->toIso8601String() }}">{{ $change->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</time>
            </li>
          @endforeach
        </ul>
      </details>
    @endif
  </x-filament::section>
</x-filament-widgets::widget>
