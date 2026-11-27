<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\PaymentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Initiate SSLCommerz payment session to fund project budget (Endpoint #11).
     */
    public function fund(Request $request, Project $project): JsonResponse
    {
        // Owner only
        if ($project->owner_id !== $request->user()->id) {
            return $this->error('Unauthorized to fund this project.', 403);
        }

        // Must be in draft or pending_funding
        if (! in_array($project->status, [ProjectStatus::DRAFT, ProjectStatus::PENDING_FUNDING], true)) {
            return $this->error('Project cannot be funded in its current status.', 422);
        }

        $session = $this->paymentService->initiateProjectFunding($project, $request->user());

        return $this->success([
            'gateway_url' => $session['gateway_url'],
            'tran_id' => $session['tran_id'],
        ], 'Payment gateway session initiated.');
    }

    /**
     * Webhook success redirect callback (Endpoint #33).
     */
    public function webhookSuccess(Request $request): JsonResponse|RedirectResponse
    {
        $payload = $request->all();
        $payload['status'] = $payload['status'] ?? 'VALID';

        $result = $this->paymentService->handlePaymentCallback($payload, 'success_callback');

        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->success($result, $result['message']);
        }

        $frontendUrl = config('marketplace.frontend_url', 'http://localhost:5173');
        return redirect()->to("{$frontendUrl}/payment/success?tran_id=" . ($payload['tran_id'] ?? ''));
    }

    /**
     * Webhook fail redirect callback.
     */
    public function webhookFail(Request $request): JsonResponse|RedirectResponse
    {
        $payload = $request->all();
        $payload['status'] = 'FAILED';

        $this->paymentService->handlePaymentCallback($payload, 'fail_callback');

        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->error('Payment failed.', 400, $payload);
        }

        $frontendUrl = config('marketplace.frontend_url', 'http://localhost:5173');
        return redirect()->to("{$frontendUrl}/payment/failed?tran_id=" . ($payload['tran_id'] ?? ''));
    }

    /**
     * Webhook cancel redirect callback.
     */
    public function webhookCancel(Request $request): JsonResponse|RedirectResponse
    {
        $payload = $request->all();
        $payload['status'] = 'CANCELLED';

        $this->paymentService->handlePaymentCallback($payload, 'cancel_callback');

        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->error('Payment cancelled.', 400, $payload);
        }

        $frontendUrl = config('marketplace.frontend_url', 'http://localhost:5173');
        return redirect()->to("{$frontendUrl}/payment/cancelled?tran_id=" . ($payload['tran_id'] ?? ''));
    }

    /**
     * Webhook Instant Payment Notification (Endpoint #34).
     */
    public function webhookIpn(Request $request): JsonResponse
    {
        $payload = $request->all();
        $result = $this->paymentService->handlePaymentCallback($payload, 'ipn');

        return response()->json($result);
    }
}
