@extends('layouts.error')
@section('code', '500')
@section('eyebrow', 'Something Went Wrong')
@section('heading', 'We’re Having a Moment')
@section('message', 'An unexpected error occurred on our side. Our team has been notified — please try again shortly.')
@section('actions')
<a class="btn solid" href="{{ url('/') }}">Back to Home</a>
  <a class="btn" href="{{ url('/collections') }}">Continue Shopping</a>
@endsection
