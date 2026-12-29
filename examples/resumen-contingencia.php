<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$sum = new Summary();
$sum->setFechaDocumentos(new \DateTime('-1days'))
    ->setFechaEmision(new \DateTime('-1days'))
    ->setCorrelativo('001')
    ->setEmisor($util->shared->getCompany());

$detiail = new SummaryDetail();
$detiail->setTipoDoc('03')
    ->setNumero('0001-1')
    ->setOperacion('3')
    ->setCliente((new Client())
        ->setTipoDoc('1')
        ->setNumDoc('00000000'))
    ->setTotal(119.555)
    ->setTotalGravadas(20)
    ->setTotalInafectas(24.4)
    ->setTotalExoneradas(50)
    ->setOtrosCargos(21.555)
    ->setPorcentajeIgv(18)
    ->setIgv(3.6);

$sum->setItems([$detiail]);

// Envio a SUNAT.
$see = $util->getSee(SunatEndpoints::FE_BETA);

$res = $see->send($sum);
$util->writeXml($sum, $see->getLastXml());

if (!$res->isSuccess()) {
    echo $util->getErrorResponse($res->getError());
    return;
}

/** @var \Greenter\Model\Response\SummaryResult $res */
$ticket = $res->getTicket();
echo 'Ticket :<strong>' . $ticket .'</strong>';

$res = $see->getStatus($ticket);
if (!$res->isSuccess()) {
    echo $util->getErrorResponse($res->getError());
    return;
}

$cdr = $res->getCdrResponse();
$util->writeCdr($sum, $res->getCdrZip());

$util->showResponse($sum, $cdr);