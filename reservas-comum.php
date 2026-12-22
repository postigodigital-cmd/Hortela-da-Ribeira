<?php
// Funções partilhadas pelo pedido de reserva, pela página de aceitar/recusar e pelo calendário · Hortelã da Ribeira
// Os dados ficam em /home/<conta>/ , fora da pasta pública:
//   pedido-config.php       conta de email (SMTP)
//   calendario-config.php   links iCal do Booking e do Airbnb (nunca no repositório):
//                           <?php return ['calendarios' => ['booking-casa-2' => 'https://...', 'airbnb-casa-2' => 'https://...']];
//   reservas-diretas.json   pedidos do site e reservas aceites (criado automaticamente)
//   calendario-cache.json   última leitura dos calendários (criado automaticamente)
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

const VALIDADE  = 1800;      // volta a ler os calendários de 30 em 30 minutos
const NOVA_TENTATIVA = 300;  // espera depois de uma leitura falhada
const MAX_IDADE = 43200;     // 12 h: a partir daqui a cópia guardada já não serve
const EMAIL_QUINTA = 'geral@horteladaribeira.pt';

date_default_timezone_set('Europe/Lisbon');

function pasta() { return dirname(__DIR__); }

/* ------------------------------------------------------------------ email */
// $para pode ter vários destinatários; só o primeiro aparece no email (os outros recebem cópia oculta)
function smtp_enviar($c, $para, $assunto, $corpo, $replyTo, &$erro, $nome = 'Site Hortelã da Ribeira', $html = null) {
    $para = (array)$para;
    $host = $c['host'] ?? 'mail.horteladaribeira.pt';
    $porta = $c['porta'] ?? 465;
    $user = $c['utilizador'] ?? EMAIL_QUINTA; $pass = $c['palavra_passe'] ?? '';
    $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
    $s = @stream_socket_client("ssl://$host:$porta", $en, $es, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) { $erro = "ligacao: $es"; return false; }
    stream_set_timeout($s, 15);
    $ler = function() use ($s) { $r = ''; while (($l = fgets($s, 1024)) !== false) { $r .= $l; if (isset($l[3]) && $l[3] === ' ') break; } return $r; };
    $cmd = function($c, $ok) use ($s, $ler, &$erro) { if ($c !== null) fwrite($s, $c . "\r\n"); $r = $ler(); if (substr($r, 0, 3) !== $ok) { $erro = trim($r); return false; } return true; };
    if (!$cmd(null, '220')) return false;
    if (!$cmd('EHLO horteladaribeira.pt', '250')) return false;
    if (!$cmd('AUTH LOGIN', '334')) return false;
    if (!$cmd(base64_encode($user), '334')) return false;
    if (!$cmd(base64_encode($pass), '235')) { $erro = 'autenticacao: ' . $erro; return false; }
    if (!$cmd("MAIL FROM:<$user>", '250')) return false;
    foreach ($para as $p) if (!$cmd("RCPT TO:<$p>", '250')) return false;
    if (!$cmd('DATA', '354')) return false;
    $msg  = "From: =?UTF-8?B?" . base64_encode($nome) . "?= <$user>\r\n";
    $msg .= "To: <$para[0]>\r\nReply-To: <$replyTo>\r\nSubject: $assunto\r\n";
    $msg .= "Date: " . date('r') . "\r\nMessage-ID: <" . bin2hex(random_bytes(8)) . "@horteladaribeira.pt>\r\n";
    $msg .= "MIME-Version: 1.0\r\n";
    $parte = function ($tipo, $t) { return "Content-Type: $tipo; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($t)); };
    if ($html === null) $msg .= $parte('text/plain', $corpo);
    else {
        $lim = 'hr' . bin2hex(random_bytes(12));
        $msg .= "Content-Type: multipart/alternative; boundary=\"$lim\"\r\n\r\n--$lim\r\n" . $parte('text/plain', $corpo)
              . "--$lim\r\n" . $parte('text/html', $html) . "--$lim--\r\n";
    }
    if (!$cmd($msg . "\r\n.", '250')) return false;
    $cmd('QUIT', '221'); fclose($s); return true;
}
function assunto($t) { return '=?UTF-8?B?' . base64_encode($t) . '?='; }

/* ------------------------------------------------------------------ pedidos e reservas diretas */
// Abre o ficheiro em exclusivo, deixa $f alterar a lista e volta a gravar. Devolve o que $f devolver, ou false se não conseguir gravar.
function com_reservas($f) {
    $fh = @fopen(pasta() . '/reservas-diretas.json', 'c+');
    if (!$fh) return false;
    @chmod(pasta() . '/reservas-diretas.json', 0600);
    flock($fh, LOCK_EX);
    $txt = stream_get_contents($fh);
    $d = $txt === '' ? [] : json_decode($txt, true);
    if (!is_array($d)) { fclose($fh); error_log('reservas-diretas.json ilegível'); return false; }
    $d += ['chave' => bin2hex(random_bytes(16)), 'pedidos' => []];
    // apaga os pedidos cuja saída foi há mais de 90 dias
    $limite = date('Y-m-d', strtotime('-90 days'));
    $d['pedidos'] = array_filter($d['pedidos'], function ($p) use ($limite) { return $p['saida'] >= $limite; });
    $r = $f($d);
    $novo = json_encode($d, JSON_UNESCAPED_UNICODE);
    if ($novo === false) { fclose($fh); return false; }
    if ($novo !== $txt) { rewind($fh); fwrite($fh, $novo); ftruncate($fh, strlen($novo)); fflush($fh); }
    fclose($fh);
    return $r;
}
function reservas_aceites($exceto = null) {
    return com_reservas(function (&$d) use ($exceto) {
        $r = [];
        foreach ($d['pedidos'] as $t => $p) if ($p['estado'] === 'aceite' && $t !== $exceto) $r[$t] = [$p['chegada'], $p['saida']];
        return $r;
    });
}

/* ------------------------------------------------------------------ calendários iCal */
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

// Lê os calendários das plataformas. ok=false se não houver nenhum configurado ou se algum estiver por ler há demasiado tempo.
// $fresco: usado ao aceitar um pedido; volta a ler já e só aceita uma leitura acabada de fazer.
function plataformas($fresco = false) {
    $cfg = is_file(pasta() . '/calendario-config.php') ? include pasta() . '/calendario-config.php' : null;
    $origens = is_array($cfg) ? array_filter($cfg['calendarios'] ?? []) : [];
    if (!$origens) return ['ok' => false, 'datas' => []];
    $fh = @fopen(pasta() . '/calendario-cache.json', 'c+');
    if ($fh) flock($fh, LOCK_EX);
    $cache = $fh ? (json_decode(stream_get_contents($fh), true) ?: []) : [];
    $agora = time(); $novo = []; $datas = []; $ok = true; $maisAntigo = $agora;
    foreach ($origens as $nome => $origem) {
        $chave = $nome . ':' . md5($origem);
        $c = $cache[$chave] ?? ['lido' => 0, 'tentado' => 0, 'datas' => []];
        if ($fresco || ($agora - $c['lido'] >= VALIDADE && $agora - $c['tentado'] >= NOVA_TENTATIVA)) {
            $c['tentado'] = $agora;
            $lidas = ler_ics(obter($origem));
            if ($lidas !== null) { $c['lido'] = $agora; $c['datas'] = $lidas; }
            else error_log("calendário: falhou a leitura de $nome");
        }
        if ($agora - $c['lido'] > ($fresco ? 0 : MAX_IDADE)) $ok = false;
        $maisAntigo = min($maisAntigo, $c['lido']);
        $datas = array_merge($datas, $c['datas']);
        $novo[$chave] = $c;
    }
    if ($fh) { ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($novo)); fclose($fh); @chmod(pasta() . '/calendario-cache.json', 0600); }
    return ['ok' => $ok, 'datas' => $datas, 'atualizado' => $maisAntigo];
}
