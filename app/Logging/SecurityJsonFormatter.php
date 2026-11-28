<?php

namespace App\Logging;

use Monolog\Formatter\NormalizerFormatter;
use Monolog\LogRecord;

/**
 * Formato plano de una linea JSON por evento de seguridad.
 *
 * Ejemplo:
 * {"timestamp":"2026-11-28T16:40:01.123-05:00","app":"citame","event":"auth.login.failed",
 *  "severity":"warning","outcome":"failure","srcip":"192.168.56.1","account":"ana@correo.pe",...}
 *
 * Se usa un esquema plano (sin "context" anidado) para que el decoder JSON
 * de Wazuh tome "srcip" como campo estatico, lo que permite la respuesta
 * activa (firewall-drop) y las reglas con <same_srcip/>.
 */
class SecurityJsonFormatter extends NormalizerFormatter
{
    public function __construct()
    {
        parent::__construct('Y-m-d\TH:i:s.vP');
    }

    public function format(LogRecord $record): string
    {
        $base = [
            'timestamp' => $record->datetime->format($this->dateFormat),
            'app' => 'citame',
            'event' => $record->message,
            'severity' => strtolower($record->level->getName()),
        ];

        $context = $this->normalize($record->context);

        return json_encode(
            array_merge($base, is_array($context) ? $context : []),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        )."\n";
    }
}
