<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;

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
$sunat = $util->getSunat();

$result = $sunat->send($sum);
$util->writeXml($sum, $result->xml);

// SUNAT lo procesa después: devuelve un ticket para consultar el resultado
if (!$result->isPending()) {
    echo $util->getErrorResponse($result);
    exit();
}

echo 'Ticket :<strong>' . $result->ticket .'</strong>';

$result = $sunat->status($result->ticket);
$util->writeCdr($sum, $result->cdrZip);

if (!$result->isAccepted()) {
    echo $util->getErrorResponse($result);
    exit();
}

$util->showResponse($sum, $result);
