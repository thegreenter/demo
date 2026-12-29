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

// Factura con descuento por linea (que afecta la base imponible).
$invoice = new Invoice();
$invoice
    ->setTipoOperacion('0101') // Cat.51
    ->setTipoDoc('01')
    ->setSerie('FE01')
    ->setCorrelativo('1')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setEmisor($util->shared->getCompany())
    ->setCliente($util->shared->getClient())
    ->setTotalGravadas(66) // suma de v. venta (items).
    ->setIgv(11.88)
    ->setTotalImpuestos(11.88)
    ->setValorVenta(66)
    ->setPrecioVenta(77.88)
    ->setTotal(77.88);

$itemDescuento = new SaleDetail();
$itemDescuento->setCodigo('P001')
    ->setUnidad('NIU')
    ->setDescripcion('Cuadernos')
    ->setCantidad(10)
    ->setDescuentos([
        (new Charge())
            ->setCodigo('00') // Catalog. 53 (00: Descuento que afecta la Base Imponible)
            ->setBase(20) // cantidad * valor unitario
            ->setFactor(0.2) // 20% descuento
            ->setMonto(4)
    ])
    ->setValorUnitario(2)
    ->setValorVenta(16) // cantidad * valor unitario - descuento (que afecta la base)
    ->setBaseIgv(16)
    ->setPorcentajeIgv(18)
    ->setIgv(2.88)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(2.88)
    ->setPrecioUnitario(1.89); // (Valor venta + Total Impuestos) / Cantidad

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
    ->setPrecioUnitario(59);

$invoice->setItems([$itemDescuento, $item2])
    ->setLeyendas([
        (new Legend())
            ->setCodigo('1000')
            ->setValor('SON SETENTA Y SIETE CON 88/100 SOLES')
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
