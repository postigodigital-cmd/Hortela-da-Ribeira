<?php
// Pedido de reserva direta · Hortelã da Ribeira
// Envia o pedido para o email da quinta e guarda uma cópia em ../pedidos-reserva.csv (fora da pasta pública).
require __DIR__ . '/reservas-comum.php';
$PARA = EMAIL_QUINTA;
$smtpErro = null;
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
function data_valida($s) { return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]); }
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
    || !data_valida($d['Chegada']) || !data_valida($d['Saída']) || $d['Saída'] <= $d['Chegada'] || $d['Chegada'] < date('Y-m-d')) {
    fim(false, $json);
}

$corpo = "Novo pedido de reserva pelo site horteladaribeira.pt\n\n";
foreach ($d as $k => $v) { if ($v !== '') $corpo .= str_pad($k . ':', 11) . $v . "\n"; }

// Guarda o pedido e junta os botões Aceitar e Recusar. Se não conseguir guardar, o email segue sem botões, como antes.
$t = bin2hex(random_bytes(16));
$guardado = com_reservas(function (&$r) use ($t, $d) {
    $r['pedidos'][$t] = ['estado' => 'pendente', 'criado' => date('Y-m-d H:i'), 'nome' => $d['Nome'], 'email' => $d['Email'], 'telefone' => $d['Telefone'],
        'chegada' => $d['Chegada'], 'saida' => $d['Saída'], 'pessoas' => $d['Pessoas'], 'casa' => $d['Casa'], 'animais' => $d['Animais'],
        'mensagem' => $d['Mensagem'], 'lingua' => $d['Língua']];
    return true;
});
$html = null;
if ($guardado) {
    $link = 'https://horteladaribeira.pt/reserva.php?t=' . $t . '&a=';
    $e = function ($x) { return htmlspecialchars($x, ENT_QUOTES, 'UTF-8'); };
    $html = '<div style="font:16px/1.5 Arial,sans-serif;color:#17331b;max-width:560px"><h2 style="font:600 22px Georgia,serif">Novo pedido de reserva</h2><table cellpadding="6" style="border-collapse:collapse;font-size:16px">';
    foreach ($d as $k => $v) if ($v !== '') $html .= '<tr><td valign="top" style="color:#5b6656">' . $k . '</td><td>' . nl2br($e($v)) . '</td></tr>';
    $bt = 'display:inline-block;padding:14px 26px;margin:0 10px 10px 0;border-radius:4px;font-weight:bold;text-decoration:none;';
    $html .= '</table><p style="margin:24px 0 8px"><a href="' . $e($link . 'aceitar') . '" style="' . $bt . 'background:#2f6b35;color:#ffffff">Aceitar</a>'
        . '<a href="' . $e($link . 'recusar') . '" style="' . $bt . 'background:#e9e6dc;color:#17331b">Recusar</a></p>'
        . '<p style="font-size:14px;color:#5b6656">Aceitar tem dois passos: primeiro envias o preço e o pedido dos 50%; depois de receberes, confirmas a reserva e as datas fecham. Nada é enviado só por carregar no botão. Para falar primeiro com o hóspede, responde a este email. Não reencaminhes este email: quem tiver os botões pode decidir por ti.</p></div>';
    $corpo .= "\nAceitar: {$link}aceitar\nRecusar: {$link}recusar\n";
}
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
    $enviado = smtp_enviar($cfg, $PARA, $assunto, $corpo, $d['Email'], $smtpErro, 'Site Hortelã da Ribeira', $html);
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
