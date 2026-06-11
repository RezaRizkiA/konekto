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
            'brief_reviewed' => 'Brief sudah ditinjau',
            'questions_ready' => 'Pertanyaan utama siap',
            'documents_attached' => 'Dokumen pendukung dicek',
            'schedule_confirmed' => 'Jadwal dan zona waktu dicek',
            'meeting_ready' => 'Perangkat dan koneksi siap',
        ];
    }

    /**
     * @param array<string, mixed>|null $checklist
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
            filled($brief),
            filled($preparation?->goals),
            filled($preparation?->context),
            filled($preparation?->questions_for_expert),
            filled($preparation?->constraints),
            in_array(true, $checklist, true),
            $preparation?->submitted_at !== null,
        ];

        return [
            'completed' => count(array_filter($items)),
            'total' => count($items),
        ];
    }
}
