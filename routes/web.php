<?php

use App\Http\Controllers\BiodataController;
use App\Http\Controllers\DynamicFormController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\McuController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QnAController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\TermController;
use App\Http\Controllers\TryoutController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WaliController;
use App\Http\Controllers\WhatsAppController;
use App\Http\Controllers\JenjangController;
use App\Http\Controllers\JenjangKategoriController;
use App\Http\Controllers\AgeGroupingController;
use App\Http\Controllers\AgeGroupConfigController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\StaffDashboardController;
use App\Http\Controllers\MessageTemplateController;
use App\Http\Controllers\ParentReadinessController;
use App\Http\Controllers\Admin\ParentReadinessController as AdminParentReadinessController;
use App\Http\Controllers\ImportStudentController;
use App\Http\Controllers\ImportStaffController;
use App\Http\Controllers\WhatsAppBlastController;
use App\Http\Controllers\ProfileCompletionReportController;
use App\Http\Controllers\BiodataReportController;
use App\Http\Middleware\OnlyGuestMiddleware;
use Illuminate\Support\Facades\Route;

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

// Route::get('/', function () {
//     return view('welcome');
// });

Route::any('/', [HomeController::class, 'home'])->name('home');
Route::get('/cbt', [DynamicFormController::class, 'cbt'])->name('cbt');

// Serve biodata files dengan authorization check
// Route ini bisa diakses oleh semua user yang terautentikasi (admin, staff, santri)
// Authorization check dilakukan di controller
// Menggunakan catch-all route untuk menangani path dengan slash
Route::get('/biodata/file', [BiodataController::class, 'serveFile'])
    ->name('biodata.file.serve');

// WhatsApp routes for testing (go-whatsapp-web-multidevice v8+)
Route::post('/whatsapp/send-message', [WhatsAppController::class, 'sendMessage']);
Route::get('/whatsapp/check-number', [WhatsAppController::class, 'checkNumber']);
Route::get('/whatsapp/device-status', [WhatsAppController::class, 'getDeviceStatus']);

// Midtrans Webhook Routes
Route::post('/webhook/midtrans', [\App\Http\Controllers\MidtransWebhookController::class, 'handleWebhook'])
    // ->middleware(\App\Http\Middleware\VerifyMidtransWebhook::class)
    ->name('webhook.midtrans');
Route::post('/webhook/midtrans/test', [\App\Http\Controllers\MidtransWebhookController::class, 'testWebhook'])
    ->name('webhook.midtrans.test');
Route::get('/webhook/midtrans/status', [\App\Http\Controllers\MidtransWebhookController::class, 'getWebhookStatus'])
    ->name('webhook.midtrans.status');

// Debug routes (remove in production)
Route::get('/debug/whatsapp/{phone}', function ($phone) {
    $otpService = app(\App\Services\OtpService::class);
    $result = $otpService->sendOtp($phone, 'registration');
    return response()->json($result);
});

// Test OTP verification page
Route::get('/test-otp', function () {
    session(['registration_data' => [
        'phone' => '081234567890',
        'name' => 'Test User',
        'jenjang' => 1,
        'kategori' => 1,
        'wali_name' => 'Test Wali',
        'pin' => '123456'
    ]]);
    return redirect('/verify-otp');
});

Route::controller(UserController::class)->group(function () {
    Route::get('/login', 'login')->name('login')->middleware([OnlyGuestMiddleware::class]);
    Route::post('/login', 'doLogin')->name('login.post')->middleware([OnlyGuestMiddleware::class]);
    Route::post('/select-user', 'selectUser')->name('select-user')->middleware([OnlyGuestMiddleware::class]);
    Route::post('/register', 'doRegister')->name('register')->middleware([OnlyGuestMiddleware::class]);
    Route::get('/verify-otp', 'showVerifyOtp')->name('verify-otp')->middleware([OnlyGuestMiddleware::class]);
    Route::post('/verify-otp', 'verifyOtp')->name('verify-otp.post')->middleware([OnlyGuestMiddleware::class]);
    Route::post('/resend-otp', 'resendOtp')->name('resend-otp')->middleware([OnlyGuestMiddleware::class]);
    Route::get('/logout', 'doLogout')->name('logout');
});

// Forgot PIN Routes
Route::controller(\App\Http\Controllers\ForgotPinController::class)->middleware([OnlyGuestMiddleware::class])->group(function () {
    Route::get('/forgot-pin', 'showForgotPinForm')->name('forgot-pin.form');
    Route::post('/forgot-pin/send-otp', 'sendOtp')->name('forgot-pin.send-otp');
    Route::get('/forgot-pin/reset', 'showResetPinForm')->name('forgot-pin.verify');
    Route::post('/forgot-pin/reset', 'resetPin')->name('forgot-pin.reset');
    Route::post('/forgot-pin/resend-otp', 'resendOtp')->name('forgot-pin.resend-otp');
});

