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
    ->setTipoOperacion('0101')
    ->setTipoDoc('01')
    ->setSerie('F001')
    ->setCorrelativo('226')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setEmisor($util->shared->getCompany())
    ->setCliente($util->shared->getClient())
    ->setBaseIvap(90000.00) // Base IVAP
    ->setIvap(3600.00) // Suma IVAP
    ->setTotalImpuestos(3600.00)
    ->setValorVenta(90000.00)
    ->setPrecioVenta(93600.00)
    ->setTotal(93600.00)
;

$item = new SaleDetail();
$item->setCodigo('A001')
    ->setUnidad('SA') // Codigo unidad de saco
    ->setDescripcion('SACOS DE ARROZ')
    ->setCantidad(900.00)
    ->setValorUnitario(100.00)
    ->setValorVenta(90000.00)
    ->setBaseIgv(90000.00)
    ->setPorcentajeIgv(4) // Tasa IVAP
    ->setIgv(3600.00)
    ->setAfectacionIgv('17') // Tipo Afectacion IVAP
    ->setTotalImpuestos(3600.00)
    ->setPrecioUnitario(104.00)
;

$invoice->setItems([$item])
    ->setLeyendas([
        (new Legend())
            ->setCodigo('1000')
            ->setValor('SON TRESCIENTOS TREINTA Y SEIS CON OO/100 SOLES'),
        (new Legend())
            ->setCodigo('2007') // Leyenda IVAP
            ->setValor("Operación sujeta al IVAP"),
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