<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'jenjang_id',
        'subject',
        'content',
        'variables',
        'is_active',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Template types
     */
    const TYPE_REGISTRATION = 'registration';
    const TYPE_SURVEY = 'survey';
    const TYPE_PAYMENT = 'payment';
    const TYPE_EXAM = 'exam';
    const TYPE_GENERAL = 'general';

    /**
     * Get available template types
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_REGISTRATION => 'Registration Success',
            self::TYPE_SURVEY => 'Survey Completion',
            self::TYPE_PAYMENT => 'Payment Notification',
            self::TYPE_EXAM => 'Exam Information',
            self::TYPE_GENERAL => 'General Message'
        ];
    }

    /**
     * Get active template by type and jenjang
     * Priority: 1) Specific jenjang template, 2) Default template (jenjang_id = NULL)
     */
    public static function getActiveByType(string $type, ?int $jenjangId = null): ?self
    {
        // Priority 1: Try to get template specific to jenjang
        if ($jenjangId) {
            $template = self::where('type', $type)
                ->where('jenjang_id', $jenjangId)
                ->where('is_active', true)
                ->first();
            
            if ($template) {
                return $template;
            }
        }
        
        // Priority 2: Fallback to default template (jenjang_id = NULL)
        return self::where('type', $type)
            ->whereNull('jenjang_id')
            ->where('is_active', true)
            ->first();
    }

    /**
     * Get available variables for template type
     */
    public static function getVariablesForType(string $type): array
    {
        $variables = [
            self::TYPE_REGISTRATION => [
                'user_name' => 'User Full Name',
                'user_phone' => 'User Phone Number',
                'user_jenjang' => 'User Jenjang',
                'user_kategori' => 'User Kategori',
                'website_url' => 'Website URL',
                'login_pin' => 'Default Login PIN',
                'billing_info' => 'Billing Information',
                'payment_info' => 'Payment Instructions'
            ],
            self::TYPE_SURVEY => [
                'user_name' => 'User Full Name',
                'user_phone' => 'User Phone Number',
                'user_jenjang' => 'User Jenjang',
                'user_kategori' => 'User Kategori',
                'website_url' => 'Website URL',
                'exam_info' => 'Exam Information',
                'next_steps' => 'Next Steps Information',
                'contact_info' => 'Contact Information'
            ],
            self::TYPE_PAYMENT => [
                'user_name' => 'User Full Name',
                'amount' => 'Payment Amount',
                'payment_method' => 'Payment Method',
                'transaction_id' => 'Transaction ID',
                'due_date' => 'Payment Due Date'
            ],
            self::TYPE_EXAM => [
                'user_name' => 'User Full Name',
                'exam_date' => 'Exam Date',
                'exam_time' => 'Exam Time',
                'exam_location' => 'Exam Location',
                'exam_requirements' => 'Exam Requirements'
            ]
        ];

        return $variables[$type] ?? [];
    }

    /**
     * Replace variables in template content
     */
    public function replaceVariables(array $data): string
    {
        $content = $this->content;

        foreach ($data as $key => $value) {
            $content = str_replace("{" . $key . "}", $value, $content);
        }

        return $content;
    }

    /**
     * Get template preview with sample data
     */
    public function getPreview(): string
    {
        $sampleData = $this->getSampleData();
        return $this->replaceVariables($sampleData);
    }

    /**
     * Get sample data for template preview
     */
    private function getSampleData(): array
    {
        $sampleData = [
            'user_name' => 'John Doe',
            'user_phone' => '08123456789',
            'user_jenjang' => 'SMP',
            'user_kategori' => 'Reguler',
            'website_url' => config('app.url'),
            'login_pin' => '123456',
            'billing_info' => '• Jenjang: SMP\n• Kategori: Reguler\n• Biaya: Rp 1.000.000',
            'payment_info' => '• Transfer Bank: BCA\n• E-Wallet: OVO, DANA',
            'exam_info' => '• Tanggal: 15 Januari 2024\n• Waktu: 08:00-12:00 WIB\n• Tempat: Sekolah Darul Quran',
            'next_steps' => '1. Tunggu konfirmasi\n2. Persiapan ujian\n3. Hari ujian',
            'contact_info' => '• Admin: 08123456789\n• Website: ' . config('app.url'),
            'amount' => 'Rp 1.000.000',
            'payment_method' => 'Transfer Bank',
            'transaction_id' => 'TXN123456789',
            'due_date' => '31 Januari 2024',
            'exam_date' => '15 Januari 2024',
            'exam_time' => '08:00-12:00 WIB',
            'exam_location' => 'Sekolah Darul Quran',
            'exam_requirements' => '• Kartu ujian\n• Alat tulis\n• Berpakaian rapi'
        ];

        return $sampleData;
    }

    /**
     * Get the jenjang for this template (null = default/umum)
     */
    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class, 'jenjang_id');
    }

    /**
     * Get the user who created this template
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this template
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
