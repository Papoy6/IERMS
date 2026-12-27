<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Atur ulang kata sandi · IERMS</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:linear-gradient(160deg,#0f4c5c,#16354e);color:#12303d;font:15px/1.5 "Segoe UI",system-ui,-apple-system,Roboto,sans-serif}
.box{background:#fff;border-radius:16px;padding:30px;width:100%;max-width:400px}
h1{font-size:1.25rem;margin:0 0 6px}
label{display:block;font-weight:600;font-size:.82rem;margin:14px 0 4px}
input{width:100%;border:1px solid #cdd9de;border-radius:8px;padding:11px 12px;font:inherit}
button{width:100%;background:#0f6b66;color:#fff;border:0;border-radius:8px;padding:12px;font:inherit;font-weight:700;cursor:pointer;margin-top:16px}
.err{color:#b42318;font-size:.82rem;margin-top:6px}
</style>
</head>
<body>
<main class="box">
 <h1>Atur ulang kata sandi</h1>
 <form method="POST" action="{{ route('password.update') }}" novalidate>
  @csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <label for="email">Email</label>
  <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required>
  @error('email')<div class="err" role="alert">{{ $message }}</div>@enderror
  <label for="password">Kata sandi baru</label>
  <input id="password" type="password" name="password" autocomplete="new-password" required>
  @error('password')<div class="err" role="alert">{{ $message }}</div>@enderror
  <label for="password_confirmation">Ulangi kata sandi baru</label>
  <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
  <button type="submit">Simpan kata sandi</button>
 </form>
</main>
</body>
</html>