// Profile Settings Routes (accessible by all authenticated users)
Route::middleware('onlyMember:User')->group(function () {
    Route::controller(\App\Http\Controllers\ProfileSettingsController::class)->group(function () {
        Route::get('/my-profile', 'showProfile')->name('my-profile');
        Route::get('/settings/update-pin', 'showUpdatePin')->name('settings.update-pin'); // Legacy route
        Route::post('/settings/update-pin', 'updatePin')->name('settings.update-pin.post');
    });
});

// Referral routes - validation should be accessible to guests
Route::post('/referral/validate', [ReferralController::class, 'validateCode'])->name('referral.validate');

// Jenjang check titip akte - accessible to guests
Route::post('/jenjang/check-titip-akte', [JenjangController::class, 'checkTitipAkte'])->name('jenjang.check-titip-akte');

// Referral routes - protected routes for authenticated users
Route::middleware('onlyMember:User')->group(function () {
    Route::controller(ReferralController::class)->group(function () {
        Route::get('/referral', 'dashboard')->name('referral.dashboard');
        Route::get('/referral/stats', 'getStats')->name('referral.stats');
        Route::post('/referral/generate', 'generateCode')->name('referral.generate');
        Route::get('/referral/rewards', 'getRewards')->name('referral.rewards');
        Route::get('/referral/history', 'getHistory')->name('referral.history');
        Route::post('/referral/share', 'shareCode')->name('referral.share');
        Route::post('/referral/toggle', 'toggleCodeStatus')->name('referral.toggle');
        Route::get('/referral/links', 'getSharingLinks')->name('referral.links');
    });

    // Interview routes for students
    Route::controller(\App\Http\Controllers\Member\InterviewController::class)->group(function () {
        Route::get('/interview', 'index')->name('interview.index');
        Route::post('/interview/answer', 'store')->name('interview.answer.store');
        Route::get('/interview/answers', 'getAnswers')->name('interview.answers');
    });
});

// Admin Jenjang Routes (Administrator dengan assigned_jenjang_id)
Route::middleware(['onlyMember:Administrator', \App\Http\Middleware\AdminJenjangMiddleware::class])->group(function () {
    Route::get('/admin-jenjang/dashboard', [App\Http\Controllers\AdminJenjangController::class, 'dashboard'])
        ->name('admin-jenjang.dashboard');
});

