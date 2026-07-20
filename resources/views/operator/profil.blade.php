@extends('layouts.operator')
@section('title', 'Profil')
@section('content')
@include('partials.profil-form', ['username' => 'rina.op', 'peran' => 'Operator', 'nama' => 'Rina Astuti'])
@endsection
