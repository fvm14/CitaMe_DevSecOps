@extends('layouts.form')

@section('title', 'Activar segundo factor')

@section('content')
<div class="container mt--8 pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card bg-secondary shadow border-0">
                <div class="card-body px-lg-5 py-lg-5">
                    <div class="text-center text-muted mb-4">
                        <strong>Tu cuenta requiere un segundo factor</strong>
                        <p class="mt-2 mb-0">Escanea el codigo con Google Authenticator, Microsoft Authenticator o Aegis y escribe el codigo de 6 digitos.</p>
                    </div>

                    <div class="text-center mb-3">{!! $qr !!}</div>
                    <p class="text-center text-muted"><small>Clave manual: <code>{{ $secret }}</code></small></p>

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('2fa.enable') }}">
                        @csrf
                        <div class="form-group">
                            <input class="form-control text-center" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" autocomplete="one-time-code" required autofocus>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary my-2">Activar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
