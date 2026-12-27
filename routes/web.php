<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ClasseController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LessonFileController;
use App\Http\Controllers\MasterClassController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::view('/waitingPage', 'auth.waiting')->name('waiting');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'approved', 'verified'])->name('dashboard');

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/Master-Classes/create', [MasterClassController::class, 'events'])->name('masterClasses.create');
    Route::post('/Master-Classes/store', [MasterClassController::class, 'store'])->name('masterClasses.store');
    Route::get('/Master-Classes', [MasterClassController::class, 'index'])->name('masterClasses');
});

Route::get('/lesson-files/{lesson}', LessonFileController::class)
    ->middleware(['auth', 'approved'])
    ->name('lesson.file');

Route::middleware(['auth', 'approved', 'role:admin'])->group(function () {
    Route::get('/users', [AdminController::class, 'pendingUsers'])->name('admin.users');
    Route::get('/users/all', [AdminController::class, 'allUsers'])->name('admin.allUsers');
    Route::post('/user/approve/{user}', [AdminController::class, 'approveUser'])->name('admin.approveUser');
    Route::post('/user/coach/{user}', [AdminController::class, 'coachUser'])->name('admin.coachUser');
    Route::post('/user/student/{user}', [AdminController::class, 'studentUser'])->name('admin.studentUser');
});

Route::middleware(['auth', 'approved', 'role:coach'])->group(function () {
    Route::get('/create-class', [ClasseController::class, 'create'])->name('coach.show');
    Route::post('/class/store', [ClasseController::class, 'store'])->name('class.store');
    Route::post('/class/assign', [ClasseController::class, 'assign'])->name('class.assign');
    Route::post('/course/store', [CourseController::class, 'store'])->name('course.store');
    Route::post('/Lesson/store', [LessonController::class, 'store'])->name('lesson.store');
    Route::post('/course/projectStore', [CourseController::class, 'storeProject'])->name('course.projectStore');
    Route::get('/classes', [ClasseController::class, 'index'])->name('classes.show');
    Route::get('/classe/{class}', [ClasseController::class, 'show'])->name('classe.show');
    Route::get('/classe/course/{course}', [CourseController::class, 'show'])->name('course.show');
    Route::patch('/classe/course/{course}', [CourseController::class, 'update'])->name('course.update');
    Route::patch('/classe/course/{course}/project', [CourseController::class, 'updateProject'])->name('course.projectUpdate');
    Route::get('/classe/course/{course}/answers', [CourseController::class, 'answers'])->name('course.answers');
    Route::get('/classe/course/Lesson/{lesson}', [LessonController::class, 'show'])->name('lesson.show');
    Route::patch('/classe/course/Lesson/{lesson}', [LessonController::class, 'update'])->name('lesson.update');
    Route::post('/classe/course/Lesson/{lesson}/move', [LessonController::class, 'move'])->name('lesson.move');
});

Route::middleware(['auth', 'approved', 'role:user'])->group(function () {
    Route::post('/lesson/complete', [LessonController::class, 'complete'])->name('lesson.complete');
    Route::get('/My-classes/class/course/{course}/certificate', [UserController::class, 'certificate'])->name('certificate');
    Route::post('/course/project', [CourseController::class, 'answerProject'])->name('course.checkProject');
    Route::get('/classes/calendar', [UserController::class, 'calendar'])->name('classesCalendar.show');
    Route::get('/calendar/create', [UserController::class, 'calendarEvents'])->name('calendar.create');
    Route::post('/classe/join', [UserController::class, 'joinClass'])->name('classe.join');
    Route::get('/My-classes', [UserController::class, 'classes'])->name('userClasses.show');
    Route::get('/My-classes/{class}', [UserController::class, 'showClass'])->name('myClass.show');
    Route::get('/My-classes/class/course/{course}', [UserController::class, 'showCourse'])->name('myCourse.show');
    Route::get('/My-classes/class/course/lesson/{lesson}', [UserController::class, 'showLesson'])->name('myLesson.show');
    Route::post('/classe/pay/{class}', [PaymentController::class, 'store'])->name('classe.pay');
    Route::get('/payment/{payment}', [PaymentController::class, 'show'])->name('payment.status');
    Route::get('/payment/{payment}/cancel', [PaymentController::class, 'cancel'])->name('payment.cancel');
    Route::get('/user/profile', [UserController::class, 'profile'])->name('user.profile');
});

require __DIR__.'/auth.php';
