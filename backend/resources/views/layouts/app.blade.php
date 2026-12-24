@extends('layouts.base')
@section('body')
@include('partials.public-nav')
<main>@yield('content')</main>
@include('partials.public-footer')
@endsection
