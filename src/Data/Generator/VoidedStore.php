<?php

declare(strict_types=1);

namespace Data\Generator;

use Data\DocumentGeneratorInterface;
use Data\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Voided\Voided;
use Greenter\Model\Voided\VoidedDetail;

class VoidedStore implements DocumentGeneratorInterface
{
    public function __construct(private SharedStore $shared)
    {
    }

    public function create(): DocumentInterface
    {
        $detial1 = new VoidedDetail();
        $detial1->setTipoDoc('01')
            ->setSerie('F001')
            ->setCorrelativo('02132132')
            ->setMotivo('ERROR DE SISTEMÁ');

        $detial2 = new VoidedDetail();
        $detial2->setTipoDoc('07')
            ->setSerie('FC01')
            ->setCorrelativo('222')
            ->setMotivo('ERROR DE RUC');

        $voided = new Voided();
        $voided->setCorrelativo('00111')
            ->setFechaEmision(new \DateTime())
            ->setFechaDocumentos(new \DateTime())
            ->setEmisor($this->shared->getCompany())
            ->setItems([$detial1, $detial2]);

        return $voided;
    }
}
