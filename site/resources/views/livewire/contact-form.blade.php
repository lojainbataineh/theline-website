<form class="pg-card" wire:submit="send" novalidate>
  <h2 class="pg-h">{{ __('pages.contact.form_title') }}</h2>

  @if ($sent)
    <p class="ok-box" role="status">{{ __('pages.contact.sent') }}</p>
  @endif

  <div class="two-col">
    <label class="field @error('firstName') err @enderror"><span>{{ __('pages.contact.first_name') }} *</span>
      <input type="text" wire:model="firstName" autocomplete="given-name" maxlength="80" required>
      @error('firstName') <small class="field-err">{{ $message }}</small> @enderror
    </label>
    <label class="field @error('lastName') err @enderror"><span>{{ __('pages.contact.last_name') }} *</span>
      <input type="text" wire:model="lastName" autocomplete="family-name" maxlength="80" required>
      @error('lastName') <small class="field-err">{{ $message }}</small> @enderror
    </label>
  </div>
  <label class="field @error('phone') err @enderror"><span>{{ __('pages.contact.form_phone') }}</span>
    <input type="tel" wire:model="phone" inputmode="tel" placeholder="07XXXXXXXX" dir="ltr" autocomplete="tel">
    @error('phone') <small class="field-err">{{ $message }}</small> @enderror
  </label>
  <label class="field @error('email') err @enderror"><span>{{ __('pages.contact.form_email') }} *</span>
    <input type="email" wire:model="email" dir="ltr" autocomplete="email" required>
    @error('email') <small class="field-err">{{ $message }}</small> @enderror
  </label>
  <label class="field @error('message') err @enderror"><span>{{ __('pages.contact.message') }} *</span>
    <textarea wire:model="message" maxlength="2000" required></textarea>
    @error('message') <small class="field-err">{{ $message }}</small> @enderror
  </label>
  {{-- Spam guard: hidden from people and screen readers; bots that fill it are ignored (ContactForm) --}}
  <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
    <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
  </div>
  <button class="btn primary block" type="submit" wire:loading.attr="disabled">{{ __('pages.contact.send') }}</button>
</form>
