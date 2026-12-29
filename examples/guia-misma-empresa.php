<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Location;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Response\SummaryResult;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();

$envio = new Shipment();
$envio
    ->setCodMotivo('04') // Cat.20 - Traslado entre establecimientos de la misma empresa
    ->setModalidad('02') // Cat.18 - Transp. Privado
    ->setIndicadores(['SUNAT_Envio_IndicadorTrasladoVehiculoM1L']) // Transp M1 y L
    ->setFechaTraslado(new DateTime())
    ->setPesoTotal(12.5)
    ->setUnidadPeso('KGM')
    ->setLlegada((new Location('150101', 'AV LIMA'))
        ->setRuc('20161515648')
        ->setCodLocal('00002')) // Código de establecimiento anexo
    ->setPartida((new Location('150203', 'AV ITALIA'))
        ->setRuc('20161515648')
        ->setCodLocal('00001'));

$despatch = new Despatch();
$despatch->setTipoDoc('09')
    ->setSerie('T001')
    ->setCorrelativo('120')
    ->setFechaEmision(new DateTime())
    ->setEmisor($util->getGRECompany())
    ->setDestinatario((new Client())
        ->setTipoDoc('6')
        ->setNumDoc('20161515648')
        ->setRazonSocial('GREENTER S.A.C.')) // misma empresa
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

