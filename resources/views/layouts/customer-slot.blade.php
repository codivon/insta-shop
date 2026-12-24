{{-- ─────────────────────────────────────────────────────────
  Thin wrapper: mounts Livewire full-page components inside
  the customer mobile app shell. The page title flows through
  render()->title('...') as the $title layout variable.
──────────────────────────────────────────────────────────── --}}
@extends('layouts.customer')

@section('title', $title ?? 'فروشگاه '.\App\Support\Theme::resolve()['app_name'])

@section('content')
    {{ $slot }}
@endsection
