<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Enums\ExpertStatus;
use App\Models\Expert;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class SubmitApplicationAction
{
    /**
     * @param array{
     *     education?: string|null,
     *     certifications: array<int, string>,
     *     languages: array<int, string>,
     *     professional_credential_document: \Illuminate\Http\UploadedFile
     * } $data
     */
    public function handle(User $user, array $data): void
    {
        $expert = Expert::where('user_id', $user->id)->firstOrFail();

        if (!filled($expert->profession) || !filled($expert->bio)) {
            throw new RuntimeException('Profile not complete.');
        }

        if ($expert->skills()->count() === 0) {
            throw new RuntimeException('Skills not set.');
        }

        if ($expert->availabilities()->count() === 0) {
            throw new RuntimeException('Availability not set.');
        }

        if ($expert->consultationPackages()->active()->whereNotNull('subcategory_id')->count() === 0) {
            throw new RuntimeException('Consultation packages not set.');
        }

        $credentialPath = $data['professional_credential_document']
            ->store('expert-credentials', 'public');

        DB::transaction(function () use ($user, $expert, $data, $credentialPath): void {
            if ($expert->verification_doc !== null) {
                Storage::disk('public')->delete($expert->verification_doc);
            }

            $user->update(['onboarding_completed' => true]);
            $expert->update([
                'education' => $data['education'] ?? [],
                'certifications' => $data['certifications'] ?? [],
                'work_experiences' => $data['work_experiences'] ?? [],
                'languages' => $data['languages'] ?? [],
                'verification_doc' => $credentialPath,
                'status' => ExpertStatus::Pending,
            ]);
        });
    }
}
