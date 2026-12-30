<?php

declare(strict_types=1);

namespace Data\Generator;

use Data\DocumentGeneratorInterface;
use Data\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Retention\ExchangeRate;
use Greenter\Model\Retention\Payment;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Retention\RetentionDetail;

class RetentionStore implements DocumentGeneratorInterface
{
    public function __construct(private SharedStore $shared)
    {
    }

    public function create(): DocumentInterface
    {
        $retention = new Retention();
        $retention
            ->setSerie('R001')
            ->setCorrelativo('123')
            ->setFechaEmision(new \DateTime())
            ->setEmisor($this->shared->getCompany())
            ->setProveedor($this->shared->getClient())
            ->setObservacion('NOTA EXTRA')
            ->setTotalRetenido(10)
            ->setTotalPagado(200)
            ->setRegimen('01')
            ->setTasa(3);

        $pay = new Payment();
        $pay->setMoneda('PEN')
            ->setFecha(new \DateTime())
            ->setMonto(100);

        $cambio = new ExchangeRate();
        $cambio->setFecha(new \DateTime())
            ->setFactor(1)
            ->setMonedaDestino('PEN')
            ->setMonedaOrigen('PEN');

        $detail = new RetentionDetail();
        $detail->setTipoDoc('01')
            ->setNumero('F001-1')
            ->setFechaEmision(new \DateTime())
            ->setFechaRetencion(new \DateTime())
            ->setMoneda('PEN')
            ->setTotal(210)
            ->setNetoPagar(200)
            ->setRetenido(10)
            ->setPago($pay)
            ->setTipoCambio($cambio);

        $retention->setItems([$detail]);

        return $retention;
    }
}
