<?php

declare(strict_types=1);

use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Prepayment;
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
    ->setCorrelativo('143')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setCliente($util->shared->getClient())
    ->setEmisor($util->shared->getCompany())
    ->setDescuentos([(
        new Charge())
        ->setCodigo('04')
        ->setFactor(1)
        ->setMonto(100) // anticipo
        ->setBase(100)
    ])
    ->setTotalGravadas(100) // Sumatoria de Valor Venta (detalles) menos descuentos globales (anticipo): 200 - 100
    ->setIgv(18)
    ->setValorVenta(200) // sumatoria de valor venta (detalle)
    ->setTotalImpuestos(18)
    ->setPrecioVenta(236) // ValorVenta + (sumatoria de valor venta detalle) * 18% (IGV)
    ->setTotal(136) // subTotal - Anticipos: 236 - 100
    ->setAnticipos([
        (new Prepayment())
            ->setTipo('02') // catalog. 12
            ->setNumero('F001-111')
            ->setTotal(100)
    ])
    ->setTotalAnticipos(100);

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
            ->setValor('SON DOSCIENTOS TREINTA Y SEIS CON OO/100 SOLES')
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