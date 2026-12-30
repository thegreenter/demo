<?php
/**
 * @var Result $result
 * @var string $filename
 */

use Greenter\Cpe\Result;

$cdr = $result->cdr;

?>
<div class="bs-callout <?php echo $result->isAccepted() ? 'bs-callout-success' : 'bs-callout-danger' ?>">
    <h4>Respuesta</h4><br>
    <table class="table">
        <tbody>
            <tr>
                <td>ID</td>
                <td><?=$cdr?->getId()?></td>
            </tr>
            <tr>
                <td>Código:</td>
                <td><?=$cdr?->getCode()?></td>
            </tr>
            <tr>
                <td>Descripción:</td>
                <td><?=$cdr?->getDescription()?></td>
            </tr>
        </tbody>
    </table>
    <br>
    <?php if (count($result->observations) > 0) :?>
        <b>Notas</b><br>
        <ul class="list-group">
            <?php foreach ($result->observations as $note): ?>
                <li class="list-group-item"><?=$note?></li>
            <?php endforeach; ?>
        </ul><br>
    <?php endif;?>
    <b>Adjuntos</b><br>
    <ul class="list-group">
        <li class="list-group-item"><a target="_blank" href="files/<?=$filename?>.xml"><i class="fa fa-file-code"></i>&nbsp;<?=$filename?>.xml</a></li>
        <li class="list-group-item">
            <a target="_blank" href="files/R-<?=$filename?>.zip"><i class="fa fa-file-archive"></i>&nbsp;R-<?=$filename?>.zip</a>&nbsp;
            <a target="_blank" title="Ver CDR" href="examples/pages/cdr-viewer.php?f=files/R-<?=$filename?>.zip"><i class="fa fa-eye"></i></a>
        </li>
    </ul>
</div>
