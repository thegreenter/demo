<?php

declare(strict_types=1);

use Greenter\Model\Retention\ExchangeRate;
use Greenter\Model\Retention\Payment;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Retention\RetentionDetail;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$retention = new Retention();
$retention
    ->setSerie('R001')
    ->setCorrelativo('123')
    ->setFechaEmision(new \DateTime())
    ->setEmisor($util->shared->getCompany())
    ->setProveedor($util->shared->getClient())
    ->setObservacion('NOTA /><!-- HI -->')
    ->setTotalRetenido(10)
    ->setTotalPagado(200)
    ->setRegimen('01')
    ->setTasa(3);

$pay = new Payment();
$pay->setMoneda('PEN')
    ->setFecha(new \DateTime())
    ->setMonto(100);

$cambio = new ExchangeRate();
$cambio->setFecha(new \DateTime())
    ->setFactor(1)
    ->setMonedaDestino('PEN')
    ->setMonedaOrigen('PEN');

$detail = new RetentionDetail();
$detail->setTipoDoc('01')
    ->setNumero('F001-1')
    ->setFechaEmision(new \DateTime())
    ->setFechaRetencion(new \DateTime())
    ->setMoneda('PEN')
    ->setTotal(210)
    ->setNetoPagar(200)
    ->setRetenido(10)
    ->setPago($pay)
    ->setTipoCambio($cambio);

$retention->setItems([$detail]);

// Envio a SUNAT.
$sunat = $util->getSunat();

$result = $sunat->send($retention);
$util->writeXml($retention, $result->xml);
$util->writeCdr($retention, $result->cdrZip);

if (!$result->isAccepted()) {
    echo $util->getErrorResponse($result);
    exit();
}

$util->showResponse($retention, $result);
