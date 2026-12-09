@extends('admin.layout')
@section('isi')
<div class="card" style="max-width:380px;margin:12vh auto 0">
  <h2>Masuk Pengaturan Mading</h2>
  @error('password')<div class="alert err">{{ $message }}</div>@enderror
  <form method="post" action="{{ route('admin.login') }}">
    @csrf
    <label for="password">Password</label>
    <input type="password" id="password" name="password" autofocus required>
    <p><button class="btn" type="submit">Masuk</button> <a class="btn ghost" href="{{ route('display') }}">Lihat layar</a></p>
  </form>
</div>
@endsection
