@php
  $customizerHidden = 'customizer-hide';
  $configData = Helper::appClasses();

  $statusCode = $statusCode ?? 'Error';
  $title = $title ?? 'Something went wrong';
  $message = $message ?? 'The request could not be completed.';
  $image = $image ?? 'assets/img/illustrations/errors/generic.png';
@endphp

@extends('layouts/blanklayout')

@section('title', $statusCode . ' - ' . $title)

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-misc.scss'])
  <style>
    .app-error-page {
      min-height: calc(100vh - 8rem);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 3rem 1rem;
    }

    .app-error-panel {
      width: min(100%, 980px);
      text-align: center;
    }

    .app-error-code {
      color: var(--bs-primary);
      font-size: clamp(4rem, 12vw, 8rem);
      font-weight: 700;
      line-height: 1;
      margin-bottom: 1rem;
    }

    .app-error-title {
      font-size: clamp(1.5rem, 4vw, 2.25rem);
      font-weight: 600;
      margin-bottom: .75rem;
    }

    .app-error-message {
      color: var(--bs-secondary-color);
      font-size: 1rem;
      margin: 0 auto 1.75rem;
      max-width: 560px;
    }

    .app-error-image {
      display: block;
      width: min(100%, 560px);
      max-height: 360px;
      object-fit: contain;
      margin: 2rem auto 0;
    }
  </style>
@endsection

@section('content')
  <div class="container-xxl app-error-page">
    <div class="app-error-panel">
      <div class="app-error-code">{{ $statusCode }}</div>
      <h1 class="app-error-title">{{ $title }}</h1>
      <p class="app-error-message">{{ $message }}</p>
      <a href="{{ url('/') }}" class="btn btn-primary">Back to home</a>
      <img src="{{ asset($image) }}" alt="{{ $statusCode }} error illustration" class="app-error-image">
    </div>
  </div>
@endsection
