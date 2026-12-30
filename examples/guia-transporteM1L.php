<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Location;
use Greenter\Model\Despatch\Shipment;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$envio = new Shipment();
$envio
    ->setCodMotivo('01') // Cat.20 - Venta
    ->setIndicadores(['SUNAT_Envio_IndicadorTrasladoVehiculoM1L'])
    ->setModalidad('02') // Cat.18 - Transp. Privado
    ->setFechaTraslado(new DateTime())
    ->setPesoTotal(12.5)
    ->setUnidadPeso('KGM')
    ->setLlegada(new Location('150101', 'AV LIMA'))
    ->setPartida(new Location('150203', 'AV ITALIA'));

$despatch = new Despatch();
$despatch->setTipoDoc('09')
    ->setSerie('T001')
    ->setCorrelativo('122')
    ->setFechaEmision(new DateTime())
    ->setEmisor($util->getGRECompany())
    ->setDestinatario((new Client())
        ->setTipoDoc('6')
        ->setNumDoc('20000000002')
        ->setRazonSocial('EMPRESA DEST 1'))
    ->setEnvio($envio);

$detail = new DespatchDetail();
$detail->setCantidad(0.5)
    ->setUnidad('KGM')
    ->setDescripcion('PROD 1')
    ->setCodigo('PROD1');

$despatch->setItems([$detail]);

// Envio a SUNAT.
$sunat = $util->getSunatGuia();

$result = $sunat->send($despatch);
$util->writeXml($despatch, $result->xml);

// SUNAT lo procesa después: devuelve un ticket para consultar el resultado
if (!$result->isPending()) {
    echo $util->getErrorResponse($result);
    exit();
}

echo 'Ticket :<strong>' . $result->ticket .'</strong>';

$result = $sunat->status($result->ticket);
$util->writeCdr($despatch, $result->cdrZip);

if (!$result->isAccepted()) {
    echo $util->getErrorResponse($result);
    exit();
}

$util->showResponse($despatch, $result);
