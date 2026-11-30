@extends('layouts.app')
 
@section('titulo', 'Editar usuario')
 
@section('contenido')
    <h1>Editar usuario</h1>
    <form method="POST" action="{{ route('usuarios.update', $usuario) }}"
          novalidate>
        @csrf
        @method('PUT')
        @include('usuarios._form')
        <small>Deja las contraseñas vacías para conservar la actual.</small>
        <div class="acciones">
            <button type="submit">Actualizar</button>
            <a href="{{ route('usuarios.index') }}">Cancelar</a>
        </div>
    </form>
@endsection
