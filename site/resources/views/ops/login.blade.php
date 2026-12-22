@extends('layouts.ops', ['title' => __('ops.login')])

@section('content')
<main class="ops-login">
  <form method="post" action="{{ route('ops.login.store') }}" class="ops-card">
    @csrf
    <span class="ops-login-logo">@include('partials.logo')</span>
    <h1>{{ __('ops.login') }}</h1>
    <label class="field @error('email') err @enderror"><span>{{ __('ops.email') }}</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" dir="ltr">@error('email')<small class="field-err">{{ $message }}</small>@enderror</label>
    <label class="field"><span>{{ __('ops.password') }}</span><input type="password" name="password" required autocomplete="current-password" dir="ltr"></label>
    <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('ops.remember') }}</label>
    <button type="submit" class="btn primary block">{{ __('ops.login_go') }}</button>
  </form>
  @if (Route::has('ops.dev-login'))
    <form method="post" action="{{ route('ops.dev-login') }}" class="ops-dev-login">
      @csrf
      <button type="submit" class="btn outline sm">{{ __('ops.dev_login') }}</button>
    </form>
  @endif
</main>
@endsection
