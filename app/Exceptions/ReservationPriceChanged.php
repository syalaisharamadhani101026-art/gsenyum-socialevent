<?php

namespace App\Exceptions;

use RuntimeException;

class ReservationPriceChanged extends RuntimeException
{
    public function __construct(public readonly int $newPrice)
    {
        parent::__construct('Harga tiket berubah. Periksa total baru dan konfirmasikan kembali.');
    }
}
