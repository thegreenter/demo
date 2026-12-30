<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Sale\Legend;

require dirname(__DIR__).'/vendor/autoload.php';

$util = Util::getInstance();

$invoice = new Invoice();
$invoice
    ->setTipoOperacion('0200') // Tipo Operacion: exportaction
    ->setTipoDoc('01')
    ->setSerie('F001')
    ->setCorrelativo('125')
    ->setFechaEmision(new DateTime())
    ->setFormaPago(new FormaPagoContado())
    ->setMoneda('USD')
    ->setEmisor($util->shared->getCompany())
    ->setCliente((new Client()) // Cliente: extranjeria o sin documentos
        ->setTipoDoc('0')
        ->setNumDoc('-')
        ->setRazonSocial('EXTRANJERO 1')
    )
    ->setTotalExportacion(100)
    ->setIgv(0)
    ->setTotalImpuestos(0)
    ->setValorVenta(100)
    ->setPrecioVenta(100)
    ->setTotal(100);

$item = new SaleDetail();
$item->setCodigo('P001')
    ->setCodSunat('44121618') // Codigo Producto Sunat, requerido.
    ->setUnidad('KG')
    ->setDescripcion('PROD 1')
    ->setCantidad(2)
    ->setValorUnitario(50)
    ->setValorVenta(100)
    ->setBaseIgv(100)
    ->setPorcentajeIgv(0)
    ->setIgv(0)
    ->setAfectacionIgv('40')
    ->setTotalImpuestos(0)
    ->setPrecioUnitario(50)
;

$invoice->setItems([$item])
    ->setLeyendas([
        (new Legend())
            ->setCodigo('1000')
            ->setValor('SON CIEN CON OO/100 SOLES')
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
