<?php

use App\Http\Controllers\ExamController;
use App\Http\Controllers\QuestionBankController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ExamController::class, 'home'])->name('home');
Route::get('/pembahasan', [QuestionBankController::class, 'index'])->name('bank.index');
Route::post('/ujian', [ExamController::class, 'start'])->name('exam.start');
Route::get('/ujian/{attempt}', [ExamController::class, 'show'])->name('exam.show');
Route::post('/ujian/{attempt}/jawab', [ExamController::class, 'answer'])->name('exam.answer');
Route::post('/ujian/{attempt}/selesai', [ExamController::class, 'finish'])->name('exam.finish');
Route::get('/ujian/{attempt}/hasil', [ExamController::class, 'result'])->name('exam.result');
