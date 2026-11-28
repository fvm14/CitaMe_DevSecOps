<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\SecurityLog;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;

/**
 * Segundo factor TOTP para administradores y medicos.
 *
 * Flujo:
 *  1. Primer ingreso: /2fa/setup muestra un QR, el usuario lo escanea y
 *     confirma con un codigo (/2fa/enable).
 *  2. Ingresos siguientes: tras la contrasena, /2fa/challenge pide el codigo
 *     de 6 digitos (/2fa/verify, limitado a 5 intentos por minuto).
 */
class TwoFactorController extends Controller
{
    public function __construct(private Google2FA $google2fa)
    {
    }

    public function setup(Request $request)
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('2fa.challenge');
        }

        // El secreto vive en sesion hasta que el usuario lo confirma.
        $secret = $request->session()->get('two_factor_pending_secret');
        if (! $secret) {
            $secret = $this->google2fa->generateSecretKey(32);
            $request->session()->put('two_factor_pending_secret', $secret);
        }

        $otpauth = $this->google2fa->getQRCodeUrl(config('security.two_factor.issuer'), $user->email, $secret);
        $qr = (new Writer(new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd())))->writeString($otpauth);

        return view('auth.two-factor.setup', [
            'qr' => $qr,
            'secret' => trim(chunk_split($secret, 4, ' ')),
        ]);
    }

    public function enable(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);

        $secret = $request->session()->get('two_factor_pending_secret');
        if (! $secret || ! $this->google2fa->verifyKey($secret, $request->input('code'), 1)) {
            SecurityLog::warning('auth.2fa.setup_failed', ['outcome' => 'failure']);

            return back()->withErrors(['code' => 'El codigo no es valido. Revisa la hora de tu telefono e intenta de nuevo.']);
        }

        $user = $request->user();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('two_factor_pending_secret');
        $request->session()->put('two_factor_passed', true);
        $request->session()->regenerate();

        SecurityLog::notice('auth.2fa.enabled');

        return redirect()->intended('/home');
    }

    public function challenge(Request $request)
    {
        if (! $request->user()->hasTwoFactorEnabled()) {
            return redirect()->route('2fa.setup');
        }

        return view('auth.two-factor.challenge');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()
            || ! $this->google2fa->verifyKey($user->two_factor_secret, $request->input('code'), 1)) {
            SecurityLog::warning('auth.2fa.failed', ['outcome' => 'failure']);

            return back()->withErrors(['code' => 'Codigo incorrecto.']);
        }

        $request->session()->put('two_factor_passed', true);
        $request->session()->regenerate();

        SecurityLog::info('auth.2fa.success');

        return redirect()->intended('/home');
    }
}
