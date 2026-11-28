@extends('layouts.form')

@section('title', 'Verificacion en dos pasos')

@section('content')
<div class="container mt--8 pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card bg-secondary shadow border-0">
                <div class="card-body px-lg-5 py-lg-5">
                    <div class="text-center text-muted mb-4">
                        <strong>Escribe el codigo de tu aplicacion de autenticacion</strong>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('2fa.verify') }}">
                        @csrf
                        <div class="form-group">
                            <input class="form-control text-center" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" autocomplete="one-time-code" required autofocus>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary my-2">Verificar</button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('logout') }}" class="text-center">
                        @csrf
                        <button type="submit" class="btn btn-link text-muted"><small>Cerrar sesion</small></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
