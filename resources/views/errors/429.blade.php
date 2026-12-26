@extends('layouts.error')
@section('code', '429')
@section('eyebrow', 'Slow Down')
@section('heading', 'Too Many Requests')
@section('message', 'We received a lot of requests from you in a short time. Please wait a moment and try again.')
@section('actions')
<a class="btn solid" href="{{ url('/') }}">Back to Home</a>
  <a class="btn" href="{{ url('/collections') }}">Continue Shopping</a>
@endsection
