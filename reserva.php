<?php
// Aceitar ou recusar um pedido de reserva · Hortelã da Ribeira
// Aceitar tem dois passos: 1) pedir os 50% ao hóspede (as datas continuam livres); 2) depois de recebidos, confirmar e fechar as datas.
// Estados: pendente -> sinal -> aceite; pendente ou sinal -> recusado; aceite -> cancelado. Só "aceite" fecha datas.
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

// Lê um valor em euros escrito à mão ("360", "360,50", "1.200 €"). Devolve cêntimos, ou null se não for um valor.
function centimos($s) {
    $s = preg_replace('/[\s€]/u', '', (string)$s);
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $s)) $s = str_replace('.', '', $s);
    if (!preg_match('/^\d{1,6}([.,]\d{1,2})?$/', $s)) return null;
    $c = (int)round((float)str_replace(',', '.', $s) * 100);
    return $c > 0 ? $c : null;
}
function euros($c, $lingua) {
    $v = number_format($c / 100, $c % 100 ? 2 : 0, $lingua === 'en' ? '.' : ',', '');
    return $lingua === 'en' ? '€' . $v : $v . ' €';
}
function valores($p, $c) {
    $s = (int)ceil($c / 2);
    return ['[PREÇO]' => euros($c, $p['lingua']), '[SINAL]' => euros($s, $p['lingua']), '[RESTANTE]' => euros($c - $s, $p['lingua'])];
}

