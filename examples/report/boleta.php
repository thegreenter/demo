<?php

declare(strict_types=1);

use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
require __DIR__ . '/../../vendor/autoload.php';

$util = Util::getInstance();

// Venta
$invoice = new Invoice();
$invoice->setTipoDoc('03')
    ->setSerie('B001')
    ->setCorrelativo('1')
    ->setFechaEmision(new DateTime())
    ->setMoneda('PEN')
    ->setCliente($util->shared->getClientPerson())
    ->setTotalGravadas(1000)
    ->setTotalExoneradas(0)
    ->setTotalInafectas(0)
    ->setIgv(180)
    ->setTotalImpuestos(180)
    ->setValorVenta(1000)
    ->setPrecioVenta(1180)
    ->setTotal(1180)
    ->setEmisor($util->shared->getCompany());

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

$items = $util->generator($item1, 10);

$legend = new Legend();
$legend->setCodigo('1000')
    ->setValor('SON MIL CIENTO OCHENTA CON 00/100 SOLES');

$invoice->setItems($items)
    ->setLeyendas([$legend]);

try {
    $pdf = $util->getPdf($invoice);
    $util->showPdf($pdf, $invoice->getName().'.pdf');
} catch (Exception $e) {
    var_dump($e);
}