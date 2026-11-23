@extends('layouts.app')
@section('title', 'Ubah eksemplar')
@section('content')
    @include('copies.form', ['copy' => $copy, 'action' => route('copies.update', $copy), 'method' => 'PUT', 'statuses' => $statuses])
@endsection
