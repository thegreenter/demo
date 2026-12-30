<?php

declare(strict_types=1);

use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$note = new Note();
$note
    ->setTipoDoc('07')
    ->setSerie('FF01')
    ->setCorrelativo('123')
    ->setFechaEmision(new DateTime())
    ->setDocAfectado((new Document())
        ->setTipo('01') // Tipo Doc: Factura
        ->setNumero('F001-111')) // Factura: Serie-Correlativo
    ->setCodMotivo('07') // Catalogo. 09
    ->setMotivo('DEVOLUCION POR ITEM')
    ->setMoneda('PEN')
    ->setGuias([/* Guias (Opcional) */
        (new Document())
        ->setTipo('09')
        ->setNumero('0001-213')
    ])
    ->setEmisor($util->shared->getCompany())
    ->setCliente($util->shared->getClient())
    ->setTotalGravadas(200)
    ->setIgv(36)
    ->setTotalImpuestos(36)
    ->setTotal(236)
    ;

$detail1 = new SaleDetail();
$detail1
    ->setCodigo('C023')
    ->setUnidad('NIU')
    ->setCantidad(2)
    ->setDescripcion('PROD 1')
    ->setBaseIgv(100)
    ->setPorcentajeIgv(18.00)
    ->setIgv(18)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(18)
    ->setValorVenta(100)
    ->setValorUnitario(50)
    ->setPrecioUnitario(59);

$detail2 = new SaleDetail();
$detail2
    ->setCodigo('C02')
    ->setUnidad('NIU')
    ->setCantidad(2)
    ->setDescripcion('PROD 2')
    ->setBaseIgv(100)
    ->setPorcentajeIgv(18.00)
    ->setIgv(18)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(18)
    ->setValorVenta(100)
    ->setValorUnitario(50)
    ->setPrecioUnitario(59);

$legend = new Legend();
$legend->setCodigo('1000')
    ->setValor('SON DOSCIENTOS TREINTA Y SEIS CON 00/100 SOLES');

$note->setItems([$detail1, $detail2])
    ->setLeyendas([$legend]);

// Envio a SUNAT.
$sunat = $util->getSunat();

$result = $sunat->send($note);
$util->writeXml($note, $result->xml);
$util->writeCdr($note, $result->cdrZip);

if (!$result->isAccepted()) {
    echo $util->getErrorResponse($result);
    exit();
}

$util->showResponse($note, $result);
