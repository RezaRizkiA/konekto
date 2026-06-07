<?php

namespace Database\Seeders;

use App\Enums\ExpertStatus;
use App\Models\Appointment;
use App\Models\Expert;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating reviews for experts...');

        // Get all approved experts that have reviews count > 0
        $experts = Expert::where('status', ExpertStatus::Approved)
            ->where('total_reviews', '>', 0)
            ->with(['skills', 'consultationPackages' => fn ($query) => $query->active()->ordered()])
            ->get();

        if ($experts->isEmpty()) {
            $this->command->warn('No approved experts with total_reviews > 0 found. Run ExpertSeeder first.');

            return;
        }

        // Pool of realistic review comments in Indonesian
        $positiveComments = [
            'Sangat membantu! Penjelasannya detail dan mudah dipahami. Saya mendapatkan insight berharga untuk bisnis saya.',
            'Expert yang sangat profesional. Analisis bisnis yang diberikan tepat sasaran dan actionable.',
            'Konsultasi yang sangat worth it! Dalam waktu singkat bisa mendapatkan strategi yang jelas.',
            'Luar biasa! Saya mendapatkan perspektif baru tentang masalah yang sudah lama saya hadapi.',
            'Pengalaman konsultasi terbaik. Expert ini benar-benar menguasai bidangnya dengan mendalam.',
            'Terima kasih untuk sesi yang sangat produktif. Action plan yang diberikan sangat komprehensif.',
            'Rekomendasi yang diberikan langsung bisa diimplementasikan. Sangat puas dengan hasilnya.',
            'Sesi yang sangat informatif. Expert ini memiliki kemampuan komunikasi yang excellent.',
            'Sangat detail dalam menganalisis permasalahan. Follow-up yang diberikan juga sangat membantu.',
            'Best investment untuk pengembangan bisnis! Expert ini memberikan panduan step-by-step yang jelas.',
            'Profesional dan tepat waktu. Dokumen ringkasan sesi yang diberikan sangat berguna untuk referensi.',
            'Saya sangat terkesan dengan kedalaman knowledge expert ini. Highly recommended!',
            'Konsultasi yang mengubah cara pandang saya dalam mengelola bisnis. Terima kasih banyak!',
            'Expert yang sabar dan mau mendengarkan. Solusi yang diberikan sangat kreatif dan inovatif.',
            'Sesi mentoring yang sangat berdampak. Saya sudah melihat perubahan positif setelah mengikuti sarannya.',
        ];

        $mixedComments = [
            'Cukup membantu, tapi mungkin perlu lebih banyak waktu untuk mendiskusikan semua poin.',
            'Analisisnya bagus, namun waktu terasa terlalu singkat untuk pembahasan yang mendalam.',
            'Secara keseluruhan memuaskan. Akan lebih baik jika ada materi tertulis tambahan.',
            'Expert yang berpengetahuan luas, meskipun beberapa topik hanya dibahas sekilas.',
            'Lumayan membantu untuk gambaran awal. Perlu follow-up untuk pembahasan lebih detail.',
        ];

        // Get or create reviewer users (we'll use the seeded "Konekto User" + random factory users)
        $reviewerUsers = User::role('user')->get();
        if ($reviewerUsers->isEmpty()) {
            // Create some reviewer users
            $reviewerUsers = User::factory(50)->create();
            foreach ($reviewerUsers as $u) {
                $u->assignRole('user');
            }
        }

        $reviewCount = Expert::withoutSyncingToSearch(function () use ($experts, $reviewerUsers, $positiveComments, $mixedComments): int {
            $reviewCount = 0;

            foreach ($experts as $expert) {
                $numReviews = min($expert->total_reviews, 10); // Cap at 10 reviews per expert for performance
                $skillIds = $expert->skills->pluck('id');

                if ($skillIds->isEmpty() || $expert->consultationPackages->isEmpty()) {
                    continue;
                }

                $usedUserIds = collect(); // Prevent duplicate user reviews per expert

                for ($i = 0; $i < $numReviews; $i++) {
                    // Pick a unique reviewer
                    $availableReviewers = $reviewerUsers->whereNotIn('id', $usedUserIds);

                    if ($availableReviewers->isEmpty()) {
                        break;
                    }

                    $reviewer = $availableReviewers->random();
                    $usedUserIds->push($reviewer->id);

                    $package = $expert->consultationPackages->where('is_active', true)->random();

                    // Create a completed appointment first (reviews need a valid appointment_id)
                    $appointmentDate = Carbon::now()->subDays(rand(7, 180));
                    $startHour = rand(9, 16);
                    $startTime = Carbon::createFromTime($startHour, 0);
                    $durationMinutes = (int) ($expert->default_session_duration_minutes ?? 60);
                    $endTime = $startTime->copy()->addMinutes($durationMinutes);

                    $appointment = Appointment::create([
                        'user_id' => $reviewer->id,
                        'expert_id' => $expert->id,
                        'consultation_package_id' => $package->id,
                        'type' => 'consultation',
                        'title' => "{$package->name} dengan {$expert->user?->name}",
                        'description' => 'Sesi konsultasi yang telah selesai.',
                        'appointment_date' => $appointmentDate->format('Y-m-d'),
                        'start_time' => $startTime->format('H:i'),
                        'end_time' => $endTime->format('H:i'),
                        'duration_minutes' => $durationMinutes,
                        'status' => 'completed',
                        'price' => $package->price,
                        'currency' => 'IDR',
                        'completed_at' => $appointmentDate->copy()->setTime($endTime->hour, $endTime->minute),
                    ]);

                    // Determine rating — weighted towards the expert's overall rating
                    $baseRating = round($expert->rating);
                    $rating = max(1, min(5, $baseRating + rand(-1, 1)));

                    // Pick appropriate comment
                    $comment = $rating >= 4
                        ? $positiveComments[array_rand($positiveComments)]
                        : $mixedComments[array_rand($mixedComments)];

                    Review::create([
                        'appointment_id' => $appointment->id,
                        'user_id' => $reviewer->id,
                        'expert_id' => $expert->id,
                        'rating' => $rating,
                        'comment' => $comment,
                        'is_anonymous' => rand(0, 4) === 0,
                        'is_published' => true,
                        'helpful_count' => rand(0, 25),
                        'created_at' => $appointmentDate->copy()->addDays(rand(1, 7)),
                    ]);

                    $reviewCount++;
                }

                // Recalculate real stats from actual review rows
                $expert->updateRating();
            }

            return $reviewCount;
        });

        $this->command->info("Successfully seeded {$reviewCount} reviews across ".$experts->count().' experts!');
    }
}
