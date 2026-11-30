@extends('layouts.app')
@section('title', 'Admin login')
@section('content')
<div class="login-panel mx-auto">
    <p class="eyebrow">Administration</p>
    <h1 class="h2">Welcome back</h1>
    <p class="text-secondary mb-4">Sign in to manage your help centre tutorials.</p>
    <form method="post" action="{{ route('login') }}" class="card card-body p-4">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control @error('password') is-invalid @enderror" name="password" id="password" required autocomplete="current-password">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-primary">Sign in</button>
    </form>
    <p class="small text-secondary mt-3">Accounts are provisioned by your administrator.</p>
</div>
@endsection
