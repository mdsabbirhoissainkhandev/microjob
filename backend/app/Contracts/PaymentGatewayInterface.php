<?php

namespace App\Contracts;

use App\Models\Project;
use App\Models\User;

interface PaymentGatewayInterface
{
    /**
     * Initiate payment session with gateway and return redirect URL.
     */
    public function initiatePayment(Project $project, User $user, int $amount, string $tranId): array;

    /**
     * Validate payment transaction with gateway.
     */
    public function validatePayment(string $valId, string $tranId, int $amount, string $currency = 'BDT'): bool;
}
