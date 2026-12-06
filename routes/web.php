<?php

declare(strict_types=1);

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExportController;
use App\Livewire\Catering\CateringOrderManager;
use App\Livewire\Ledger\CustomerLedgerIndex;
use App\Livewire\Pos\CashierTerminal;
use App\Livewire\Procurement\ProcurementForm;
use App\Livewire\Procurement\ProcurementIndex;
use App\Livewire\Procurement\RawMaterialInventoryTable;
use App\Livewire\Recipe\MenuCardCatalog;
use App\Livewire\Recipe\MenuRecipeBuilder;
use App\Livewire\Staff\StaffManager;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    if ($user instanceof User) {
        return redirect()->route($user->role->homeRouteName());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => view('dashboard'))->name('dashboard');

    Route::livewire('pos', CashierTerminal::class)
        ->middleware('can:view-pos')
        ->name('pos');

    Route::livewire('catering', CateringOrderManager::class)
        ->middleware('can:view-catering')
        ->name('catering.index');

    Route::livewire('ledger', CustomerLedgerIndex::class)
        ->middleware('can:manage-receivables')
        ->name('ledger.index');

    Route::middleware('can:manage-receivables')->group(function () {
        Route::get('documents/catering/{cateringOrder}/invoice', [DocumentController::class, 'cateringInvoice'])
            ->name('documents.catering-invoice');
        Route::get('documents/payments/{payment}/receipt', [DocumentController::class, 'paymentReceipt'])
            ->name('documents.payment-receipt');
        Route::get('documents/orders/{order}/note', [DocumentController::class, 'orderNote'])
            ->name('documents.order-note');
    });

    Route::livewire('inventory', RawMaterialInventoryTable::class)
        ->middleware('can:manage-procurement')
        ->name('inventory.index');

    Route::middleware('can:manage-procurement')->group(function () {
        Route::livewire('procurements', ProcurementIndex::class)->name('procurements.index');
        Route::livewire('procurements/create', ProcurementForm::class)->name('procurements.create');
    });

    Route::middleware('can:manage-recipes')->group(function () {
        Route::livewire('menus', MenuCardCatalog::class)->name('menus.index');
        Route::livewire('menus/create', MenuRecipeBuilder::class)->name('menus.create');
        Route::livewire('menus/{menu}/edit', MenuRecipeBuilder::class)->name('menus.edit');
    });

    Route::middleware('can:export-reports')->prefix('exports')->name('exports.')->group(function () {
        Route::get('sales-mutation', [ExportController::class, 'salesMutation'])->name('sales-mutation');
        Route::get('raw-materials', [ExportController::class, 'rawMaterialInventory'])->name('raw-materials');
        Route::get('receivables', [ExportController::class, 'receivablesLedger'])->name('receivables');
    });

    Route::livewire('staff', StaffManager::class)
        ->middleware('can:manage-staff')
        ->name('staff.index');
});

require __DIR__.'/settings.php';
