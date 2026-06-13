<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentPreparation;

final class AppointmentPreparationStatus
{
    /**
     * @return array<string, string>
     */
    public static function checklistLabels(): array
    {
        return [
            'brief_reviewed' => 'Brief dan tujuan sudah jelas',
            'questions_ready' => 'Pertanyaan prioritas sudah disiapkan',
            'documents_attached' => 'Dokumen pendukung sudah dicek',
            'schedule_confirmed' => 'Jadwal dan zona waktu sudah dikonfirmasi',
            'meeting_ready' => 'Perangkat meeting sudah dites',
        ];
    }

    /**
     * @param  array<string, mixed>|null  $checklist
     * @return array<string, bool>
     */
    public static function normalizeChecklist(?array $checklist): array
    {
        $labels = self::checklistLabels();

        return collect($labels)
            ->mapWithKeys(fn (string $label, string $key): array => [
                $key => (bool) ($checklist[$key] ?? false),
            ])
            ->all();
    }

    /**
     * @return array<int, array{key: string, label: string, completed: bool}>
     */
    public static function checklistItems(?AppointmentPreparation $preparation): array
    {
        $values = self::normalizeChecklist($preparation?->checklist);

        return collect(self::checklistLabels())
            ->map(fn (string $label, string $key): array => [
                'key' => $key,
                'label' => $label,
                'completed' => $values[$key],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{completed: int, total: int}
     */
    public static function progress(Appointment $appointment): array
    {
        $preparation = $appointment->preparation;
        $brief = $preparation?->brief ?: $appointment->description;
        $checklist = self::normalizeChecklist($preparation?->checklist);

        $items = [
            RichTextSanitizer::filled($brief),
            RichTextSanitizer::filled($preparation?->goals),
            RichTextSanitizer::filled($preparation?->context),
            RichTextSanitizer::filled($preparation?->questions_for_expert),
            RichTextSanitizer::filled($preparation?->constraints),
            in_array(true, $checklist, true),
            $preparation?->submitted_at !== null,
        ];

        return [
            'completed' => count(array_filter($items)),
            'total' => count($items),
        ];
    }
}
