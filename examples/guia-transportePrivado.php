<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Location;
use Greenter\Model\Despatch\Driver;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Despatch\Vehicle;
use Greenter\Model\Response\SummaryResult;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$vehiculoSecundario = (new Vehicle())
    ->setPlaca('ABI456');

$vehiculoPrincipal = (new Vehicle())
    ->setPlaca('ABC123')
    ->setSecundarios([$vehiculoSecundario]); // opcional

$chofer = (new Driver())
    ->setTipo('Principal')
    ->setTipoDoc('1')
    ->setNumDoc('44004400')
    ->setLicencia('0001122020')
    ->setNombres('ROBERTO')
    ->setApellidos('RODRIGUEZ VALENCIA');

$envio = new Shipment();
$envio
    ->setCodMotivo('01') // Cat.20 - Venta
    ->setModalidad('02') // Cat.18 - Transp. Privado
    ->setFechaTraslado(new DateTime())
    ->setPesoTotal(12.5)
    ->setUnidadPeso('KGM')
    ->setVehiculo($vehiculoPrincipal)
    ->setConductores([$chofer])
    ->setLlegada(new Location('150101', 'AV LIMA'))
    ->setPartida(new Location('150203', 'AV ITALIA'));

$despatch = new Despatch();
$despatch->setTipoDoc('09')
    ->setSerie('T001')
    ->setCorrelativo('123')
    ->setFechaEmision(new DateTime())
    ->setEmisor($util->getGRECompany())
    ->setDestinatario((new Client())
        ->setTipoDoc('6')
        ->setNumDoc('20000000002')
        ->setRazonSocial('EMPRESA DEST 1'))
    ->setEnvio($envio);

$detail = new DespatchDetail();
$detail->setCantidad(2)
    ->setUnidad('ZZ')
    ->setDescripcion('PROD 1')
    ->setCodigo('PROD1');

$despatch->setItems([$detail]);

// Envio a SUNAT.
$api = $util->getSeeApi();
$res = $api->send($despatch);
$util->writeXml($despatch, $api->getLastXml());
if (!$res->isSuccess()) {
    echo $util->getErrorResponse($res->getError());
    return;
}

/** @var SummaryResult $res */
$ticket = $res->getTicket();
echo 'Ticket :<strong>' . $ticket .'</strong>';

$res = $api->getStatus($ticket);
if (!$res->isSuccess()) {
    echo $util->getErrorResponse($res->getError());
    return;
}

$cdr = $res->getCdrResponse();
$util->writeCdr($despatch, $res->getCdrZip());

$util->showResponse($despatch, $cdr);

