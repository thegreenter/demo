<?php

declare(strict_types=1);

namespace Data;

use Greenter\Model\DocumentInterface;

interface DocumentGeneratorInterface
{
    public function create(): DocumentInterface;
}
