<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        protected PaymentGatewayInterface $gateway,
        protected LedgerService $ledgerService
    ) {}

    /**
     * Initiate payment session for project funding.
     */
    public function initiateProjectFunding(Project $project, User $user): array
    {
        $tranId = 'MJ_PRJ_' . $project->id . '_' . strtoupper(Str::random(10));

        Payment::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'tran_id' => $tranId,
            'amount' => $project->budget,
            'currency' => 'BDT',
            'status' => PaymentStatus::PENDING,
        ]);

        $gatewayResponse = $this->gateway->initiatePayment($project, $user, $project->budget, $tranId);

        return [
            'gateway_url' => $gatewayResponse['gateway_url'],
            'tran_id' => $tranId,
        ];
    }

    /**
     * Idempotently process SSLCommerz callback or IPN.
     */
    public function handlePaymentCallback(array $payload, string $source = 'callback'): array
    {
        $tranId = $payload['tran_id'] ?? null;
        $valId = $payload['val_id'] ?? null;
        $status = strtoupper($payload['status'] ?? '');

        // Record webhook event
        $eventId = 'SSL_' . ($valId ?: ($tranId . '_' . time()));
        WebhookEvent::firstOrCreate([
            'event_id' => $eventId,
        ], [
            'gateway' => 'sslcommerz',
            'event_type' => $source,
            'payload' => $payload,
            'status' => 'received',
            'processed_at' => now(),
        ]);

        if (! $tranId) {
            return ['success' => false, 'message' => 'Missing transaction ID.'];
        }

        return DB::transaction(function () use ($tranId, $valId, $status, $payload) {
            $payment = Payment::where('tran_id', $tranId)->lockForUpdate()->first();

            if (! $payment) {
                return ['success' => false, 'message' => 'Payment record not found.'];
            }

            // Idempotent check
            if ($payment->status === PaymentStatus::VALIDATED) {
                return ['success' => true, 'message' => 'Payment already validated.', 'payment' => $payment];
            }

            if ($status === 'FAILED') {
                $payment->update([
                    'status' => PaymentStatus::FAILED,
                    'raw_payload' => $payload,
                    'error_message' => $payload['error'] ?? 'Transaction failed at gateway.',
                ]);
                return ['success' => false, 'message' => 'Payment failed.', 'payment' => $payment];
            }

            if ($status === 'CANCELLED') {
                $payment->update([
                    'status' => PaymentStatus::CANCELLED,
                    'raw_payload' => $payload,
                ]);
                return ['success' => false, 'message' => 'Payment cancelled by user.', 'payment' => $payment];
            }

            // Validate with gateway
            $isValid = $this->gateway->validatePayment(
                $valId ?? 'test_' . $tranId,
                $tranId,
                $payment->amount,
                $payment->currency
            );

            if (! $isValid) {
                $payment->update([
                    'status' => PaymentStatus::FAILED,
                    'raw_payload' => $payload,
                    'error_message' => 'Order validation failed with gateway.',
                ]);
                return ['success' => false, 'message' => 'Order validation failed.', 'payment' => $payment];
            }

            // Mark payment validated
            $payment->update([
                'status' => PaymentStatus::VALIDATED,
                'val_id' => $valId,
                'bank_tran_id' => $payload['bank_tran_id'] ?? null,
                'card_type' => $payload['card_type'] ?? null,
                'card_brand' => $payload['card_brand'] ?? null,
                'raw_payload' => $payload,
                'validated_at' => now(),
            ]);

            // Update project status to pending_approval as per state machine:
            // draft -> pending_funding -> funded -> pending_approval -> active
            $project = Project::where('id', $payment->project_id)->lockForUpdate()->firstOrFail();
            $project->update([
                'status' => ProjectStatus::PENDING_APPROVAL,
                'funded_at' => now(),
            ]);

            // Record in double-entry ledger (deposit to available, then lock into pending escrow)
            $ownerWallet = Wallet::firstOrCreate(['user_id' => $payment->user_id]);

            $this->ledgerService->credit(
                $ownerWallet,
                $payment->amount,
                LedgerEntryType::DEPOSIT,
                "dep_{$tranId}",
                $payment,
                "Funding deposit for project #{$project->id}"
            );

            $this->ledgerService->transferAvailableToPending(
                $ownerWallet,
                $payment->amount,
                LedgerEntryType::ESCROW_LOCK,
                "escrow_lock_{$tranId}",
                $project,
                "Escrow hold for project #{$project->id}"
            );

            return ['success' => true, 'message' => 'Payment validated successfully.', 'payment' => $payment];
        });
    }
}
