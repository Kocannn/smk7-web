<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\QuestionImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class QuestionImportController extends Controller
{
    public function __construct(
        private QuestionImportService $importService,
    ) {}

    /**
     * Tampilkan halaman import soal.
     */
    public function show(Exam $exam): Response
    {
        Gate::authorize('update', $exam);

        return Inertia::render('teacher/questions/import', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
            ],
        ]);
    }

    /**
     * Proses import soal dari file.
     */
    public function store(Request $request, Exam $exam): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv', 'max:5120'],
        ]);

        try {
            $rows = $this->importService->parseFile($request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($rows->isEmpty()) {
            return back()->with('error', 'File kosong atau tidak memiliki data soal.');
        }

        $result = $this->importService->validateRows($rows);

        if ($result['valid']->isEmpty()) {
            $errorMessages = collect($result['errors'])->map(fn ($e) => "Baris {$e['line']}: " . implode(', ', $e['errors']))->join("\n");
            return back()->with('error', "Semua baris gagal divalidasi:\n{$errorMessages}");
        }

        $imported = $this->importService->importQuestions($exam, $result['valid']);

        $message = "{$imported} soal berhasil diimport.";
        if (!empty($result['errors'])) {
            $errorCount = count($result['errors']);
            $message .= " {$errorCount} baris dilewati karena error.";
        }

        return redirect()->route('teacher.exams.questions.index', $exam)
            ->with('success', $message);
    }
}
