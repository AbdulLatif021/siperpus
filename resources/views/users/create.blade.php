@extends('layouts.app')
@section('title', 'Tambah akun petugas')
@section('content')
    @include('users.form', ['user' => null, 'action' => route('users.store'), 'method' => 'POST'])
@endsection
