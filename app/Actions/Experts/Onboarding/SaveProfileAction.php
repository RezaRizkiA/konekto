<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Models\Expert;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class SaveProfileAction
{
    public function handle(array $data, User $user): void
    {
        $expert = Expert::where('user_id', $user->id)->firstOrFail();

        if (isset($data['verification_doc']) && $data['verification_doc'] instanceof UploadedFile) {
            if (
                $expert->verification_doc !== null &&
                Storage::disk('public')->exists($expert->verification_doc)
            ) {
                Storage::disk('public')->delete($expert->verification_doc);
            }

            $docPath = $data['verification_doc']->storeAs(
                'experts/verification',
                'vdoc_' . $user->id . '_' . time() . '_' . Str::random(10) . '.pdf',
                ['disk' => 'public']
            );
        } else {
            $docPath = $expert->verification_doc;
        }

        $expert->update([
            'profession'          => $data['profession'],
            'linkedin_url'        => $data['linkedin_url'],
            'portfolio_url'       => $data['portfolio_url'] ?? null,
            'years_of_experience' => (int) $data['years_of_experience'],
            'bio'                 => $data['bio'],
            'education'           => $data['education'] ?? null,
            'certifications'      => $data['certifications'] ?? [],
            'languages'           => $data['languages'] ?? [],
            'verification_doc'    => $docPath,
        ]);
    }
}
