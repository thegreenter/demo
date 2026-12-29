<?php

declare(strict_types=1);

use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;
use Greenter\Ws\Services\SunatEndpoints;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$note = new Note();
$note
    ->setTipoDoc('07')
    ->setSerie('FF01')
    ->setCorrelativo('124')
    ->setFechaEmision(new DateTime())
    // Forma de Pago
    ->setFormaPago(new FormaPagoCredito(236))
    ->setCuotas([
        (new Cuota())
        ->setMonto(236)
        ->setFechaPago(new DateTime('+5days'))
    ])
    ->setDocAfectado((new Document())
        ->setTipo('01') // Tipo Doc: Factura
        ->setNumero('F001-111')) // Factura: Serie-Correlativo
    ->setCodMotivo('13') // Catalogo. 09: Ajustes – montos y/o fechas de pago
    ->setMotivo('AJUSTES - MONTOS Y/O FECHAS DE PAGO')
    ->setMoneda('PEN')
    ->setGuias([/* Guias (Opcional) */
        (new Document())
        ->setTipo('09')
        ->setNumero('0001-213')
    ])
    ->setEmisor($util->shared->getCompany())
    ->setCliente($util->shared->getClient())
    // Con el motivo 13 el importe total debe ser cero
    ->setTotalGravadas(0)
    ->setIgv(0)
    ->setTotalImpuestos(0)
    ->setTotal(0)
    ;

$detail1 = new SaleDetail();
$detail1
    ->setCodigo('C023')
    ->setUnidad('NIU')
    ->setCantidad(2)
    ->setDescripcion('PROD 1')
    ->setBaseIgv(0)
    ->setPorcentajeIgv(18.00)
    ->setIgv(0)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(0)
    ->setValorVenta(0)
    ->setValorUnitario(0)
    ->setPrecioUnitario(0);

$detail2 = new SaleDetail();
$detail2
    ->setCodigo('C02')
    ->setUnidad('NIU')
    ->setCantidad(2)
    ->setDescripcion('PROD 2')
    ->setBaseIgv(0)
    ->setPorcentajeIgv(18.00)
    ->setIgv(0)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(0)
    ->setValorVenta(0)
    ->setValorUnitario(0)
    ->setPrecioUnitario(0);

$legend = new Legend();
$legend->setCodigo('1000')
    ->setValor('SON CERO CON 00/100 SOLES');

$note->setItems([$detail1, $detail2])
    ->setLeyendas([$legend]);

// Envio a SUNAT.
$see = $util->getSee(SunatEndpoints::FE_BETA);

$res = $see->send($note);
$util->writeXml($note, $see->getLastXml());

if (!$res->isSuccess()) {
    echo $util->getErrorResponse($res->getError());
    exit();
}

/** @var BillResult $res */
$cdr = $res->getCdrResponse();
$util->writeCdr($note, $res->getCdrZip());

$util->showResponse($note, $cdr);
