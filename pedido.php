<?php
// Pedido de reserva direta · Hortelã da Ribeira
// Envia o pedido para o email da quinta e guarda uma cópia em ../pedidos-reserva.csv (fora da pasta pública).
$PARA = 'geral@horteladaribeira.pt';
$smtpErro = null;

function smtp_enviar($c, $para, $assunto, $corpo, $replyTo, &$erro) {
    $host = $c['host'] ?? 'mail.horteladaribeira.pt';
    $porta = $c['porta'] ?? 465;
    $user = $c['utilizador'] ?? $para; $pass = $c['palavra_passe'] ?? '';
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
    if (!$cmd("RCPT TO:<$para>", '250')) return false;
    if (!$cmd('DATA', '354')) return false;
    $msg  = "From: =?UTF-8?B?" . base64_encode('Site Hortelã da Ribeira') . "?= <$user>\r\n";
    $msg .= "To: <$para>\r\nReply-To: <$replyTo>\r\nSubject: $assunto\r\n";
    $msg .= "Date: " . date('r') . "\r\nMessage-ID: <" . bin2hex(random_bytes(8)) . "@horteladaribeira.pt>\r\n";
    $msg .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
    $msg .= chunk_split(base64_encode($corpo)) . "\r\n.";
    if (!$cmd($msg, '250')) return false;
    $cmd('QUIT', '221'); fclose($s); return true;
}
$DE   = 'geral@horteladaribeira.pt';

$json = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
function fim($ok, $json) {
    if ($json) { header('Content-Type: application/json'); echo json_encode(['ok' => $ok]); exit; }
    $lingua = isset($_POST['lingua']) && in_array($_POST['lingua'], ['en','fr','es']) ? $_POST['lingua'] . '/' : '';
    header('Location: /' . $lingua . '?pedido=' . ($ok ? 'ok' : 'erro') . '#reservar'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /'); exit; }
if (!empty($_POST['website'])) fim(true, $json); // robô

function campo($k, $max = 200) {
    $v = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
    $v = str_replace(["\r", "\0"], '', $v);
    return mb_substr($v, 0, $max);
}
$d = [
    'Nome'      => campo('nome', 80),
    'Email'     => campo('email', 120),
    'Telefone'  => campo('telefone', 30),
    'Chegada'   => campo('chegada', 10),
    'Saída'     => campo('saida', 10),
    'Pessoas'   => campo('pessoas', 3),
    'Casa'      => campo('casa', 40),
    'Animais'   => campo('animais', 10),
    'Mensagem'  => campo('mensagem', 1500),
    'Língua'    => campo('lingua', 2),
];
if ($d['Nome'] === '' || !filter_var($d['Email'], FILTER_VALIDATE_EMAIL)
    || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['Chegada']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['Saída'])) {
    fim(false, $json);
}

$corpo = "Novo pedido de reserva pelo site horteladaribeira.pt\n\n";
foreach ($d as $k => $v) { if ($v !== '') $corpo .= str_pad($k . ':', 11) . $v . "\n"; }
$corpo .= "\nResponda diretamente a este email para falar com o hóspede.\n";

$nomeLimpo = preg_replace('/[^\p{L}\p{N} .\'-]/u', '', $d['Nome']);
$assunto = '=?UTF-8?B?' . base64_encode('Pedido de reserva · ' . $d['Chegada'] . ' a ' . $d['Saída'] . ' · ' . $nomeLimpo) . '?=';
$cab  = "From: =?UTF-8?B?" . base64_encode('Site Hortelã da Ribeira') . "?= <$DE>\r\n";
$cab .= "Reply-To: " . $d['Email'] . "\r\n";
$cab .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
// Envio: 1) SMTP autenticado com a conta geral@ (config em /home/<conta>/pedido-config.php, fora do site)
//        2) se não houver config, tenta mail() do PHP
$enviado = false; $tentativa = '';
$cfgFile = dirname(__DIR__) . '/pedido-config.php';
if (file_exists($cfgFile)) {
    $cfg = include $cfgFile;
    $tentativa = 'smtp';
    $enviado = smtp_enviar($cfg, $PARA, $assunto, $corpo, $d['Email'], $smtpErro);
} else {
    $tentativa = 'mail';
    $enviado = @mail($PARA, $assunto, $corpo, $cab);
}
$erro = $enviado ? 'ok (' . $tentativa . ')' : ('falhou (' . $tentativa . ') ' . ($smtpErro ?? (error_get_last()['message'] ?? '')));
$d['Envio email'] = mb_substr($erro, 0, 200);

// Cópia de segurança (fora de public_html)
$csv = dirname(__DIR__) . '/pedidos-reserva.csv';
$novo = !file_exists($csv);
if ($fh = @fopen($csv, 'a')) {
    if ($novo) fputcsv($fh, array_merge(['Data'], array_keys($d)));
    fputcsv($fh, array_merge([date('Y-m-d H:i')], array_values($d)));
    fclose($fh);
    $guardado = true;
} else { $guardado = false; }

fim($enviado, $json); // se o email falhar, o site abre o WhatsApp com o pedido (e fica a cópia no CSV)
