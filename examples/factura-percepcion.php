<?php

declare(strict_types=1);

use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SalePerception;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

// Venta
$invoice = new Invoice();
$invoice
    ->setTipoOperacion('2001') // Percepciones
    ->setTipoDoc('01')
    ->setSerie('F001')
    ->setCorrelativo('167')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setCliente($util->shared->getClient())
    ->setEmisor($util->shared->getCompany())
    ->setTotalGravadas(200)
    ->setIgv(36)
    ->setTotalImpuestos(36)
    ->setValorVenta(200)
    ->setPrecioVenta(236)
    ->setTotal(236)
    ->setPercepcion((new SalePerception())
        ->setRegimen('51')
        ->setTasa(0.02)
        ->setBase(236) // Importe total, incluye IGV
        ->setMonto(4.72) // 236 * 2%
        ->setTotal(240.72));
$detail = new SaleDetail();
$detail->setCodigo('P001')
    ->setUnidad('NIU')
    ->setDescripcion('PROD 1')
    ->setCantidad(2)
    ->setValorUnitario(100)
    ->setValorVenta(200)
    ->setBaseIgv(200)
    ->setPorcentajeIgv(18)
    ->setIgv(36)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(36)
    ->setPrecioUnitario(118)
;

$invoice->setItems([$detail])
    ->setLeyendas([
        (new Legend())
            ->setCodigo('1000')
            ->setValor('SON DOSCIENTOS TREINTA Y SEIS CON OO/100 SOLES'),
        (new Legend())
            ->setCodigo('2000')
            ->setValor('COMPROBANTE DE PERCEPCIÓN')
    ]);

// Envio a SUNAT.
$see = $util->getSee(SunatEndpoints::FE_BETA);

$res = $see->send($invoice);
$util->writeXml($invoice, $see->getLastXml());

if ($res->isSuccess()) {
    /** @var BillResult $res */
    $cdr = $res->getCdrResponse();
    $util->writeCdr($invoice, $res->getCdrZip());

    $util->showResponse($invoice, $cdr);
} else {
    echo $util->getErrorResponse($res->getError());
}

