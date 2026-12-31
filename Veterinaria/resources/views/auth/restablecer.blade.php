@extends('auth.plantilla')
@section('titulo', 'Crea tu contraseña')
@section('contenido')
  @if ($error)
    @unless ($errors->any())
      <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $error }}</div>
    @endunless
    <p class="mt-4 text-slate-600">
      @if ($conCorreo)
        <a href="{{ route('password.request') }}" class="font-semibold text-vet-700 hover:underline">Pide un enlace nuevo</a> con el correo de tu cuenta.
      @else
        Pide un enlace nuevo a la persona que administra el sistema.
      @endif
    </p>
  @else
    <p class="mt-2 break-words text-slate-600">Cuenta: <strong>{{ $correo }}</strong></p>
    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <input type="email" name="correo_electronico" value="{{ $correo }}" autocomplete="username" readonly hidden>
      @foreach (['password' => 'Nueva contraseña (mínimo 8 caracteres)', 'password_confirmation' => 'Repite la contraseña'] as $campo => $etiqueta)
        <div>
          <label for="{{ $campo }}" class="block text-sm font-semibold text-slate-900">{{ $etiqueta }}</label>
          <input id="{{ $campo }}" name="{{ $campo }}" type="password" minlength="8" maxlength="255" required autocomplete="new-password" @if ($loop->first) autofocus @endif
                 class="mt-2 block w-full rounded-2xl border border-slate-300 px-3 py-2.5 text-slate-900 shadow-sm outline-none ring-2 ring-transparent focus:border-vet-500 focus:ring-vet-500" />
        </div>
      @endforeach
      <button type="submit" class="w-full rounded-2xl bg-vet-600 px-4 py-3 font-semibold text-white shadow-md hover:bg-vet-700">Guardar contraseña</button>
    </form>
  @endif
@endsection
