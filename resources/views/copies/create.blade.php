@extends('layouts.app')
@section('title', 'Tambah eksemplar')
@section('content')
    @include('copies.form', ['copy' => null, 'action' => route('copies.store'), 'method' => 'POST', 'statuses' => []])
@endsection
