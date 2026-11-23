@extends('layouts.app')
@section('title', 'Ubah akun')
@section('content')
    @include('users.form', ['user' => $user, 'action' => route('users.update', $user), 'method' => 'PUT'])
@endsection
