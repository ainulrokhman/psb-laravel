<?php

namespace Database\Seeders;

use App\Models\InterviewQuestion;
use App\Models\InterviewOption;
use App\Models\Jenjang;
use Illuminate\Database\Seeder;

class InterviewQuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get first 3 jenjangs for seeding
        $jenjangs = Jenjang::take(3)->get();

        if ($jenjangs->isEmpty()) {
            $this->command->warn('No jenjang found. Please seed jenjangs first.');
            return;
        }

        foreach ($jenjangs as $jenjang) {
            $this->command->info("Seeding interview questions for jenjang: {$jenjang->jenjang}");
            $this->seedQuestionsForJenjang($jenjang->id);
        }

        $this->command->info('Interview questions seeded successfully!');
    }

    /**
     * Seed questions for specific jenjang
     */
    private function seedQuestionsForJenjang(int $jenjangId): void
    {
        $questions = [
            // Essay Questions
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Apa motivasi Anda mendaftar di sekolah ini?',
                'question_type' => 'essay',
                'order' => 0,
                'is_active' => true,
            ],
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Ceritakan tentang prestasi yang pernah Anda raih!',
                'question_type' => 'essay',
                'order' => 1,
                'is_active' => true,
            ],
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Apa cita-cita Anda di masa depan?',
                'question_type' => 'essay',
                'order' => 2,
                'is_active' => true,
            ],
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Jelaskan pengalaman berorganisasi yang pernah Anda ikuti!',
                'question_type' => 'essay',
                'order' => 3,
                'is_active' => true,
            ],

            // Multiple Choice Questions
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Berapa lama pengalaman organisasi yang Anda miliki?',
                'question_type' => 'multiple_choice',
                'order' => 4,
                'is_active' => true,
                'options' => [
                    ['option_text' => 'Belum pernah mengikuti organisasi', 'is_correct' => false],
                    ['option_text' => 'Kurang dari 1 tahun', 'is_correct' => false],
                    ['option_text' => '1-2 tahun', 'is_correct' => false],
                    ['option_text' => 'Lebih dari 2 tahun', 'is_correct' => false],
                ],
            ],
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Bagaimana Anda mengetahui informasi tentang sekolah ini?',
                'question_type' => 'multiple_choice',
                'order' => 5,
                'is_active' => true,
                'options' => [
                    ['option_text' => 'Media sosial', 'is_correct' => false],
                    ['option_text' => 'Teman atau keluarga', 'is_correct' => false],
                    ['option_text' => 'Website resmi', 'is_correct' => false],
                    ['option_text' => 'Brosur/spanduk', 'is_correct' => false],
                    ['option_text' => 'Lainnya', 'is_correct' => false],
                ],
            ],
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Apa mata pelajaran favorit Anda?',
                'question_type' => 'multiple_choice',
                'order' => 6,
                'is_active' => true,
                'options' => [
                    ['option_text' => 'Matematika', 'is_correct' => false],
                    ['option_text' => 'Bahasa Indonesia', 'is_correct' => false],
                    ['option_text' => 'Bahasa Inggris', 'is_correct' => false],
                    ['option_text' => 'IPA (Fisika, Kimia, Biologi)', 'is_correct' => false],
                    ['option_text' => 'IPS (Sejarah, Geografi, Ekonomi)', 'is_correct' => false],
                    ['option_text' => 'Seni/Olahraga', 'is_correct' => false],
                ],
            ],
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Bagaimana kondisi kesehatan Anda saat ini?',
                'question_type' => 'multiple_choice',
                'order' => 7,
                'is_active' => true,
                'options' => [
                    ['option_text' => 'Sangat sehat, tidak ada keluhan', 'is_correct' => false],
                    ['option_text' => 'Sehat, sesekali sakit ringan', 'is_correct' => false],
                    ['option_text' => 'Ada kondisi kesehatan khusus yang perlu perhatian', 'is_correct' => false],
                ],
            ],
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Apakah Anda bersedia mengikuti kegiatan ekstrakurikuler?',
                'question_type' => 'multiple_choice',
                'order' => 8,
                'is_active' => true,
                'options' => [
                    ['option_text' => 'Ya, sangat bersedia', 'is_correct' => false],
                    ['option_text' => 'Ya, tergantung jenis kegiatannya', 'is_correct' => false],
                    ['option_text' => 'Mungkin, masih pertimbangan', 'is_correct' => false],
                    ['option_text' => 'Tidak bersedia', 'is_correct' => false],
                ],
            ],

            // Additional Essay Questions
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Apa harapan Anda setelah lulus dari sekolah ini?',
                'question_type' => 'essay',
                'order' => 9,
                'is_active' => true,
            ],
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Jelaskan kelebihan dan kekurangan diri Anda!',
                'question_type' => 'essay',
                'order' => 10,
                'is_active' => true,
            ],
            [
                'jenjang_id' => $jenjangId,
                'question_text' => 'Apa yang Anda ketahui tentang sekolah ini?',
                'question_type' => 'essay',
                'order' => 11,
                'is_active' => true,
            ],
        ];

        foreach ($questions as $questionData) {
            // Extract options if exists
            $options = $questionData['options'] ?? null;
            unset($questionData['options']);

            // Create question
            $question = InterviewQuestion::create($questionData);

            // Create options if multiple choice
            if ($options && $question->question_type === 'multiple_choice') {
                foreach ($options as $optionData) {
                    InterviewOption::create([
                        'interview_question_id' => $question->id,
                        'option_text' => $optionData['option_text'],
                        'is_correct' => $optionData['is_correct'],
                    ]);
                }
            }
        }
    }
}
