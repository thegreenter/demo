<?php

declare(strict_types=1);

use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\VoidedDetail;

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
$sunat = $util->getSunat();

$result = $sunat->send($reversion);
$util->writeXml($reversion, $result->xml);

// SUNAT lo procesa después: devuelve un ticket para consultar el resultado
if (!$result->isPending()) {
    echo $util->getErrorResponse($result);
    exit();
}

echo 'Ticket :<strong>' . $result->ticket .'</strong>';

$result = $sunat->status($result->ticket);
$util->writeCdr($reversion, $result->cdrZip);

if (!$result->isAccepted()) {
    echo $util->getErrorResponse($result);
    exit();
}

$util->showResponse($reversion, $result);
