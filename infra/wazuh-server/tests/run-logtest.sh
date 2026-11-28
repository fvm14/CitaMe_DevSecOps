#!/usr/bin/env bash
# Pruebas de las reglas de CitaMe con wazuh-logtest (deteccion como codigo).
# Ejecutar en el servidor Wazuh despues de cada cambio en citame_rules.xml:
#   sudo bash run-logtest.sh
# Cada caso envia uno o mas eventos en la misma sesion y verifica la regla
# que dispara el ULTIMO evento. Devuelve 1 si algun caso falla.
set -uo pipefail
LOGTEST=/var/ossec/bin/wazuh-logtest
pass=0; fail=0

ev() { # ev EVENTO SRCIP CUENTA [extra-json]
  printf '{"timestamp":"2026-11-28T12:00:00.000-05:00","app":"citame","event":"%s","severity":"warning","outcome":"failure","srcip":"%s","account":"%s","user_id":%s%s}\n' \
    "$1" "$2" "$3" "${USER_ID:-7}" "${4:-}"
}

check() { # check "descripcion" REGLA_ESPERADA <<< "eventos"
  local name="$1" expected="$2" input out got
  input="$(cat)"
  out="$(printf '%s\n' "$input" | "$LOGTEST" 2>&1)"
  got="$(printf '%s\n' "$out" | grep -oP "id: '\K[0-9]+" | tail -1)"
  if [[ "$got" == "$expected" ]]; then
    printf '  \033[32mOK\033[0m   %-58s regla %s\n' "$name" "$got"; pass=$((pass+1))
  else
    printf '  \033[31mFALLA\033[0m %-57s esperada %s, obtenida %s\n' "$name" "$expected" "${got:-ninguna}"; fail=$((fail+1))
  fi
}

echo "Reglas de CitaMe"
check "login exitoso"                 100101 <<< "$(ev auth.login.success 10.0.0.5 ana@citame.lab)"
check "login fallido"                 100102 <<< "$(ev auth.login.failed 10.0.0.5 ana@citame.lab)"
check "bloqueo de Laravel"            100103 <<< "$(ev auth.lockout 10.0.0.5 ana@citame.lab)"
check "cuenta inicial del seeder"     100112 <<< "$(ev auth.login.failed 10.0.0.6 eduardo.gamez@tecnacional.edu.ni)"
check "fuerza bruta (10 fallos)"      100110 <<< "$(for i in $(seq 1 10); do ev auth.login.failed 10.0.0.8 "u$i@citame.lab"; done)"
check "ingreso tras varios fallos"    100111 <<< "$(for i in 1 2 3; do ev auth.login.failed 10.0.0.9 ana@citame.lab; done; ev auth.login.success 10.0.0.9 ana@citame.lab)"
check "bloqueos repetidos (3)"        100104 <<< "$(for i in 1 2 3; do ev auth.lockout 10.0.0.10 ana@citame.lab; done)"
check "2FA incorrecto"                100107 <<< "$(ev auth.2fa.failed 10.0.0.11 medico@citame.lab)"
check "2FA incorrecto x5"             100108 <<< "$(for i in $(seq 1 5); do ev auth.2fa.failed 10.0.0.11 medico@citame.lab; done)"
check "cita ajena"                    100120 <<< "$(ev appointment.access_denied 10.0.0.12 pac@citame.lab ',"ability":"view","appointment_id":33')"
check "citas ajenas x5"               100121 <<< "$(for i in $(seq 1 5); do ev appointment.access_denied 10.0.0.12 pac@citame.lab ",\"ability\":\"view\",\"appointment_id\":$i"; done)"
check "consulta de cita"              100130 <<< "$(ev appointment.viewed 10.0.0.13 med@citame.lab ',"appointment_id":5')"
check "consulta excesiva (30)"        100131 <<< "$(for i in $(seq 1 30); do ev appointment.viewed 10.0.0.13 med@citame.lab ",\"appointment_id\":$i"; done)"
check "configuracion insegura"        100150 <<< "$(ev config.insecure 127.0.0.1 '' ',"details":"APP_DEBUG=true"')"
check "usuario eliminado"             100161 <<< "$(ev admin.user.deleted 10.0.0.14 admin@citame.lab ',"target_account":"x@citame.lab"')"

echo "Apache (reglas oficiales elevadas por CitaMe)"
check "inyeccion SQL en la URL"       100180 <<< '192.168.56.1 - - [28/Nov/2026:12:00:00 -0500] "GET /miscitas?id=1%27%20UNION%20SELECT%20password%20FROM%20users-- HTTP/1.1" 403 512 "-" "Mozilla/5.0"'
check "XSS en la URL"                 100180 <<< '192.168.56.1 - - [28/Nov/2026:12:00:01 -0500] "GET /login?q=%3Cscript%3Ealert(1)%3C/script%3E HTTP/1.1" 200 512 "-" "Mozilla/5.0"'

check "trafico anormal (300 peticiones)" 100181 <<< "$(for i in $(seq 1 300); do echo "192.168.56.77 - - [28/Nov/2026:12:01:00 -0500] \"GET /login?r=$i HTTP/1.1\" 200 4512 \"-\" \"Mozilla/5.0\""; done)"

echo
echo "Resultado: ${pass} OK, ${fail} con falla"
[[ $fail -eq 0 ]]
