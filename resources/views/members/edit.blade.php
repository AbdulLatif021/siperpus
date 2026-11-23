@extends('layouts.app')
@section('title', 'Ubah anggota')
@section('content')
    @include('members.form', ['member' => $member, 'action' => route('members.update', $member), 'method' => 'PUT'])
@endsection
