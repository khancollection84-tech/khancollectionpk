@extends('layouts.error')
@section('code', '403')
@section('eyebrow', 'Restricted')
@section('heading', 'Access Restricted')
@section('message', 'This area is reserved for authorised staff. If you believe this is a mistake, please contact our team.')
@section('actions')
<a class="btn solid" href="{{ url('/') }}">Back to Home</a>
  <a class="btn" href="{{ url('/collections') }}">Continue Shopping</a>
@endsection
