<?php
// Reservas diretas em iCal, para o Booking e o Airbnb importarem: https://horteladaribeira.pt/reservas-<chave>.ics (ver .htaccess)
// Leva só datas. A chave é criada automaticamente e aparece na página de cada pedido (reserva.php).
require __DIR__ . '/reservas-comum.php';
$chave = com_reservas(function (&$d) { return $d['chave']; });
if ($chave === false) { http_response_code(503); exit; }
if (!hash_equals($chave, (string)($_GET['k'] ?? ''))) { http_response_code(404); exit; }
$reservas = reservas_aceites();
if ($reservas === false) { http_response_code(503); exit; }
header('Content-Type: text/calendar; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$l = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Hortela da Ribeira//Reservas diretas//PT', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH'];
foreach ($reservas as $t => $r) {
    array_push($l, 'BEGIN:VEVENT', 'UID:' . substr(hash('sha256', $t), 0, 24) . '@horteladaribeira.pt', 'DTSTAMP:' . gmdate('Ymd\THis\Z'),
        'DTSTART;VALUE=DATE:' . str_replace('-', '', $r[0]), 'DTEND;VALUE=DATE:' . str_replace('-', '', $r[1]),
        'SUMMARY:Reservado', 'END:VEVENT');
}
$l[] = 'END:VCALENDAR';
echo implode("\r\n", $l) . "\r\n";
