<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

// Cliente
$client = new Client();
$client->setTipoDoc('1')
    ->setNumDoc('74002155')
    ->setRazonSocial('JUAN BRAIN');

$invoice = new Invoice();
$invoice
    ->setTipoOperacion('0101')
    ->setTipoDoc('03')
    ->setSerie('B001')
    ->setCorrelativo('2')
    ->setEmisor($util->shared->getCompany())
    ->setFechaEmision(new DateTime())
    ->setMoneda('PEN')
    ->setCliente($util->shared->getClient())
    ->setTotalGravadas(200.20)
    ->setIgv(36.04)
    ->setIcbper(2.00)
    ->setTotalImpuestos(38.04)
    ->setValorVenta(200.20)
    ->setPrecioVenta(238.24)
    ->setRedondeo(-0.04)
    ->setTotal(238.20);

$detail = new SaleDetail();
$detail
    ->setCodigo('P001')
    ->setUnidad('NIU')
    ->setCantidad(2)
    ->setDescripcion('PRODUCTO 1')
    ->setBaseIgv(200.00)
    ->setPorcentajeIgv(18.0)
    ->setIgv(36)
    ->setTotalImpuestos(36)
    ->setAfectacionIgv('10')
    ->setValorVenta(200)
    ->setValorUnitario(100)
    ->setPrecioUnitario(118);

$detailBolsa = new SaleDetail();
$detailBolsa
    ->setCodigo('P002')
    ->setUnidad('NIU')
    ->setCantidad(4)
    ->setDescripcion('BOLSA DE PLASTICO')
    ->setValorUnitario(0.05)
    ->setPrecioUnitario(0.059)
    ->setValorVenta(0.20)
    ->setAfectacionIgv('10')
    ->setBaseIgv(0.20)
    ->setPorcentajeIgv(18.0)
    ->setIgv(0.04)
    ->setIcbper(2.00) // (cantidad)*(factor ICBPER)
    ->setFactorIcbper(0.50) // Tasa vigente desde 2023
    ->setTotalImpuestos(2.04)
;

$legend = new Legend();
$legend->setCodigo('1000')
    ->setValor('SON DOSCIENTOS TREINTA Y OCHO CON 20/100 SOLES');

$invoice->setItems([$detail, $detailBolsa])
    ->setLeyendas([$legend]);


// Envio a SUNAT.
$see = $util->getSee(SunatEndpoints::FE_BETA);

$res = $see->send($invoice);
$util->writeXml($invoice, $see->getLastXml());

if (!$res->isSuccess()) {
    echo $util->getErrorResponse($res->getError());

    exit();
}

/** @var BillResult $res */
$cdr = $res->getCdrResponse();
$util->writeCdr($invoice, $res->getCdrZip());

$util->showResponse($invoice, $cdr);
