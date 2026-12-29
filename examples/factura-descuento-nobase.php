<?php

declare(strict_types=1);

use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$invoice = new Invoice();
$invoice
    ->setTipoOperacion('0101') // Cat.51
    ->setTipoDoc('01')
    ->setSerie('FD01')
    ->setCorrelativo('1')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('PEN')
    ->setEmisor($util->shared->getCompany())
    ->setCliente($util->shared->getClient())
    ->setDescuentos([
        (new Charge())
            ->setCodigo('03') // Catalog. 53 (03: Descuento global que no afecta la Base Imponible)
            ->setBase(3)
            ->setFactor(1)
            ->setMonto(3) // Mto Dscto
    ])
    ->setOtrosDescuentos(4.0 + 3.0) // suma descuentos que no afectan la base (dscto. detalles + dscto. global)
    ->setTotalGravadas(20)
    ->setIgv(3.6)
    ->setTotalImpuestos(3.6)
    ->setValorVenta(20)
    ->setPrecioVenta(23.6)
    ->setTotal(23.6 - 7.0); // SubTotal - SumOtrosDescuentos = 16.60

$item = new SaleDetail();
$item->setCodigo('P004')
    ->setUnidad('NIU')
    ->setDescripcion('PRODUCTO 4')
    ->setCantidad(10)
    ->setDescuentos([
        (new Charge())
            ->setCodigo('01') // Catalog. 53 (00: Descuento que no afecta la Base Imponible)
            ->setBase(20) // cantidad * valor unitario
            ->setFactor(0.2) // 20% descuento
            ->setMonto(4)
    ])
    ->setValorUnitario(2)
    ->setValorVenta(20) // cantidad * valor unitario
    ->setBaseIgv(20)
    ->setPorcentajeIgv(18) // 18%
    ->setIgv(3.6)
    ->setAfectacionIgv('10')
    ->setTotalImpuestos(3.6) // IGV + ISC + OTH + ICBPER
    ->setPrecioUnitario(1.96); // (Valor venta + Total Impuestos - Descuentos que no afectan la base) / Cantidad

$invoice->setItems([$item])
    ->setLeyendas([
        (new Legend())
            ->setCodigo('1000')
            ->setValor('SON SETENTA Y SIETE CON 88/100 SOLES')
    ]);

// Envio a SUNAT.
$sunat = $util->getSunat();

$result = $sunat->send($invoice);
$util->writeXml($invoice, $result->xml);
$util->writeCdr($invoice, $result->cdrZip);

if (!$result->isAccepted()) {
    echo $util->getErrorResponse($result);
    exit();
}

$util->showResponse($invoice, $result);