Route::middleware('onlyMember:Administrator')->group(function () {
    Route::get('/dashboard', [HomeController::class, 'dashboard'])->name('admin.dashboard');

    // Santri Management Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/santri')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.santri.')->group(function () {
        Route::controller(SantriController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::post('/get', 'getSantri')->name('get');
            Route::post('/field-configs', 'getFieldConfigs')->name('field-configs');
            Route::post('/age-groups', 'getAgeGroups')->name('age-groups');
            Route::post('/delete', 'deleteSantri')->name('delete');
            Route::get('/export', 'exportCsv')->name('export');
            Route::get('/export-excel', 'exportExcel')->name('export.excel');
            Route::post('/update', 'updateSantri')->name('update');
        });
        Route::delete('/file/delete', [BiodataController::class, 'deleteFile'])->name('file.delete');
    });

    // Wali Management Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/wali')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.wali.')->group(function () {
        Route::controller(WaliController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::post('/get', 'getWali')->name('get');
            Route::post('/delete', 'deleteWali')->name('delete');
        });
    });

    // Profile Completion Report Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/profile-completion-report')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.profile-completion-report.')->group(function () {
        Route::controller(ProfileCompletionReportController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/get-data', 'getData')->name('get-data');
            Route::get('/download-zip/{user_id}/{jenjang_id}/{step_slug}', 'downloadZip')->name('download-zip');
        });
    });

    // Biodata Report Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/biodata-report')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.biodata-report.')->group(function () {
        Route::controller(BiodataReportController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/get-data', 'getData')->name('get-data');
            Route::get('/export-all', 'exportAll')->name('export-all');
            Route::get('/download-zip/{user_id}/{jenjang_id}/{step_slug}', 'downloadZip')->name('download-zip');
        });
    });

    // Note Management Routes
    Route::prefix('admin/note')->name('admin.note.')->group(function () {
        Route::controller(NoteController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::get('/delete/{id}', 'delete')->name('delete');
            Route::post('/', 'update')->name('update');
            Route::post('/get', 'getData')->name('get');
        });
    });

    // Form Management Routes
    Route::prefix('admin/form')->name('admin.form.')->group(function () {
        Route::controller(FormController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::post('/', 'update')->name('update');
            Route::post('/get-data', 'getData')->name('get-data');
            Route::get('/delete/{id}', 'delete')->name('delete');
        });
    });

    // Exam Management Routes
    Route::prefix('admin/exam')->name('admin.exam.')->group(function () {
        Route::controller(ExamController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::post('/', 'update')->name('update');
            Route::post('/detail', 'getData')->name('detail');
        });
    });

    // QnA Management Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/qna')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.qna.')->group(function () {
        Route::controller(QnAController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::get('/delete/{id}', 'delete')->name('delete');
            Route::post('/', 'update')->name('update');
            Route::post('/get', 'getData')->name('get');
        });
    });

    // Tryout Management Routes
    Route::prefix('admin/tryouts')->name('admin.tryouts.')->group(function () {
        Route::controller(TryoutController::class)->group(function () {
            Route::get('/', 'admin')->name('index');
            Route::get('/delete/{id}', 'delete')->name('delete');
            Route::post('/', 'update')->name('update');
            Route::post('/get', 'getData')->name('get');
        });
    });

    // Jenjang Management Routes
    Route::prefix('admin/jenjang')->name('admin.jenjang.')->group(function () {
        Route::controller(JenjangController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'save')->name('save');
            Route::post('/detail', 'getData')->name('detail');
            Route::get('/delete/{id}', 'delete')->name('delete');
            Route::post('/{id}/set-form-cost', 'setFormCost')->name('set-form-cost');
        });
    });

    // Jenjang Kategori Management Routes
    Route::prefix('admin/jenjang-kategori')->name('admin.jenjang-kategori.')->group(function () {
        Route::controller(JenjangKategoriController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'save')->name('save');
            Route::post('/detail', 'getData')->name('detail');
            Route::get('/delete/{id}', 'delete')->name('delete');
        });
    });

    // Nomor Pendaftaran Management Routes
    Route::prefix('admin/nomor-pendaftaran')->name('admin.nomor-pendaftaran.')->group(function () {
        Route::controller(\App\Http\Controllers\Admin\NomorPendaftaranController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/generate', 'generate')->name('generate');
            Route::post('/regenerate', 'regenerate')->name('regenerate');
        });
    });

    // Age Grouping Routes
    Route::prefix('admin/age-grouping')->name('admin.age-grouping.')->group(function () {
        Route::controller(AgeGroupingController::class)->group(function () {
            Route::post('/generate/jenjang/{jenjangId}', 'generateForJenjang')->name('generate.jenjang');
            Route::post('/generate/user/{userId}', 'generateForUser')->name('generate.user');
        });
    });

    // Age Group Config Routes
    Route::prefix('admin/age-group-config')->name('admin.age-group-config.')->group(function () {
        Route::controller(AgeGroupConfigController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/detail', 'getData')->name('get-data');
            Route::put('/{id}', 'update')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');
        });
    });

    // Dynamic Form Routes
    Route::prefix('admin/dynamic-form')->name('admin.dynamic-form.')->group(function () {
        Route::controller(DynamicFormController::class)->group(function () {
            Route::get('/{slug}', 'adminForm')->name('show');
            Route::post('/detail/{slug}', 'adminFormDetail')->name('detail');
        });
    });

    // Keuangan Management Routes
    Route::prefix('admin/keuangan')->name('admin.keuangan.')->group(function () {
        Route::controller(KeuanganController::class)->group(function () {
            Route::any('/biaya/{id?}', 'biaya')->name('biaya');
            Route::get('/biaya/delete/{id}', 'biayaDelete')->name('biaya.delete');
            Route::post('/update-biaya', 'updateBiaya')->name('biaya.update');
            Route::any('/bills-item/{id?}', 'billsItem')->name('bills-item');
            Route::get('/bills-item/delete/{id}', 'billsItemDelete')->name('bills-item.delete');
            Route::post('/update-item', 'updateItem')->name('bills-item.update');
        });
    });

    // Kategori Management Routes
    Route::prefix('admin/kategori')->name('admin.kategori.')->group(function () {
        Route::controller(KategoriController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'save')->name('save');
            Route::post('/detail', 'getData')->name('detail');
            Route::post('/toggle-enabled', 'toggleEnabled')->name('toggle-enabled');
            Route::get('/delete/{id}', 'delete')->name('delete');
        });
    });

    // Biodata Config Management Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/biodata-config')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.biodata-config.')->group(function () {
        Route::controller(\App\Http\Controllers\Admin\BiodataConfigController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{jenjangId}', 'show')->name('show');
            Route::post('/step', 'storeStep')->name('store-step');
            Route::post('/{jenjangId}/step', 'updateStep')->name('update-step');
            Route::post('/{jenjangId}/steps/batch', 'updateStepsBatch')->name('update-steps-batch');
            Route::post('/{jenjangId}/field', 'storeField')->name('store-field');
            Route::post('/{jenjangId}/fields/batch', 'updateFieldsBatch')->name('update-fields-batch');
            Route::put('/{jenjangId}/field', 'updateField')->name('update-field');
            Route::post('/{jenjangId}/field/duplicate', 'duplicateField')->name('duplicate-field');
            Route::post('/{jenjangId}/copy', 'copyConfig')->name('copy-config');
            Route::delete('/{jenjangId}/field', 'deleteField')->name('delete-field');
            Route::get('/{jenjangId}/step/{stepId}/fields', 'getFields')->name('get-fields');
            Route::post('/upload-image', 'uploadGuideImage')->name('upload-image');
        });
    });

    // Profile Config Management Routes
    Route::prefix('admin/profile-config')->name('admin.profile-config.')->group(function () {
        Route::controller(\App\Http\Controllers\Admin\ProfileConfigController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{jenjangId}', 'show')->name('show');

            // Step CRUD
            Route::post('/step', 'storeStep')->name('store-step');
            Route::put('/step', 'updateStepGlobal')->name('update-step-global');
            Route::post('/{jenjangId}/step', 'updateStep')->name('update-step');
            Route::delete('/step/{stepId}', 'deleteStep')->name('delete-step');
            Route::post('/{jenjangId}/steps/batch', 'updateStepsBatch')->name('update-steps-batch');

            // Field CRUD
            Route::post('/{jenjangId}/field', 'storeField')->name('store-field');
            Route::post('/{jenjangId}/fields/batch', 'updateFieldsBatch')->name('update-fields-batch');
            Route::put('/{jenjangId}/field', 'updateField')->name('update-field');
            Route::post('/{jenjangId}/field/duplicate', 'duplicateField')->name('duplicate-field');
            Route::post('/{jenjangId}/copy', 'copyConfig')->name('copy-config');
            Route::delete('/{jenjangId}/field', 'deleteField')->name('delete-field');
            Route::get('/{jenjangId}/step/{stepId}/fields', 'getFields')->name('get-fields');
            Route::post('/upload-guide-image', 'uploadGuideImage')->name('upload-guide-image');
            Route::get('/field-template/{fieldType}', 'getFieldTemplate')->name('field-template');
        });
    });

    // Seleksi Point Management Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/seleksi-point')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.seleksi-point.')->group(function () {
        Route::controller(\App\Http\Controllers\Admin\SeleksiPointController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{jenjangId}', 'show')->name('show');
            Route::post('/{jenjangId}/setting', 'updateSetting')->name('update-setting');
            Route::post('/{jenjangId}/category', 'storeCategory')->name('store-category');
            Route::put('/category/{categoryId}', 'updateCategory')->name('update-category');
            Route::delete('/category/{categoryId}', 'deleteCategory')->name('delete-category');
            Route::post('/category/{categoryId}/rule', 'storeRule')->name('store-rule');
            Route::put('/rule/{ruleId}', 'updateRule')->name('update-rule');
            Route::delete('/rule/{ruleId}', 'deleteRule')->name('delete-rule');
            Route::post('/{jenjangId}/evaluate', 'runEvaluation')->name('evaluate');
            
            // Candidate Point Verification
            Route::get('/student/{studentId}', 'getStudentPoints')->name('student-points');
            Route::post('/student/{studentId}', 'saveStudentManualPoints')->name('save-manual-points');
        });
    });

    // Laporan Poin Seleksi Routes
    Route::prefix('admin/laporan-poin-seleksi')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.laporan-poin-seleksi.')->group(function () {
        Route::controller(\App\Http\Controllers\Admin\LaporanPoinSeleksiController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/data', 'getData')->name('data');
            Route::get('/categories', 'getCategories')->name('categories');
            Route::get('/export-excel', 'exportExcel')->name('export-excel');
            Route::post('/status', 'updateStatus')->name('status');
            Route::post('/override-point', 'saveOverridePoint')->name('override-point');
            Route::post('/reset-override-point', 'resetOverridePoint')->name('reset-override-point');
        });
    });

    // Interview Management Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/interview-questions')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.interview-questions.')->group(function () {
        Route::controller(\App\Http\Controllers\Admin\InterviewQuestionController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/bulk-create', 'bulkCreate')->name('bulk-create');
            Route::get('/{jenjangId}/questions', 'getByJenjang')->name('get-by-jenjang');
            Route::post('/', 'store')->name('store');
            Route::post('/bulk', 'bulkStore')->name('bulk-store');
            Route::post('/{jenjangId}/update-order', 'updateOrder')->name('update-order');
            Route::put('/{id}', 'update')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');
        });
    });

    Route::prefix('admin/interview-answers')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.interview-answers.')->group(function () {
        Route::controller(\App\Http\Controllers\Admin\InterviewAnswerController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/students/{jenjangId}', 'getStudentsByJenjang')->name('students-by-jenjang');
            Route::get('/fill/{userId}', 'show')->name('show');
            Route::post('/', 'store')->name('store');
            Route::put('/{answerId}/notes', 'updateNotes')->name('update-notes');
            Route::get('/{userId}/answers', 'getUserAnswers')->name('get-user-answers');
        });
    });

    Route::prefix('admin/interview-report')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.interview-report.')->group(function () {
        Route::controller(\App\Http\Controllers\Admin\InterviewReportController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/data', 'getData')->name('data');
            Route::get('/export', 'exportExcel')->name('export');
        });
    });

    Route::get('/admin/role', function () {
        return view('admin.role');
    })->name('admin.role');

    // Unified User Management Routes
    Route::prefix('admin/user-management')->name('admin.user-management.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::get('/users', [UserManagementController::class, 'getUsers'])->name('get-users');
        Route::get('/santri', [UserManagementController::class, 'getSantriUsers'])->name('get-santri');
        Route::get('/wali', [UserManagementController::class, 'getWaliUsers'])->name('get-wali');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::get('/{id}', [UserManagementController::class, 'show'])->name('show');
        Route::put('/{id}', [UserManagementController::class, 'update'])->name('update');
        Route::delete('/{id}', [UserManagementController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{id}/generate-referral', [UserManagementController::class, 'generateReferralCode'])->name('generate-referral');
        Route::post('/{id}/delete-referral', [UserManagementController::class, 'deleteReferralCode'])->name('delete-referral');
        Route::get('/{id}/referral-stats', [UserManagementController::class, 'getUserReferralStats'])->name('referral-stats');
        Route::post('/{id}/set-form-cost', [\App\Http\Controllers\TagihanController::class, 'setUserRegistrationFee'])->name('set-form-cost');
        Route::post('/bulk-action', [UserManagementController::class, 'bulkAction'])->name('bulk-action');
        Route::get('/export', [UserManagementController::class, 'export'])->name('export');
        Route::get('/stats', [UserManagementController::class, 'getStats'])->name('get-stats');
    });

    Route::get('/admin/spp', function () {
        return view('admin.spp');
    })->name('admin.spp');

    Route::get('/admin/uang-pangkal', function () {
        return view('admin.uang-pangkal');
    })->name('admin.uang-pangkal');

    // Tagihan Management Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/tagihan')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.tagihan.')->group(function () {
        Route::controller(\App\Http\Controllers\TagihanController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/data', 'getData')->name('data');
            Route::get('/summary', 'getSummary')->name('summary');
            Route::get('/users', 'getUsers')->name('users');
            Route::get('/baya-items', 'getBayaItems')->name('bayaItems');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}', 'show')->name('show');
            Route::put('/{id}', 'update')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');
        });
    });

    // Term (Daftar Ulang) Management Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/term')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.term.')->group(function () {
        Route::controller(\App\Http\Controllers\TermController::class)->group(function () {
            Route::get('/', 'adminIndex')->name('index');
            Route::get('/data', 'getData')->name('data');
            Route::post('/generate-tagihan', 'generateTagihan')->name('generateTagihan');
            Route::post('/{id}/update-rincian', 'updateRincian')->name('updateRincian');
            Route::post('/{id}/sync-spp-infaq', 'syncSppInfaq')->name('syncSppInfaq');
            Route::post('/{id}/generate-outstanding', 'generateOutstandingTagihan')->name('generateOutstanding');
            Route::post('/{id}/set-outstanding', 'setOutstandingAmount')->name('setOutstanding');
            Route::delete('/{id}/delete-rincian-item', 'deleteRincianItem')->name('deleteRincianItem');
            Route::delete('/{id}/delete-tagihan', 'deleteTagihan')->name('deleteTagihan');
            Route::get('/{id}', 'show')->name('show');
        });
    });

    // Laporan Pendapatan Routes (Only for Super Admin)
    Route::prefix('admin/laporan-pendapatan')->name('admin.laporan-pendapatan.')->group(function () {
        Route::controller(\App\Http\Controllers\LaporanPendapatanController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/data', 'getData')->name('data');
            Route::get('/export-excel', 'exportExcel')->name('export-excel');
        });
    });

    Route::get('/admin/form-question', function () {
        return view('admin.form-question');
    })->name('admin.form-question');

    Route::get('/admin/form-option', function () {
        return view('admin.form-option');
    })->name('admin.form-option');

    Route::get('/admin/otp', function () {
        return view('admin.otp');
    })->name('admin.otp');

    // Message Templates Management Routes
    Route::prefix('admin/message-templates')->name('admin.message-templates.')->group(function () {
        Route::get('/', [MessageTemplateController::class, 'index'])->name('index');
        Route::post('/', [MessageTemplateController::class, 'store'])->name('store');
        Route::get('/{id}', [MessageTemplateController::class, 'show'])->name('show');
        Route::put('/{id}', [MessageTemplateController::class, 'update'])->name('update');
        Route::delete('/{id}', [MessageTemplateController::class, 'destroy'])->name('destroy');
        Route::get('/preview/{id}', [MessageTemplateController::class, 'preview'])->name('preview');
        Route::post('/{id}/toggle', [MessageTemplateController::class, 'toggle'])->name('toggle');
        Route::post('/{id}/duplicate', [MessageTemplateController::class, 'duplicate'])->name('duplicate');
    });

    // Parent Readiness Admin Routes (with AdminJenjangMiddleware for auto-filter)
    Route::prefix('admin/parent-readiness')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.parent-readiness.')->group(function () {
        Route::get('/', [AdminParentReadinessController::class, 'index'])->name('index');

        // Template management (must be before {id} routes)
        Route::post('/upload-template', [AdminParentReadinessController::class, 'uploadTemplate'])->name('upload-template');
        Route::get('/template/{jenjangId}/download', [AdminParentReadinessController::class, 'downloadTemplate'])->name('download-template');
        Route::get('/template/{jenjangId}/view', [AdminParentReadinessController::class, 'viewTemplate'])->name('view-template');
        Route::delete('/template/{jenjangId}/delete', [AdminParentReadinessController::class, 'deleteTemplate'])->name('delete-template');

        // Form management routes
        Route::get('/{id}', [AdminParentReadinessController::class, 'show'])->name('show');
        Route::put('/{id}', [AdminParentReadinessController::class, 'update'])->name('update');
        Route::get('/{id}/download-original', [AdminParentReadinessController::class, 'downloadOriginal'])->name('download-original');
        Route::get('/{id}/download-signed', [AdminParentReadinessController::class, 'downloadSigned'])->name('download-signed');
        Route::get('/{id}/view-original', [AdminParentReadinessController::class, 'viewOriginal'])->name('view-original');
        Route::get('/{id}/view-signed', [AdminParentReadinessController::class, 'viewSigned'])->name('view-signed');
        Route::post('/bulk-update', [AdminParentReadinessController::class, 'bulkUpdate'])->name('bulk-update');
    });

    // Settings Management Routes
    Route::controller(\App\Http\Controllers\SettingsController::class)->group(function () {
        Route::get('/settings', 'index')->name('settings.index');
        Route::put('/settings', 'update')->name('settings.update');
        Route::get('/api/settings/public', 'getPublicSettings')->name('settings.public');
        Route::get('/api/settings/group/{group}', 'getByGroup')->name('settings.group');
        Route::get('/api/settings/{key}', 'getSetting')->name('settings.get');
        Route::get('/api/app-info', 'getAppInfo')->name('settings.app-info');

        // Background management routes
        Route::post('/settings/background/upload', 'uploadBackground')->name('settings.background.upload');
    });

    // Admin Referral Management Routes
    // Import Student Routes
    Route::prefix('admin/import-student')->name('admin.import-student.')->group(function () {
        Route::get('/', [ImportStudentController::class, 'index'])->name('index');
        Route::post('/upload', [ImportStudentController::class, 'upload'])->name('upload');
        Route::get('/template', [ImportStudentController::class, 'downloadTemplate'])->name('template');
    });

    // Import Staff Routes
    Route::prefix('admin/import-staff')->name('admin.import-staff.')->group(function () {
        Route::get('/', [ImportStaffController::class, 'index'])->name('index');
        Route::post('/upload', [ImportStaffController::class, 'upload'])->name('upload');
        Route::get('/template', [ImportStaffController::class, 'downloadTemplate'])->name('template');
    });

    // WhatsApp Blast Routes
    Route::prefix('admin/whatsapp-blast')->name('admin.whatsapp-blast.')->group(function () {
        Route::get('/', [WhatsAppBlastController::class, 'index'])->name('index');
        Route::post('/send', [WhatsAppBlastController::class, 'sendBlast'])->name('send');
        Route::post('/test', [WhatsAppBlastController::class, 'sendTestMessage'])->name('test');
        Route::match(['get', 'post'], '/send-test', [WhatsAppBlastController::class, 'sendTestMessage'])->name('send-test');
        Route::match(['get', 'post'], '/preview', [WhatsAppBlastController::class, 'previewMessage'])->name('preview');
        Route::match(['get', 'post'], '/variations', [WhatsAppBlastController::class, 'generateVariations'])->name('variations');
        Route::get('/status', [WhatsAppBlastController::class, 'getBlastStatus'])->name('status');
        Route::get('/jobs', [WhatsAppBlastController::class, 'getAllBlastJobs'])->name('jobs');
        Route::post('/cancel', [WhatsAppBlastController::class, 'cancelBlast'])->name('cancel');
        Route::get('/stats', [WhatsAppBlastController::class, 'getStats'])->name('stats');
        Route::get('/stats-by-role', [WhatsAppBlastController::class, 'getStatsByRole'])->name('stats-by-role');
        Route::get('/templates', [WhatsAppBlastController::class, 'getTemplates'])->name('templates');
        Route::get('/santri-list', [WhatsAppBlastController::class, 'getSantriList'])->name('santri-list');
        Route::get('/user-list', [WhatsAppBlastController::class, 'getUserList'])->name('user-list');
        Route::get('/users-dt', [WhatsAppBlastController::class, 'getUsersDataTable'])->name('users-dt');
        Route::get('/template-details', [WhatsAppBlastController::class, 'getTemplateDetails'])->name('template-details');
        Route::post('/template-update', [WhatsAppBlastController::class, 'updateTemplate'])->name('template-update');
        Route::post('/template-preview', [WhatsAppBlastController::class, 'previewTemplate'])->name('template-preview');
    });

    Route::prefix('admin/referral')->name('admin.referral.')->group(function () {
        Route::get('/', [ReferralController::class, 'adminDashboard'])->name('dashboard');
        Route::get('/codes', [ReferralController::class, 'adminCodes'])->name('codes');
        Route::get('/relationships', [ReferralController::class, 'adminRelationships'])->name('relationships');
        Route::get('/rewards', [ReferralController::class, 'adminRewards'])->name('rewards');
        Route::get('/activities', [ReferralController::class, 'adminActivities'])->name('activities');
        Route::get('/settings', [ReferralController::class, 'adminSettings'])->name('settings');

        // API endpoints for admin
        Route::get('/api/stats', [ReferralController::class, 'getAdminStats'])->name('api.stats');
        Route::get('/api/codes', [ReferralController::class, 'getAdminCodes'])->name('api.codes');
        Route::get('/api/codes/{id}/details', [ReferralController::class, 'getAdminCodeDetails'])->name('api.code-details');
        Route::get('/api/relationships', [ReferralController::class, 'getAdminRelationships'])->name('api.relationships');
        Route::get('/api/relationships/{id}', [ReferralController::class, 'getAdminRelationshipDetails'])->name('api.relationship-details');
        Route::get('/api/rewards', [ReferralController::class, 'getAdminRewards'])->name('api.rewards');
        Route::get('/api/referral-activities', [ReferralController::class, 'getAdminActivities'])->name('api.activities');
        
        // Sync Rewards
        Route::post('/api/sync-rewards', [ReferralController::class, 'syncRewards'])->name('api.sync');
        Route::get('/api/activities/{id}', [ReferralController::class, 'getAdminActivityDetails'])->name('api.activity-details');

        // Admin actions
        Route::post('/api/codes/{id}/toggle', [ReferralController::class, 'toggleCodeStatus'])->name('api.toggle-code');
        Route::post('/api/codes', [ReferralController::class, 'createCode'])->name('api.create-code');
        Route::delete('/api/codes/{id}', [ReferralController::class, 'deleteCode'])->name('api.delete-code');
        Route::get('/api/users/{id}/referral-code', [ReferralController::class, 'getUserReferralCode'])->name('api.get-user-referral-code');
        Route::post('/api/relationships', [ReferralController::class, 'createRelationship'])->name('api.create-relationship');
        Route::delete('/api/relationships/{id}', [ReferralController::class, 'deleteRelationship'])->name('api.delete-relationship');
        Route::post('/api/rewards/{id}/approve', [ReferralController::class, 'approveReward'])->name('api.approve-reward');
        Route::delete('/api/rewards/{id}', [ReferralController::class, 'deleteReward'])->name('api.delete-reward');
        Route::post('/api/rewards/{id}/reject', [ReferralController::class, 'rejectReward'])->name('api.reject-reward');
        Route::get('/api/rewards/{id}', [ReferralController::class, 'getAdminRewardDetails'])->name('api.reward-details');
        Route::post('/api/settings', [ReferralController::class, 'updateAdminSettings'])->name('api.update-settings');
        Route::get('/api/settings', [ReferralController::class, 'getAdminSettings'])->name('api.get-settings');
        Route::post('/api/settings/reset', [ReferralController::class, 'resetAdminSettings'])->name('api.reset-settings');

        // Export functionality
        Route::get('/export/codes', [ReferralController::class, 'exportCodes'])->name('export.codes');
        Route::get('/export/relationships', [ReferralController::class, 'exportRelationships'])->name('export.relationships');
    });
});

