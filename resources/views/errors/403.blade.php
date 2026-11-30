@extends('layouts.app')
 
@section('titulo', 'Acceso denegado')
 
@section('contenido')
    <article class="aviso-error">
        <h1>403 · Acceso denegado</h1>
        <p>{{ $exception->getMessage() ?: 'No tienes permiso para ver esta página.' }}</p>
        <p>Tu rol actual es
           <strong>{{ auth()->user()?->nombreRol() }}</strong>.</p>
        <a href="{{ route('inicio') }}" role="button">Volver al inicio</a>
    </article>
@endsection
