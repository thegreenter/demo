<?php

declare(strict_types=1);

use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

// Factura con descuento global (que afecta la base imponible).
$invoice = new Invoice();
$invoice
    ->setFechaVencimiento(new DateTime())
    ->setTipoOperacion('0101')
    ->setTipoDoc('01')
    ->setSerie('F001')
    ->setCorrelativo('84')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setEmisor($util->shared->getCompany())
    ->setCliente($util->shared->getClient())
    ->setDescuentos([
        (new Charge())
            ->setCodigo('02') // Catalog. 53
            ->setBase(3)
            ->setFactor(1)
            ->setMonto(3)
    ])
    ->setTotalGravadas(67) // suma de v. venta (items) - descuento global.
    ->setIgv(12.06)
    ->setTotalImpuestos(12.06)
    ->setValorVenta(67)
    ->setPrecioVenta(79.06)
    ->setTotal(79.06)
;

$item1 = new SaleDetail();
$item1->setCodigo('P001')
    ->setUnidad('NIU')
    ->setDescripcion('Cuadernos')
    ->setCantidad(10)
    ->setValorUnitario(2)
    ->setValorVenta(20)
    ->setBaseIgv(20)
    ->setPorcentajeIgv(18)
    ->setIgv(3.6)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(3.6)
    ->setPrecioUnitario(2.36)
;

$item2 = new SaleDetail();
$item2->setCodigo('P002')
    ->setUnidad('NIU')
    ->setDescripcion('Radio')
    ->setCantidad(1)
    ->setValorUnitario(50)
    ->setValorVenta(50)
    ->setBaseIgv(50)
    ->setPorcentajeIgv(18)
    ->setIgv(9)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(9)
    ->setPrecioUnitario(59)
;

$invoice->setItems([$item1, $item2])
    ->setLeyendas([
        (new Legend())
            ->setCodigo('1000')
            ->setValor('SON SETENTA Y NUEVE CON O6/100 SOLES')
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
