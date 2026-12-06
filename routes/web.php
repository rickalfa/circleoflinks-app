<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WhatsappApi\WspbController;
use App\Http\Controllers\WhatsappApi\WspSendMessageController;

use App\Http\Controllers\Web\UserAppController as UserAppWeb;
use App\Http\Controllers\Web\UserAppContactController as ContactsApp;

use App\Http\Controllers\WhatsappApi\AgentController;
use App\Http\Controllers\WhatsappApi\LogicResponseController;
use App\Http\Controllers\WhatsappApi\LeadController;

use App\Http\Controllers\WhatsappApi\ChatLeadController;
use App\Http\Controllers\WhatsappApi\QrCodeController;
use App\Http\Controllers\WhatsappApi\QrPublicController;

use App\Http\Controllers\AuthApiController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function(){
    return view('welcome');
})->name('/');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');


use App\Http\Controllers\WhatsappApi\OnboardingController;
use App\Http\Controllers\WhatsappApi\ProjectSettingsController;

// -------------------------------------------------------------
// ONBOARDING ROUTES
// -------------------------------------------------------------
Route::middleware(['auth'])->group(function () {
    Route::get('/onboarding/setup', [OnboardingController::class, 'setup'])->name('onboarding.setup');
    Route::post('/onboarding/setup', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::post('/onboarding/skip', [OnboardingController::class, 'skip'])->name('onboarding.skip');
});

// -------------------------------------------------------------
// ADMINDASHBOARD ROUTES (Protected by onboarding middleware)
// -------------------------------------------------------------
Route::middleware(['auth', 'onboarding'])->group(function () {
    Route::get('/admindashboard', function(){
        return view('dashboard');
    })->name('admindashboard');

    // CONFIGURACIÓN DE PROYECTO (Servicio WhatsApp / Teléfono)
    Route::get('/admindashboard/project/settings', [ProjectSettingsController::class, 'edit'])->name('project.settings');
    Route::put('/admindashboard/project/settings', [ProjectSettingsController::class, 'update'])->name('project.settings.update');

    Route::get('/admindashboard/user', [UserAppWeb::class, 'index'])->name('/admindashboard/user');
    Route::get('/admindashboard/user/{id}', [UserAppWeb::class, 'show'])->name('/admindashboard/user/');

    // RUTAS CONVERSATIONS USER 
    Route::get('/admindashboard/userconversation/{id}', [UserAppWeb::class, 'conversations'])->name('/admindashboard/userconversation/');
    Route::get('/admindashboard/userconversation-detail/{id}', [UserAppWeb::class, 'conversationDetail'])->name('/admindashboard/userconversation-detail/');

    // CHAT LIVE
    Route::post('/sendmessagewsp', [ChatLeadController::class, 'sendmessage'])->name('chatlead.sendmessage');

    // RUTAS LOGIC RESPONSE
    Route::get('/admindashboard/bots-r/{idagent}/logicresponse-create', [LogicResponseController::class, 'create'])->name('logic_responses.create');
    Route::post('/admindashboard/logicresponse', [LogicResponseController::class, 'store'])->name('logicresponse.store');

    // RUTAS AGENTE BOTS
    Route::get('/admindashboard/bots-r', [AgentController::class, 'index'])->name('/admindashboard/bots-r');
    Route::get('/admindashboard/bots-r/{id}', [AgentController::class, 'show'])->name('/admindashboard/bots-r/');
    Route::get('/admindashboard/bots-r/{id}/edit', [AgentController::class, 'edit'])->name('bot.edit');
    Route::get('/admindashboard/bots-r-fabric/rules', [AgentController::class, 'createRules'])->name('bot.create.rules');
    Route::get('/admindashboard/bots-r-fabric/mll', [AgentController::class, 'createMll'])->name('bot.create.mll');
    Route::get('/admindashboard/bots-r-fabric', [AgentController::class, 'create'])->name('/admindashboard/bots-r-fabric');
    Route::post('/admindashboard/bots-r-store', [AgentController::class, 'store'])->name('bot.store');
    Route::get('/admindashboard/bots-r-logicresponsecreate/{Agent}', [AgentController::class, 'createlogicresponse'])->name('/admindashboard/bots-r-logicresponsecreate');
    Route::get('/admindashboard/bots-r-actives', [AgentController::class, 'activesBots'])->name('bot.actives');
    Route::put('/admindashboard/bots-r/{id}', [AgentController::class, 'update'])->name('bot-r.update');

    // RUTAS CONTACTS
    Route::get('/admindashboard/contacts', [ContactsApp::class, 'index'])->name('/admindashboard/contacts');

    // RUTAS LEADS 
    Route::get('/admindashboard/leads', [LeadController::class, 'index'])->name('leads.index');

    // CHAT LEADS Route 
    Route::get('/component/chatlead/{id_lead}', [ChatLeadController::class, 'create'])->name('chatlead.create');

    // RUTAS CÓDIGOS QR DINÁMICOS (CU-13)
    Route::get('/admindashboard/qr-codes', [QrCodeController::class, 'index'])->name('qr-codes.index');
    Route::get('/admindashboard/qr-codes/create', [QrCodeController::class, 'create'])->name('qr-codes.create');
    Route::post('/admindashboard/qr-codes', [QrCodeController::class, 'store'])->name('qr-codes.store');
    Route::get('/admindashboard/qr-codes/{qrCode}', [QrCodeController::class, 'show'])->name('qr-codes.show');
    Route::delete('/admindashboard/qr-codes/{qrCode}', [QrCodeController::class, 'destroy'])->name('qr-codes.destroy');
});



Route::get('/login', function (){

    return view('auth.login');

})->middleware('throttle:login');


/**
 * rutas donde se conecta la Plataforma de META Whatssap API para autenticar la App 
 *  se utiliza WebHook
 */
Route::get('/wspservice', [WspbController::class, 'webhook']);

Route::post('/wspservice', [WspbController::class, 'recibir']);


// SEGURIDAD: Ruta deshabilitada — antes permitía enviar mensajes de WhatsApp sin autenticación.
// Para envíos desde el panel autenticado usar POST /chat-api/send.
// Route::get('/sendmessage', [WspSendMessageController::class, 'sendmessage']);



Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/accesstoken', [ProfileController::class, 'showAccessToken'])->name('/profile/accesstoken');

    // Rutas para Chat en Vivo con Vue
    Route::prefix('chat-api')->group(function () {
        Route::get('/leads', [\App\Http\Controllers\WhatsappApi\ApiChatController::class, 'getLeadsTable'])->name('chat-api.leads');
        Route::post('/leads/{leadId}/convert-to-contact', [\App\Http\Controllers\WhatsappApi\ApiChatController::class, 'convertToContact'])->name('chat-api.leads.convert');
        Route::get('/conversation/lead/{leadId}', [\App\Http\Controllers\WhatsappApi\ApiChatController::class, 'getConversation']);
        Route::post('/take-control', [\App\Http\Controllers\WhatsappApi\ApiChatController::class, 'takeControl']);
        Route::post('/send', [\App\Http\Controllers\WhatsappApi\ApiChatController::class, 'sendMessage']);
        Route::post('/refresh-avatar', [\App\Http\Controllers\WhatsappApi\ApiChatController::class, 'refreshLeadAvatar']);
        Route::get('/unread-status', [\App\Http\Controllers\WhatsappApi\ApiChatController::class, 'getUnreadStatus']);
    });

});

Route::get('/politica-de-privacidad', function () {
    return view('privacy');
})->name('privacy');

// Resolución pública de códigos QR dinámicos (CU-13)
Route::get('/q/{code}', [QrPublicController::class, 'resolve'])
    ->where('code', '[A-Za-z0-9_-]+')
    ->name('qr.public.resolve');

require __DIR__.'/auth.php';