// Mensagem ao hóspede, na língua em que fez o pedido. [PREÇO], [SINAL], [RESTANTE] e [PAGAMENTO] são trocados ao enviar.
function mensagem($p, $tipo) {
    $n = noites($p); $v = [$p['nome'], data_pt($p['chegada']), data_pt($p['saida']), $n, $p['pessoas']];
    $T = [
        'pt' => ['sinal' => ['Pedido de reserva na Hortelã da Ribeira: falta o sinal', "Olá %1\$s,\n\nObrigado pelo seu pedido. Temos disponibilidade para as suas datas.\n\nChegada: %2\$s, a partir das 16:00\nSaída: %3\$s, até às 12:00\nNoites: %4\$d\nPessoas: %5\$s\nPreço total: [PREÇO]\n\nA reserva só fica confirmada depois de recebermos 50%% do valor: [SINAL].\nPedimos que o pagamento seja feito, de preferência, nas 24 horas após a receção deste email. Até recebermos o valor, as datas continuam disponíveis para outros hóspedes.\nO restante, [RESTANTE], é pago à chegada.\n\nDados para o pagamento:\n[PAGAMENTO]\n\nDepois de pagar, responda a este email com o comprovativo. Assim que recebermos o valor, enviamos a confirmação da reserva.\n\nCom os melhores cumprimentos,\nHortelã da Ribeira"],
                 'confirmar' => ['A sua reserva na Hortelã da Ribeira está confirmada', "Olá %1\$s,\n\nRecebemos o seu pagamento e a sua reserva está confirmada. Vamos ter todo o gosto em receber-vos.\n\nChegada: %2\$s, a partir das 16:00\nSaída: %3\$s, até às 12:00\nNoites: %4\$d\nPessoas: %5\$s\nPreço total: [PREÇO]\nJá pago: [SINAL]\nA pagar à chegada: [RESTANTE]\n\nSe tiver alguma dúvida, basta responder a este email.\n\nAté breve,\nHortelã da Ribeira"],
                 'recusar' => ['O seu pedido de reserva na Hortelã da Ribeira', "Olá %1\$s,\n\nObrigado pelo seu pedido. Infelizmente não temos disponibilidade para as datas selecionadas (%2\$s a %3\$s).\n\nSe quiser ver outras datas ou falar connosco, estamos disponíveis por aqui:\nEmail: geral@horteladaribeira.pt\nWhatsApp: +351 966 675 710\n\nCom os melhores cumprimentos,\nHortelã da Ribeira"]],
        'en' => ['sinal' => ['Your booking request at Hortelã da Ribeira: deposit needed', "Hello %1\$s,\n\nThank you for your request. Your dates are available.\n\nArrival: %2\$s, from 16:00\nDeparture: %3\$s, by 12:00\nNights: %4\$d\nGuests: %5\$s\nTotal price: [PREÇO]\n\nYour booking is only confirmed once we receive 50%% of the total: [SINAL].\nPlease pay within 24 hours of receiving this email if possible. Until we receive the payment, the dates remain available to other guests.\nThe remaining [RESTANTE] is paid on arrival.\n\nPayment details:\n[PAGAMENTO]\n\nOnce you have paid, please reply to this email with the proof of payment. As soon as we receive the amount, we will send you the booking confirmation.\n\nKind regards,\nHortelã da Ribeira"],
                 'confirmar' => ['Your booking at Hortelã da Ribeira is confirmed', "Hello %1\$s,\n\nWe have received your payment and your booking is confirmed. We look forward to welcoming you.\n\nArrival: %2\$s, from 16:00\nDeparture: %3\$s, by 12:00\nNights: %4\$d\nGuests: %5\$s\nTotal price: [PREÇO]\nPaid: [SINAL]\nTo pay on arrival: [RESTANTE]\n\nIf you have any questions, just reply to this email.\n\nSee you soon,\nHortelã da Ribeira"],
                 'recusar' => ['Your booking request at Hortelã da Ribeira', "Hello %1\$s,\n\nThank you for your request. Unfortunately we have no availability for the dates you selected (%2\$s to %3\$s).\n\nIf you would like to check other dates or get in touch, you can reach us here:\nEmail: geral@horteladaribeira.pt\nWhatsApp: +351 966 675 710\n\nKind regards,\nHortelã da Ribeira"]],
        'fr' => ['sinal' => ['Votre demande de réservation à Hortelã da Ribeira : acompte à régler', "Bonjour %1\$s,\n\nMerci pour votre demande. Vos dates sont disponibles.\n\nArrivée : %2\$s, à partir de 16h00\nDépart : %3\$s, avant 12h00\nNuits : %4\$d\nPersonnes : %5\$s\nPrix total : [PREÇO]\n\nLa réservation n’est confirmée qu’après réception de 50 %% du montant : [SINAL].\nMerci d’effectuer le paiement de préférence dans les 24 heures suivant la réception de cet e-mail. Jusqu’à réception du montant, les dates restent disponibles pour d’autres voyageurs.\nLe solde, [RESTANTE], est à régler à l’arrivée.\n\nCoordonnées de paiement :\n[PAGAMENTO]\n\nAprès le paiement, répondez à cet e-mail avec le justificatif. Dès réception du montant, nous vous enverrons la confirmation de la réservation.\n\nCordialement,\nHortelã da Ribeira"],
                 'confirmar' => ['Votre réservation à Hortelã da Ribeira est confirmée', "Bonjour %1\$s,\n\nNous avons bien reçu votre paiement et votre réservation est confirmée. Nous serons ravis de vous accueillir.\n\nArrivée : %2\$s, à partir de 16h00\nDépart : %3\$s, avant 12h00\nNuits : %4\$d\nPersonnes : %5\$s\nPrix total : [PREÇO]\nDéjà réglé : [SINAL]\nÀ régler à l’arrivée : [RESTANTE]\n\nPour toute question, il suffit de répondre à cet e-mail.\n\nÀ bientôt,\nHortelã da Ribeira"],
                 'recusar' => ['Votre demande de réservation à Hortelã da Ribeira', "Bonjour %1\$s,\n\nMerci pour votre demande. Malheureusement, nous n’avons pas de disponibilité pour les dates choisies (du %2\$s au %3\$s).\n\nPour voir d’autres dates ou nous parler, vous pouvez nous contacter ici :\nE-mail : geral@horteladaribeira.pt\nWhatsApp : +351 966 675 710\n\nCordialement,\nHortelã da Ribeira"]],
        'es' => ['sinal' => ['Su solicitud de reserva en Hortelã da Ribeira: falta la señal', "Hola %1\$s:\n\nGracias por su solicitud. Tenemos disponibilidad para sus fechas.\n\nLlegada: %2\$s, a partir de las 16:00\nSalida: %3\$s, hasta las 12:00\nNoches: %4\$d\nPersonas: %5\$s\nPrecio total: [PREÇO]\n\nLa reserva solo queda confirmada cuando recibamos el 50 %% del importe: [SINAL].\nLe pedimos que realice el pago, preferiblemente, en las 24 horas siguientes a la recepción de este correo. Hasta que recibamos el importe, las fechas siguen disponibles para otros huéspedes.\nEl resto, [RESTANTE], se paga a la llegada.\n\nDatos para el pago:\n[PAGAMENTO]\n\nDespués de pagar, responda a este correo con el comprobante. En cuanto recibamos el importe, le enviaremos la confirmación de la reserva.\n\nUn cordial saludo,\nHortelã da Ribeira"],
                 'confirmar' => ['Su reserva en Hortelã da Ribeira está confirmada', "Hola %1\$s:\n\nHemos recibido su pago y su reserva está confirmada. Será un placer recibirles.\n\nLlegada: %2\$s, a partir de las 16:00\nSalida: %3\$s, hasta las 12:00\nNoches: %4\$d\nPersonas: %5\$s\nPrecio total: [PREÇO]\nPagado: [SINAL]\nA pagar a la llegada: [RESTANTE]\n\nSi tiene alguna duda, responda a este correo.\n\nHasta pronto,\nHortelã da Ribeira"],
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
button,.b{display:block;width:100%;padding:15px;border:1px solid #9ad46b;border-radius:4px;font-family:inherit;font-weight:600;font-size:16px;line-height:1.2;text-align:center;text-decoration:none;cursor:pointer;margin:0 0 12px}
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
$lido = com_reservas(function (&$d) use ($t) { return ['p' => $d['pedidos'][$t] ?? null, 'chave' => $d['chave'], 'pagamento' => $d['pagamento'] ?? '']; });
if ($lido === false) pagina('Não foi possível abrir o pedido', '<p>O ficheiro das reservas não está acessível no servidor. Responde ao hóspede pelo email.</p>', 503);
$p = $lido['p'];
$pagamento = $lido['pagamento'];
if (!$p) pagina('Pedido não encontrado', '<p>O pedido não existe ou já foi apagado. São apagados 90 dias depois da data de saída.</p>', 404);

// O botão "Aceitar" do email leva ao passo em que o pedido está
if (!$post && $acao === 'aceitar') $acao = $p['estado'] === 'sinal' ? 'confirmar' : 'sinal';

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
    $alvo = ['sinal' => [['pendente', 'sinal'], 'sinal'], 'confirmar' => [['sinal'], 'aceite'], 'recusar' => [['pendente', 'sinal'], 'recusado'], 'cancelar' => [['aceite'], 'cancelado']][$acao] ?? null;
    if (!$alvo) pagina('Ação desconhecida', '<p>Volta a abrir o pedido pelo email.</p>', 400);
    $c = in_array($acao, ['sinal', 'confirmar'], true) ? conflitos($p, $t) : [];
    $preco = $acao === 'sinal' ? centimos($_POST['preco'] ?? '') : ($p['preco'] ?? null);
    if ($acao === 'sinal') $pagamento = trim(str_replace("\r", '', mb_substr((string)($_POST['pagamento'] ?? ''), 0, 500)));
    if ($acao === 'sinal' && (!$preco || $pagamento === '')) {
        $aviso = '<div class="aviso"><b>Ainda não enviei nada.</b> ' . (!$preco ? 'Escreve o preço total só com o número, por exemplo 360 ou 360,50.' : 'Escreve os dados para o pagamento.') . '</div>';
    } elseif ($c && empty($_POST['mesmo_assim'])) {
        $aviso = '<div class="aviso"><b>Ainda não fiz nada.</b> Vê o aviso abaixo e confirma se queres continuar mesmo assim.</div>';
    } else {
        $feito = com_reservas(function (&$d) use ($t, $alvo, $acao, $c, $preco, $pagamento) {
            if (!in_array($d['pedidos'][$t]['estado'] ?? '', $alvo[0], true)) return 'mudou';
            if ($acao === 'confirmar' && !$c) { // outro pedido aceite entretanto
                foreach ($d['pedidos'] as $k => $o) if ($k !== $t && $o['estado'] === 'aceite'
                    && $o['chegada'] < $d['pedidos'][$t]['saida'] && $o['saida'] > $d['pedidos'][$t]['chegada']) return 'mudou';
            }
            $d['pedidos'][$t]['estado'] = $alvo[1];
            if ($acao === 'sinal') { $d['pedidos'][$t]['preco'] = $preco; $d['pagamento'] = $pagamento; }
            $d['pedidos'][$t]['decidido'] = date('Y-m-d H:i');
            return 'ok';
        });
        if ($feito === false) pagina('Não ficou guardado', '<p>O servidor não conseguiu gravar. Nada mudou e o hóspede não recebeu nada. Tenta outra vez.</p>', 503);
        if ($feito === 'ok') {
            $p['estado'] = $alvo[1];
            if ($preco) $p['preco'] = $preco;
            $res = ['sinal' => 'Falta receber os 50%. As datas continuam livres até confirmares o pagamento.',
                    'aceite' => 'Reserva confirmada. As datas já estão fechadas no site; o Booking e o Airbnb fecham-nas na próxima leitura, normalmente dentro de algumas horas.',
                    'recusado' => 'Pedido recusado. As datas continuam livres.', 'cancelado' => 'Reserva cancelada. As datas voltaram a ficar livres no site. O hóspede não foi avisado.'][$alvo[1]];
            $aviso = '<div class="aviso bom" role="status">' . $res . '</div>';
            if ($acao !== 'cancelar' && !empty($_POST['enviar'])) {
                $txt = str_replace("\r", '', mb_substr((string)($_POST['mensagem'] ?? ''), 0, 4000));
                if ($preco) $txt = strtr($txt, valores($p, $preco) + ['[PAGAMENTO]' => $pagamento]);
                $cfg = is_file(pasta() . '/pedido-config.php') ? include pasta() . '/pedido-config.php' : null;
                $erro = 'sem conta de email configurada';
                $ok = is_array($cfg) && smtp_enviar($cfg, $acao === 'sinal' ? [$p['email']] : [$p['email'], EMAIL_QUINTA], assunto(mensagem($p, $acao)[0]), $txt, EMAIL_QUINTA, $erro, 'Hortelã da Ribeira');
                if ($ok) $aviso .= '<div class="aviso bom">Email enviado a ' . h($p['email']) . ($acao === 'sinal' ? '.' : ', com cópia para ' . EMAIL_QUINTA . '.') . '</div>';
                else { error_log("reserva.php: email ao hóspede falhou: $erro");
                    $aviso .= '<div class="aviso"><b>O email ao hóspede não saiu.</b> Escreve-lhe para ' . h($p['email']) . '. O texto era:<p style="white-space:pre-line;margin:10px 0 0">' . h($txt) . '</p></div>'; }
            } elseif ($acao !== 'cancelar') $aviso .= '<div class="aviso">O hóspede não recebeu email.</div>';
            if ($acao === 'sinal') { // lembrete para a quinta, com o botão do passo seguinte
                $link = 'https://horteladaribeira.pt/reserva.php?t=' . $t . '&a=aceitar';
                $resumo = $p['nome'] . ', ' . data_pt($p['chegada']) . ' a ' . data_pt($p['saida']) . '. Total ' . euros($preco, 'pt') . ', sinal ' . euros((int)ceil($preco / 2), 'pt') . '.';
                $nota = !empty($ok) ? 'Email enviado ao hóspede:' : 'O hóspede ainda não recebeu o pedido de sinal por email.';
                $copia = !empty($ok) ? $txt : '';
                $html = '<div style="font:16px/1.5 Arial,sans-serif;color:#17331b;max-width:560px"><h2 style="font:600 22px Georgia,serif">À espera dos 50%</h2><p>' . h($resumo) . '</p>'
                    . '<p>Quando o dinheiro entrar na conta, carrega aqui para confirmar a reserva e fechar as datas:</p>'
                    . '<p style="margin:24px 0"><a href="' . h($link) . '" style="display:inline-block;padding:14px 26px;border-radius:4px;font-weight:bold;text-decoration:none;background:#2f6b35;color:#ffffff">Já recebi os 50%</a></p>'
                    . '<p style="font-size:14px;color:#5b6656">Até lá as datas continuam livres. Não reencaminhes este email.</p><p style="font-size:14px;color:#5b6656">' . $nota . '</p>'
                    . ($copia === '' ? '' : '<div style="font-size:14px;border-left:3px solid #cfd6c8;padding-left:14px">' . nl2br(h($copia)) . '</div>') . '</div>';
                $texto = "À espera dos 50%\n\n$resumo\n\nQuando o dinheiro entrar na conta, confirma a reserva e fecha as datas aqui:\n$link\n\n$nota\n\n$copia";
                $cfg = is_file(pasta() . '/pedido-config.php') ? include pasta() . '/pedido-config.php' : null;
                $nomeLimpo = preg_replace('/[^\p{L}\p{N} .\'-]/u', '', $p['nome']);
                $erro = 'sem conta de email configurada';
                if (is_array($cfg) && smtp_enviar($cfg, EMAIL_QUINTA, assunto('À espera dos 50% · ' . $p['chegada'] . ' a ' . $p['saida'] . ' · ' . $nomeLimpo), $texto, $p['email'], $erro, 'Site Hortelã da Ribeira', $html))
                    $aviso .= '<div class="aviso bom">Recebes também um email com o botão "Já recebi os 50%", para usares quando o dinheiro entrar.</div>';
                else { error_log("reserva.php: lembrete do sinal falhou: $erro");
                    $aviso .= '<div class="aviso">O email de lembrete não saiu. Quando receberes o valor, volta a abrir o "Aceitar" do email do pedido.</div>'; }
            }
        } else {
            $aviso = '<div class="aviso">Este pedido ou estas datas mudaram entretanto. Não fiz nada.</div>';
            $p = com_reservas(function (&$d) use ($t) { return $d['pedidos'][$t] ?? null; }) ?: $p;
        }
        $acao = '';
    }
}

$linhas = ['Nome' => $p['nome'], 'Datas' => data_pt($p['chegada']) . ' a ' . data_pt($p['saida']) . ' (' . noites($p) . (noites($p) === 1 ? ' noite)' : ' noites)'),
    'Pessoas' => $p['pessoas'], 'Casa' => $p['casa'], 'Animais' => $p['animais'], 'Email' => $p['email'], 'Telefone' => $p['telefone'], 'Mensagem' => $p['mensagem']];
if (!empty($p['preco'])) $linhas += ['Preço total' => euros($p['preco'], 'pt'), 'Sinal (50%)' => euros((int)ceil($p['preco'] / 2), 'pt')];
$corpo = $aviso . '<dl>';
foreach ($linhas as $k => $v) if ((string)$v !== '') $corpo .= '<dt>' . $k . '</dt><dd>' . h($v) . '</dd>';
$corpo .= '</dl>';
$campo = '<input type="hidden" name="t" value="' . $t . '">';

$passos = ['sinal' => ['Passo 1 de 2: pedir os 50%', 'Enviar o pedido de pagamento'], 'confirmar' => ['Passo 2 de 2: já recebeste os 50%?', 'Confirmar a reserva e fechar as datas'], 'recusar' => ['Recusar este pedido?', 'Recusar o pedido']];
$pode = ['pendente' => ['sinal', 'recusar'], 'sinal' => ['sinal', 'confirmar', 'recusar']];
if (in_array($acao, $pode[$p['estado']] ?? [], true)) {
    $titulo = $passos[$acao][0];
    $c = $acao === 'recusar' ? [] : ($post ? $c : conflitos($p, $t));
    foreach ($c as $x) $corpo .= '<div class="aviso">' . h($x) . '</div>';
    if ($acao !== 'recusar' && !$c) $corpo .= '<div class="aviso bom">As datas estão livres no Booking, no Airbnb e nas reservas diretas.</div>';
    if ($acao === 'confirmar') $corpo .= '<p>Confirma só depois de veres o dinheiro na conta. A reserva fica confirmada e as datas fecham.</p>';
    $corpo .= '<form method="post" action="/reserva.php">' . $campo . '<input type="hidden" name="acao" value="' . $acao . '">';
    if ($acao === 'sinal') $corpo .= '<p>O hóspede recebe o preço e os dados para pagar. As datas só fecham no passo 2.</p>'
        . '<label>Preço total em euros (os 50% são calculados)<input type="text" name="preco" inputmode="decimal" maxlength="20" autocomplete="off" required value="' . h($_POST['preco'] ?? (empty($p['preco']) ? '' : str_replace(' €', '', euros($p['preco'], 'pt')))) . '"></label>'
        . '<label>Dados para o pagamento, por exemplo IBAN e titular (ficam guardados para a próxima vez)<textarea name="pagamento" rows="3" maxlength="500" required>' . h($pagamento) . '</textarea></label>';
    $msg = mensagem($p, $acao)[1];
    if ($acao === 'confirmar' && !empty($p['preco'])) $msg = strtr($msg, valores($p, $p['preco']));
    $corpo .= '<label>Email para o hóspede (podes mudar' . ($acao === 'sinal' ? '; as palavras entre [ ] são preenchidas ao enviar' : '') . ')<textarea name="mensagem" rows="17">' . h($_POST['mensagem'] ?? $msg) . '</textarea></label>'
        . '<label class="op"><input type="checkbox" name="enviar" value="1"' . ($post && empty($_POST['enviar']) ? '' : ' checked') . '>Enviar este email ao hóspede</label>';
    if ($c) $corpo .= '<label class="op"><input type="checkbox" name="mesmo_assim" value="1" required>Vi o aviso e quero continuar mesmo assim</label>';
    $corpo .= '<button class="sim">' . $passos[$acao][1] . '</button></form><a class="b nao" href="/reserva.php?t=' . $t . '">Voltar</a>';
} else {
    $titulo = ['pendente' => 'Pedido por responder', 'sinal' => 'À espera dos 50%', 'aceite' => 'Reserva confirmada', 'recusado' => 'Pedido recusado', 'cancelado' => 'Reserva cancelada'][$p['estado']];
    if ($p['estado'] === 'pendente') $corpo .= '<a class="b sim" href="/reserva.php?t=' . $t . '&amp;a=aceitar">Aceitar</a><a class="b nao" href="/reserva.php?t=' . $t . '&amp;a=recusar">Recusar</a>';
    if ($p['estado'] === 'sinal') $corpo .= '<a class="b sim" href="/reserva.php?t=' . $t . '&amp;a=confirmar">Já recebi os 50%</a><a class="b nao" href="/reserva.php?t=' . $t . '&amp;a=sinal">Corrigir o preço ou enviar outra vez</a><a class="b nao" href="/reserva.php?t=' . $t . '&amp;a=recusar">Não avança: recusar</a>';
    if ($p['estado'] === 'aceite') $corpo .= '<form method="post" action="/reserva.php">' . $campo . '<input type="hidden" name="acao" value="cancelar"><label class="op"><input type="checkbox" required>Quero cancelar esta reserva e libertar as datas</label><button class="nao">Cancelar a reserva</button></form>';
}
$corpo .= '<details><summary>Link para o Booking e o Airbnb</summary><p>Importa este endereço nos dois, uma só vez. Leva apenas as datas das reservas diretas aceites. Não o partilhes.</p><code>https://horteladaribeira.pt/reservas-' . $lido['chave'] . '.ics</code></details>';
pagina($titulo, $corpo);
