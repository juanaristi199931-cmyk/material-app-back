<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    AuthController,
    ZoneController,
    RoleController,
    PermissionController,
    YardController,
    UserController,
    MaterialController,
    ThirdController,
    AdjustmentController,
    RateController,
    RateBulkController,
    RateApprovalController,
    TicketController,
    ProductionController,
    SynchronizationController,
    MaterialSettlementController,
    FreightSettlementController,
    ReportController,
    MovementController,
    OvenMapController,
    PlantController,
    OvenTemperatureController,
    VehicleTypeController,
    QueryController,
};

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::get('/health', function (Request $request) {
    return 'Health... API v1.0';
});

Route::group(["prefix" => "/auth"], function () {
    Route::get('/get-active-token', [AuthController::class, 'getActiveToken'])->name('auth.getActiveToken');
    Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
    Route::middleware('auth:api')->get('/session', [AuthController::class, 'session'])->name('auth.session');
    Route::middleware(['middleware' => 'auth:api'])->post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/zone"], function () {
    Route::get('/list', [ZoneController::class, 'list'])->middleware('can:zone.list')->name('zone.list');
    Route::post('/create', [ZoneController::class, 'create'])->middleware('can:zone.create')->name('zone.create');
    Route::put('/update/{id}', [ZoneController::class, 'update'])->middleware('can:zone.update')->name('zone.update');
    Route::delete('/delete/{id}', [ZoneController::class, 'delete'])->middleware('can:zone.delete')->name('zone.delete');
    Route::get('/get/{id}', [ZoneController::class, 'get'])->middleware('can:zone.get')->name('zone.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/role"], function () {
    Route::get('/list', [RoleController::class, 'list'])->middleware('can:role.list')->name('role.list');
    Route::post('/create', [RoleController::class, 'create'])->middleware('can:role.create')->name('role.create');
    Route::put('/update/{id}', [RoleController::class, 'update'])->middleware('can:role.update')->name('role.update');
    Route::delete('/delete/{id}', [RoleController::class, 'delete'])->middleware('can:role.delete')->name('role.delete');
    Route::get('/get/{id}', [RoleController::class, 'get'])->middleware('can:role.get')->name('role.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/permission"], function () {
    Route::get('/list', [PermissionController::class, 'list'])->name('permission.list');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/yard"], function () {
    Route::get('/list/{yard}/{displayAll}/{getSpecific}', [YardController::class, 'list'])->middleware('can:yard.list')->name('yard.list');
    Route::post('/create', [YardController::class, 'create'])->middleware('can:yard.create')->name('yard.create');
    Route::put('/update/{id}', [YardController::class, 'update'])->middleware('can:yard.update')->name('yard.update');
    Route::delete('/delete/{id}', [YardController::class, 'delete'])->middleware('can:yard.delete')->name('yard.delete');
    Route::get('/get/{id}', [YardController::class, 'get'])->middleware('can:yard.get')->name('yard.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/user"], function () {
    Route::get('/list/{displayAll}', [UserController::class, 'list'])->middleware('can:user.list')->name('user.list');
    Route::post('/create', [UserController::class, 'create'])->middleware('can:user.create')->name('user.create');
    Route::put('/update/{id}', [UserController::class, 'update'])->middleware('can:user.update')->name('user.update');
    Route::delete('/delete/{id}', [UserController::class, 'delete'])->middleware('can:user.delete')->name('user.delete');
    Route::get('/get/{id}', [UserController::class, 'get'])->middleware('can:user.get')->name('user.get');
    Route::put('/updateProfile/{id}', [UserController::class, 'updateProfile'])->middleware('can:user.updateProfile')->name('user.updateProfile');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/material"], function () {
    Route::get('/list/{displayAll}/{material}', [MaterialController::class, 'list'])->middleware('can:material.list')->name('material.list');
    Route::post('/create', [MaterialController::class, 'create'])->middleware('can:material.create')->name('material.create');
    Route::put('/update/{id}', [MaterialController::class, 'update'])->middleware('can:material.update')->name('material.update');
    Route::delete('/delete/{id}', [MaterialController::class, 'delete'])->middleware('can:material.delete')->name('material.delete');
    Route::get('/get/{id}', [MaterialController::class, 'get'])->middleware('can:material.get')->name('material.get');
    Route::get('/getMaterialsByYard/{yard}', [MaterialController::class, 'getMaterialsByYard'])->name('material.getMaterialsByYard');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/third"], function () {
    Route::get('/list/{displayAll}/{type}/{third}/{origin}/{startDate}/{finalDate}', [ThirdController::class, 'list'])->middleware('can:third.list')->name('third.list');
    Route::post('/create', [ThirdController::class, 'create'])->middleware('can:third.create')->name('third.create');
    Route::post('/createInBatch', [ThirdController::class, 'createInBatch'])->middleware('can:third.createInBatch')->name('third.createInBatch');
    Route::put('/update/{id}', [ThirdController::class, 'update'])->middleware('can:third.update')->name('third.update');
    Route::delete('/delete/{id}', [ThirdController::class, 'delete'])->middleware('can:third.delete')->name('third.delete');
    Route::get('/get/{id}', [ThirdController::class, 'get'])->middleware('can:third.get')->name('third.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/adjustment"], function () {
    Route::get('/list/{origin}', [AdjustmentController::class, 'list'])->middleware('can:adjustment.list')->name('adjustment.list');
    Route::post('/create', [AdjustmentController::class, 'create'])->middleware('can:adjustment.create')->name('adjustment.create');
    Route::put('/update/{id}', [AdjustmentController::class, 'update'])->middleware('can:adjustment.update')->name('adjustment.update');
    Route::delete('/delete/{id}', [AdjustmentController::class, 'delete'])->middleware('can:adjustment.delete')->name('adjustment.delete');
    Route::get('/get/{id}', [AdjustmentController::class, 'get'])->middleware('can:adjustment.get')->name('adjustment.get');
    Route::post('/createFromProccess', [AdjustmentController::class, 'createFromProccess'])->name('adjustment.createFromProccess');
    Route::get('/listProccess/{startDate}/{finalDate}/{origin}/{yard}', [AdjustmentController::class, 'listProccess'])->name('adjustment.listProccess');
    Route::delete('/deleteProccess/{uuid}', [AdjustmentController::class, 'deleteProccess'])->name('adjustment.deleteProccess');
    Route::get('/listEmptyOvens/{yard}', [AdjustmentController::class, 'listEmptyOvens'])->name('adjustment.listEmptyOvens');
    Route::post('/createFromBaking', [AdjustmentController::class, 'createFromBaking'])->name('adjustment.createFromBaking');
    Route::get('/listFilledOvens/{yard}', [AdjustmentController::class, 'listFilledOvens'])->name('adjustment.listFilledOvens');
    Route::post('/createFromBakingRelease', [AdjustmentController::class, 'createFromBakingRelease'])->name('adjustment.createFromBakingRelease');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/rate"], function () {
    Route::get('/list', [RateController::class, 'list'])->middleware('can:rate.list')->name('rate.list');
    Route::post('/create', [RateController::class, 'create'])->middleware('can:rate.create')->name('rate.create');
    Route::put('/update/{id}', [RateController::class, 'update'])->middleware('can:rate.update')->name('rate.update');
    Route::delete('/delete/{id}', [RateController::class, 'delete'])->middleware('can:rate.delete')->name('rate.delete');
    Route::get('/get/{id}', [RateController::class, 'get'])->middleware('can:rate.get')->name('rate.get');
});

Route::group(['middleware' => 'auth:api', "prefix" => "/rate"], function () {
    Route::post('/approve', [RateApprovalController::class, 'approve'])->middleware('can:rate.approve')->name('rate.approve');
    Route::put('/removeApproval/{id}', [RateApprovalController::class, 'remove'])->middleware('can:rate.removeApproval')->name('rate.removeApproval');
    Route::get('/history/{id}', [RateApprovalController::class, 'history'])->middleware('can:rate.get')->name('rate.history');
});

Route::group(['middleware' => ['auth:api', 'can:rateBulk.create'], "prefix" => "/rateBulk"], function () {
    Route::post('/check', [RateBulkController::class, 'check'])->name('rateBulk.check');
    Route::post('/create', [RateBulkController::class, 'create'])->name('rateBulk.create');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/ticket"], function () {
    Route::get('/fetchForTable/{type}/{startDate}/{finalDate}/{originYard}/{destinyYard}/{supplier}/{customer}/{material}/{number}', [TicketController::class, 'fetchForTable'])->middleware('can:ticket.list')->name('ticket.fetchForTable');
    Route::get('/list', [TicketController::class, 'list'])->middleware('can:ticket.list')->name('ticket.list');
    Route::post('/create', [TicketController::class, 'create'])->middleware('can:ticket.create')->name('ticket.create');
    Route::put('/update/{id}', [TicketController::class, 'update'])->middleware('can:ticket.update')->name('ticket.update');
    Route::delete('/delete/{id}', [TicketController::class, 'delete'])->middleware('can:ticket.delete')->name('ticket.delete');
    Route::get('/get/{id}', [TicketController::class, 'get'])->middleware('can:ticket.get')->name('ticket.get');
    Route::get('/getDataByReferralNumber/{referralNumber}', [TicketController::class, 'getDataByReferralNumber'])->name('ticket.getDataByReferralNumber');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/synchronization"], function () {
    Route::post('/synchronize', [SynchronizationController::class, 'synchronize'])->middleware('can:synchronization.synchronize')->name('synchronization.synchronize');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/materialSettlement"], function () {
    Route::get('/list', [MaterialSettlementController::class, 'list'])->middleware('can:materialSettlement.list')->name('materialSettlement.list');
    Route::get('/getTickets/{type}/{startDate}/{finalDate}/{third}/{material}/{materialType}', [MaterialSettlementController::class, 'getTickets'])->middleware('can:materialSettlement.settle')->name('materialSettlement.getTickets');
    Route::post('/settle', [MaterialSettlementController::class, 'settle'])->middleware('can:materialSettlement.settle')->name('materialSettlement.settle');
    Route::get('/print/{id}', [MaterialSettlementController::class, 'print'])->middleware('can:materialSettlement.print')->name('materialSettlement.print');
    Route::get('/get/{id}', [MaterialSettlementController::class, 'get'])->middleware('can:materialSettlement.get')->name('materialSettlement.get');
    Route::put('/addInformation/{id}', [MaterialSettlementController::class, 'addInformation'])->middleware('can:materialSettlement.addInformation')->name('materialSettlement.addInformation');
    Route::get('/getTickets/{id}', [MaterialSettlementController::class, 'getData'])->name('materialSettlement.getData');
    Route::get('/validateMovements/{id}', [MaterialSettlementController::class, 'validateMovements'])->name('materialSettlement.validateMovements');
    Route::put('/update/{id}', [MaterialSettlementController::class, 'update'])->middleware('can:materialSettlement.update')->name('materialSettlement.update');
    Route::delete('/delete/{id}', [MaterialSettlementController::class, 'delete'])->middleware('can:materialSettlement.delete')->name('materialSettlement.delete');
    Route::get('/getSettledTickets/{id}', [MaterialSettlementController::class, 'getSettledTickets'])->name('materialSettlement.getSettledTickets');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/freightSettlement"], function () {
    Route::get('/list', [FreightSettlementController::class, 'list'])->middleware('can:freightSettlement.list')->name('freightSettlement.list');
    Route::get('/getTickets/{startDate}/{finalDate}/{convenyorCompany}', [FreightSettlementController::class, 'getTickets'])->middleware('can:freightSettlement.settle')->name('FreightSettlementController.getTickets');
    Route::post('/settle', [FreightSettlementController::class, 'settle'])->middleware('can:freightSettlement.settle')->name('freightSettlement.settle');
    Route::get('/print/{id}', [FreightSettlementController::class, 'print'])->middleware('can:freightSettlement.print')->name('freightSettlement.print');
    Route::get('/get/{id}', [FreightSettlementController::class, 'get'])->middleware('can:freightSettlement.get')->name('freightSettlement.get');
    Route::put('/addInformation/{id}', [FreightSettlementController::class, 'addInformation'])->middleware('can:freightSettlement.addInformation')->name('freightSettlement.addInformation');
    Route::get('/getTickets/{id}', [FreightSettlementController::class, 'getData'])->name('freightSettlement.getData');
    Route::get('/validateMovements/{id}', [FreightSettlementController::class, 'validateMovements'])->name('freightSettlement.validateMovements');
    Route::put('/update/{id}', [FreightSettlementController::class, 'update'])->middleware('can:freightSettlement.update')->name('freightSettlement.update');
    Route::delete('/delete/{id}', [FreightSettlementController::class, 'delete'])->middleware('can:freightSettlement.delete')->name('freightSettlement.delete');
    Route::get('/getSettledTickets/{id}', [FreightSettlementController::class, 'getSettledTickets'])->name('freightSettlement.getSettledTickets');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/report"], function () {
    Route::get('/movements/{movement}/{startDate}/{finalDate}/{originYard}/{destinyYard}/{material}/{fetchAll}', [ReportController::class, 'movements'])->middleware('can:report.movements')->name('report.movements');
    Route::get('/productions/{startDate}/{finalDate}/{material}', [ReportController::class, 'productions'])->middleware('can:report.productions')->name('report.productions');
    Route::get('/yardStock/{date}', [ReportController::class, 'yardStock'])->middleware('can:report.yardStock')->name('report.yardStock');
    Route::get('/completeTransfers/{startDate}/{finalDate}/{originYard}/{destinyYard}', [ReportController::class, 'completeTransfers'])->middleware('can:report.completeTransfers')->name('report.completeTransfers');
    Route::get('/uncompleteTransfers/{startDate}/{finalDate}/{originYard}/{destinyYard}', [ReportController::class, 'uncompleteTransfers'])->middleware('can:report.uncompleteTransfers')->name('report.uncompleteTransfers');
    Route::get('/unbilledPurchases/{startDate}/{finalDate}/{supplier}/{material}', [ReportController::class, 'unbilledPurchases'])->middleware('can:report.unbilledPurchases')->name('report.unbilledPurchases');
    Route::get('/unbilledSales/{startDate}/{finalDate}/{customer}/{material}', [ReportController::class, 'unbilledSales'])->middleware('can:report.unbilledSales')->name('report.unbilledSales');
    Route::get('/unbilledFreights/{startDate}/{finalDate}/{conveyorCompany}/{material}', [ReportController::class, 'unbilledFreights'])->middleware('can:report.unbilledFreights')->name('report.unbilledFreights');
    Route::get('/detaileds/{movement}/{startDate}/{finalDate}/{originYard}/{destinyYard}/{material}/{fetchAll}', [ReportController::class, 'detaileds'])->middleware('can:report.detaileds')->name('report.detaileds');
    Route::get('/adjustmentsByDate/{startDate}/{finalDate}', [ReportController::class, 'adjustmentsByDate'])->middleware('can:report.adjustmentsByDate')->name('report.adjustmentsByDate');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/movement"], function () {
    Route::get('/list', [MovementController::class, 'list'])->middleware('can:movement.list')->name('movement.list');
    Route::get('/getTickets/{startDate}/{finalDate}', [MovementController::class, 'getTickets'])->middleware('can:movement.getTickets')->name('movement.getTickets');
    Route::get('/create/{startDate}/{finalDate}/{tickets}', [MovementController::class, 'create'])->middleware('can:movement.create')->name('movement.create');
    Route::delete('/delete/{id}', [MovementController::class, 'delete'])->middleware('can:movement.delete')->name('movement.delete');
    Route::get('/print/{id}', [MovementController::class, 'print'])->middleware('can:movement.print')->name('movement.print');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/production"], function () {
    Route::get('/list', [ProductionController::class, 'list'])->middleware('can:productionAdmin.list')->name('production.list');
    Route::put('/update/{id}', [ProductionController::class, 'update'])->middleware('can:productionAdmin.update')->name('production.update');
    Route::delete('/delete/{id}', [ProductionController::class, 'delete'])->middleware('can:productionAdmin.delete')->name('production.delete');
    Route::get('/get/{id}', [ProductionController::class, 'get'])->middleware('can:productionAdmin.get')->name('production.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/vehicleType"], function () {
    Route::get('/list/{vehicleType}/{displayAll}', [VehicleTypeController::class, 'list'])->middleware('can:vehicleType.list')->name('vehicleType.list');
    Route::post('/create', [VehicleTypeController::class, 'create'])->middleware('can:vehicleType.create')->name('vehicleType.create');
    Route::put('/update/{id}', [VehicleTypeController::class, 'update'])->middleware('can:vehicleType.update')->name('vehicleType.update');
    Route::delete('/delete/{id}', [VehicleTypeController::class, 'delete'])->middleware('can:vehicleType.delete')->name('vehicleType.delete');
    Route::get('/get/{id}', [VehicleTypeController::class, 'get'])->middleware('can:vehicleType.get')->name('vehicleType.get');
});

Route::group(['middleware' => 'auth:api', 'prefix' => '/query'], function () {
    Route::post('/execute', [QueryController::class, 'execute'])->name('query.execute');
});
Route::group(['middleware' => 'auth:api' , "prefix" => "/ovenMap"], function () {
    Route::get('/list', [OvenMapController::class, 'list'])->middleware('can:ovenMap.list')->name('ovenMap.list');
    Route::post('/charge', [OvenMapController::class, 'charge'])->middleware('can:ovenMap.charge')->name('ovenMap.charge');
    Route::post('/discharge', [OvenMapController::class, 'discharge'])->middleware('can:ovenMap.discharge')->name('ovenMap.discharge');
    Route::post('/state', [OvenMapController::class, 'state'])->middleware('can:ovenMap.state')->name('ovenMap.state');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/ovenTemperature"], function () {
    Route::get('/list/{yard?}', [OvenTemperatureController::class, 'list'])->middleware('can:ovenTemperature.list')->name('ovenTemperature.list');
    Route::post('/ovens', [OvenTemperatureController::class, 'saveOvens'])->middleware('can:ovenTemperature.register')->name('ovenTemperature.saveOvens');
    Route::post('/flues', [OvenTemperatureController::class, 'saveFlues'])->middleware('can:ovenTemperature.register')->name('ovenTemperature.saveFlues');
    Route::delete('/delete/{type}/{id}', [OvenTemperatureController::class, 'deleteReading'])->middleware('can:ovenTemperature.delete')->name('ovenTemperature.delete');
});

Route::group(['middleware' => ['auth:api', 'can:plant.manage'], "prefix" => "/plant"], function () {
    Route::get('/list/{yard?}', [PlantController::class, 'list'])->name('plant.list');
    Route::post('/batterie', [PlantController::class, 'saveBatterie'])->name('plant.saveBatterie');
    Route::delete('/batterie/{id}', [PlantController::class, 'deleteBatterie'])->name('plant.deleteBatterie');
    Route::post('/ovens', [PlantController::class, 'createOvens'])->name('plant.createOvens');
    Route::post('/oven', [PlantController::class, 'saveOven'])->name('plant.saveOven');
    Route::delete('/oven/{id}', [PlantController::class, 'deleteOven'])->name('plant.deleteOven');
    Route::post('/flue', [PlantController::class, 'saveFlue'])->name('plant.saveFlue');
    Route::delete('/flue/{id}', [PlantController::class, 'deleteFlue'])->name('plant.deleteFlue');
    Route::post('/settings', [PlantController::class, 'saveSettings'])->name('plant.saveSettings');
});
