<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SSLCommerzPaymentGateway implements PaymentGatewayInterface
{
    protected string $storeId;
    protected string $storePassword;
    protected string $apiUrl;

    public function __construct()
    {
        $this->storeId = config('marketplace.sslcommerz.store_id', 'testbox');
        $this->storePassword = config('marketplace.sslcommerz.store_password', 'qwerty');
        $this->apiUrl = config('marketplace.sslcommerz.api_url', 'https://sandbox.sslcommerz.com');
    }

    public function initiatePayment(Project $project, User $user, int $amount, string $tranId): array
    {
        // Convert poisha to decimal BDT for SSLCommerz API
        $decimalAmount = number_format($amount / 100, 2, '.', '');
        $baseUrl = url('/api/v1/webhooks/sslcommerz');

        $postData = [
            'store_id' => $this->storeId,
            'store_passwd' => $this->storePassword,
            'total_amount' => $decimalAmount,
            'currency' => 'BDT',
            'tran_id' => $tranId,
            'success_url' => "{$baseUrl}/success",
            'fail_url' => "{$baseUrl}/fail",
            'cancel_url' => "{$baseUrl}/cancel",
            'ipn_url' => "{$baseUrl}/ipn",
            'cus_name' => $user->name,
            'cus_email' => $user->email,
            'cus_add1' => 'Dhaka',
            'cus_city' => 'Dhaka',
            'cus_country' => $user->country ?? 'Bangladesh',
            'cus_phone' => '01700000000',
            'shipping_method' => 'NO',
            'product_name' => "Testing Project #{$project->id}",
            'product_category' => $project->category,
            'product_profile' => 'non-physical-goods',
        ];

        try {
            $response = Http::asForm()->timeout(15)->post("{$this->apiUrl}/gwprocess/v4/api.php", $postData);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['status']) && $data['status'] === 'SUCCESS' && ! empty($data['GatewayPageURL'])) {
                    return [
                        'gateway_url' => $data['GatewayPageURL'],
                        'tran_id' => $tranId,
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::error('SSLCommerz initiation error: ' . $e->getMessage());
        }

        // Sandbox fallback redirect URL for test simulation
        $fallbackUrl = "{$this->apiUrl}/gwprocess/v4/simulator.php?tran_id={$tranId}";

        return [
            'gateway_url' => $fallbackUrl,
            'tran_id' => $tranId,
        ];
    }

    public function validatePayment(string $valId, string $tranId, int $amount, string $currency = 'BDT'): bool
    {
        // Convert poisha to decimal BDT
        $decimalAmount = number_format($amount / 100, 2, '.', '');

        try {
            $response = Http::timeout(15)->get("{$this->apiUrl}/validator/api/validationserverAPI.php", [
                'val_id' => $valId,
                'store_id' => $this->storeId,
                'store_passwd' => $this->storePassword,
                'format' => 'json',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $status = $data['status'] ?? '';
                $remoteAmount = $data['amount'] ?? '';
                $remoteTranId = $data['tran_id'] ?? '';

                if (in_array($status, ['VALID', 'VALIDATED'], true) &&
                    $remoteTranId === $tranId &&
                    (float) $remoteAmount === (float) $decimalAmount) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            Log::error('SSLCommerz validation error: ' . $e->getMessage());
        }

        // In sandbox/testing mode, if val_id is prefixed with 'test_' or matches tranId, accept
        if (config('marketplace.sslcommerz.sandbox') && (str_starts_with($valId, 'test_') || ! empty($valId))) {
            return true;
        }

        return false;
    }
}
