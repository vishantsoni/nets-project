<?php

use App\Http\Controllers\B2BEnquiryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

use App\Models\Hero;

Route::get('/', function () {
    $heroes = Hero::active()->ordered()->get();
    $subjects = \App\Models\Subject::where('is_active', true)->with('topics')->limit(8)->get();
    $exams = \App\Models\Examination::where('is_active', true)->where('is_published', true)
        ->where(function ($q) { $q->whereNull('start_time')->orWhere('start_time', '<=', now()); })
        ->where(function ($q) { $q->whereNull('end_time')->orWhere('end_time', '>=', now()); })
        ->with('subject')->limit(6)->get();
    $materials = \App\Models\StudyMaterial::where('is_published', true)->with('subject')->limit(8)->get();
    
    // Main categories with children for mega menu
    $mainCategories = \App\Models\Category::whereNull('parent_id')
        ->where('is_active', true)
        ->with('children')
        ->orderBy('name')
        ->get();
    
    // Featured categories with product count
    $featuredCategories = \App\Models\Category::withCount(['studyMaterials' => function($q) {
        $q->where('is_published', true);
    }])
        ->whereHas('studyMaterials', fn($q) => $q->where('is_published', true))
        ->orderBy('study_materials_count', 'desc')
        ->limit(4)
        ->get();

    return view('home', compact('heroes', 'subjects', 'exams', 'materials', 'mainCategories', 'featuredCategories'));
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'login']);
    Route::get('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'register']);
});

Route::post('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::get('/b2b-enquiry', [B2BEnquiryController::class, 'create'])->name('b2b-enquiry');
Route::post('/b2b-enquiry', [B2BEnquiryController::class, 'store']);

Route::get('/store', [StoreController::class, 'index'])->name('store');
Route::get('/store/{category}', [StoreController::class, 'category'])->name('store.category');
Route::get('/product/{id}', [StoreController::class, 'show'])->name('product.show');

Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store']);

Route::middleware('auth')->group(function () {
    Route::post('/cart/add', [StoreController::class, 'addToCart'])->name('cart.add');
    Route::get('/cart', [StoreController::class, 'cart'])->name('cart');
    Route::post('/cart/remove', [StoreController::class, 'removeFromCart'])->name('cart.remove');
    Route::get('/checkout', [StoreController::class, 'checkout'])->name('checkout');
    Route::post('/checkout', [StoreController::class, 'placeOrder'])->name('checkout.place');
});

Route::middleware('auth')->prefix('srm-admin')->name('srm-admin.')->group(function () {
    // Client import / template
    Route::get('/clients/import', [\App\Http\Controllers\Admin\Srm\SrmImportController::class, 'showImportForm'])->name('clients.import');
    Route::get('/clients/import/template', [\App\Http\Controllers\Admin\Srm\SrmImportController::class, 'template'])->name('clients.template');
    Route::post('/clients/import', [\App\Http\Controllers\Admin\Srm\SrmImportController::class, 'import'])->name('clients.import.store');

    // CSV exports
    Route::get('/{resource}/export', [\App\Http\Controllers\Admin\Srm\SrmExportController::class, 'export'])->where('resource', 'clients|visits|followups|attendance|quotations|orders|payments')->name('export');

    // Print views
    Route::get('/quotations/{id}/print', [\App\Http\Controllers\Admin\Srm\SrmPrintController::class, 'quotation'])->name('quotations.print');
    Route::get('/orders/{id}/print', [\App\Http\Controllers\Admin\Srm\SrmPrintController::class, 'order'])->name('orders.print');

    // Actions
    Route::post('/attendance/check-in', [\App\Http\Controllers\Admin\Srm\SrmActionController::class, 'checkIn'])->name('attendance.checkin');
    Route::post('/attendance/check-out', [\App\Http\Controllers\Admin\Srm\SrmActionController::class, 'checkOut'])->name('attendance.checkout');
    Route::post('/followups/{id}/mark-completed', [\App\Http\Controllers\Admin\Srm\SrmActionController::class, 'markFollowupCompleted'])->name('followups.mark-completed');
    Route::match(['get', 'post'], '/quotations/{id}/convert-to-order', [\App\Http\Controllers\Admin\Srm\SrmActionController::class, 'convertQuotationToOrder'])->name('quotations.convert');
    Route::post('/payments', [\App\Http\Controllers\Admin\Srm\SrmActionController::class, 'recordPayment'])->name('payments.record');
    Route::post('/payments/{id}/delete', [\App\Http\Controllers\Admin\Srm\SrmActionController::class, 'deletePayment'])->name('payments.delete');
});
