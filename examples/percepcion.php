<?php

declare(strict_types=1);

use Greenter\Model\Perception\Perception;
use Greenter\Model\Perception\PerceptionDetail;
use Greenter\Model\Retention\ExchangeRate;
use Greenter\Model\Retention\Payment;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$perception = new Perception();
$perception
    ->setSerie('P001')
    ->setCorrelativo('123')
    ->setFechaEmision(new \DateTime())
    ->setObservacion('NOTA PRUEBA />')
    ->setEmisor($util->shared->getCompany())
    ->setCliente($util->shared->getClient())
    ->setTotalPercibido(10)
    ->setTotalCobrado(210)
    ->setRegimen('01')
    ->setTasa(2);

$pay = new Payment();
$pay->setMoneda('PEN')
    ->setFecha(new \DateTime())
    ->setMonto(100);

$cambio = new ExchangeRate();
$cambio->setFecha(new \DateTime())
    ->setFactor(1)
    ->setMonedaDestino('PEN')
    ->setMonedaOrigen('PEN');

$detail = new PerceptionDetail();
$detail->setTipoDoc('01')
    ->setNumero('F001-1')
    ->setFechaEmision(new \DateTime())
    ->setFechaPercepcion(new \DateTime())
    ->setMoneda('PEN')
    ->setTotal(200)
    ->setNetoCobrar(210)
    ->setPercibido(10)
    ->setCobro($pay)
    ->setTipoCambio($cambio);

$perception->setItems([$detail]);

// Envio a SUNAT.
$see = $util->getSee(SunatEndpoints::RETENCION_BETA);

$res = $see->send($perception);
$util->writeXml($perception, $see->getLastXml());

if ($res->isSuccess()) {
    /** @var \Greenter\Model\Response\BillResult $res */
    $cdr = $res->getCdrResponse();
    $util->writeCdr($perception, $res->getCdrZip());

    $util->showResponse($perception, $cdr);
} else {
    echo $util->getErrorResponse($res->getError());
}

