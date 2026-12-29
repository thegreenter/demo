<?php

declare(strict_types=1);

namespace Data\Generator;

use DateTime;
use Data\DocumentGeneratorInterface;
use Data\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;

class InvoiceIcbperStore implements DocumentGeneratorInterface
{
    public function __construct(private SharedStore $shared)
    {
    }

    public function create(): DocumentInterface
    {
        $invoice = new Invoice();
        $invoice
            ->setTipoOperacion('0101')
            ->setTipoDoc('01')
            ->setSerie('F001')
            ->setCorrelativo('124')
            ->setEmisor($this->shared->getCompany())
            ->setFechaEmision(new DateTime())
            ->setFormaPago(new FormaPagoContado())
            ->setMoneda('PEN')
            ->setCliente($this->shared->getClient())
            ->setTotalGravadas(200.20)
            ->setIgv(36.04)
            ->setIcbper(2.00)
            ->setTotalImpuestos(38.04)
            ->setValorVenta(200.20)
            ->setPrecioVenta(238.24)
            ->setTotal(238.24);

        $detail = new SaleDetail();
        $detail
            ->setCodigo('P001')
            ->setUnidad('NIU')
            ->setCantidad(2)
            ->setDescripcion('PRODUCTO 1')
            ->setBaseIgv(200.00)
            ->setPorcentajeIgv(18.0)
            ->setIgv(36)
            ->setTotalImpuestos(36)
            ->setAfectacionIgv('10')
            ->setValorVenta(200)
            ->setValorUnitario(100)
            ->setPrecioUnitario(118);

        $detailBolsa = new SaleDetail();
        $detailBolsa
            ->setCodigo('P002')
            ->setUnidad('NIU')
            ->setCantidad(4)
            ->setDescripcion('BOLSA DE PLASTICO')
            ->setValorUnitario(0.05)
            ->setPrecioUnitario(0.059)
            ->setValorVenta(0.20)
            ->setAfectacionIgv('10')
            ->setBaseIgv(0.20)
            ->setPorcentajeIgv(18.0)
            ->setIgv(0.04)
            ->setTotalImpuestos(2.04)
            ->setIcbper(2.00) // (cantidad)*(factor ICBPER)
            ->setFactorIcbper(0.50) // Tasa vigente desde 2023
        ;

        $legend = new Legend();
        $legend->setCodigo('1000')
            ->setValor('SON DOSCIENTOS TREINTA Y OCHO CON 24/100 SOLES');

        $invoice->setItems([$detail, $detailBolsa])
            ->setLeyendas([$legend]);

        return $invoice;
    }
}
