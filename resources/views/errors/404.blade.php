@extends('layouts.error')
@section('code', '404')
@section('eyebrow', 'Page Not Found')
@section('heading', 'We Couldn’t Find That Page')
@section('message', 'The page you are looking for may have moved, or the link may be incorrect. Explore our collections instead.')
@section('actions')
<a class="btn solid" href="{{ url('/') }}">Back to Home</a>
  <a class="btn" href="{{ url('/collections') }}">Continue Shopping</a>
@endsection
