<?php

declare(strict_types=1);

use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$guiaRemision = (new Document())
    ->setTipo('09') // Guia de Remision remitente: 09, catalogo 01
    ->setNumero('T001-2'); // Serie y correlativo de la guia de remision

$invoice = new Invoice();
$invoice
    ->setFechaVencimiento(new DateTime())
    ->setTipoOperacion('0101')
    ->setTipoDoc('01')
    ->setSerie('F001')
    ->setCorrelativo('223')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setGuias([
        $guiaRemision // Incluir guia remision.
    ])
    ->setEmisor($util->shared->getCompany())
    ->setCliente($util->shared->getClient())
    ->setTotalGravadas(200)
    ->setIgv(36)
    ->setTotalImpuestos(36)
    ->setValorVenta(200)
    ->setPrecioVenta(236)
    ->setTotal(236);

$item = new SaleDetail();
$item->setCodigo('P001')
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
    ->setPrecioUnitario(118);

$invoice->setItems([$item])
    ->setLeyendas([
        (new Legend())
            ->setCodigo('1000')
            ->setValor('SON TRESCIENTOS TREINTA Y SEIS CON OO/100 SOLES')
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
