@extends('layouts.error')
@section('code', '419')
@section('eyebrow', 'Session Expired')
@section('heading', 'Your Session Has Expired')
@section('message', 'For your security this page timed out. Please refresh and try again — your bag is safe.')
@section('actions')
<button class="btn solid" type="button" onclick="location.reload()">Refresh Page</button>
  <a class="btn" href="{{ url('/') }}">Back to Home</a>
@endsection
