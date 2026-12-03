<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionUsage;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $service,
    ) {}

    /**
     * GET /subscription/plans — Danh sách gói
     */
    public function plans(): JsonResponse
    {
        $plans = SubscriptionPlan::active()->get()->map(fn ($p) => [
            'slug'     => $p->slug,
            'name'     => $p->name,
            'price'    => $p->price,
            'currency' => $p->currency,
            'interval' => $p->billing_interval,
            'features' => $p->features,
            'purchasable' => $p->slug !== 'enterprise' && ($p->price > 0 || $p->slug === 'free'),
            'contact_url' => $p->slug === 'enterprise' ? '/hire' : null,
        ]);

        return response()->json(['status' => 'ok', 'data' => $plans]);
    }

    /**
     * POST /subscription/subscribe — Đăng ký gói
     */
    public function subscribe(Request $request): JsonResponse
    {
        $request->validate(['plan' => 'required|string|max:50']);

        $userId = $request->user()->id;
        $planSlug = $request->input('plan');
        $plan = SubscriptionPlan::where('slug', $planSlug)->active()->first();

        if (!$plan) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'INVALID_PLAN', 'message' => 'Gói đăng ký không tồn tại.'],
            ], 422);
        }

        if ($planSlug === 'enterprise') {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONTACT_SALES', 'message' => 'Gói Enterprise cần báo giá riêng.', 'contact_url' => '/hire'],
            ], 422);
        }

        if ($planSlug === 'free') {
            try {
                $sub = $this->service->subscribeFree($userId);
            } catch (\DomainException) {
                return response()->json([
                    'status' => 'error',
                    'error'  => ['code' => 'PAID_PLAN_ACTIVE', 'message' => 'Bạn đang dùng gói trả phí. Hủy gói đó trước khi chuyển về Free; gói vẫn dùng được tới hết kỳ đã trả.'],
                ], 422);
            }
            return response()->json([
                'status' => 'ok',
                'data'   => [
                    'subscription_id' => $sub->id,
                    'plan'            => 'free',
                    'status'          => 'active',
                    'approval_url'    => null,
                ],
            ]);
        }

        $result = $this->service->createPaypalSubscription($userId, $planSlug);

        if (!$result) {
            return response()->json([
                'status' => 'error',
                'error'  => ['code' => 'PAYPAL_ERROR', 'message' => 'Không thể tạo subscription trên PayPal.'],
            ], 500);
        }

        return response()->json(['status' => 'ok', 'data' => $result]);
    }

    /**
     * GET /subscription/status — Trạng thái subscription hiện tại
     */
    public function status(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $sub = $this->service->getActiveSubscription($userId);

        if (!$sub) {
            return response()->json([
                'status' => 'ok',
                'data'   => ['plan' => null, 'subscription' => null],
            ]);
        }

        return response()->json([
            'status' => 'ok',
            'data'   => [
                'plan'         => $sub->plan->slug,
                'plan_name'    => $sub->plan->name,
                'price'        => $sub->plan->price,
                'status'       => $sub->status,
                'starts_at'    => $sub->starts_at?->toIso8601String(),
                'ends_at'      => $sub->ends_at?->toIso8601String(),
                'features'     => $sub->plan->features,
            ],
        ]);
    }

    /**
     * POST /subscription/cancel — Hủy subscription
     */
    public function cancel(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $cancelled = $this->service->cancelOnPaypal($userId);

        if (!$cancelled) {
            // Nếu là gói free hoặc không có PayPal subscription
            $sub = $this->service->getActiveSubscription($userId);
            if ($sub) {
                $sub->update(['status' => 'cancelled', 'cancelled_at' => now()]);
                $cancelled = true;
            }
        }

        return response()->json([
            'status' => $cancelled ? 'ok' : 'error',
            'data'   => ['cancelled' => $cancelled],
        ]);
    }

    /**
     * GET /subscription/usage — Quota đã dùng
     */
    public function usage(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $plan = $this->service->getUserPlan($userId);

        if (!$plan) {
            return response()->json([
                'status' => 'ok',
                'data'   => ['plan' => null, 'usage' => []],
            ]);
        }

        $period = now()->format('Y-m');
        $usages = SubscriptionUsage::where('user_id', $userId)
            ->where('period', $period)
            ->pluck('used', 'feature')
            ->toArray();

        $features = [];
        foreach ($plan->features as $feature => $limit) {
            $used = $usages[$feature] ?? 0;
            $features[$feature] = [
                'limit'     => $limit,
                'used'      => is_bool($limit) ? null : $used,
                'remaining' => is_bool($limit) ? null : ($limit === -1 ? -1 : max(0, $limit - $used)),
            ];
        }

        return response()->json([
            'status' => 'ok',
            'data'   => [
                'plan'   => $plan->slug,
                'period' => $period,
                'usage'  => $features,
            ],
        ]);
    }

    /**
     * POST /subscription/check-quota — AI service kiểm tra quota trước khi xử lý
     */
    public function checkQuota(Request $request): JsonResponse
    {
        $request->validate(['feature' => 'required|string|max:50']);

        $quota = $this->service->checkQuota($request->user()->id, $request->input('feature'));

        return response()->json(['status' => 'ok', 'data' => $quota]);
    }

    /**
     * POST /subscription/use-quota — AI service trừ quota sau khi xử lý thành công
     */
    public function useQuota(Request $request): JsonResponse
    {
        $request->validate(['feature' => 'required|string|max:50']);

        $userId = $request->user()->id;
        $feature = $request->input('feature');
        $success = $this->service->useQuota($userId, $feature);

        if (!$success) {
            $quota = $this->service->checkQuota($userId, $feature);
            return response()->json([
                'status' => 'error',
                'error'  => ['code' => 'QUOTA_EXCEEDED', 'message' => 'Hết quota.', 'quota' => $quota],
            ], 403);
        }

        $quota = $this->service->checkQuota($userId, $feature);

        return response()->json(['status' => 'ok', 'data' => ['success' => true, 'remaining' => $quota['limit'] === -1 ? -1 : max(0, $quota['limit'] - $quota['used'])]]);
    }

    /**
     * GET /subscription/paypal/cancel — PayPal redirect khi user cancel
     */
    public function paypalCancel(Request $request)
    {
        $subscriptionId = $request->query('subscription_id');

        // Log cancel event
        Log::info('PayPal subscription cancelled by user', [
            'subscription_id' => $subscriptionId,
            'ba_token' => $request->query('ba_token'),
            'token' => $request->query('token'),
            'ip' => $request->ip(),
        ]);

        // Update status in DB if exists
        if ($subscriptionId) {
            $sub = \App\Models\UserSubscription::where('paypal_subscription_id', $subscriptionId)->first();
            if ($sub) {
                $sub->update(['status' => 'cancelled', 'cancelled_at' => now()]);

                // Log transaction
                \App\Models\SubscriptionTransaction::create([
                    'subscription_id' => $sub->id,
                    'paypal_transaction_id' => $subscriptionId,
                    'amount' => 0,
                    'currency' => 'USD',
                    'status' => 'cancelled',
                    'paypal_data' => ['event' => 'user_cancelled_at_paypal', 'ba_token' => $request->query('ba_token')],
                ]);
            }
        }

        $html = '<html><head><meta http-equiv="refresh" content="0;url=/ai-tools"></head><body><p>Đang chuyển hướng... <a href="/ai-tools">Click here</a></p></body></html>';
        return response($html);
    }

    /**
     * GET /subscription/paypal/return — PayPal redirect sau approve
     */
    public function paypalReturn(Request $request)
    {
        $redirect = function (string $url, string $msg): \Illuminate\Http\Response {
            $safeMsg = e($msg);
            $safeUrl = e($url);
            $html = '<!DOCTYPE html><html><head><meta charset="utf-8">'
                . '<meta http-equiv="refresh" content="2;url=' . $safeUrl . '">'
                . '<title>LamGame</title></head><body style="font-family:sans-serif;text-align:center;padding:60px;background:#070B14;color:#F5F7FA">'
                . '<p style="font-size:1.1rem">' . $safeMsg . '</p>'
                . '<p><a href="' . $safeUrl . '" style="color:#7C5CFF">Nhấn vào đây nếu không được chuyển hướng</a></p>'
                . '</body></html>';
            return response($html);
        };

        $subscriptionId = $request->query('subscription_id');

        if (!$subscriptionId) {
            return $redirect('/ai-tools', 'Thiếu thông tin thanh toán. Đang quay lại trang gói dịch vụ...');
        }

        // Verify trạng thái trực tiếp với PayPal trước khi activate.
        // T-108: PayPal can report APPROVED for a few seconds before ACTIVE; wait briefly instead of telling a
        // paying customer it failed. If still not active, the ACTIVATED webhook or subscription:sync finishes it.
        $local = \App\Models\UserSubscription::where('paypal_subscription_id', $subscriptionId)->first();
        if (! $local) {
            Log::warning('PayPal return: unknown subscription', ['subscription_id' => $subscriptionId]);
            return $redirect('/ai-tools', 'Không tìm thấy gói đăng ký. Vui lòng liên hệ hỗ trợ nếu đã bị trừ tiền.');
        }

        $paypal = null;
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $paypal = $this->service->fetchPaypalSubscription($subscriptionId);
            if (($paypal['status'] ?? null) !== 'APPROVED') {
                break;
            }
            sleep(2);
        }
        $paypalStatus = $paypal['status'] ?? null;

        if ($paypalStatus === 'APPROVED') {
            Log::channel('subscription')->info('return: approved, waiting for activation', ['subscription_id' => $subscriptionId]);
            return $redirect('/ai', 'PayPal đã nhận thanh toán và đang kích hoạt gói. Gói sẽ tự bật trong vài phút; bạn có thể dùng AI ngay sau đó.');
        }

        if ($paypalStatus !== 'ACTIVE') {
            Log::channel('subscription')->warning('return: subscription not active', ['subscription_id' => $subscriptionId, 'paypal_status' => $paypalStatus]);
            return $redirect('/ai-tools', 'Thanh toán chưa được PayPal xác nhận. Vui lòng thử lại.');
        }

        $this->service->activateSubscription($subscriptionId, $paypal);

        return $redirect('/ai', '✅ Thanh toán thành công! Đang mở AI For Game...');
    }

    /**
     * POST /subscription/webhook — PayPal webhook (có verify signature)
     */
    public function webhook(Request $request): JsonResponse
    {
        if (!$this->service->verifyWebhookSignature($request)) {
            Log::channel('subscription')->warning('webhook signature verification failed', ['transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'), 'event_type' => $request->input('event_type')]);
            return response()->json(['status' => 'error'], 400);
        }

        $this->service->handleWebhook($request->all());
        return response()->json(['status' => 'ok']);
    }
}
