<?php

declare(strict_types=1);

use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$invoice = new Invoice();
$invoice
    ->setTipoOperacion('0101')
    ->setTipoDoc('01')
    ->setSerie('F001')
    ->setCorrelativo('130')
    ->setEmisor($util->shared->getCompany())
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setCliente($util->shared->getClient())
    ->setTotalGravadas(200)
    ->setTotalGratuitas(0.10)
    ->setIgvGratuitas(0.02)
    ->setIgv(36)
    ->setIcbper(0.40)
    ->setTotalImpuestos(36.40)
    ->setValorVenta(200)
    ->setPrecioVenta(236.40)
    ->setTotal(236.40);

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
    ->setCantidad(2)
    ->setDescripcion('BOLSA DE PLASTICO')
    ->setValorUnitario(0.00)
    ->setValorGratuito(0.05)
    ->setValorVenta(0.10)
    ->setAfectacionIgv('13') // catalog: 07, Codigo afectacion gratuito,
    ->setBaseIgv(0.10)
    ->setPorcentajeIgv(18.0)
    ->setIgv(0.02)
    ->setFactorIcbper(0.20) // Factor ICBPER Año actual
    ->setIcbper(0.40) // (cantidad)*(factor ICBPER)
    ->setTotalImpuestos(0.42)
;

$legend = new Legend();
$legend->setCodigo('1000')
    ->setValor('SON DOSCIENTOS TREINTA Y SIETE CON 00/100 SOLES');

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
