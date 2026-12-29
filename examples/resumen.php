<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Response\SummaryResult;
use Greenter\Model\Sale\Document;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Summary\SummaryPerception;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

// Summary

$detiail1 = new SummaryDetail();
$detiail1->setTipoDoc('03')
    ->setNumero('B001-1')
    ->setOperacion('3')
    ->setCliente((new Client())
        ->setTipoDoc('1')
        ->setNumDoc('00000000'))
    ->setTotal(129.555)
    ->setTotalGravadas(20)
    ->setTotalInafectas(24.4)
    ->setTotalExoneradas(50)
    ->setTotalExportacion(10.555)
    ->setOtrosCargos(21)
    ->setPorcentajeIgv(18)
    ->setIgv(3.6);

$detiail2 = new SummaryDetail();
$detiail2->setTipoDoc('07')
    ->setNumero('B001-4')
    ->setDocAfectado((new Document())
        ->setTipo('03')
        ->setNumero('0001-122'))
    ->setOperacion('1')
    ->setCliente((new Client())
        ->setTipoDoc('1')
        ->setNumDoc('00000000'))
    ->setTotal(200)
    ->setTotalGravadas(40)
    ->setTotalExoneradas(30)
    ->setTotalInafectas(120)
    ->setPorcentajeIgv(18)
    ->setIgv(7.2)
    ->setIsc(2.8);

$detiail3 = new SummaryDetail();
$detiail3->setTipoDoc('03')
    ->setNumero('B001-2')
    ->setOperacion('1')
    ->setCliente((new Client())
        ->setTipoDoc('1')
        ->setNumDoc('00000000'))
    ->setPercepcion((new SummaryPerception())
        ->setRegimen('01')
        ->setTasa(2.00)
        ->setBase(119.00)
        ->setMonto(2.38)
        ->setTotal(121.38))
    ->setTotal(119)
    ->setTotalGravadas(20)
    ->setTotalInafectas(24.4)
    ->setTotalExoneradas(50)
    ->setOtrosCargos(21)
    ->setPorcentajeIgv(18)
    ->setIgv(3.6);

$sum = new Summary();
// Fecha Generacion menor que Fecha Resumen
$sum->setFechaDocumentos(new DateTime('-3days'))
    ->setFechaEmision(new DateTime('-1days'))
    ->setCorrelativo('001')
    ->setEmisor($util->shared->getCompany())
    ->setItems([$detiail1, $detiail2, $detiail3]);

// Envio a SUNAT.
$see = $util->getSee(SunatEndpoints::FE_BETA);

$res = $see->send($sum);
$util->writeXml($sum, $see->getLastXml());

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
$util->writeCdr($sum, $res->getCdrZip());

$util->showResponse($sum, $cdr);
