<?php

declare(strict_types=1);

use Greenter\Model\Response\SummaryResult;
use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\VoidedDetail;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();
$item1 = new VoidedDetail();
$item1->setTipoDoc('20')
    ->setSerie('R001')
    ->setCorrelativo('122')
    ->setMotivo('ERROR DE SISTEMA');

$item2 = new VoidedDetail();
$item2->setTipoDoc('40')
    ->setSerie('P001')
    ->setCorrelativo('111')
    ->setMotivo('ERROR DE RUC');

$reversion = new Reversion();
$reversion->setCorrelativo('001')
    ->setFechaDocumentos(new DateTime('-3days'))
    ->setFechaEmision(new DateTime('-1days'))
    ->setEmisor($util->shared->getCompany())
    ->setItems([$item1, $item2]);

// Envio a SUNAT.
$see = $util->getSee(SunatEndpoints::RETENCION_BETA);

$res = $see->send($reversion);
$util->writeXml($reversion, $see->getLastXml());

if (!$res->isSuccess()) {
    echo $util->getErrorResponse($res->getError());
    return;
}

/** @var SummaryResult $res */
$ticket = $res->getTicket();
echo 'Ticket :<strong>' . $ticket .'</strong>';

$res = $see->getStatus($ticket);
if (!$res->isSuccess()) {
    echo $util->getErrorResponse($res->getError());
    return;
}

$cdr = $res->getCdrResponse();
$util->writeCdr($reversion, $res->getCdrZip());

$util->showResponse($reversion, $cdr);