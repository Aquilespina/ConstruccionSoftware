@extends('auth.plantilla')
@section('titulo', '¿Olvidaste tu contraseña?')
@section('contenido')
  @if ($conCorreo)
    <p class="mt-2 text-slate-600">Escribe el correo de tu cuenta y te enviaremos un enlace para elegir otra.</p>
    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
      @csrf
      <div>
        <label for="correo_electronico" class="block text-sm font-semibold text-slate-900">Correo electrónico</label>
        <input id="correo_electronico" name="correo_electronico" type="email" value="{{ old('correo_electronico') }}" maxlength="100" required autofocus autocomplete="username"
               class="mt-2 block w-full rounded-2xl border border-slate-300 px-3 py-2.5 text-slate-900 shadow-sm outline-none ring-2 ring-transparent focus:border-vet-500 focus:ring-vet-500" />
      </div>
      <button type="submit" class="w-full rounded-2xl bg-vet-600 px-4 py-3 font-semibold text-white shadow-md hover:bg-vet-700">Enviar enlace</button>
    </form>
  @else
    <p class="mt-4 text-slate-600">Pide a la persona que administra el sistema un enlace para crear una contraseña nueva.</p>
  @endif
@endsection
