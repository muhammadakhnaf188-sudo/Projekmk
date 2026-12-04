<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - PassGo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { color-scheme:light; --page:#f3f7f5; --surface:#ffffff; --border:#e1ebe5; --gold:#07513f; --muted:#718078; --text:#18372e; }
        body { min-height:100vh; display:grid; place-items:center; padding:20px; background:radial-gradient(ellipse at 50% 20%,#e4f4ec 0,transparent 42%),var(--page); color:var(--text); }
        .login-card { width:420px; max-width:100%; padding:30px; border:1px solid var(--border); border-radius:15px; background:var(--surface); box-shadow:0 24px 70px #18372e18; }
        .brand-mark { display:grid; width:48px; height:48px; place-items:center; margin:0 auto 13px; border-radius:13px; background:#e4f4ec; color:var(--gold); font-size:1.35rem; }
        .login-subtitle { color:var(--muted); font-size:.86rem; }
        .form-label { color:#53685f; font-size:.85rem; }
        .form-control { background:#ffffff; border-color:var(--border); color:var(--text); }
        .form-control:focus { background:#ffffff; border-color:var(--gold); color:var(--text); box-shadow:0 0 0 .2rem #07513f22; }
        .form-control::placeholder { color:#84938c; }
        .btn-primary { --bs-btn-color:#ffffff; --bs-btn-bg:var(--gold); --bs-btn-border-color:var(--gold); --bs-btn-hover-color:#ffffff; --bs-btn-hover-bg:#0b6751; --bs-btn-hover-border-color:#0b6751; font-weight:600; }
        .alert-danger { --bs-alert-color:#ffb4b4; --bs-alert-bg:#301a1c; --bs-alert-border-color:#603034; }
    </style>
</head>
<body>
<main class="login-card">
    <div class="text-center mb-4">
        <div class="brand-mark"><i class="bi bi-compass"></i></div>
        <h1 class="h4 mb-1">PASSGO</h1>
        <div class="login-subtitle">Back Office Admin</div>
    </div>
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('login.submit') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="admin@example.com" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" id="password" name="password" type="password" placeholder="Masukkan password" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
</main>
</body>
</html>
