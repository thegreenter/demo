<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();
// Cliente
$client = new Client();
$client->setTipoDoc('1')
    ->setNumDoc('20203030')
    ->setRazonSocial('PERSON 1');

// Venta
$invoice = new Invoice();
$invoice
    ->setTipoOperacion('0101')
    ->setTipoDoc('03')
    ->setSerie('B001')
    ->setCorrelativo('1')
    ->setFechaEmision(new DateTime())
    ->setMoneda('PEN')
    ->setEmisor($util->shared->getCompany())
    ->setCliente($client)
    ->setTotalGravadas(100)
    ->setIgv(18)
    ->setTotalImpuestos(18)
    ->setValorVenta(100)
    ->setPrecioVenta(118)
    ->setTotal(118)
    ;

$item1 = new SaleDetail();
$item1->setCodigo('C023')
    ->setUnidad('NIU')
    ->setCantidad(2)
    ->setDescripcion('PROD 1')
    ->setBaseIgv(100)
    ->setPorcentajeIgv(18)
    ->setIgv(18)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(18)
    ->setValorVenta(100)
    ->setValorUnitario(50)
    ->setPrecioUnitario(59);

$legend = new Legend();
$legend->setCodigo('1000')
    ->setValor('SON CIENTO DIECIOCHO CON 00/100 SOLES');

$invoice->setItems([$item1])
    ->setLeyendas([$legend]);

// Envio a SUNAT.
$see = $util->getSee(SunatEndpoints::FE_BETA);
$res = $see->send($invoice);
$util->writeXml($invoice, $see->getLastXml());

if ($res->isSuccess()) {
    /** @var \Greenter\Model\Response\BillResult $res */
    $cdr = $res->getCdrResponse();
    $util->writeCdr($invoice, $res->getCdrZip());

    $util->showResponse($invoice, $cdr);
} else {
    echo $util->getErrorResponse($res->getError());
}