// Staff Dashboard Routes
Route::middleware('onlyMember:Staff')->group(function () {
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');
        Route::get('/referral-management', [StaffDashboardController::class, 'referralManagement'])->name('referral-management');
        Route::get('/referral/get-usages-data', [StaffDashboardController::class, 'getReferralUsagesData'])->name('referral.get-usages-data');
        Route::get('/referral/get-history-data', [StaffDashboardController::class, 'getReferralHistoryData'])->name('referral.get-history-data');
        Route::get('/reports', [StaffDashboardController::class, 'reports'])->name('reports');
        Route::get('/profile', [StaffDashboardController::class, 'profile'])->name('profile');
        Route::post('/profile/update', [StaffDashboardController::class, 'updateProfile'])->name('profile.update');
    });
});

Route::middleware('onlyMember:Santri')->group(function () {
    Route::any('/profile', [ProfileController::class, 'index'])->name('santri.profile');

    // Referral Routes
    Route::post('/referral/submit', [ProfileController::class, 'submitReferral'])->name('santri.referral.submit');

    // Profile Completion Routes
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::controller(\App\Http\Controllers\ProfileCompletionController::class)->group(function () {
            Route::post('/delete-file', 'deleteFile')->name('delete-file');
            Route::get('/complete/{stepSlug?}', 'index')->name('complete');
            Route::post('/complete/{stepSlug}', 'store')->name('complete.store')
                ->where('stepSlug', '[a-z0-9_-]+');
        });
    });

    // Biodata Routes
    Route::prefix('santri/biodata')->name('santri.biodata.')->group(function () {
        Route::controller(BiodataController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('check.progress:biodata_anak');

            // 1 route dinamis untuk semua step (santri1, santri2, wali1, dll)
            Route::post('/{stepSlug}', 'store')->name('store')
                ->where('stepSlug', '[a-z0-9_-]+');

            // Delete file route
            Route::delete('/file/delete', 'deleteFile')->name('file.delete');

            // Serve file route (menggunakan query parameter untuk kompatibilitas)
            Route::get('/file', 'serveFile')->name('file.serve');

            // Keep old routes for backward compatibility (optional, bisa dihapus setelah migration)
            Route::post('/santri1', 'santri1')->name('santri1');
            Route::post('/santri2', 'santri2')->name('santri2');
            Route::post('/santri3', 'santri3')->name('santri3');
            Route::post('/santri4', 'santri4')->name('santri4');
            Route::post('/santri5', 'santri5')->name('santri5');
            Route::post('/wali1', 'wali1')->name('wali1');
            Route::post('/wali2', 'wali2')->name('wali2');
            Route::post('/wali3', 'wali3')->name('wali3');
        });
    });

    // Tryout Routes
    Route::prefix('santri/tryout')->name('santri.tryout.')->group(function () {
        Route::controller(TryoutController::class)->group(function () {
            Route::get('/', 'show')->name('index');
        });
    });

    // Keuangan Routes
    Route::prefix('santri/keuangan')->name('santri.keuangan.')->group(function () {
        Route::controller(KeuanganController::class)->group(function () {
            Route::any('/', 'show')->name('index')->middleware('check.progress:form_keuangan');
            Route::post('/pay', 'pay')->name('pay');
            Route::post('/status-pay', 'status_pay')->name('status-pay');
            Route::get('/midtrans-status', 'checkMidtransStatus')->name('midtrans-status');
            Route::post('/change-payment-method', 'changePaymentMethod')->name('change-payment-method');
        });
    });

    // Dynamic Form Routes
    Route::prefix('santri/forms')->name('santri.forms.')->group(function () {
        Route::controller(DynamicFormController::class)->group(function () {
            Route::get('/survey', 'survey')->name('survey')->middleware('check.progress:survey');
            Route::post('/survey', 'submitSurvey')->name('survey.submit');
            Route::get('/kesiapan', 'kesiapan')->name('kesiapan')->middleware('check.progress:kesiapan');
            Route::post('/kesiapan', 'submitKesiapan')->name('kesiapan.submit');
            Route::post('/mcu', 'submitKesiapan')->name('mcu.submit');
        });
    });

    // MCU Routes
    Route::prefix('santri/mcu')->name('santri.mcu.')->group(function () {
        Route::controller(McuController::class)->group(function () {
            Route::get('/', 'index')->name('index');
        });
    });

    // Term Routes
    Route::prefix('santri/term')->name('santri.term.')->group(function () {
        Route::controller(TermController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('check.progress:term');
            Route::post('/pay', 'pay')->name('pay');
            Route::post('/change-payment-method', 'changePaymentMethod')->name('change-payment-method');
        });
    });

    // Tagihan Saya Routes
    Route::prefix('santri/tagihan')->name('santri.tagihan.')->group(function () {
        Route::controller(\App\Http\Controllers\SantriTagihanController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'show')->name('show');
            Route::post('/{id}/pay', 'pay')->name('pay');
        });
    });

    // QnA Routes for Santri
    Route::prefix('santri/qna')->name('santri.qna.')->group(function () {
        Route::controller(QnAController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::post('/get', 'getData')->name('get');
        });
    });

    // Wali Routes for Santri
    Route::prefix('santri/wali')->name('santri.wali.')->group(function () {
        Route::controller(WaliController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::post('/get', 'getWali')->name('get');
        });
    });

    // Santri Routes for Santri
    Route::prefix('santri/santri')->name('santri.santri.')->group(function () {
        Route::controller(SantriController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::post('/get', 'getSantri')->name('get');
        });
    });

    // Parent Readiness Form Routes
    Route::prefix('santri/parent-readiness')->name('santri.parent-readiness.')->group(function () {
        Route::controller(ParentReadinessController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('check.progress:form_keuangan');
            Route::get('/download', 'downloadForm')->name('download')->middleware('check.progress:form_keuangan');
            Route::post('/upload', 'uploadSignedForm')->name('upload')->middleware('check.progress:form_keuangan');
            Route::get('/{id}/view-original', 'viewOriginalPdf')->name('view-original');
            Route::get('/{id}/view-signed', 'viewSignedPdf')->name('view-signed');
            Route::get('/{id}/download-original', 'downloadForm')->name('download-original');
            Route::get('/{id}/download-signed', 'downloadForm')->name('download-signed');
        });
    });
});
