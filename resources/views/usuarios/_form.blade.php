<label>Nombre
    <input name="name" value="{{ old('name', $usuario->name) }}"
           @error('name') aria-invalid="true" @enderror>
    @error('name') <small>{{ $message }}</small> @enderror
</label>
 
<label>Correo electrónico
    <input type="email" name="email"
           value="{{ old('email', $usuario->email) }}"
           @error('email') aria-invalid="true" @enderror>
    @error('email') <small>{{ $message }}</small> @enderror
</label>
 
<label>Rol
    <select name="rol" @error('rol') aria-invalid="true" @enderror>
        <option value="">Selecciona…</option>
        @foreach (\App\Models\User::ROLES as $clave => $etiqueta)
            <option value="{{ $clave }}"
                @selected(old('rol', $usuario->rol) === $clave)>
                {{ $etiqueta }}
            </option>
        @endforeach
    </select>
    @error('rol') <small>{{ $message }}</small> @enderror
</label>
 
<label>Contraseña
    <input type="password" name="password" autocomplete="new-password"
           @error('password') aria-invalid="true" @enderror>
    @error('password') <small>{{ $message }}</small> @enderror
</label>
 
<label>Confirmar contraseña
    <input type="password" name="password_confirmation"
           autocomplete="new-password">
</label>
