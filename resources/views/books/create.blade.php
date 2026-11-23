@extends('layouts.app')
@section('title', 'Tambah buku')
@section('content')
    @include('books.form', ['book' => null, 'action' => route('books.store'), 'method' => 'POST'])
@endsection
