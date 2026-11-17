<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** Plans page, Moyasar checkout, and the return from Moyasar that turns a paid payment into a plan. */
class BillingController extends Controller
{
    public function pricing()
    {
        return view('site.pricing', ['plans' => config('brainify.plans')]);
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return view('app.billing', [
            'user' => $user,
            'plans' => config('brainify.plans'),
            'current' => $user->currentPlan(),
            'usage' => collect(['checks' => 'فحوص المقاطع هذا الشهر', 'posts' => 'المنشورات هذا الشهر', 'designs' => 'التصاميم والموشن هذا الشهر', 'brands' => 'العلامات التجارية'])
                ->map(fn ($label, $key) => ['label' => $label, 'used' => $user->usage($key), 'limit' => $user->limit($key)]),
            'payments' => $user->payments()->where('status', 'paid')->latest('paid_at')->limit(12)->get(),
            'live' => $this->ready(),
        ]);
    }

    public function checkout(Request $request, string $plan, string $period)
    {
        $info = config("brainify.plans.$plan");
        abort_unless($info && $plan !== 'free' && in_array($period, ['monthly', 'yearly'], true), 404);

        $payment = null;
        if ($this->ready()) {
            $payment = $request->user()->payments()->create([
                'ref' => (string) Str::uuid(),
                'plan' => $plan,
                'period' => $period,
                'amount' => (int) round($info[$period] * 100),
                'currency' => 'SAR',
            ]);
        }

        return view('app.checkout', [
            'plan' => $plan,
            'info' => $info,
            'period' => $period,
            'price' => $info[$period],
            'payment' => $payment,
            'live' => $this->ready(),
            'methods' => config('brainify.billing.methods'),
            'publishableKey' => config('brainify.billing.publishable_key'),
            'testMode' => str_starts_with((string) config('brainify.billing.publishable_key'), 'pk_test_'),
        ]);
    }

    /** Moyasar sends the customer back here with ?id=…&status=…&message=… — never trust those, ask Moyasar. */
    public function callback(Request $request)
    {
        $id = (string) $request->query('id', '');
        if (! $this->ready() || $id === '' || ! preg_match('/^[A-Za-z0-9_-]{8,64}$/', $id)) {
            return redirect()->route('billing')->with('toast', 'لم يكتمل الدفع. لم يُخصم أي مبلغ.');
        }

        try {
            $remote = Http::withBasicAuth((string) config('brainify.billing.secret_key'), '')
                ->acceptJson()->timeout(20)
                ->get('https://api.moyasar.com/v1/payments/'.rawurlencode($id))
                ->throw()->json();
        } catch (Throwable $e) {
            Log::warning('Moyasar verify failed', ['id' => $id, 'error' => $e->getMessage()]);

            return redirect()->route('billing')->with('toast', 'تعذّر التحقق من الدفع الآن. إذا خُصم المبلغ تواصل معنا وسنفعّل باقتك.');
        }

        $payment = $request->user()->payments()->where('ref', (string) data_get($remote, 'metadata.ref'))->first();
        if (! $payment) {
            return redirect()->route('billing')->with('toast', 'لم نجد عملية الدفع هذه في حسابك.');
        }
        if ($payment->status === 'paid') {
            return redirect()->route('billing')->with('toast', 'باقتك مفعّلة.');
        }

        $paid = data_get($remote, 'status') === 'paid'
            && (int) data_get($remote, 'amount') === $payment->amount
            && strtoupper((string) data_get($remote, 'currency')) === $payment->currency;

        if (! $paid) {
            $payment->update([
                'status' => 'failed',
                'provider_id' => $id,
                'message' => Str::limit((string) data_get($remote, 'source.message', $request->query('message', '')), 250),
            ]);

            return redirect()->route('billing')->with('toast', 'لم تتم عملية الدفع: '.($payment->message ?: 'رُفضت البطاقة').'. لم يُخصم أي مبلغ.');
        }

        $user = $request->user();
        $base = ($user->plan === $payment->plan && $user->plan_ends_at?->isFuture()) ? $user->plan_ends_at : now();
        $ends = $payment->period === 'yearly' ? $base->copy()->addYear() : $base->copy()->addMonth();

        $payment->update([
            'status' => 'paid',
            'provider_id' => $id,
            'method' => (string) data_get($remote, 'source.company', data_get($remote, 'source.type')),
            'paid_at' => now(),
        ]);
        $user->forceFill(['plan' => $payment->plan, 'plan_period' => $payment->period, 'plan_ends_at' => $ends])->save();

        $name = config("brainify.plans.{$payment->plan}.name");

        return redirect()->route('billing')->with('toast', "تم الدفع وتفعيل باقة {$name} حتى {$ends->format('Y/m/d')}. شكرًا لك!");
    }

    private function ready(): bool
    {
        return filled(config('brainify.billing.publishable_key')) && filled(config('brainify.billing.secret_key'));
    }
}
