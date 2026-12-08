<?php

namespace App\Exceptions;

use Exception;

class InsufficientStockException extends Exception
{
    public function __construct(string $message = "Stok bahan baku tidak mencukupi untuk proses produksi.")
    {
        parent::__construct($message);
    }
}
