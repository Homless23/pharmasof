<?php

namespace App\Providers;

use App\Models\PosCheckoutQueue;
use App\Models\PosHoldCart;
use App\Models\BusinessContact;
use App\Models\InternalNotification;
use App\Models\InventoryAdjustment;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Models\VendorChat;
use App\Models\Medicine;
use App\Models\Batch;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\SaleItem;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\Pharmacy;
use App\Models\Setting;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Observers\AuditableObserver;
use App\Support\CurrentPharmacy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CurrentPharmacy::class, fn () => new CurrentPharmacy());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            return [
                Limit::perMinute(8)->by($request->ip()),
                Limit::perMinute(20)->by((string) $request->input('email')),
            ];
        });

        RateLimiter::for('sensitive-ops', function (Request $request): Limit {
            $userId = (string) ($request->user()?->id ?? 'guest');
            return Limit::perMinute(20)->by($userId.'|'.$request->ip());
        });

        Route::bind('user', function (string $value) {
            $pharmacyId = app(CurrentPharmacy::class)->id();
            return User::query()
                ->where('pharmacy_id', $pharmacyId)
                ->where('id', $value)->firstOrFail();
        });

        Route::bind('sale', function (string $value) {
            $pharmacyId = app(CurrentPharmacy::class)->id();
            return Sale::query()
                ->where('pharmacy_id', $pharmacyId)
                ->where('id', $value)->firstOrFail();
        });

        Route::bind('queue', function (string $value) {
            $pharmacyId = app(CurrentPharmacy::class)->id();
            return PosCheckoutQueue::query()
                ->where('pharmacy_id', $pharmacyId)
                ->where('id', $value)->firstOrFail();
        });

        Route::bind('purchaseOrder', function (string $value) {
            $pharmacyId = app(CurrentPharmacy::class)->id();
            return PurchaseOrder::query()
                ->where('pharmacy_id', $pharmacyId)
                ->where('id', $value)->firstOrFail();
        });

        Route::bind('medicine', function (string $value) {
            $pharmacyId = app(CurrentPharmacy::class)->id();
            return Medicine::query()
                ->withTrashed()
                ->where('pharmacy_id', $pharmacyId)
                ->where('id', $value)->firstOrFail();
        });

        Route::bind('batch', function (string $value) {
            $pharmacyId = app(CurrentPharmacy::class)->id();
            return Batch::query()
                ->where('pharmacy_id', $pharmacyId)
                ->where('id', $value)->firstOrFail();
        });

        Route::bind('contact', function (string $value) {
            $pharmacyId = app(CurrentPharmacy::class)->id();
            return BusinessContact::query()
                ->where('pharmacy_id', $pharmacyId)
                ->where('id', $value)->firstOrFail();
        });

        Route::bind('notification', function (string $value) {
            $pharmacyId = app(CurrentPharmacy::class)->id();
            return InternalNotification::query()
                ->where('pharmacy_id', $pharmacyId)
                ->findOrFail($value);
        });

        foreach ([
            Pharmacy::class,
            User::class,
            Role::class,
            Setting::class,
            Medicine::class,
            Batch::class,
            Patient::class,
            Prescription::class,
            PrescriptionItem::class,
            Sale::class,
            SaleItem::class,
            Refund::class,
            RefundItem::class,
            PosCheckoutQueue::class,
            PosHoldCart::class,
            Supplier::class,
            BusinessContact::class,
            InternalNotification::class,
            VendorChat::class,
            InventoryAdjustment::class,
            PurchaseOrder::class,
            PurchaseOrderItem::class,
            PurchasePayment::class,
        ] as $modelClass) {
            $modelClass::observe(AuditableObserver::class);
        }

        Blade::directive('currency', function ($expression) {
            return "<?php echo app(\App\Services\CurrencyService::class)->format($expression); ?>";
        });
    }
}
