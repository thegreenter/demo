<?php

declare(strict_types=1);

use Greenter\Cpe\ClaveSol;
use Greenter\Cpe\Result;
use Greenter\Cpe\Sunat;
use Greenter\Exception\GreenterException;

require __DIR__ . '/../../vendor/autoload.php';

$errorMsg = null;
$filename = null;

/**
 * @param array<string, string> $items
 * @return bool
 */
function validateFields(array $items): bool
{
    global $errorMsg;
    $validateFiels = ['rucSol', 'userSol', 'passSol', 'ruc', 'tipo', 'serie', 'numero'];
    foreach ($items as $key => $value) {
        if (in_array($key, $validateFiels) && empty($value)) {
            $errorMsg = 'El campo '.$key.', es requerido';
            return false;
        }
    }

    return true;
}

/**
 * @param string $filename
 * @param string $content
 */
function savedFile(?string $filename, ?string $content): void
{
    $fileDir = __DIR__.'/../../files';

    if (!file_exists($fileDir)) {
        mkdir($fileDir, 0777, true);
    }
    $pathZip = $fileDir.DIRECTORY_SEPARATOR.$filename;
    file_put_contents($pathZip, $content);
}

/**
 * @param array<string, string> $fields
 * @return Result|null
 */
function process(array $fields): ?Result
{
    global $filename;

    if (!isset($fields['rucSol'])) {
        return null;
    }

    if (!validateFields($fields)) {
        return null;
    }

    // La consulta de CDR solo existe en producción
    $sunat = Sunat::production(
        Util::getInstance()->getCertificate(),
        new ClaveSol($fields['rucSol'], $fields['userSol'], $fields['passSol'])
    );

    $name = implode('-', [$fields['ruc'], $fields['tipo'], $fields['serie'], $fields['numero']]);
    $result = $sunat->cdr($name);
    if ($result->cdrZip !== null) {
        $filename = 'R-'.$name.'.zip';
        savedFile($filename, $result->cdrZip);
    }

    return $result;
}

try {
    $result = process($_POST);
} catch (GreenterException $e) { // Datos de la consulta no válidos
    $errorMsg = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <?php include '../../views/head.php'; ?>
    <style>
        .mb-100 {
            margin-bottom: 100px;
        }
        .mb-20 {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<?php include '../../views/top.php'; ?>
<div class="container mb-100">
    <div class="row">
        <?php if (isset($result)): ?>
            <div class="col-md-12">
                <div class="card mb-20">
                    <div class="card-header bg-success text-white">Resultado</div>
                    <div class="card-block">
                        <div class="card bg-light text-dark">
                            <div class="card-body">
                                <?php if ($result->error === null || $result->cdr !== null): ?>
                                    <strong>Estado: </strong> <?=$result->status->name?> <br>
                                    <?php if ($result->cdr !== null): ?>
                                        <strong>Codigo: </strong> <?=$result->cdr->getCode()?> <br>
                                        <strong>Estado Comprobante: </strong> <?=$result->cdr->getDescription()?>
                                    <?php endif; ?>
                                    <?php if (!empty($result->observations)): ?>
                                        <br>
                                        <strong>Observaciones: </strong>
                                        <ul>
                                        <?php foreach ($result->observations as $note): ?>
                                            <li><?=htmlspecialchars($note)?></li>
                                        <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                    <?php if (!is_null($filename)): ?>
                                        <br>
                                        <strong>CDR: </strong><br>
                                        <a href="/files/<?=$filename?>"><i class="fa fa-file-archive"></i>&nbsp;<?=$filename?></a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="alert alert-danger">
                                        <?=htmlspecialchars($result->error->code)?><br>
                                        <?=htmlspecialchars($result->error->message)?>
                                    </div>
                                <?php endif;?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <div class="col-md-12">
            <div class="card bg-primary">
                <div class="card-header text-white">Consulta de CDR Status</div>
                <div class="card-block">
                    <div class="card bg-light text-dark">
                        <div class="card-body">
                            <?php if (!is_null($errorMsg)):?>
                                <div class="alert alert-danger">
                                    <?=htmlspecialchars($errorMsg)?>
                                </div>
                            <?php endif; ?>
                            <form method="post">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Credenciales</strong>
                                        <div class="mb-3">
                                            <label for="rucSol" class="form-label">Ruc:</label>
                                            <input type="text" class="form-control" name="rucSol" id="rucSol" maxlength="11" value="<?=filter_input(INPUT_POST, 'rucSol') ?? ""?>">
                                        </div>
                                        <div class="mb-3">
                                            <label for="userSol" class="form-label">Usuario:</label>
                                            <input type="text" class="form-control" name="userSol" id="userSol" value="<?=filter_input(INPUT_POST, 'userSol') ?? ""?>">
                                        </div>
                                        <div class="mb-3">
                                            <label for="passSol" class="form-label">Contraseña:</label>
                                            <input type="password" class="form-control" name="passSol" id="passSol" value="">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Datos del Comprobante</strong>
                                        <div class="mb-3">
                                            <label for="ruc" class="form-label">Ruc Emisor:</label>
                                            <input type="text" class="form-control" name="ruc" id="ruc"
                                                   maxlength="11"
                                                   value="<?= filter_input(INPUT_POST, 'ruc') ?? '20000000001'?>">
                                        </div>
                                        <div class="mb-3">
                                            <label for="tipo" class="form-label">Tipo:</label>
                                            <input  type="text"
                                                    class="form-control"
                                                    name="tipo"
                                                    id="tipo"
                                                    maxlength="2"
                                                    value="<?= filter_input(INPUT_POST, 'tipo') ?? '01'?>">
                                        </div>
                                        <div class="mb-3">
                                            <label for="serie" class="form-label">Serie:</label>
                                            <input  type="text"
                                                    class="form-control"
                                                    name="serie"
                                                    id="serie"
                                                    maxlength="4"
                                                    value="<?= filter_input(INPUT_POST, 'serie') ?? 'F001'?>">
                                        </div>
                                        <div class="mb-3">
                                            <label for="numero" class="form-label">Correlativo:</label>
                                            <input  type="number"
                                                    class="form-control"
                                                    name="numero"
                                                    id="numero"
                                                    min="1"
                                                    value="<?= filter_input(INPUT_POST, 'numero') ?? '1'?>">
                                        </div>
                                    </div>
                                </div>
<!--                                <button class="btn btn-primary">Consultar Estado</button>-->
                                <button class="btn btn-primary" name="cdr">Consultar CDR</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../../views/footer.php'; ?>
</body>
</html>