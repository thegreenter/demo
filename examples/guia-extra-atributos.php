<?php

declare(strict_types=1);

use Greenter\Model\Client\Client;
use Greenter\Model\Despatch\AdditionalDoc;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Location;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Despatch\Transportist;
use Greenter\Model\Response\SummaryResult;
use Greenter\Model\Sale\DetailAttribute;

require __DIR__ . '/../vendor/autoload.php';

$util = Util::getInstance();;

$relDoc = (new AdditionalDoc())
    ->setTipo('49')
    ->setTipoDesc('Constancia de Depósito - IVAP (Ley 28211)')
    ->setNumero('00000001');

$transp = new Transportist();
$transp->setTipoDoc('6')
    ->setNumDoc('20000000002')
    ->setRazonSocial('TRANSPORTES S.A.C')
    ->setRegistroMtc('0001');

$envio = new Shipment();
$envio
    ->setCodMotivo('01') // Cat.20 - Venta
    ->setModalidad('01') // Cat.18 - Transp. Publico
    ->setFechaTraslado(new DateTime())
    ->setFechaEntrega(new DateTime()) // Entrega de bienes al transportista, obligatorio en transp. publico
    ->setPesoTotal(12.5)
    ->setUnidadPeso('KGM')
    ->setLlegada(new Location('150101', 'AV LIMA'))
    ->setPartida(new Location('150203', 'AV ITALIA'))
    ->setTransportista($transp);

$despatch = new Despatch();
$despatch->setTipoDoc('09')
    ->setSerie('T001')
    ->setCorrelativo('124')
    ->setFechaEmision(new DateTime())
    ->setEmisor($util->getGRECompany())
    ->setDestinatario((new Client())
        ->setTipoDoc('6')
        ->setNumDoc('20000000002')
        ->setRazonSocial('EMPRESA DEST 1'))
    ->setDocsRelacionados([$relDoc])
    ->setEnvio($envio);

$detail = new DespatchDetail();
$detail->setCantidad(2)
    ->setUnidad('ZZ')
    ->setDescripcion('PROD 1')
    ->setCodigo('PROD1')
    ->setCodSunat('50161509')
    ->setAtributos([
        (new DetailAttribute())
            ->setCodigo('7020')
            ->setNombre('Partida arancelaria')
            ->setValor('1701130000'),
        (new DetailAttribute())
        ->setCodigo('7022')
        ->setNombre('Indicador de bien normalizado')
        ->setValor('1')
    ]);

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

