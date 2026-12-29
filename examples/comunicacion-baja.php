<?php

declare(strict_types=1);

use Greenter\Model\Voided\Voided;
use Greenter\Model\Voided\VoidedDetail;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$detail1 = new VoidedDetail();
$detail1->setTipoDoc('01')
    ->setSerie('F001')
    ->setCorrelativo('02132132')
    ->setMotivo('ERROR EN CÁLCULOS');

$detail2 = new VoidedDetail();
$detail2->setTipoDoc('07')
    ->setSerie('FC01')
    ->setCorrelativo('222')
    ->setMotivo('ERROR DE RUC');

$voided = new Voided();
$voided->setCorrelativo('00111')
    // Fecha Generacion menor que Fecha comunicacion
    ->setFechaDocumentos(new DateTime('-3days'))
    ->setFechaEmision(new DateTime('-1days'))
    ->setEmisor($util->shared->getCompany())
    ->setItems([$detail1, $detail2]);

// Envio a SUNAT.
$sunat = $util->getSunat();

$result = $sunat->send($voided);
$util->writeXml($voided, $result->xml);

// SUNAT lo procesa después: devuelve un ticket para consultar el resultado
if (!$result->isPending()) {
    echo $util->getErrorResponse($result);
    exit();
}

echo 'Ticket :<strong>' . $result->ticket .'</strong>';

$result = $sunat->status($result->ticket);
$util->writeCdr($voided, $result->cdrZip);

if (!$result->isAccepted()) {
    echo $util->getErrorResponse($result);
    exit();
}

$util->showResponse($voided, $result);
