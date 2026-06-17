<?php

namespace App\Services;

use App\Models\Exam;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Common\Entity\Row;

class QuestionImportService
{
    /**
     * Kolom yang diharapkan dalam file import.
     */
    private const COLUMN_MAP = [
        'soal' => 'prompt',
        'tipe' => 'type',
        'poin' => 'points',
        'opsi_a' => 'option_a',
        'opsi_b' => 'option_b',
        'opsi_c' => 'option_c',
        'opsi_d' => 'option_d',
        'opsi_e' => 'option_e',
        'jawaban' => 'answer',
        'penjelasan' => 'explanation',
    ];

    /**
     * Mapping tipe soal dari Indonesia ke database.
     */
    private const TYPE_MAP = [
        'pilihan_ganda' => 'multiple_choice',
        'pg' => 'multiple_choice',
        'multiple_choice' => 'multiple_choice',
        'esai' => 'essay',
        'essay' => 'essay',
    ];

    /**
     * Parse file dan return collection of rows.
     */
    public function parseFile(UploadedFile $file): Collection
    {
        $extension = strtolower($file->getClientOriginalExtension());

        $reader = match ($extension) {
            'csv' => new CsvReader(),
            'xlsx' => new XlsxReader(),
            default => throw new \InvalidArgumentException('Format file tidak didukung. Gunakan .xlsx atau .csv'),
        };

        $reader->open($file->getPathname());
        $rows = collect();
        $headers = null;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                $cells = $row->getCells();

                if ($rowIndex === 1) {
                    // Header row — normalisasi nama kolom
                    $headers = array_map(fn ($cell) => Str::slug(trim($cell->getValue()), '_'), $cells);
                    continue;
                }

                if ($headers === null) {
                    continue;
                }

                // Skip baris kosong
                $values = array_map(fn ($cell) => trim($cell->getValue()), $cells);
                if (empty(array_filter($values))) {
                    continue;
                }

                // Map ke associative array berdasarkan header
                $data = [];
                foreach ($headers as $index => $header) {
                    $value = $values[$index] ?? '';
                    // Map header ke nama kolom standar
                    $mappedKey = self::COLUMN_MAP[$header] ?? $header;
                    $data[$mappedKey] = $value;
                }

                $rows->push($data);
            }
        }

        $reader->close();

        return $rows;
    }

    /**
     * Validasi rows dan return { valid: Collection, errors: array }.
     */
    public function validateRows(Collection $rows): array
    {
        $valid = collect();
        $errors = [];

        foreach ($rows as $index => $row) {
            $lineNum = $index + 2; // +2 karena index 0 + header row
            $rowErrors = [];

            // Validasi soal wajib
            if (empty($row['prompt'])) {
                $rowErrors[] = 'Soal wajib diisi';
            }

            // Validasi tipe
            $type = strtolower(trim($row['type'] ?? ''));
            if (empty($type)) {
                $rowErrors[] = 'Tipe soal wajib diisi';
            } elseif (!isset(self::TYPE_MAP[$type])) {
                $rowErrors[] = "Tipe '{$row['type']}' tidak valid. Gunakan: pilihan_ganda, esai";
            } else {
                $row['type'] = self::TYPE_MAP[$type];
            }

            // Validasi poin
            $points = (int) ($row['points'] ?? 0);
            if ($points < 1 || $points > 100) {
                $rowErrors[] = 'Poin harus antara 1-100';
            }
            $row['points'] = $points;

            // Validasi untuk pilihan ganda
            if (($row['type'] ?? '') === 'multiple_choice') {
                $options = [];
                foreach (['a', 'b', 'c', 'd', 'e'] as $letter) {
                    $key = "option_{$letter}";
                    if (!empty($row[$key])) {
                        $options[$letter] = $row[$key];
                    }
                }

                if (count($options) < 2) {
                    $rowErrors[] = 'Pilihan ganda minimal punya 2 opsi';
                }

                $answer = strtolower(trim($row['answer'] ?? ''));
                if (empty($answer)) {
                    $rowErrors[] = 'Jawaban benar wajib diisi untuk pilihan ganda';
                } elseif (!isset($options[$answer])) {
                    $rowErrors[] = "Jawaban '{$row['answer']}' tidak ada di opsi yang tersedia";
                }

                $row['parsed_options'] = $options;
                $row['correct_answer'] = $answer;
            }

            if (!empty($rowErrors)) {
                $errors[] = [
                    'line' => $lineNum,
                    'errors' => $rowErrors,
                    'data' => $row['prompt'] ?? '(baris kosong)',
                ];
            } else {
                $valid->push($row);
            }
        }

        return ['valid' => $valid, 'errors' => $errors];
    }

    /**
     * Import questions ke database. Return jumlah soal yang berhasil.
     */
    public function importQuestions(Exam $exam, Collection $rows): int
    {
        $count = 0;

        DB::transaction(function () use ($exam, $rows, &$count): void {
            $currentMaxSort = $exam->questions()->max('sort_order') ?? 0;

            foreach ($rows as $index => $row) {
                $question = $exam->questions()->create([
                    'prompt' => $row['prompt'],
                    'type' => $row['type'],
                    'points' => $row['points'],
                    'sort_order' => $currentMaxSort + $index + 1,
                    'explanation' => $row['explanation'] ?? null,
                ]);

                // Buat answer options untuk pilihan ganda
                if ($row['type'] === 'multiple_choice' && isset($row['parsed_options'])) {
                    $optionIndex = 0;
                    foreach ($row['parsed_options'] as $letter => $text) {
                        $question->answerOptions()->create([
                            'option_text' => $text,
                            'is_correct' => $letter === $row['correct_answer'],
                            'sort_order' => $optionIndex,
                        ]);
                        $optionIndex++;
                    }
                }

                $count++;
            }
        });

        return $count;
    }
}
