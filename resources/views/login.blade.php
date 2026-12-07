<!doctype html>
<html lang="es">
<meta charset="utf-8">
<title>Iniciar sesión en exam-omr</title>
<main>
    <h1>Iniciar sesión en exam-omr</h1>
    @if ($errors->any())
        <p role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="post" action="{{ route('login') }}">
        @csrf
        <label>Correo <input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required></label>
        <label>Contraseña <input name="password" type="password" autocomplete="current-password" required></label>
        <button type="submit">Ingresar</button>
    </form>
</main>
</html>
