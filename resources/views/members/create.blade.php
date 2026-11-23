@extends('layouts.app')
@section('title', 'Tambah anggota')
@section('content')
    @include('members.form', ['member' => null, 'action' => route('members.store'), 'method' => 'POST'])
@endsection
