<?php
// Datas ocupadas · Hortelã da Ribeira
// Junta os calendários do Booking e do Airbnb e as reservas diretas aceites, e devolve só as datas, sem nomes nem outros dados.
// Uma reserva fecha as duas casas, por isso é tudo somado num só calendário.
// Se não houver leituras de confiança responde ok=false e o site esconde o calendário. Configuração: ver reservas-comum.php.
require __DIR__ . '/reservas-comum.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$p = plataformas();
$diretas = $p['ok'] ? reservas_aceites() : false;
if (!$p['ok'] || $diretas === false) { echo json_encode(['ok' => false]); exit; }

$hoje = date('Y-m-d');
$ocupado = array_values(array_filter(juntar(array_merge($p['datas'], array_values($diretas))), function ($d) use ($hoje) { return $d[1] > $hoje; }));
echo json_encode(['ok' => true, 'hoje' => $hoje, 'atualizado' => date('c', $p['atualizado']), 'ocupado' => $ocupado]);
