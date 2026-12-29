<?php

declare(strict_types=1);

namespace Data\Generator;

use Data\DocumentGeneratorInterface;
use Data\SharedStore;
use Greenter\Model\DocumentInterface;
use Greenter\Model\Voided\Reversion;
use Greenter\Model\Voided\VoidedDetail;

class ReversionStore implements DocumentGeneratorInterface
{
    public function __construct(private SharedStore $shared)
    {
    }

    public function create(): DocumentInterface
    {
        $detial1 = new VoidedDetail();
        $detial1->setTipoDoc('20')
            ->setSerie('R001')
            ->setCorrelativo('02132132')
            ->setMotivo('ERROR DE SISTEMA');

        $detial2 = new VoidedDetail();
        $detial2->setTipoDoc('20')
            ->setSerie('R001')
            ->setCorrelativo('123')
            ->setMotivo('ERROR DE RUC');

        $reversion = new Reversion();
        $reversion->setCorrelativo('001')
            ->setFechaEmision(new \DateTime())
            ->setFechaDocumentos(new \DateTime())
            ->setEmisor($this->shared->getCompany())
            ->setItems([$detial1, $detial2]);

        return $reversion;
    }
}
