@extends('seo-test::layout')

@section('title', 'Alle Produkte')

@section('content')
    @foreach ($products as $product)
        <p>{{ $product->name }}</p>
    @endforeach
@endsection
