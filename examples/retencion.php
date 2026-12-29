<?php

declare(strict_types=1);

use Greenter\Model\Retention\ExchangeRate;
use Greenter\Model\Retention\Payment;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Retention\RetentionDetail;
use Greenter\Ws\Services\SunatEndpoints;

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
$see = $util->getSee(SunatEndpoints::RETENCION_BETA);

$res = $see->send($retention);
$util->writeXml($retention, $see->getLastXml());

if ($res->isSuccess()) {
    /** @var \Greenter\Model\Response\BillResult $res */
    $cdr = $res->getCdrResponse();
    $util->writeCdr($retention, $res->getCdrZip());

    $util->showResponse($retention, $cdr);
} else {
    echo $util->getErrorResponse($res->getError());
}
