@extends('layouts.shop', ['title' => $legal['title'], 'page' => 'terms'])

@section('content')
  @include('partials.legal-page', ['version' => config('shop.legal.terms_version')])
@endsection
