<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

$util = Util::getInstance();

$document =  $util->getGenerator(\Data\Generator\PerceptionStore::class)->create();

try {
    $pdf = $util->getPdf($document);
    $util->showPdf($pdf, $document->getName().'.pdf');
} catch (Exception $e) {
    var_dump($e);
}