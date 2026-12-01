<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminInvoiceController;
use App\Http\Controllers\Admin\AdminOrganizationController;
use App\Http\Controllers\Admin\AdminOrganizationImportController;
use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\Portal\PortalClientController;
use App\Http\Controllers\Portal\PortalClientImportController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\PortalInvoiceController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->role === UserRole::ADMIN
            ? redirect()->route('admin.dashboard')
            : redirect()->route('portal.dashboard');
    }

    return redirect()->route('portal.login');
});

// Alias direct /admin-dashboard
Route::get('/admin-dashboard', fn () => redirect()->route('admin.dashboard'));

/*
|--------------------------------------------------------------------------
| Espace Administrateur Platform (/admin/*)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])
            ->middleware('throttle:web-login')
            ->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->middleware('throttle:web-admin-read')
            ->name('dashboard');
        Route::get('/invoices', [AdminInvoiceController::class, 'index'])
            ->middleware('throttle:web-admin-read')
            ->name('invoices.index');

        // Gestion des Entreprises / Organisations
        Route::prefix('organizations')->name('organizations.')->group(function () {
            Route::get('/', [AdminOrganizationController::class, 'index'])
                ->middleware('throttle:web-admin-read')
                ->name('index');
            Route::get('/create', [AdminOrganizationController::class, 'create'])->name('create');
            Route::get('/import', [AdminOrganizationImportController::class, 'create'])
                ->middleware('throttle:web-admin-read')
                ->name('import.create');
            Route::get('/import/template', [AdminOrganizationImportController::class, 'downloadTemplate'])
                ->middleware('throttle:web-admin-read')
                ->name('import.template');
            Route::post('/import', [AdminOrganizationImportController::class, 'store'])
                ->middleware('throttle:web-admin-import')
                ->name('import.store');
            Route::post('/', [AdminOrganizationController::class, 'store'])
                ->middleware('throttle:web-admin-write')
                ->name('store');
            Route::get('/{organization}', [AdminOrganizationController::class, 'show'])
                ->middleware('throttle:web-admin-read')
                ->name('show');
            Route::get('/{organization}/edit', [AdminOrganizationController::class, 'edit'])->name('edit');
            Route::put('/{organization}', [AdminOrganizationController::class, 'update'])
                ->middleware('throttle:web-admin-write')
                ->name('update');
            Route::post('/{organization}/toggle-status', [AdminOrganizationController::class, 'toggleStatus'])
                ->middleware('throttle:web-admin-write')
                ->name('toggle-status');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Espace Portail Entreprise / Comptable (/portal/* et /portal-dashboard)
|--------------------------------------------------------------------------
*/
Route::prefix('portal')->name('portal.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [PortalAuthController::class, 'create'])->name('login');
        Route::post('/login', [PortalAuthController::class, 'store'])
            ->middleware('throttle:web-login')
            ->name('login.store');
    });

    Route::middleware(['auth', 'portal'])->group(function () {
        Route::post('/logout', [PortalAuthController::class, 'destroy'])->name('logout');
        Route::get('/dashboard', fn () => redirect()->route('portal.dashboard'));

        // Annuaire et gestion des clients B2B du comptable
        Route::get('/clients', [PortalClientController::class, 'index'])
            ->middleware('throttle:web-portal-read')
            ->name('clients.index');
        Route::get('/clients/create', [PortalClientController::class, 'create'])
            ->middleware('throttle:web-portal-read')
            ->name('clients.create');
        Route::get('/clients/import', [PortalClientImportController::class, 'create'])
            ->middleware('throttle:web-portal-read')
            ->name('clients.import.create');
        Route::get('/clients/import/template', [PortalClientImportController::class, 'downloadTemplate'])
            ->middleware('throttle:web-portal-read')
            ->name('clients.import.template');
        Route::post('/clients/import', [PortalClientImportController::class, 'store'])
            ->middleware('throttle:web-portal-client-import')
            ->name('clients.import.store');
        Route::get('/clients/search', [PortalClientController::class, 'search'])
            ->middleware('throttle:web-portal-read')
            ->name('clients.search');
        Route::post('/clients', [PortalClientController::class, 'store'])
            ->middleware('throttle:web-portal-client-write')
            ->name('clients.store');
        Route::get('/clients/{id}', [PortalClientController::class, 'show'])
            ->whereNumber('id')
            ->middleware('throttle:web-portal-read')
            ->name('clients.show');
        Route::get('/clients/{id}/edit', [PortalClientController::class, 'edit'])
            ->whereNumber('id')
            ->middleware('throttle:web-portal-read')
            ->name('clients.edit');
        Route::put('/clients/{id}', [PortalClientController::class, 'update'])
            ->whereNumber('id')
            ->middleware('throttle:web-portal-client-write')
            ->name('clients.update');
        Route::delete('/clients/{id}', [PortalClientController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware('throttle:web-portal-client-write')
            ->name('clients.destroy');

        // Gestion et émission des factures par le comptable
        Route::get('/invoices', [PortalInvoiceController::class, 'index'])
            ->middleware('throttle:web-portal-read')
            ->name('invoices.index');
        Route::get('/invoices/create', [PortalInvoiceController::class, 'create'])
            ->middleware('throttle:web-portal-read')
            ->name('invoices.create');
        Route::post('/invoices', [PortalInvoiceController::class, 'store'])
            ->middleware('throttle:web-invoice-create')
            ->name('invoices.store');
        Route::get('/invoices/{id}', [PortalInvoiceController::class, 'show'])
            ->whereNumber('id')
            ->middleware('throttle:web-portal-read')
            ->name('invoices.show');
        Route::get('/invoices/{id}/edit', [PortalInvoiceController::class, 'edit'])
            ->whereNumber('id')
            ->middleware('throttle:web-portal-read')
            ->name('invoices.edit');
        Route::put('/invoices/{id}', [PortalInvoiceController::class, 'update'])
            ->whereNumber('id')
            ->middleware('throttle:web-invoice-create')
            ->name('invoices.update');
        Route::post('/invoices/{id}/send', [PortalInvoiceController::class, 'send'])
            ->whereNumber('id')
            ->middleware('throttle:web-invoice-create')
            ->name('invoices.send');
    });
});

Route::get('/portal-dashboard', [PortalDashboardController::class, 'index'])
    ->middleware(['auth', 'portal', 'throttle:web-portal-read'])
    ->name('portal.dashboard');

Route::get('/api/health', function () {
    try {
        $dbName = DB::connection()->getDatabaseName();
        $dbStatus = "Connecté à PostgreSQL (Base : {$dbName})";
    } catch (Exception $e) {
        $dbStatus = 'Erreur PostgreSQL : '.$e->getMessage();
    }

    try {
        $redisPong = Redis::ping();
        $redisStatus = "Connecté à Redis ({$redisPong})";
    } catch (Exception $e) {
        $redisStatus = 'Erreur Redis : '.$e->getMessage();
    }

    return response()->json([
        'status' => 'success',
        'message' => 'Tous les conteneurs communiquent parfaitement !',
        'services' => [
            'web_server' => 'Nginx (Reverse Proxy)',
            'app_server' => 'PHP '.phpversion().' FPM',
            'database' => $dbStatus,
            'redis' => $redisStatus,
        ],
    ]);
});
