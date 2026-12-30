<?php

declare(strict_types=1);

use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;

require __DIR__ . '/../../vendor/autoload.php';

$util = Util::getInstance();

$note = new Note();
$note
    ->setDocAfectado((new Document())
        ->setTipo('01')
        ->setNumero('F001-111'))
    ->setCodMotivo('02')
    ->setMotivo('AUMENTO EN EL VALOR')
    ->setTipoDoc('08')
    ->setSerie('FF01')
    ->setFechaEmision(new DateTime())
    ->setCorrelativo('123')
    ->setMoneda('PEN')
    ->setCliente($util->shared->getClient())
    ->setTotalGravadas(600)
    ->setTotalExoneradas(0)
    ->setTotalInafectas(0)
    ->setIgv(108)
    ->setTotalImpuestos(108)
    ->setTotal(708)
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

$items = $util->generator($item1, 6);

$legend = new Legend();
$legend->setCodigo('1000')
    ->setValor('SON SETECIENTOS OCHO CON 00/100 SOLES');

$note->setItems($items)
    ->setLeyendas([$legend]);

try {
    $pdf = $util->getPdf($note);
    $util->showPdf($pdf, $note->getName().'.pdf');
} catch (Exception $e) {
    var_dump($e);
}