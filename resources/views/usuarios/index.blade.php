@extends('layouts.app')
 
@section('titulo', 'Usuarios')
 
@section('contenido')
    <h1>Usuarios del sistema</h1>
    <p><a href="{{ route('usuarios.create') }}" role="button">+ Nuevo usuario</a></p>
 
    <table>
        <thead>
            <tr>
                <th>Nombre</th><th>Correo</th><th>Rol</th>
                <th>Ficha médica</th><th></th>
            </tr>
        </thead>
        <tbody>
        @foreach ($usuarios as $u)
            <tr>
                <td>{{ $u->name }}</td>
                <td>{{ $u->email }}</td>
                <td>{{ $u->nombreRol() }}</td>
                <td>{{ $u->personalMedico?->apellidos ?? '—' }}</td>
                <td class="acciones">
                    <a href="{{ route('usuarios.edit', $u) }}">Editar</a>
                    @unless ($u->is(auth()->user()))
                        <form method="POST"
                              action="{{ route('usuarios.destroy', $u) }}"
                              onsubmit="return confirm('¿Eliminar a este usuario?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="secondary">Eliminar</button>
                        </form>
                    @endunless
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
 
    {{ $usuarios->links() }}
@endsection
