<?php

declare(strict_types=1);

use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$invoice = new Invoice();
$invoice
    ->setFechaVencimiento(new DateTime())
    ->setTipoOperacion('0101')
    ->setTipoDoc('01')
    ->setSerie('F001')
    ->setCorrelativo('126')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setEmisor($util->shared->getCompany())
    ->setCliente($util->shared->getClient())
    ->setTotalGravadas(200)
    ->setTotalExoneradas(100)
    ->setTotalInafectas(200)
    ->setTotalGratuitas(300)
    ->setIgv(36)
    ->setIgvGratuitas(18)
    ->setTotalImpuestos(36) // IGV + ISC + OTH
    ->setValorVenta(500)
    ->setPrecioVenta(536)
    ->setTotal(536);

// Gravado
$item1 = new SaleDetail();
$item1->setCodigo('P001')
    ->setUnidad('NIU')
    ->setDescripcion('PROD 1')
    ->setCantidad(2)
    ->setValorUnitario(100)
    ->setValorVenta(200)
    ->setBaseIgv(200)
    ->setPorcentajeIgv(18)
    ->setIgv(36)
    ->setAfectacionIgv('10') // Catalog 07: Gravado
    ->setTotalImpuestos(36)
    ->setPrecioUnitario(118);

// Exonerado
$item2 = new SaleDetail();
$item2->setCodigo('P002')
    ->setUnidad('KG')
    ->setDescripcion('PROD 2')
    ->setCantidad(2)
    ->setValorUnitario(50)
    ->setValorVenta(100)
    ->setBaseIgv(100)
    ->setPorcentajeIgv(0)
    ->setIgv(0)
    ->setAfectacionIgv('20') // Catalog 07: Exonerado
    ->setTotalImpuestos(0)
    ->setPrecioUnitario(50);

// Inafecto
$item3 = new SaleDetail();
$item3->setCodigo('P003')
    ->setUnidad('NIU')
    ->setDescripcion('PROD 3')
    ->setCantidad(2)
    ->setValorUnitario(100)
    ->setValorVenta(200)
    ->setBaseIgv(200)
    ->setPorcentajeIgv(0)
    ->setIgv(0)
    ->setAfectacionIgv('30') // Catalog 07: Inafecto
    ->setTotalImpuestos(0)
    ->setPrecioUnitario(100);

// Gravado gratuito
$item4 = new SaleDetail();
$item4->setCodigo('P004')
    ->setUnidad('NIU')
    ->setDescripcion('PROD 4')
    ->setCantidad(1)
    ->setValorUnitario(0)
    ->setValorGratuito(100)
    ->setValorVenta(100)
    ->setBaseIgv(100)
    ->setPorcentajeIgv(18)
    ->setIgv(18)
    ->setAfectacionIgv('13') // Catalog 07: Gravado - Retiro,
    ->setTotalImpuestos(18)
    ->setPrecioUnitario(0)
;

// Inafecto gratuito
$item5 = new SaleDetail();
$item5->setCodigo('P005')
    ->setUnidad('NIU')
    ->setDescripcion('PROD 5')
    ->setCantidad(2)
    ->setValorUnitario(0)
    ->setValorGratuito(100)
    ->setValorVenta(200)
    ->setBaseIgv(200)
    ->setPorcentajeIgv(0)
    ->setIgv(0)
    ->setAfectacionIgv('32') // Catalog 07: Inafecto - Retiro,
    ->setTotalImpuestos(0)
    ->setPrecioUnitario(0)
;

$invoice->setItems([$item1, $item2, $item3, $item4, $item5])
    ->setLeyendas([
        (new Legend())
            ->setCodigo('1000')
            ->setValor('SON QUINIENTOS TREINTA Y SEIS CON OO/100 SOLES'),
        (new Legend())
            ->setCodigo('1002')
            ->setValor('TRANSFERENCIA GRATUITA DE UN BIEN Y/O SERVICIO PRESTADO GRATUITAMENTE')
    ]);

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
