<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="referrer" content="same-origin" />
  <meta name="robots" content="noindex" />
  <title>@yield('titulo') | {{ $clinica['nombre'] }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { theme: { extend: {
      fontFamily: { sans: ['Instrument Sans', 'ui-sans-serif', 'system-ui'] },
      colors: { vet: { 50: '#F0FDFA', 100: '#CCFBF1', 500: '#0D9488', 600: '#0F766E', 700: '#115E59' } },
    } } }
  </script>
  <style>h1 { font-family: 'Red Hat Text', 'Instrument Sans', sans-serif; }</style>
</head>
<body class="m-0 font-sans bg-gradient-to-br from-vet-50 via-white to-vet-100">
  <main class="min-h-screen grid place-items-center p-6">
    <section class="w-full max-w-md rounded-3xl bg-white p-6 md:p-10 shadow-2xl ring-1 ring-vet-100">
      <p class="text-sm font-semibold text-vet-700">{{ $clinica['nombre'] }}</p>
      <h1 class="mt-1 text-2xl font-bold text-slate-900">@yield('titulo')</h1>

      @if (session('status'))
        <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
      @endif
      @if ($errors->any())
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>
      @endif

      @yield('contenido')

      <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-vet-700 hover:underline">Volver al inicio de sesión</a></p>
    </section>
  </main>
</body>
</html>
