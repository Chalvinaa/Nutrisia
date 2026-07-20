@extends('layouts.ahli-gizi')
@section('title', 'Profil')
@section('content')
@include('partials.profil-form', ['username' => 'chalvina.gizi', 'peran' => 'Ahli Gizi', 'nama' => 'Chalvina Rahayu'])
@endsection
