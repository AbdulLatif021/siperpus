@extends('layouts.app')
@section('title', 'Ubah buku')
@section('content')
    @include('books.form', ['book' => $book, 'action' => route('books.update', $book), 'method' => 'PUT'])
@endsection
