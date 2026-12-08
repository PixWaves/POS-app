<?php

namespace App\Services;

use RuntimeException;

class DeliveryChallanQuantityService
{
    public function remaining(float $invoiced, float $alreadyDispatched): float
    {
        return round(max(0, $invoiced - $alreadyDispatched), 3);
    }

    public function assertWithinInvoice(float $requested, float $invoiced, float $alreadyDispatched, string $itemName): void
    {
        $remaining = $this->remaining($invoiced, $alreadyDispatched);

        if (round($requested, 3) > $remaining) {
            throw new RuntimeException(
                "{$itemName} has only ".number_format($remaining, 3, '.', '').' remaining to dispatch.'
            );
        }
    }
}
