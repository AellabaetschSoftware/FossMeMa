<?php

namespace App\Providers;

use App\Models\BillingRun;
use App\Models\Club;
use App\Models\Department;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\OneTimeFee;
use App\Models\PaymentDetail;
use App\Models\SepaExport;
use App\Models\User;
use App\Observers\AuditObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Audit-Observer fuer automatische Protokollierung
        Club::observe(AuditObserver::class);
        Member::observe(AuditObserver::class);
        Department::observe(AuditObserver::class);
        FeeStructure::observe(AuditObserver::class);
        PaymentDetail::observe(AuditObserver::class);
        BillingRun::observe(AuditObserver::class);
        User::observe(AuditObserver::class);
        OneTimeFee::observe(AuditObserver::class);
        Invoice::observe(AuditObserver::class);
        SepaExport::observe(AuditObserver::class);
    }
}
