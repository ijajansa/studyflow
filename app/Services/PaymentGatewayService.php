<?php
namespace App\Services;

use App\Models\Membership;
use App\Models\PaymentOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Online payments: test mode (simulated, clearly labelled) and
 * Razorpay-ready structure. Live Razorpay needs RAZORPAY_KEY /
 * RAZORPAY_SECRET / RAZORPAY_WEBHOOK_SECRET in .env; without keys the
 * razorpay option fails honestly instead of faking a charge.
 */
class PaymentGatewayService
{
    public static function razorpayConfigured(): bool
    {
        return (bool) config('studyflow.razorpay.key') && (bool) config('studyflow.razorpay.secret');
    }

    public static function createOrder(Membership $m, string $purpose, int $amount, string $provider, array $meta = []): PaymentOrder
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Payment amount must be more than zero.']);
        }
        if ($provider === 'razorpay') {
            if (!self::razorpayConfigured()) {
                throw ValidationException::withMessages(['payment_method' =>
                    'Razorpay is not configured yet (RAZORPAY_KEY/SECRET missing). Use test payment or pay at branch.']);
            }
            $response = Http::withBasicAuth(config('studyflow.razorpay.key'), config('studyflow.razorpay.secret'))
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => $amount * 100, 'currency' => 'INR',
                    'receipt' => $m->code . '-' . now()->timestamp,
                    'notes' => ['membership' => $m->code, 'purpose' => $purpose],
                ]);
            if (!$response->successful()) {
                throw ValidationException::withMessages(['payment_method' => 'Razorpay order creation failed. Please try again or pay at branch.']);
            }
            return PaymentOrder::create([
                'membership_id' => $m->id, 'student_id' => $m->student_id, 'purpose' => $purpose,
                'amount' => $amount, 'provider' => 'razorpay',
                'provider_order_id' => $response->json('id'), 'status' => 'created', 'meta' => $meta,
            ]);
        }
        // Test mode: simulated gateway, order immediately payable.
        return PaymentOrder::create([
            'membership_id' => $m->id, 'student_id' => $m->student_id, 'purpose' => $purpose,
            'amount' => $amount, 'provider' => 'test',
            'provider_order_id' => 'test_' . strtoupper(bin2hex(random_bytes(8))),
            'status' => 'created', 'meta' => $meta,
        ]);
    }

    public static function verifyRazorpaySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = config('studyflow.razorpay.secret');
        if (!$secret) return false;
        return hash_equals(hash_hmac('sha256', "{$orderId}|{$paymentId}", $secret), $signature);
    }

    public static function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        $secret = config('studyflow.razorpay.webhook_secret');
        if (!$secret || !$signature) return false;
        return hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }
}
