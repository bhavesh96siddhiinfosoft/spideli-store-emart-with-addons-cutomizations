<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('lang/change', [App\Http\Controllers\LangController::class, 'change'])->name('changeLang');

Route::post('setToken', [App\Http\Controllers\Auth\AjaxController::class, 'setToken'])->name('setToken');
Route::post('setSubcriptionFlag', [App\Http\Controllers\Auth\AjaxController::class, 'setSubcriptionFlag'])->name('setSubcriptionFlag');
Route::post('setTokenEmployee', [App\Http\Controllers\Auth\AjaxController::class, 'setTokenEmployee'])->name('setTokenEmployee');

Route::get('register', function () {
    return view('auth.register');
})->name('register');
Route::get('register/phone', function () {
    return view('auth.phone_register');
})->name('register.phone');

// Real Estate agencies (client's answer, 8 Dec 2026): they sign up, sign in and work in this panel. The sign-up is
// public; the agency pages need an agency account (middleware re.agency, checked on the server), not a store
// subscription.
Route::get('register/agency', [App\Http\Controllers\RealEstateAgencyController::class, 'registerForm'])->name('register.agency');
Route::post('register/agency', [App\Http\Controllers\RealEstateAgencyController::class, 'register'])->middleware('throttle:10,1')->name('register.agency.store');
Route::middleware(['auth', 're.agency'])->prefix('real-estate')->name('re.')->group(function () {
    Route::get('/', [App\Http\Controllers\RealEstateAgencyController::class, 'dashboard'])->name('dashboard');
    // part 2 (user, 9 Dec): properties and the clients' requests (RealEstateListingController)
    Route::get('/properties', [App\Http\Controllers\RealEstateListingController::class, 'properties'])->name('properties');
    Route::get('/properties/new', [App\Http\Controllers\RealEstateListingController::class, 'create'])->name('properties.create');
    Route::post('/properties', [App\Http\Controllers\RealEstateListingController::class, 'store'])->name('properties.store');
    Route::get('/properties/{id}', [App\Http\Controllers\RealEstateListingController::class, 'edit'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('properties.edit');
    Route::post('/properties/{id}', [App\Http\Controllers\RealEstateListingController::class, 'update'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('properties.update');
    Route::get('/requests', [App\Http\Controllers\RealEstateListingController::class, 'requests'])->name('requests');
    Route::get('/requests/{id}', [App\Http\Controllers\RealEstateListingController::class, 'request'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('requests.show');
    Route::post('/requests/{id}', [App\Http\Controllers\RealEstateListingController::class, 'answer'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('requests.answer');
    Route::post('/requests/{id}/proof', [App\Http\Controllers\RealEstateListingController::class, 'proof'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('requests.proof');   // F100
    // RE5 (client, 10 Dec): leases and monthly rent (record a lease, end it, confirm / record rents paid outside)
    Route::get('/leases', [App\Http\Controllers\RealEstateLeaseController::class, 'index'])->name('leases');
    Route::get('/leases/new', [App\Http\Controllers\RealEstateLeaseController::class, 'create'])->name('leases.create');
    Route::post('/leases', [App\Http\Controllers\RealEstateLeaseController::class, 'store'])->middleware('throttle:20,1')->name('leases.store');
    Route::get('/leases/{id}', [App\Http\Controllers\RealEstateLeaseController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('leases.show');
    Route::post('/leases/{id}/close', [App\Http\Controllers\RealEstateLeaseController::class, 'close'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('leases.close');
    Route::post('/leases/{id}/rents/{rentId}', [App\Http\Controllers\RealEstateLeaseController::class, 'rent'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'rentId' => '[A-Za-z0-9_-]{1,140}'])->middleware('throttle:30,1')->name('leases.rent');
    // RE6 (client, 10 Dec; D33-D36): construction projects and pre-sales
    Route::get('/projects', [App\Http\Controllers\RealEstateProjectController::class, 'index'])->name('projects');
    Route::get('/projects/new', [App\Http\Controllers\RealEstateProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [App\Http\Controllers\RealEstateProjectController::class, 'store'])->middleware('throttle:20,1')->name('projects.store');
    Route::get('/projects/{id}', [App\Http\Controllers\RealEstateProjectController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('projects.show');
    Route::post('/projects/{id}/{action}', [App\Http\Controllers\RealEstateProjectController::class, 'act'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'action' => 'answer|update|stage|expense|status|unit|confirm|refuse|cancel|sold'])->middleware('throttle:60,1')->name('projects.act');
    // RE5 repairs (client, 10 Dec; D26-D29): the tenants' reports and the repairs
    Route::get('/repairs', [App\Http\Controllers\RealEstateRepairController::class, 'index'])->name('repairs');
    Route::get('/repairs/new', [App\Http\Controllers\RealEstateRepairController::class, 'create'])->name('repairs.create');
    Route::post('/repairs', [App\Http\Controllers\RealEstateRepairController::class, 'store'])->middleware('throttle:20,1')->name('repairs.store');
    Route::get('/repairs/view/{id}', [App\Http\Controllers\RealEstateRepairController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('repairs.show');
    Route::get('/repairs/report/{id}', [App\Http\Controllers\RealEstateRepairController::class, 'ticket'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('repairs.ticket');
    Route::post('/repairs/report/{id}', [App\Http\Controllers\RealEstateRepairController::class, 'answer'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('repairs.answer');
});
Route::middleware(['auth', 're.agency:owner'])->prefix('real-estate')->name('re.')->group(function () {
    Route::get('/agency', [App\Http\Controllers\RealEstateAgencyController::class, 'profile'])->name('profile');
    Route::post('/agency', [App\Http\Controllers\RealEstateAgencyController::class, 'saveProfile'])->name('profile.save');
    Route::get('/documents', [App\Http\Controllers\RealEstateAgencyController::class, 'documents'])->name('documents');
    Route::post('/documents/{key}', [App\Http\Controllers\RealEstateAgencyController::class, 'saveDocument'])->where('key', '[a-z0-9_]{1,60}')->name('documents.save');
    // part 3 (user, 9 Dec): the agency's agents, managed by its owner
    Route::get('/agents', [App\Http\Controllers\RealEstateAgentController::class, 'index'])->name('agents');
    Route::post('/agents', [App\Http\Controllers\RealEstateAgentController::class, 'store'])->middleware('throttle:20,1')->name('agents.store');
    Route::post('/agents/{id}/active', [App\Http\Controllers\RealEstateAgentController::class, 'active'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('agents.active');
    Route::get('/wallet', [App\Http\Controllers\RealEstateAgencyController::class, 'wallet'])->name('wallet');   // the paid estimate (user, 9 Dec)
    // withdrawals (user, 9 Dec): ask on the Wallet page; the stores' Withdraw methods pages for the agency's owner
    Route::post('/wallet/withdraw', [App\Http\Controllers\RealEstateAgencyController::class, 'withdraw'])->middleware('throttle:10,1')->name('wallet.withdraw');
    Route::get('/withdraw-method', [App\Http\Controllers\WithdrawMethodController::class, 'agencyIndex'])->name('withdraw-method');
    Route::get('/withdraw-method/add', [App\Http\Controllers\WithdrawMethodController::class, 'agencyCreate'])->name('withdraw-method.create');
    // RE4 (client, 10 Dec): owners hand properties to the agency; its owner accepts / refuses / gives notice
    Route::get('/mandates', [App\Http\Controllers\RealEstateMandateController::class, 'agencyIndex'])->name('mandates');
    // RE9 (client, 10 Dec; D30-D32): the agency's monthly report (its owner)
    Route::get('/reports', [App\Http\Controllers\RealEstateStatementController::class, 'agency'])->name('reports');
    Route::post('/mandates/{id}/accept', [App\Http\Controllers\RealEstateMandateController::class, 'agencyAccept'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('mandates.accept');
    Route::post('/mandates/{id}/refuse', [App\Http\Controllers\RealEstateMandateController::class, 'agencyRefuse'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('mandates.refuse');
    Route::post('/mandates/{id}/notice', [App\Http\Controllers\RealEstateMandateController::class, 'agencyNotice'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('mandates.notice');
});
// F11 Partner Panel (client, 9-11 Dec 2026; Option 1: in the Store panel): finance, insurance and project management
// companies sign up and sign in here; the admin approves them in Finance > Insurance > Partners (middleware partner).
// Spideli Travel (client's answers 22 Dec; admin docs/TRAVEL-PLAN.md): transport companies and their operators. Public sign-up;
// the company pages need a transport company account (middleware travel, checked on the server); travel:owner = its owner only.
Route::get('register/transport-company', [App\Http\Controllers\TravelCompanyController::class, 'registerForm'])->name('register.travel');
Route::post('register/transport-company', [App\Http\Controllers\TravelCompanyController::class, 'register'])->middleware('throttle:10,1')->name('register.travel.store');
Route::middleware(['auth', 'travel'])->prefix('travel')->name('tr.')->group(function () {
    Route::get('/', [App\Http\Controllers\TravelCompanyController::class, 'dashboard'])->name('dashboard');
    Route::get('/departures', [App\Http\Controllers\TravelCompanyController::class, 'departures'])->name('departures');
    Route::get('/departures/{id}', [App\Http\Controllers\TravelCompanyController::class, 'departure'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('departures.show');
    Route::get('/bookings', [App\Http\Controllers\TravelCompanyController::class, 'bookings'])->name('bookings');
    Route::get('/bookings/{code}', [App\Http\Controllers\TravelCompanyController::class, 'booking'])->where('code', 'TRV-[A-Z0-9]{6}')->name('bookings.show');
    Route::post('/bookings/{code}/cancel', [App\Http\Controllers\TravelCompanyController::class, 'cancelTicket'])->where('code', 'TRV-[A-Z0-9]{6}')->middleware('throttle:30,1')->name('bookings.cancel');
    Route::get('/bookings/{code}/move', [App\Http\Controllers\TravelCompanyController::class, 'moveForm'])->where('code', 'TRV-[A-Z0-9]{6}')->name('bookings.move');
    Route::post('/bookings/{code}/move', [App\Http\Controllers\TravelCompanyController::class, 'move'])->where('code', 'TRV-[A-Z0-9]{6}')->middleware('throttle:30,1')->name('bookings.move.save');
    Route::get('/counter', [App\Http\Controllers\TravelCompanyController::class, 'sellForm'])->name('sell');
    Route::post('/counter', [App\Http\Controllers\TravelCompanyController::class, 'sell'])->middleware('throttle:60,1')->name('sell.save');
    Route::get('/boarding', [App\Http\Controllers\TravelCompanyController::class, 'boarding'])->name('boarding');
    Route::post('/boarding/{code}', [App\Http\Controllers\TravelCompanyController::class, 'board'])->where('code', 'TRV-[A-Z0-9]{6}')->middleware('throttle:120,1')->name('board');
});
Route::middleware(['auth', 'travel:owner'])->prefix('travel')->name('tr.')->group(function () {
    Route::get('/company', [App\Http\Controllers\TravelCompanyController::class, 'company'])->name('company');
    Route::post('/company', [App\Http\Controllers\TravelCompanyController::class, 'saveCompany'])->name('company.save');
    Route::get('/documents', [App\Http\Controllers\TravelCompanyController::class, 'documents'])->name('documents');
    Route::post('/documents/{docId}', [App\Http\Controllers\TravelCompanyController::class, 'saveDocument'])->where('docId', '[A-Za-z0-9_-]{1,128}')->name('documents.save');
    Route::get('/operators', [App\Http\Controllers\TravelCompanyController::class, 'operators'])->name('operators');
    Route::post('/operators', [App\Http\Controllers\TravelCompanyController::class, 'addOperator'])->middleware('throttle:20,1')->name('operators.store');
    Route::get('/operators/new', [App\Http\Controllers\TravelCompanyController::class, 'operatorForm'])->name('operators.create');
    Route::post('/operators/delete', [App\Http\Controllers\TravelCompanyController::class, 'deleteOperators'])->middleware('throttle:20,1')->name('operators.delete');
    Route::get('/operators/{id}', [App\Http\Controllers\TravelCompanyController::class, 'operatorForm'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('operators.edit');
    Route::post('/operators/{id}', [App\Http\Controllers\TravelCompanyController::class, 'updateOperator'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:20,1')->name('operators.update');
    Route::post('/operators/{id}/active', [App\Http\Controllers\TravelCompanyController::class, 'operatorActive'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('operators.active');
    Route::get('/routes', [App\Http\Controllers\TravelCompanyController::class, 'routes'])->name('routes');
    Route::get('/routes/new', [App\Http\Controllers\TravelCompanyController::class, 'routeForm'])->name('routes.create');
    Route::post('/routes', [App\Http\Controllers\TravelCompanyController::class, 'routeSave'])->middleware('throttle:30,1')->name('routes.store');
    Route::post('/routes/delete', [App\Http\Controllers\TravelCompanyController::class, 'deleteRoutes'])->middleware('throttle:20,1')->name('routes.delete');
    Route::post('/routes/{id}/active', [App\Http\Controllers\TravelCompanyController::class, 'routeActive'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('routes.active');
    Route::get('/routes/{id}', [App\Http\Controllers\TravelCompanyController::class, 'routeForm'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('routes.edit');
    Route::post('/routes/{id}', [App\Http\Controllers\TravelCompanyController::class, 'routeSave'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('routes.update');
    Route::post('/departures/{id}/cancel', [App\Http\Controllers\TravelCompanyController::class, 'cancelDeparture'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:20,1')->name('departures.cancel');
    Route::get('/wallet', [App\Http\Controllers\TravelCompanyController::class, 'wallet'])->name('wallet');
    Route::post('/wallet/withdraw', [App\Http\Controllers\TravelCompanyController::class, 'withdraw'])->middleware('throttle:10,1')->name('wallet.withdraw');
    Route::get('/withdraw-method', [App\Http\Controllers\WithdrawMethodController::class, 'travelIndex'])->name('withdraw-method');
    Route::get('/withdraw-method/add', [App\Http\Controllers\WithdrawMethodController::class, 'travelCreate'])->name('withdraw-method.create');
    Route::get('/reports', [App\Http\Controllers\TravelCompanyController::class, 'reports'])->name('reports');
});
// Car Rental marketplace (client's point 79, answers 28 Dec; admin docs/CAR-RENTAL-PLAN.md): rental companies and their staff.
// Public sign-up; the company pages need a rental company account (middleware rental, checked on the server); rental:owner = its owner only.
Route::get('register/rental-company', [App\Http\Controllers\RentalCompanyController::class, 'registerForm'])->name('register.rental');
Route::post('register/rental-company', [App\Http\Controllers\RentalCompanyController::class, 'register'])->middleware('throttle:10,1')->name('register.rental.store');
Route::middleware(['auth', 'rental'])->prefix('car-rental')->name('rm.')->group(function () {
    Route::get('/', [App\Http\Controllers\RentalCompanyController::class, 'dashboard'])->name('dashboard');
    Route::get('/calendar', [App\Http\Controllers\RentalCompanyController::class, 'calendar'])->name('calendar');
    Route::post('/calendar', [App\Http\Controllers\RentalCompanyController::class, 'calendarSave'])->middleware('throttle:60,1')->name('calendar.save');
    Route::get('/bookings', [App\Http\Controllers\RentalCompanyController::class, 'bookings'])->name('bookings');
    Route::get('/bookings/{id}', [App\Http\Controllers\RentalCompanyController::class, 'booking'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('bookings.show');
    Route::post('/bookings/{id}/{action}', [App\Http\Controllers\RentalCompanyController::class, 'bookingAction'])->where('id', '[A-Za-z0-9_-]{1,128}')->where('action', 'accept|refuse|cancel|pickup|return|extra|damage')->middleware('throttle:60,1')->name('bookings.action');
});
Route::middleware(['auth', 'rental:owner'])->prefix('car-rental')->name('rm.')->group(function () {
    Route::get('/vehicles', [App\Http\Controllers\RentalCompanyController::class, 'listings'])->name('listings');
    Route::get('/vehicles/new', [App\Http\Controllers\RentalCompanyController::class, 'listingForm'])->name('listings.create');
    Route::post('/vehicles', [App\Http\Controllers\RentalCompanyController::class, 'listingSave'])->middleware('throttle:30,1')->name('listings.store');
    Route::get('/vehicles/{id}', [App\Http\Controllers\RentalCompanyController::class, 'listingForm'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('listings.edit');
    Route::post('/vehicles/{id}', [App\Http\Controllers\RentalCompanyController::class, 'listingSave'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('listings.update');
    Route::post('/vehicles/{id}/active', [App\Http\Controllers\RentalCompanyController::class, 'listingActive'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('listings.active');
    Route::post('/vehicles/{id}/delete', [App\Http\Controllers\RentalCompanyController::class, 'listingDelete'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:20,1')->name('listings.delete');
    Route::get('/company', [App\Http\Controllers\RentalCompanyController::class, 'company'])->name('company');
    Route::post('/company', [App\Http\Controllers\RentalCompanyController::class, 'saveCompany'])->name('company.save');
    Route::get('/documents', [App\Http\Controllers\RentalCompanyController::class, 'documents'])->name('documents');
    Route::post('/documents/{docId}', [App\Http\Controllers\RentalCompanyController::class, 'saveDocument'])->where('docId', '[A-Za-z0-9_-]{1,128}')->name('documents.save');
    Route::get('/staff', [App\Http\Controllers\RentalCompanyController::class, 'staff'])->name('staff');
    Route::post('/staff', [App\Http\Controllers\RentalCompanyController::class, 'addStaff'])->middleware('throttle:20,1')->name('staff.store');
    Route::get('/staff/new', [App\Http\Controllers\RentalCompanyController::class, 'staffForm'])->name('staff.create');
    Route::post('/staff/delete', [App\Http\Controllers\RentalCompanyController::class, 'deleteStaff'])->middleware('throttle:20,1')->name('staff.delete');
    Route::get('/staff/{id}', [App\Http\Controllers\RentalCompanyController::class, 'staffForm'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('staff.edit');
    Route::post('/staff/{id}', [App\Http\Controllers\RentalCompanyController::class, 'updateStaff'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:20,1')->name('staff.update');
    Route::post('/staff/{id}/active', [App\Http\Controllers\RentalCompanyController::class, 'staffActive'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('staff.active');
    Route::get('/wallet', [App\Http\Controllers\RentalCompanyController::class, 'wallet'])->name('wallet');
    Route::post('/wallet/withdraw', [App\Http\Controllers\RentalCompanyController::class, 'withdraw'])->middleware('throttle:10,1')->name('wallet.withdraw');
    Route::get('/withdraw-method', [App\Http\Controllers\WithdrawMethodController::class, 'rentalIndex'])->name('withdraw-method');
    Route::get('/withdraw-method/add', [App\Http\Controllers\WithdrawMethodController::class, 'rentalCreate'])->name('withdraw-method.create');
});
Route::get('register/partner', [App\Http\Controllers\PartnerController::class, 'registerForm'])->name('register.partner');
Route::post('register/partner', [App\Http\Controllers\PartnerController::class, 'register'])->middleware('throttle:10,1')->name('register.partner.store');
Route::middleware(['auth', 'partner'])->prefix('partner')->name('partner.')->group(function () {
    Route::get('/', [App\Http\Controllers\PartnerController::class, 'dashboard'])->name('dashboard');
});
Route::middleware(['auth', 'partner:owner'])->prefix('partner')->name('partner.')->group(function () {
    Route::get('/company', [App\Http\Controllers\PartnerController::class, 'company'])->name('company');
    Route::post('/company', [App\Http\Controllers\PartnerController::class, 'saveCompany'])->name('company.save');
    Route::get('/documents', [App\Http\Controllers\PartnerController::class, 'documents'])->name('documents');
    Route::post('/documents/{key}', [App\Http\Controllers\PartnerController::class, 'saveDocument'])->where('key', 'registration|licence')->name('documents.save');
    Route::get('/staff', [App\Http\Controllers\PartnerController::class, 'staff'])->name('staff');
    Route::post('/staff', [App\Http\Controllers\PartnerController::class, 'addStaff'])->middleware('throttle:10,1')->name('staff.store');
    Route::post('/staff/{uid}/active', [App\Http\Controllers\PartnerController::class, 'staffActive'])->where('uid', '[A-Za-z0-9_-]{1,128}')->name('staff.active');
    Route::get('/wallet', [App\Http\Controllers\PartnerController::class, 'wallet'])->name('wallet');
    Route::post('/wallet/payout', [App\Http\Controllers\PartnerController::class, 'savePayout'])->name('wallet.payout');
    Route::post('/wallet/withdraw', [App\Http\Controllers\PartnerController::class, 'withdraw'])->middleware('throttle:10,1')->name('wallet.withdraw');
});
// F11 phase 2: an insurance partner's products, quotes, policies and claims (actions run by the admin's engine)
Route::middleware(['auth', 'partner:insurance'])->prefix('partner/insurance')->name('partner.insurance.')->group(function () {
    Route::get('/products', [App\Http\Controllers\PartnerInsuranceController::class, 'products'])->name('products');
    Route::get('/products/new', [App\Http\Controllers\PartnerInsuranceController::class, 'productForm'])->name('products.create');
    Route::post('/products/new', [App\Http\Controllers\PartnerInsuranceController::class, 'productSave'])->middleware('throttle:30,1')->name('products.store');
    Route::get('/products/{id}', [App\Http\Controllers\PartnerInsuranceController::class, 'productForm'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('products.edit');
    Route::post('/products/{id}', [App\Http\Controllers\PartnerInsuranceController::class, 'productSave'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('products.update');
    Route::get('/products/{id}/document/{index}', [App\Http\Controllers\PartnerInsuranceController::class, 'productDocument'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'index' => '[0-9]+'])->name('products.document');
    Route::get('/quotes', [App\Http\Controllers\PartnerInsuranceController::class, 'quotes'])->name('quotes');
    Route::get('/quotes/{id}', [App\Http\Controllers\PartnerInsuranceController::class, 'quote'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('quotes.show');
    Route::post('/quotes/{id}/{action}', [App\Http\Controllers\PartnerInsuranceController::class, 'quoteAction'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'action' => 'price|refuse'])->middleware('throttle:30,1')->name('quotes.action');
    Route::get('/policies', [App\Http\Controllers\PartnerInsuranceController::class, 'policies'])->name('policies');
    Route::get('/policies/{id}', [App\Http\Controllers\PartnerInsuranceController::class, 'policy'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('policies.show');
    Route::post('/policies/{id}/{action}', [App\Http\Controllers\PartnerInsuranceController::class, 'policyAction'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'action' => 'activate|refuse|cancel|keep|renewal-premium'])->middleware('throttle:30,1')->name('policies.action');
    Route::get('/policies/{id}/document/{index}', [App\Http\Controllers\PartnerInsuranceController::class, 'policyDocument'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'index' => '[0-9]+'])->name('policies.document');
    Route::get('/claims', [App\Http\Controllers\PartnerInsuranceController::class, 'claims'])->name('claims');
    Route::get('/claims/{id}', [App\Http\Controllers\PartnerInsuranceController::class, 'claim'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('claims.show');
    Route::post('/claims/{id}/{action}', [App\Http\Controllers\PartnerInsuranceController::class, 'claimAction'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'action' => 'review|request-info|approve|pay|reject'])->middleware('throttle:30,1')->name('claims.action');
    Route::get('/claims/{id}/file/{index}', [App\Http\Controllers\PartnerInsuranceController::class, 'claimFile'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'index' => '[0-9]+'])->name('claims.file');
});
// F11 phase 3: a finance company's funds, reports, securities, IPOs and stock collections (actions run by the admin's engine)
Route::middleware(['auth', 'partner:finance'])->prefix('partner/finance')->name('partner.finance.')->group(function () {
    Route::get('/funds', [App\Http\Controllers\PartnerFinanceController::class, 'funds'])->name('funds');
    Route::get('/funds/new', [App\Http\Controllers\PartnerFinanceController::class, 'fundForm'])->name('funds.create');
    Route::post('/funds/new', [App\Http\Controllers\PartnerFinanceController::class, 'fundSave'])->middleware('throttle:30,1')->name('funds.store');
    Route::get('/funds/{id}', [App\Http\Controllers\PartnerFinanceController::class, 'fund'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('funds.show');
    Route::get('/funds/{id}/edit', [App\Http\Controllers\PartnerFinanceController::class, 'fundForm'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('funds.edit');
    Route::post('/funds/{id}/edit', [App\Http\Controllers\PartnerFinanceController::class, 'fundSave'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('funds.update');
    Route::post('/funds/{id}/{action}', [App\Http\Controllers\PartnerFinanceController::class, 'fundAction'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'action' => 'price|execute-subscriptions|execute-redemptions|refuse-subscription|refuse-redemption|settle|report'])->middleware('throttle:60,1')->name('funds.action');
    Route::get('/funds/{id}/document/{index}', [App\Http\Controllers\PartnerFinanceController::class, 'fundDocument'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'index' => '[0-9]+'])->name('funds.document');
    Route::get('/reports', [App\Http\Controllers\PartnerFinanceController::class, 'reports'])->name('reports');
    Route::get('/reports/{id}', [App\Http\Controllers\PartnerFinanceController::class, 'reportFile'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('reports.file');
    Route::get('/{kind}', [App\Http\Controllers\PartnerFinanceController::class, 'content'])->where('kind', 'securities|ipos|collections')->name('content');
    Route::get('/{kind}/new', [App\Http\Controllers\PartnerFinanceController::class, 'contentForm'])->where('kind', 'securities|ipos|collections')->name('content.create');
    Route::post('/{kind}/new', [App\Http\Controllers\PartnerFinanceController::class, 'contentSave'])->where('kind', 'securities|ipos|collections')->middleware('throttle:30,1')->name('content.store');
    Route::get('/{kind}/{id}', [App\Http\Controllers\PartnerFinanceController::class, 'contentForm'])->where(['kind' => 'securities|ipos|collections', 'id' => '[A-Za-z0-9_-]{1,128}'])->name('content.edit');
    Route::post('/{kind}/{id}', [App\Http\Controllers\PartnerFinanceController::class, 'contentSave'])->where(['kind' => 'securities|ipos|collections', 'id' => '[A-Za-z0-9_-]{1,128}'])->middleware('throttle:30,1')->name('content.update');
});
// Real Estate property owners (user, 9 Dec): owners of the Owners module with the Real Estate service sign up and sign
// in here like the agencies; the admin approves them in Owners > Approval Pending Owners (middleware re.owner).
Route::get('register/property-owner', [App\Http\Controllers\RealEstateOwnerController::class, 'registerForm'])->name('register.owner');
Route::post('register/property-owner', [App\Http\Controllers\RealEstateOwnerController::class, 'register'])->middleware('throttle:10,1')->name('register.owner.store');
Route::middleware(['auth', 're.owner'])->prefix('property-owner')->name('reo.')->group(function () {
    Route::get('/', [App\Http\Controllers\RealEstateOwnerController::class, 'dashboard'])->name('dashboard');
    // part 2 (user, 9 Dec): properties and the clients' requests (RealEstateListingController)
    Route::get('/properties', [App\Http\Controllers\RealEstateListingController::class, 'properties'])->name('properties');
    Route::get('/properties/new', [App\Http\Controllers\RealEstateListingController::class, 'create'])->name('properties.create');
    Route::post('/properties', [App\Http\Controllers\RealEstateListingController::class, 'store'])->name('properties.store');
    Route::get('/properties/{id}', [App\Http\Controllers\RealEstateListingController::class, 'edit'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('properties.edit');
    Route::post('/properties/{id}', [App\Http\Controllers\RealEstateListingController::class, 'update'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('properties.update');
    Route::get('/requests', [App\Http\Controllers\RealEstateListingController::class, 'requests'])->name('requests');
    Route::get('/requests/{id}', [App\Http\Controllers\RealEstateListingController::class, 'request'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('requests.show');
    Route::post('/requests/{id}', [App\Http\Controllers\RealEstateListingController::class, 'answer'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('requests.answer');
    Route::post('/requests/{id}/proof', [App\Http\Controllers\RealEstateListingController::class, 'proof'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('requests.proof');   // F100
    Route::get('/profile', [App\Http\Controllers\RealEstateOwnerController::class, 'profile'])->name('profile');
    Route::post('/profile', [App\Http\Controllers\RealEstateOwnerController::class, 'saveProfile'])->name('profile.save');
    Route::get('/documents', [App\Http\Controllers\RealEstateOwnerController::class, 'documents'])->name('documents');
    Route::post('/documents/{docId}', [App\Http\Controllers\RealEstateOwnerController::class, 'saveDocument'])->where('docId', '[A-Za-z0-9_-]{1,128}')->name('documents.save');
    // RE4 (client, 10 Dec): hand a property to an agency, withdraw the request, take it back
    Route::get('/agencies', [App\Http\Controllers\RealEstateMandateController::class, 'ownerIndex'])->name('mandates');
    // RE9 (client, 10 Dec; D30-D32): the owner's monthly statements
    Route::get('/statements', [App\Http\Controllers\RealEstateStatementController::class, 'owner'])->name('statements');
    Route::post('/agencies', [App\Http\Controllers\RealEstateMandateController::class, 'ownerAsk'])->middleware('throttle:20,1')->name('mandates.ask');
    Route::post('/agencies/{id}/cancel', [App\Http\Controllers\RealEstateMandateController::class, 'ownerCancel'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('mandates.cancel');
    Route::post('/agencies/{id}/take-back', [App\Http\Controllers\RealEstateMandateController::class, 'ownerTakeBack'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('mandates.takeback');
    // RE5 (client, 10 Dec): leases and monthly rent (record a lease, end it, confirm / record rents paid outside)
    Route::get('/leases', [App\Http\Controllers\RealEstateLeaseController::class, 'index'])->name('leases');
    Route::get('/leases/new', [App\Http\Controllers\RealEstateLeaseController::class, 'create'])->name('leases.create');
    Route::post('/leases', [App\Http\Controllers\RealEstateLeaseController::class, 'store'])->middleware('throttle:20,1')->name('leases.store');
    Route::get('/leases/{id}', [App\Http\Controllers\RealEstateLeaseController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('leases.show');
    Route::post('/leases/{id}/close', [App\Http\Controllers\RealEstateLeaseController::class, 'close'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('leases.close');
    Route::post('/leases/{id}/rents/{rentId}', [App\Http\Controllers\RealEstateLeaseController::class, 'rent'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'rentId' => '[A-Za-z0-9_-]{1,140}'])->middleware('throttle:30,1')->name('leases.rent');
    // RE6 (client, 10 Dec; D33-D36): construction projects and pre-sales
    Route::get('/projects', [App\Http\Controllers\RealEstateProjectController::class, 'index'])->name('projects');
    Route::get('/projects/new', [App\Http\Controllers\RealEstateProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [App\Http\Controllers\RealEstateProjectController::class, 'store'])->middleware('throttle:20,1')->name('projects.store');
    Route::get('/projects/{id}', [App\Http\Controllers\RealEstateProjectController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('projects.show');
    Route::post('/projects/{id}/{action}', [App\Http\Controllers\RealEstateProjectController::class, 'act'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'action' => 'answer|update|stage|expense|status|unit|confirm|refuse|cancel|sold'])->middleware('throttle:60,1')->name('projects.act');
    // RE5 repairs (client, 10 Dec; D26-D29): the tenants' reports and the repairs
    Route::get('/repairs', [App\Http\Controllers\RealEstateRepairController::class, 'index'])->name('repairs');
    Route::get('/repairs/new', [App\Http\Controllers\RealEstateRepairController::class, 'create'])->name('repairs.create');
    Route::post('/repairs', [App\Http\Controllers\RealEstateRepairController::class, 'store'])->middleware('throttle:20,1')->name('repairs.store');
    Route::get('/repairs/view/{id}', [App\Http\Controllers\RealEstateRepairController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('repairs.show');
    Route::get('/repairs/report/{id}', [App\Http\Controllers\RealEstateRepairController::class, 'ticket'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('repairs.ticket');
    Route::post('/repairs/report/{id}', [App\Http\Controllers\RealEstateRepairController::class, 'answer'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('repairs.answer');
    Route::post('/repairs/view/{id}/answer', [App\Http\Controllers\RealEstateRepairController::class, 'ownerAnswer'])->where('id', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:30,1')->name('repairs.owner');
});


Route::post('store-firebase-service', [App\Http\Controllers\HomeController::class, 'storeServiceFile'])->name('storeServiceFile');
Route::get('subscription-plan', [App\Http\Controllers\SubscriptionController::class, 'show'])->name('subscription-plan.show');

Route::get('subscription-plan/checkout/{id}/{sectionId}', [App\Http\Controllers\SubscriptionController::class, 'checkout'])->name('subscription-plans.checkout');

Route::post('payment-proccessing', [App\Http\Controllers\SubscriptionController::class, 'orderProccessing'])->name('payment-proccessing');



Route::get('pay-subscription', [App\Http\Controllers\SubscriptionController::class, 'proccesstopay'])->name('pay-subscription');

Route::post('order-complete', [App\Http\Controllers\SubscriptionController::class, 'orderComplete'])->name('order-complete');

Route::post('process-stripe', [App\Http\Controllers\SubscriptionController::class, 'processStripePayment'])->name('process-stripe');

Route::post('process-paypal', [App\Http\Controllers\SubscriptionController::class, 'processPaypalPayment'])->name('process-paypal');

Route::post('razorpaypayment', [App\Http\Controllers\SubscriptionController::class, 'razorpaypayment'])->name('razorpaypayment');

Route::post('process-mercadopago', [App\Http\Controllers\SubscriptionController::class, 'processMercadoPagoPayment'])->name('process-mercadopago');



Route::get('success', [App\Http\Controllers\SubscriptionController::class, 'success'])->name('success');
// #92 MyCoolPay: the customer comes back here (forwarded by the website's MyCoolPay return page).
Route::get('mycoolpay/return/{result}', [App\Http\Controllers\MyCoolPayController::class, 'back'])->where('result', 'success|cancel|failure')->name('mycoolpay.return');
// #92 MyPVIT: the customer comes back here (forwarded by the website's /mypvit/return, after its /mypvit/handoff).
Route::get('mypvit/return/{result}', [App\Http\Controllers\MyPVitController::class, 'back'])->where('result', 'success|failure')->name('mypvit.return');
// #92 Sebpay: this panel's return page, sent to Sebpay with each payment.
Route::get('sebpay/{country}/return', [App\Http\Controllers\SebpayController::class, 'back'])->where('country', 'cm|gn')->name('sebpay.return');
// F78 Wave: this panel's return page, sent to Wave with each plan payment (Wave's webhook goes to the website).
Route::get('wave/return', [App\Http\Controllers\WaveController::class, 'back'])->name('wave.return');
// F78 Kratos Pay: the owner chooses a card or Mobile Money on this panel's page; the return page (the webhook goes to the website).
Route::get('kratos/pay', [App\Http\Controllers\KratosPayController::class, 'choose'])->name('kratos.pay');
Route::post('kratos/pay', [App\Http\Controllers\KratosPayController::class, 'pay'])->middleware('throttle:20,1')->name('kratos.pay.submit');
Route::get('kratos/return', [App\Http\Controllers\KratosPayController::class, 'back'])->name('kratos.return');
Route::get('kratos/cancel', [App\Http\Controllers\KratosPayController::class, 'cancel'])->name('kratos.cancel');
// #92 PI-SPI: this panel's page for the owner's alias, then the status check.
Route::get('pispi/pay', [App\Http\Controllers\PiSpiController::class, 'pay'])->name('pispi.pay');
Route::post('pispi/request', [App\Http\Controllers\PiSpiController::class, 'request'])->middleware('throttle:20,1')->name('pispi.request');
Route::get('pispi/status', [App\Http\Controllers\PiSpiController::class, 'status'])->middleware('throttle:60,1')->name('pispi.status');
Route::get('pispi/cancel', [App\Http\Controllers\PiSpiController::class, 'cancel'])->name('pispi.cancel');

Route::get('failed', [App\Http\Controllers\SubscriptionController::class, 'failed'])->name('failed');

Route::get('notify', [App\Http\Controllers\SubscriptionController::class, 'notify'])->name('notify');
Route::post('send-email', [App\Http\Controllers\SendEmailController::class, 'sendMail'])->name('sendMail');

Route::get('forgot-password', [App\Http\Controllers\Auth\LoginController::class, 'forgotPassword'])->name('forgot-password');
Route::get('/users/profile', [App\Http\Controllers\UserController::class, 'profile'])->name('user.profile');

Auth::routes();


Route::middleware(['check.subscription'])->group(function () {

    Route::get('my-subscriptions', [App\Http\Controllers\MySubscriptionsController::class, 'index'])->name('my-subscriptions');
    Route::get('my-subscription/show/{id}', [App\Http\Controllers\MySubscriptionsController::class, 'show'])->name('my-subscription.show');


    Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

    Route::get('/dashboard', [App\Http\Controllers\HomeController::class, 'index'])->name('dashboard');

    Route::get('/users', [App\Http\Controllers\HomeController::class, 'users'])->name('users');

    Route::get('/restaurants', [App\Http\Controllers\RestaurantController::class, 'index'])->name('restaurants');

    Route::get('/restaurants/edit/{id}', [App\Http\Controllers\RestaurantController::class, 'edit'])->name('restaurants.edit');

    Route::get('/categories', [App\Http\Controllers\CategoryController::class, 'index'])->name('categories');

    Route::get('/users', [App\Http\Controllers\UserController::class, 'index'])->name('users');

    Route::get('/users/edit/{id}', [App\Http\Controllers\UserController::class, 'edit'])->name('users.edit');

    // The single-store screen. Kept so existing links and bookmarks still work;
    // the sidebar now points at the stores list instead.
    Route::get('/store', [App\Http\Controllers\UserController::class, 'profile'])->name('store');

    // A vendor account may own several stores - see docs/app-spec-multiple-stores.md
    Route::get('/stores', [App\Http\Controllers\StoreController::class, 'index'])->name('stores');

    Route::get('/stores/create', [App\Http\Controllers\StoreController::class, 'create'])->name('stores.create');

    Route::get('/stores/edit/{id}', [App\Http\Controllers\StoreController::class, 'edit'])->name('stores.edit');

    Route::get('/stores/view/{id}', [App\Http\Controllers\StoreController::class, 'view'])->name('stores.view');

    Route::get('/categories/edit/{id}', [App\Http\Controllers\CategoryController::class, 'edit'])->name('categories.edit');

    Route::get('/drivers', [App\Http\Controllers\DriverController::class, 'index'])->name('drivers');

    Route::get('/drivers/edit/{id}', [App\Http\Controllers\DriverController::class, 'edit'])->name('drivers.edit');

    Route::get('/items', [App\Http\Controllers\FoodController::class, 'index'])->name('items');

    Route::get('/items/edit/{id}', [App\Http\Controllers\FoodController::class, 'edit'])->name('items.edit');

    Route::get('/items/create', [App\Http\Controllers\FoodController::class, 'create'])->name('items.create');
     Route::any('/items-global', [App\Http\Controllers\FoodController::class, 'items'])->name('items.global');

    Route::get('/orders', [App\Http\Controllers\OrderController::class, 'index'])->name('orders');

    Route::get('/orders/edit/{id}', [App\Http\Controllers\OrderController::class, 'edit'])->name('orders.edit');

    Route::get('/orders/print/{id}', [App\Http\Controllers\OrderController::class, 'orderprint'])->name('vendors.orderprint');

    Route::get('/placedOrders', [App\Http\Controllers\OrderController::class, 'placedOrders'])->name('placedOrders');

    Route::get('/placedOrders/edit/{pid}', [App\Http\Controllers\OrderController::class, 'edit'])->name('placedOrders.edit');

    Route::get('/acceptedOrders', [App\Http\Controllers\OrderController::class, 'acceptedOrders'])->name('acceptedOrders');

    Route::get('/acceptedOrders/edit/{aid}', [App\Http\Controllers\OrderController::class, 'edit'])->name('acceptedOrders.edit');

    Route::get('/rejectedOrders', [App\Http\Controllers\OrderController::class, 'rejectedOrders'])->name('rejectedOrders');

    Route::get('/rejectedOrders/edit/{rid}', [App\Http\Controllers\OrderController::class, 'edit'])->name('rejectedOrders.edit');

    Route::get('/orderReview', [App\Http\Controllers\OrderReviewController::class, 'index'])->name('orderReview');

    Route::get('/orderReview/edit/{id}', [App\Http\Controllers\OrderReviewController::class, 'edit'])->name('orderReview.edit');

    Route::get('/payments', [App\Http\Controllers\PayoutsController::class, 'index'])->name('payments');

    Route::get('/payments/create', [App\Http\Controllers\PayoutsController::class, 'create'])->name('payments.create');

    Route::get('/payments/edit/{id}', [App\Http\Controllers\PaymentController::class, 'edit'])->name('payments.edit');

    Route::get('/earnings', [App\Http\Controllers\EarningController::class, 'index'])->name('earnings');

    Route::get('/earnings/edit/{id}', [App\Http\Controllers\EarningController::class, 'edit'])->name('earnings.edit');

    Route::get('/coupons', [App\Http\Controllers\CouponController::class, 'index'])->name('coupons');

    Route::get('/coupons/edit/{id}', [App\Http\Controllers\CouponController::class, 'edit'])->name('coupons.edit');

    Route::get('/coupons/create', [App\Http\Controllers\CouponController::class, 'create'])->name('coupons.create');

    // Subscriptions a store sells to its own customers - distinct from
    // subscription-plan/my-subscriptions, which the store buys from the platform.
    Route::get('/customer-subscriptions', [App\Http\Controllers\CustomerSubscriptionController::class, 'index'])->name('customer-subscriptions');

    Route::get('/customer-subscriptions/create', [App\Http\Controllers\CustomerSubscriptionController::class, 'create'])->name('customer-subscriptions.create');

    Route::get('/customer-subscriptions/subscribers', [App\Http\Controllers\CustomerSubscriptionController::class, 'subscribers'])->name('customer-subscriptions.subscribers');

    Route::get('/customer-subscriptions/payments', [App\Http\Controllers\CustomerSubscriptionController::class, 'payments'])->name('customer-subscriptions.payments');

    Route::get('/customer-subscriptions/edit/{id}', [App\Http\Controllers\CustomerSubscriptionController::class, 'edit'])->name('customer-subscriptions.edit');

    Route::post('order-status-notification', [App\Http\Controllers\OrderController::class, 'sendNotification'])->name('order-status-notification');

    Route::post('/sendnotification', [App\Http\Controllers\BookTableController::class, 'sendnotification'])->name('sendnotification');

    Route::get('/booktable', [App\Http\Controllers\BookTableController::class, 'index'])->name('booktable');

    Route::get('/booktable/edit/{id}', [App\Http\Controllers\BookTableController::class, 'edit'])->name('booktable.edit');

    Route::get('/special-offer', [App\Http\Controllers\SpecialOfferController::class, 'index'])->name('specialOffer');

    Route::get('/wallettransaction', [App\Http\Controllers\TransactionController::class, 'index'])->name('wallettransaction.index');


    Route::get('withdraw-method', [App\Http\Controllers\WithdrawMethodController::class, 'index'])->name('withdraw-method');
    Route::get('withdraw-method/add', [App\Http\Controllers\WithdrawMethodController::class, 'create'])->name('withdraw-method.create');


    Route::get('advertisements', [App\Http\Controllers\AdvertisementsController::class, 'index'])->name('advertisements');
    Route::get('/advertisements/pending', [App\Http\Controllers\AdvertisementsController::class, 'index'])->name('advertisements.pending');
    Route::get('/advertisements/create', [App\Http\Controllers\AdvertisementsController::class, 'create'])->name('advertisements.create');
    Route::get('/advertisements/edit/{id}', [App\Http\Controllers\AdvertisementsController::class, 'edit'])->name('advertisements.edit');
    Route::get('/advertisements/view/{id}', [App\Http\Controllers\AdvertisementsController::class, 'view'])->name('advertisements.view');
    Route::get('/advertisement/chat/{id}', [App\Http\Controllers\AdvertisementsController::class, 'chat'])->name('advertisement.chat');
    // #113: the store pays an approved advert (wallet or the client's gateways)
    Route::get('/advertisements/pay/{id}', [App\Http\Controllers\AdvertPaymentController::class, 'show'])->where('id', '[A-Za-z0-9_-]{6,64}')->name('advertisement-pay.show');
    Route::post('/advertisements/pay/{id}', [App\Http\Controllers\AdvertPaymentController::class, 'pay'])->where('id', '[A-Za-z0-9_-]{6,64}')->middleware('throttle:20,1')->name('advertisement-pay.pay');
    Route::get('/advertisements/pay/checkout/{id}/done', [App\Http\Controllers\AdvertPaymentController::class, 'done'])->where('id', 'adc_[0-9]+_[0-9a-f]{10}')->name('advertisement-pay.done');
    Route::get('/advertisements/pay/checkout/{id}/failed', [App\Http\Controllers\AdvertPaymentController::class, 'failed'])->where('id', 'adc_[0-9]+_[0-9a-f]{10}')->name('advertisement-pay.failed');
    Route::get('/advertisements/pay/checkout/{id}/razorpay', [App\Http\Controllers\AdvertPaymentController::class, 'razorpay'])->where('id', 'adc_[0-9]+_[0-9a-f]{10}')->name('advertisement-pay.razorpay');   // #113

    Route::get('deliveryman', [App\Http\Controllers\DeliverymanController::class, 'index'])->name('deliveryman');
    Route::get('deliveryman/create', [App\Http\Controllers\DeliverymanController::class, 'create'])->name('deliveryman.create');
    Route::get('deliveryman/edit/{id}', [App\Http\Controllers\DeliverymanController::class, 'edit'])->name('deliveryman.edit');

     Route::get('document-list', [App\Http\Controllers\DocumentController::class, 'DocumentList'])->name('vendors.document');

    Route::get('document/upload/{id}', [App\Http\Controllers\DocumentController::class, 'DocumentUpload'])->name('document.upload');

    Route::get('role', [App\Http\Controllers\RoleController::class, 'index'])->name('role.index');
    Route::get('role/save', [App\Http\Controllers\RoleController::class, 'create'])->name('role.create');
    Route::get('role/delete/{id}', [App\Http\Controllers\RoleController::class, 'delete'])->name('role.delete');
    Route::get('role/edit/{id}', [App\Http\Controllers\RoleController::class, 'edit'])->name('role.edit');

    Route::get('employees', [App\Http\Controllers\EmployeeController::class, 'index'])->name('employee.index');
    Route::get('employee/create', [App\Http\Controllers\EmployeeController::class, 'create'])->name('employees.create');
    Route::get('employee/edit/{id}', [App\Http\Controllers\EmployeeController::class, 'edit'])->name('employees.edit');

    Route::get('point-of-sale', [App\Http\Controllers\POSController::class, 'pointOfSale'])->name('point.of.sale');
    Route::get('pos-orders', [App\Http\Controllers\POSController::class, 'posOrder'])->name('pos.order');
    Route::any('add-to-cart', [App\Http\Controllers\ProductController::class, 'addToCart'])->name('add-to-cart');
    Route::any('cart-remove/{index}', [App\Http\Controllers\ProductController::class, 'remove'])->name('cart.remove');
    Route::any('cart-update', [App\Http\Controllers\ProductController::class, 'update'])->name('cart.update');
    Route::any('cart-addon-update', [App\Http\Controllers\ProductController::class, 'addonUpdate'])->name('cart.addon-update');
    Route::post('/clear-cart', function () {
        session()->forget('cart');
        return response()->json(['success' => true]);
    })->name('clear.cart');
    Route::get('/get-session-cart', function () {
        return response()->json(session('cart', []));
    });

});
