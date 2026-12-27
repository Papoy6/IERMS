<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · IERMS</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:linear-gradient(160deg,#0f4c5c,#16354e);color:#12303d;font:15px/1.5 "Segoe UI",system-ui,-apple-system,Roboto,sans-serif}
.box{background:#fff;border-radius:16px;padding:30px;width:100%;max-width:400px;box-shadow:0 20px 50px rgba(0,0,0,.25)}
.brand{display:flex;gap:12px;align-items:center;margin-bottom:6px}
.logo{width:42px;height:42px;border-radius:10px;background:#3cc9b0;color:#0b3a35;font-weight:700;display:grid;place-items:center}
h1{font-size:1.3rem;margin:0}.sub{color:#5f7783;font-size:.85rem;margin:0}
p.lead{color:#5f7783;margin:14px 0 18px}
label{display:block;font-weight:600;font-size:.82rem;margin:14px 0 4px}
input[type=email],input[type=password]{width:100%;border:1px solid #cdd9de;border-radius:8px;padding:11px 12px;font:inherit}
input:focus{outline:2px solid #0f6b66;outline-offset:1px}
.err{color:#b42318;font-size:.82rem;margin-top:6px}
.row{display:flex;align-items:center;gap:8px;margin:14px 0 18px;font-size:.85rem}
button{width:100%;background:#0f6b66;color:#fff;border:0;border-radius:8px;padding:12px;font:inherit;font-weight:700;cursor:pointer}
button:hover{background:#0c5a56}
.demo{margin-top:20px;padding-top:14px;border-top:1px solid #e3edf0;font-size:.78rem;color:#5f7783}
.demo code{background:#eef3f6;padding:1px 6px;border-radius:4px}
.demo div{margin-top:3px}
</style>
</head>
<body>
<main class="box">
 <div class="brand"><div class="logo">IE</div><div><h1>IERMS</h1><p class="sub">Ruang kerja pendampingan evaluasi</p></div></div>
 <p class="lead">Masuk untuk membuka modul EPSS dan SDI.</p>
 @if (session('ok'))<div style="background:#e6f4f1;border:1px solid #bfe3dc;border-radius:8px;padding:8px 12px;margin-bottom:10px;font-size:.85rem" role="status">{{ session('ok') }}</div>@endif
 <form method="POST" action="{{ route('login.store') }}" novalidate>
  @csrf
  <label for="email">Email</label>
  <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" autofocus required>
  @error('email')<div class="err" role="alert">{{ $message }}</div>@enderror
  <label for="password">Kata sandi</label>
  <input id="password" type="password" name="password" autocomplete="current-password" required>
  @error('password')<div class="err" role="alert">{{ $message }}</div>@enderror
  <div class="row"><input id="remember" type="checkbox" name="remember" value="1"><label for="remember" style="margin:0;font-weight:400">Ingat saya di perangkat ini</label></div>
  <button type="submit">Masuk</button>
 </form>
 <p style="margin:14px 0 0;font-size:.85rem"><a href="{{ route('password.request') }}" style="color:#0f6b66">Lupa kata sandi?</a></p>
 @if (app()->environment('local'))
  <div class="demo">Akun demo (kata sandi <code>password</code>):
   @foreach (['superadmin' => 'Super Admin', 'adminpusat' => 'Admin Pusat', 'produsen' => 'Produsen Data', 'walidata' => 'Walidata', 'pimpinan' => 'Pimpinan'] as $u => $n)
    <div><code>{{ $u }}@ierms.test</code> · {{ $n }}</div>
   @endforeach
  </div>
 @endif
</main>
</body>
</html>
