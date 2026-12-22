<?php
// Aceitar ou recusar um pedido de reserva · Hortelã da Ribeira
// Abre-se pelos botões do email do pedido. Abrir a página não muda nada: só o botão final aceita, recusa ou cancela.
require __DIR__ . '/reservas-comum.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

function h($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
function data_pt($s) { return date('d/m/Y', strtotime($s)); }
function noites($p) { return (int)round((strtotime($p['saida'] . ' 12:00 UTC') - strtotime($p['chegada'] . ' 12:00 UTC')) / 86400); }

// Mensagem ao hóspede, na língua em que fez o pedido. [PREÇO] é trocado pelo valor; sem valor, a linha sai.
function mensagem($p, $tipo) {
    $n = noites($p); $v = [$p['nome'], data_pt($p['chegada']), data_pt($p['saida']), $n, $p['pessoas']];
    $T = [
        'pt' => ['aceitar' => ['A sua reserva na Hortelã da Ribeira', "Olá %1\$s,\n\nA sua reserva está aceite. Vamos ter todo o gosto em receber-vos.\n\nChegada: %2\$s, a partir das 16:00\nSaída: %3\$s, até às 12:00\nNoites: %4\$d\nPessoas: %5\$s\nPreço total: [PREÇO] €\n\nSe tiver alguma dúvida, basta responder a este email.\n\nAté breve,\nHortelã da Ribeira"],
                 'recusar' => ['O seu pedido de reserva na Hortelã da Ribeira', "Olá %1\$s,\n\nObrigado pelo seu pedido. Infelizmente não temos disponibilidade para as datas selecionadas (%2\$s a %3\$s).\n\nSe quiser ver outras datas ou falar connosco, estamos disponíveis por aqui:\nEmail: geral@horteladaribeira.pt\nWhatsApp: +351 966 675 710\n\nCom os melhores cumprimentos,\nHortelã da Ribeira"]],
        'en' => ['aceitar' => ['Your booking at Hortelã da Ribeira', "Hello %1\$s,\n\nYour booking is accepted. We look forward to welcoming you.\n\nArrival: %2\$s, from 16:00\nDeparture: %3\$s, by 12:00\nNights: %4\$d\nGuests: %5\$s\nTotal price: €[PREÇO]\n\nIf you have any questions, just reply to this email.\n\nSee you soon,\nHortelã da Ribeira"],
                 'recusar' => ['Your booking request at Hortelã da Ribeira', "Hello %1\$s,\n\nThank you for your request. Unfortunately we have no availability for the dates you selected (%2\$s to %3\$s).\n\nIf you would like to check other dates or get in touch, you can reach us here:\nEmail: geral@horteladaribeira.pt\nWhatsApp: +351 966 675 710\n\nKind regards,\nHortelã da Ribeira"]],
        'fr' => ['aceitar' => ['Votre réservation à Hortelã da Ribeira', "Bonjour %1\$s,\n\nVotre réservation est acceptée. Nous serons ravis de vous accueillir.\n\nArrivée : %2\$s, à partir de 16h00\nDépart : %3\$s, avant 12h00\nNuits : %4\$d\nPersonnes : %5\$s\nPrix total : [PREÇO] €\n\nPour toute question, il suffit de répondre à cet e-mail.\n\nÀ bientôt,\nHortelã da Ribeira"],
                 'recusar' => ['Votre demande de réservation à Hortelã da Ribeira', "Bonjour %1\$s,\n\nMerci pour votre demande. Malheureusement, nous n’avons pas de disponibilité pour les dates choisies (du %2\$s au %3\$s).\n\nPour voir d’autres dates ou nous parler, vous pouvez nous contacter ici :\nE-mail : geral@horteladaribeira.pt\nWhatsApp : +351 966 675 710\n\nCordialement,\nHortelã da Ribeira"]],
        'es' => ['aceitar' => ['Su reserva en Hortelã da Ribeira', "Hola %1\$s:\n\nSu reserva está aceptada. Será un placer recibirles.\n\nLlegada: %2\$s, a partir de las 16:00\nSalida: %3\$s, hasta las 12:00\nNoches: %4\$d\nPersonas: %5\$s\nPrecio total: [PREÇO] €\n\nSi tiene alguna duda, responda a este correo.\n\nHasta pronto,\nHortelã da Ribeira"],
                 'recusar' => ['Su solicitud de reserva en Hortelã da Ribeira', "Hola %1\$s:\n\nGracias por su solicitud. Lamentablemente no tenemos disponibilidad para las fechas seleccionadas (del %2\$s al %3\$s).\n\nSi quiere ver otras fechas o hablar con nosotros, puede contactarnos aquí:\nCorreo: geral@horteladaribeira.pt\nWhatsApp: +351 966 675 710\n\nUn cordial saludo,\nHortelã da Ribeira"]],
    ];
    $m = $T[$p['lingua']][$tipo] ?? $T['pt'][$tipo];
    return [$m[0], vsprintf($m[1], $v)];
}
function pagina($titulo, $corpo, $codigo = 200) {
    http_response_code($codigo);
    echo '<!doctype html><html lang="pt"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . h($titulo) . '</title><style>
*{box-sizing:border-box}body{margin:0;background:#0c110d;color:#ede9de;font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:560px;margin:0 auto;padding:28px 20px 60px}h1{font:600 1.7rem/1.15 Georgia,serif;margin:0 0 18px}p{margin:0 0 14px}
dl{display:grid;grid-template-columns:auto 1fr;gap:8px 18px;margin:0 0 20px;padding:16px;background:#172019;border-radius:4px}dt{color:#a7ae9f}dd{margin:0;overflow-wrap:anywhere;white-space:pre-line}
label{display:block;margin:0 0 14px;color:#a7ae9f;font-size:14px}input[type=text],textarea{display:block;width:100%;margin-top:6px;padding:11px 12px;font:inherit;font-size:16px;color:#ede9de;background:#111813;border:1px solid #55604f;border-radius:4px}
.op{color:#ede9de;font-size:16px}.op input{width:20px;height:20px;vertical-align:-4px;margin:0 8px 0 0}
button,.b{display:block;width:100%;padding:15px;border:1px solid #9ad46b;border-radius:4px;font:600 16px/1.2 inherit;font-family:inherit;text-align:center;text-decoration:none;cursor:pointer;margin:0 0 12px}
.sim{background:#9ad46b;color:#0c1a0d}.nao{background:none;color:#ede9de;border-color:#55604f}
.aviso{padding:14px 16px;border-left:4px solid #f0b37e;background:#2a2118;margin:0 0 18px}.bom{border-color:#9ad46b;background:#17331b}
code{display:block;overflow-wrap:anywhere;background:#111813;padding:10px;border-radius:4px;font-size:13px;user-select:all}details{margin-top:28px;color:#a7ae9f;font-size:14px}summary{cursor:pointer;padding:8px 0}
:focus-visible{outline:2px solid #9ad46b;outline-offset:2px}</style></head><body><main><h1>' . h($titulo) . '</h1>' . $corpo . '</main></body></html>';
    exit;
}

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$t = (string)($post ? ($_POST['t'] ?? '') : ($_GET['t'] ?? ''));
$acao = (string)($post ? ($_POST['acao'] ?? '') : ($_GET['a'] ?? ''));
if (!preg_match('/^[0-9a-f]{32}$/', $t)) pagina('Pedido não encontrado', '<p>Abre esta página pelo botão do email do pedido.</p>', 404);
$lido = com_reservas(function (&$d) use ($t) { return ['p' => $d['pedidos'][$t] ?? null, 'chave' => $d['chave']]; });
if ($lido === false) pagina('Não foi possível abrir o pedido', '<p>O ficheiro das reservas não está acessível no servidor. Responde ao hóspede pelo email.</p>', 503);
$p = $lido['p'];
if (!$p) pagina('Pedido não encontrado', '<p>O pedido não existe ou já foi apagado. São apagados 90 dias depois da data de saída.</p>', 404);

// O que ocupa estas datas neste momento
function conflitos($p, $t) {
    $r = [];
    $cruza = function ($d) use ($p) { return $p['chegada'] < $d[1] && $p['saida'] > $d[0]; };
    $diretas = reservas_aceites($t);
    if ($diretas === false || array_filter($diretas, $cruza)) $r[] = 'Já aceitaste outra reserva direta que apanha estas datas.';
    $pl = plataformas(true);
    if (array_filter($pl['datas'], $cruza)) $r[] = 'O Booking ou o Airbnb têm estas datas ocupadas.';
    elseif (!$pl['ok']) $r[] = 'Não consegui ler agora os calendários do Booking e do Airbnb. Confirma lá se as datas estão livres.';
    return $r;
}

$aviso = '';
if ($post) {
    $alvo = ['aceitar' => ['pendente', 'aceite'], 'recusar' => ['pendente', 'recusado'], 'cancelar' => ['aceite', 'cancelado']][$acao] ?? null;
    if (!$alvo) pagina('Ação desconhecida', '<p>Volta a abrir o pedido pelo email.</p>', 400);
    $c = $acao === 'aceitar' ? conflitos($p, $t) : [];
    if ($c && empty($_POST['mesmo_assim'])) {
        $aviso = '<div class="aviso"><b>Ainda não aceitei.</b> Vê o aviso abaixo e confirma se queres aceitar mesmo assim.</div>';
    } else {
        $feito = com_reservas(function (&$d) use ($t, $alvo, $acao, $c) {
            if (($d['pedidos'][$t]['estado'] ?? '') !== $alvo[0]) return 'mudou';
            if ($acao === 'aceitar' && !$c) { // outro pedido aceite entretanto
                foreach ($d['pedidos'] as $k => $o) if ($k !== $t && $o['estado'] === 'aceite'
                    && $o['chegada'] < $d['pedidos'][$t]['saida'] && $o['saida'] > $d['pedidos'][$t]['chegada']) return 'mudou';
            }
            $d['pedidos'][$t]['estado'] = $alvo[1];
            $d['pedidos'][$t]['decidido'] = date('Y-m-d H:i');
            return 'ok';
        });
        if ($feito === false) pagina('Não ficou guardado', '<p>O servidor não conseguiu gravar. Nada mudou e o hóspede não recebeu nada. Tenta outra vez.</p>', 503);
        if ($feito === 'ok') {
            $p['estado'] = $alvo[1];
            $res = ['aceite' => 'Reserva aceite. As datas já estão fechadas no site; o Booking e o Airbnb fecham-nas na próxima leitura, normalmente dentro de algumas horas.',
                    'recusado' => 'Pedido recusado. As datas continuam livres.', 'cancelado' => 'Reserva cancelada. As datas voltaram a ficar livres no site. O hóspede não foi avisado.'][$alvo[1]];
            $aviso = '<div class="aviso bom" role="status">' . $res . '</div>';
            if ($acao !== 'cancelar' && !empty($_POST['enviar'])) {
                $preco = trim(mb_substr((string)($_POST['preco'] ?? ''), 0, 20));
                $txt = str_replace("\r", '', mb_substr((string)($_POST['mensagem'] ?? ''), 0, 4000));
                $txt = $preco === '' ? preg_replace('/^.*\[PREÇO\].*\n?/mu', '', $txt) : str_replace('[PREÇO]', $preco, $txt);
                $cfg = is_file(pasta() . '/pedido-config.php') ? include pasta() . '/pedido-config.php' : null;
                $erro = 'sem conta de email configurada';
                $ok = is_array($cfg) && smtp_enviar($cfg, [$p['email'], EMAIL_QUINTA], assunto(mensagem($p, $acao)[0]), $txt, EMAIL_QUINTA, $erro, 'Hortelã da Ribeira');
                if ($ok) $aviso .= '<div class="aviso bom">Email enviado a ' . h($p['email']) . ', com cópia para ' . EMAIL_QUINTA . '.</div>';
                else { error_log("reserva.php: email ao hóspede falhou: $erro");
                    $aviso .= '<div class="aviso"><b>O email ao hóspede não saiu.</b> Escreve-lhe para ' . h($p['email']) . '. O texto era:<p style="white-space:pre-line;margin:10px 0 0">' . h($txt) . '</p></div>'; }
            } elseif ($acao !== 'cancelar') $aviso .= '<div class="aviso">O hóspede não recebeu email.</div>';
        } else {
            $aviso = '<div class="aviso">Este pedido ou estas datas mudaram entretanto. Não fiz nada.</div>';
            $p = com_reservas(function (&$d) use ($t) { return $d['pedidos'][$t] ?? null; }) ?: $p;
        }
        $acao = '';
    }
}

$linhas = ['Nome' => $p['nome'], 'Datas' => data_pt($p['chegada']) . ' a ' . data_pt($p['saida']) . ' (' . noites($p) . (noites($p) === 1 ? ' noite)' : ' noites)'),
    'Pessoas' => $p['pessoas'], 'Casa' => $p['casa'], 'Animais' => $p['animais'], 'Email' => $p['email'], 'Telefone' => $p['telefone'], 'Mensagem' => $p['mensagem']];
$corpo = $aviso . '<dl>';
foreach ($linhas as $k => $v) if ((string)$v !== '') $corpo .= '<dt>' . $k . '</dt><dd>' . h($v) . '</dd>';
$corpo .= '</dl>';
$campo = '<input type="hidden" name="t" value="' . $t . '">';

if ($p['estado'] === 'pendente' && in_array($acao, ['aceitar', 'recusar'], true)) {
    $titulo = $acao === 'aceitar' ? 'Aceitar este pedido?' : 'Recusar este pedido?';
    $c = $acao === 'aceitar' ? conflitos($p, $t) : [];
    foreach ($c as $x) $corpo .= '<div class="aviso">' . h($x) . '</div>';
    if ($acao === 'aceitar' && !$c) $corpo .= '<div class="aviso bom">As datas estão livres no Booking, no Airbnb e nas reservas diretas.</div>';
    $corpo .= '<form method="post" action="/reserva.php">' . $campo . '<input type="hidden" name="acao" value="' . $acao . '">';
    if ($acao === 'aceitar') $corpo .= '<label>Preço total em euros (opcional; entra no email no lugar de [PREÇO])<input type="text" name="preco" inputmode="decimal" maxlength="20" autocomplete="off" value="' . h($_POST['preco'] ?? '') . '"></label>';
    $corpo .= '<label>Email para o hóspede (podes mudar)<textarea name="mensagem" rows="17">' . h($_POST['mensagem'] ?? mensagem($p, $acao)[1]) . '</textarea></label>'
        . '<label class="op"><input type="checkbox" name="enviar" value="1"' . ($post && empty($_POST['enviar']) ? '' : ' checked') . '>Enviar este email ao hóspede</label>';
    if ($c) $corpo .= '<label class="op"><input type="checkbox" name="mesmo_assim" value="1" required>Vi o aviso e quero aceitar mesmo assim</label>';
    $corpo .= '<button class="sim">' . ($acao === 'aceitar' ? 'Aceitar e fechar as datas' : 'Recusar o pedido') . '</button></form><a class="b nao" href="/reserva.php?t=' . $t . '">Voltar</a>';
} else {
    $titulo = ['pendente' => 'Pedido por responder', 'aceite' => 'Reserva aceite', 'recusado' => 'Pedido recusado', 'cancelado' => 'Reserva cancelada'][$p['estado']];
    if ($p['estado'] === 'pendente') $corpo .= '<a class="b sim" href="/reserva.php?t=' . $t . '&amp;a=aceitar">Aceitar</a><a class="b nao" href="/reserva.php?t=' . $t . '&amp;a=recusar">Recusar</a>';
    if ($p['estado'] === 'aceite') $corpo .= '<form method="post" action="/reserva.php">' . $campo . '<input type="hidden" name="acao" value="cancelar"><label class="op"><input type="checkbox" required>Quero cancelar esta reserva e libertar as datas</label><button class="nao">Cancelar a reserva</button></form>';
}
$corpo .= '<details><summary>Link para o Booking e o Airbnb</summary><p>Importa este endereço nos dois, uma só vez. Leva apenas as datas das reservas diretas aceites. Não o partilhes.</p><code>https://horteladaribeira.pt/reservas-' . $lido['chave'] . '.ics</code></details>';
pagina($titulo, $corpo);
