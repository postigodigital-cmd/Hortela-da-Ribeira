<?php
// Datas ocupadas · Hortelã da Ribeira
// Lê os calendários iCal (Booking, Airbnb, reservas diretas) e devolve só as datas ocupadas, sem nomes nem outros dados.
// Uma reserva fecha as duas casas, por isso todos os calendários são somados num só.
//
// Os links ficam em /home/<conta>/calendario-config.php, fora da pasta pública e nunca no repositório:
//   <?php return ['calendarios' => [
//       'booking-casa-1' => 'https://...',
//       'airbnb-casa-2'  => 'https://...',
//       'diretas'        => 'https://...',
//   ]];
// Sem esse ficheiro, ou com um calendário por ler há mais de MAX_IDADE, responde ok=false e o site esconde o calendário.
const VALIDADE  = 1800;      // volta a ler os calendários de 30 em 30 minutos
const NOVA_TENTATIVA = 300;  // espera depois de uma leitura falhada
const MAX_IDADE = 43200;     // 12 h: a partir daqui a cópia guardada já não serve

date_default_timezone_set('Europe/Lisbon');

function obter($origem) {
    if (is_file($origem)) return file_get_contents($origem);
    if (stripos($origem, 'webcal://') === 0) $origem = 'https://' . substr($origem, 9);
    if (stripos($origem, 'https://') !== 0) return false;
    if (function_exists('curl_init')) {
        $c = curl_init($origem);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; calendario)']);
        $r = curl_exec($c);
        return curl_getinfo($c, CURLINFO_HTTP_CODE) === 200 ? $r : false;
    }
    return @file_get_contents($origem, false, stream_context_create(['http' => ['timeout' => 8]]));
}

function dia($params, $valor) {
    if (!preg_match('/^(\d{4})(\d{2})(\d{2})(T(\d{6})(Z?))?$/', trim($valor), $m)) return null;
    if (empty($m[4])) return "$m[1]-$m[2]-$m[3]";
    $lisboa = new DateTimeZone('Europe/Lisbon');
    $fuso = $lisboa;
    if ($m[6] === 'Z') $fuso = new DateTimeZone('UTC');
    elseif (preg_match('/TZID="?([^";:]+)/', $params, $t)) { try { $fuso = new DateTimeZone($t[1]); } catch (Exception $e) {} }
    return (new DateTime("$m[1]$m[2]$m[3]T$m[5]", $fuso))->setTimezone($lisboa)->format('Y-m-d');
}

// Devolve [[entrada, saída], ...] ou null se o texto não for um calendário completo
function ler_ics($txt) {
    if (!is_string($txt) || strpos($txt, 'BEGIN:VCALENDAR') === false || strpos($txt, 'END:VCALENDAR') === false) return null;
    $txt = preg_replace('/\r?\n[ \t]/', '', $txt);
    preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $txt, $eventos);
    $r = [];
    foreach ($eventos[1] as $e) {
        if (preg_match('/^STATUS:CANCELLED/mi', $e)) continue;
        if (!preg_match('/^DTSTART([^:\r\n]*):(\S+)/m', $e, $a) || !($ini = dia($a[1], $a[2]))) return null;
        $fim = preg_match('/^DTEND([^:\r\n]*):(\S+)/m', $e, $b) ? dia($b[1], $b[2]) : null;
        if (!$fim || $fim <= $ini) $fim = date('Y-m-d', strtotime("$ini +1 day"));
        $r[] = [$ini, $fim];
    }
    return $r;
}

function juntar($datas) {
    sort($datas);
    $r = [];
    foreach ($datas as $d) {
        $n = count($r) - 1;
        if ($n >= 0 && $d[0] <= $r[$n][1]) $r[$n][1] = max($r[$n][1], $d[1]);
        else $r[] = $d;
    }
    return $r;
}

function responder($dados) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    echo json_encode($dados);
    exit;
}

$pasta = dirname(__DIR__);
$cfg = is_file("$pasta/calendario-config.php") ? include "$pasta/calendario-config.php" : null;
$origens = is_array($cfg) ? array_filter($cfg['calendarios'] ?? []) : [];
if (!$origens) responder(['ok' => false]);

$ficheiro = "$pasta/calendario-cache.json";
$fh = @fopen($ficheiro, 'c+');
if ($fh) flock($fh, LOCK_EX);
$cache = $fh ? (json_decode(stream_get_contents($fh), true) ?: []) : [];

$agora = time(); $novo = []; $datas = []; $ok = true; $maisAntigo = $agora;
foreach ($origens as $nome => $origem) {
    $chave = $nome . ':' . md5($origem);
    $c = $cache[$chave] ?? ['lido' => 0, 'tentado' => 0, 'datas' => []];
    if ($agora - $c['lido'] >= VALIDADE && $agora - $c['tentado'] >= NOVA_TENTATIVA) {
        $c['tentado'] = $agora;
        $lidas = ler_ics(obter($origem));
        if ($lidas !== null) { $c['lido'] = $agora; $c['datas'] = $lidas; }
        else error_log("calendario.php: falhou a leitura de $nome");
    }
    if ($agora - $c['lido'] > MAX_IDADE) $ok = false;
    $maisAntigo = min($maisAntigo, $c['lido']);
    $datas = array_merge($datas, $c['datas']);
    $novo[$chave] = $c;
}
if ($fh) { ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($novo)); fclose($fh); @chmod($ficheiro, 0600); }
if (!$ok) responder(['ok' => false]);

$hoje = date('Y-m-d');
$ocupado = array_values(array_filter(juntar($datas), function ($d) use ($hoje) { return $d[1] > $hoje; }));
responder(['ok' => true, 'hoje' => $hoje, 'atualizado' => date('c', $maisAntigo), 'ocupado' => $ocupado]);
