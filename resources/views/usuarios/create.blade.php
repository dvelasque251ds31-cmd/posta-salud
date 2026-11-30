@extends('layouts.app')
 
@section('titulo', 'Nuevo usuario')
 
@section('contenido')
    <h1>Nuevo usuario</h1>
    <form method="POST" action="{{ route('usuarios.store') }}" novalidate>
        @csrf
        @include('usuarios._form')
        <div class="acciones">
            <button type="submit">Guardar</button>
            <a href="{{ route('usuarios.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
