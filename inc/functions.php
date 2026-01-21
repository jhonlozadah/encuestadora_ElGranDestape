<?php
// inc/functions.php
declare(strict_types=1);

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function fecha_es(?string $date = null): string {
    $dt = $date ? new DateTime($date) : new DateTime();

    $dias  = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
    $meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];

    $diaSem = $dias[(int)$dt->format('w')];
    $dia    = $dt->format('d');
    $mes    = $meses[(int)$dt->format('n') - 1];
    $anio   = $dt->format('Y');

    return "{$diaSem}, {$dia} de {$mes} de {$anio}";
}
