<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserStatus;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Skill;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class GetAdminManagementDataAction
{
    /**
     * @return array<string, mixed>
     */
    public function users(array $filters, ?string $role = null): array
    {
        $query = User::query()
            ->select(['id', 'name', 'username', 'email', 'phone', 'status', 'email_verified_at', 'created_at'])
            ->with('roles:id,name')
            ->latest('created_at');

        if ($role !== null) {
            $query->role($role);
        }

        $this->applyUserFilters($query, $filters);

        return [
            'users' => $query->paginate(15)->withQueryString()->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status?->value ?? (string) $user->status,
                'roles' => $user->roles->pluck('name')->values(),
                'emailVerifiedAt' => $user->email_verified_at?->format('d M Y H:i'),
                'createdAt' => $user->created_at?->format('d M Y'),
            ]),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'role' => $role,
            ],
            'statusOptions' => array_map(fn (UserStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], UserStatus::cases()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function clients(array $filters): array
    {
        $query = Client::query()
            ->select(['id', 'user_id', 'name', 'slug', 'type', 'status', 'website', 'require_internal_approval', 'created_at'])
            ->with('owner:id,name,email')
            ->withCount(['employees', 'appointments'])
            ->latest('created_at');

        if (($filters['search'] ?? null) !== null) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhereHas('owner', fn (Builder $owner) => $owner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")));
        }

        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        return [
            'clients' => $query->paginate(15)->withQueryString()->through(fn (Client $client): array => [
                'id' => $client->id,
                'name' => $client->name,
                'slug' => $client->slug,
                'type' => $client->type?->value ?? (string) $client->type,
                'status' => $client->status?->value ?? (string) $client->status,
                'website' => $client->website,
                'ownerName' => $client->owner?->name,
                'ownerEmail' => $client->owner?->email,
                'employeesCount' => $client->employees_count,
                'appointmentsCount' => $client->appointments_count,
                'requiresApproval' => (bool) $client->require_internal_approval,
                'createdAt' => $client->created_at?->format('d M Y'),
            ]),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function skills(array $filters): array
    {
        $query = Skill::query()
            ->select(['id', 'sub_category_id', 'name', 'slug', 'description', 'is_active', 'created_at'])
            ->with('subCategory:id,category_id,name')
            ->withCount(['experts', 'appointments'])
            ->orderBy('name');

        if (($filters['search'] ?? null) !== null) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%"));
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->where('is_active', true);
        }

        if (($filters['status'] ?? null) === 'inactive') {
            $query->where('is_active', false);
        }

        return [
            'skills' => $query->paginate(15)->withQueryString()->through(fn (Skill $skill): array => [
                'id' => $skill->id,
                'name' => $skill->name,
                'slug' => $skill->slug,
                'description' => $skill->description,
                'subCategoryName' => $skill->subCategory?->name,
                'isActive' => (bool) $skill->is_active,
                'expertsCount' => $skill->experts_count,
                'appointmentsCount' => $skill->appointments_count,
                'createdAt' => $skill->created_at?->format('d M Y'),
            ]),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function appointments(array $filters): array
    {
        $query = $this->appointmentBaseQuery()
            ->with('transaction:transactions.id,transactions.appointment_id,transactions.payment_status,transactions.amount')
            ->latest('created_at');

        $this->applyAppointmentFilters($query, $filters);

        return [
            'appointments' => $query->paginate(15)->withQueryString()->through(fn (Appointment $appointment): array => $this->appointmentRow($appointment)),
            'filters' => $this->normalizedAppointmentFilters($filters),
            'statusOptions' => array_map(fn (AppointmentStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], AppointmentStatus::cases()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function transactions(array $filters): array
    {
        $query = Transaction::query()
            ->select([
                'id',
                'appointment_id',
                'user_id',
                'expert_id',
                'amount',
                'platform_fee_amount',
                'expert_earning',
                'currency',
                'payment_method',
                'payment_status',
                'payment_gateway',
                'paid_at',
                'created_at',
            ])
            ->with([
                'user:id,name,email',
                'expert:id,user_id',
                'expert.user:id,name,email',
                'appointment:id,title,appointment_date,start_time,status',
            ])
            ->latest('created_at');

        if (($filters['status'] ?? null) !== null) {
            $query->where('payment_status', $filters['status']);
        }

        if (($filters['from'] ?? null) !== null) {
            $query->whereDate('created_at', '>=', CarbonImmutable::parse((string) $filters['from'])->toDateString());
        }

        if (($filters['to'] ?? null) !== null) {
            $query->whereDate('created_at', '<=', CarbonImmutable::parse((string) $filters['to'])->toDateString());
        }

        if (($filters['search'] ?? null) !== null) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('id', (int) $search)
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")));
        }

        return [
            'transactions' => $query->paginate(15)->withQueryString()->through(fn (Transaction $transaction): array => [
                'id' => $transaction->id,
                'appointmentId' => $transaction->appointment_id,
                'appointmentTitle' => $transaction->appointment?->title,
                'userName' => $transaction->user?->name,
                'expertName' => $transaction->expert?->user?->name,
                'amount' => (float) $transaction->amount,
                'platformFeeAmount' => (float) $transaction->platform_fee_amount,
                'expertEarning' => (float) $transaction->expert_earning,
                'currency' => $transaction->currency,
                'paymentMethod' => $transaction->payment_method?->value,
                'paymentStatus' => $transaction->payment_status?->value,
                'paymentGateway' => $transaction->payment_gateway,
                'paidAt' => $transaction->paid_at?->format('d M Y H:i'),
                'createdAt' => $transaction->created_at?->format('d M Y H:i'),
            ]),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'status' => $filters['status'] ?? null,
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
            ],
            'statusOptions' => array_map(fn (PaymentStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], PaymentStatus::cases()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function consultationReport(array $filters): array
    {
        $query = $this->appointmentBaseQuery()
            ->with('transaction:transactions.id,transactions.appointment_id,transactions.payment_status,transactions.amount,transactions.platform_fee_amount,transactions.expert_earning')
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time');

        $this->applyAppointmentFilters($query, $filters);

        // --- Summary via SQL aggregation (no row limit) ---
        $summaryBaseQuery = (clone $query)->getQuery();

        $totalConsultations = (clone $query)->count();
        $completedConsultations = (clone $query)->where('status', AppointmentStatus::Completed)->count();

        $paidAggregates = Appointment::query()
            ->fromSub($summaryBaseQuery, 'filtered_appointments')
            ->join('transactions', function ($join) {
                $join->on('transactions.appointment_id', '=', 'filtered_appointments.id')
                    ->where('transactions.payment_status', PaymentStatus::Paid->value);
            })
            ->selectRaw('COUNT(*) as paid_count')
            ->selectRaw('COALESCE(SUM(transactions.amount), 0) as gross_revenue')
            ->selectRaw('COALESCE(SUM(transactions.platform_fee_amount), 0) as net_platform_fee')
            ->selectRaw('COALESCE(SUM(transactions.expert_earning), 0) as expert_earnings')
            ->first();

        // --- Trend data via SQL aggregation ---
        $hasFrom = $this->isValidDate($filters['from'] ?? null);
        $hasTo = $this->isValidDate($filters['to'] ?? null);

        $diffInDays = 30;
        $rangeStart = now()->subDays(30)->startOfDay();
        $rangeEnd = now()->endOfDay();

        if ($hasFrom && $hasTo) {
            $rangeStart = CarbonImmutable::parse($filters['from']);
            $rangeEnd = CarbonImmutable::parse($filters['to']);
            $diffInDays = (int) $rangeStart->diffInDays($rangeEnd);
        } elseif ($hasFrom) {
            $rangeStart = CarbonImmutable::parse($filters['from']);
            $rangeEnd = now();
            $diffInDays = (int) $rangeStart->diffInDays($rangeEnd);
        } elseif ($hasTo) {
            $rangeEnd = CarbonImmutable::parse($filters['to']);
            $rangeStart = $rangeEnd->subDays(30);
        }

        $useMonthly = $diffInDays > 60;
        $displayFormat = $useMonthly ? 'M Y' : 'd M';

        $trendRawQuery = Appointment::query()
            ->fromSub($summaryBaseQuery, 'filtered_appointments')
            ->join('transactions', function ($join) {
                $join->on('transactions.appointment_id', '=', 'filtered_appointments.id')
                    ->where('transactions.payment_status', PaymentStatus::Paid->value);
            });

        if ($useMonthly) {
            $trendRawQuery->selectRaw("strftime('%Y-%m', filtered_appointments.appointment_date) as period_key")
                ->selectRaw('COALESCE(SUM(transactions.amount), 0) as gross')
                ->selectRaw('COALESCE(SUM(transactions.platform_fee_amount), 0) as fee')
                ->selectRaw('COALESCE(SUM(transactions.expert_earning), 0) as earning')
                ->selectRaw('COUNT(*) as tx_count')
                ->groupByRaw("strftime('%Y-%m', filtered_appointments.appointment_date)")
                ->orderByRaw("strftime('%Y-%m', filtered_appointments.appointment_date)");
        } else {
            $trendRawQuery->selectRaw('filtered_appointments.appointment_date as period_key')
                ->selectRaw('COALESCE(SUM(transactions.amount), 0) as gross')
                ->selectRaw('COALESCE(SUM(transactions.platform_fee_amount), 0) as fee')
                ->selectRaw('COALESCE(SUM(transactions.expert_earning), 0) as earning')
                ->selectRaw('COUNT(*) as tx_count')
                ->groupBy('filtered_appointments.appointment_date')
                ->orderBy('filtered_appointments.appointment_date');
        }

        $trendRows = $trendRawQuery->get()->keyBy('period_key');

        // Fill date gaps to produce a continuous time-series
        $trendData = [];
        $cursor = $rangeStart->copy()->startOfDay();
        $endBoundary = $rangeEnd->copy()->startOfDay();

        if ($useMonthly) {
            $cursor = $cursor->startOfMonth();
            $endBoundary = $endBoundary->startOfMonth();
            while ($cursor->lte($endBoundary)) {
                $key = $cursor->format('Y-m');
                $row = $trendRows->get($key);
                $trendData[] = [
                    'label' => $cursor->format($displayFormat),
                    'gross' => (float) ($row?->gross ?? 0),
                    'fee' => (float) ($row?->fee ?? 0),
                    'earning' => (float) ($row?->earning ?? 0),
                    'count' => (int) ($row?->tx_count ?? 0),
                ];
                $cursor = $cursor->addMonth();
            }
        } else {
            while ($cursor->lte($endBoundary)) {
                $key = $cursor->format('Y-m-d');
                $row = $trendRows->get($key);
                $trendData[] = [
                    'label' => $cursor->format($displayFormat),
                    'gross' => (float) ($row?->gross ?? 0),
                    'fee' => (float) ($row?->fee ?? 0),
                    'earning' => (float) ($row?->earning ?? 0),
                    'count' => (int) ($row?->tx_count ?? 0),
                ];
                $cursor = $cursor->addDay();
            }
        }

        // --- Top skills via SQL aggregation ---
        $topSkills = Appointment::query()
            ->fromSub($summaryBaseQuery, 'filtered_appointments')
            ->join('skills', 'skills.id', '=', 'filtered_appointments.skill_id')
            ->leftJoin('transactions', function ($join) {
                $join->on('transactions.appointment_id', '=', 'filtered_appointments.id')
                    ->where('transactions.payment_status', PaymentStatus::Paid->value);
            })
            ->selectRaw('skills.name as skill_name')
            ->selectRaw('COUNT(DISTINCT filtered_appointments.id) as consultation_count')
            ->selectRaw('COALESCE(SUM(transactions.amount), 0) as revenue')
            ->groupBy('skills.id', 'skills.name')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->skill_name,
                'count' => (int) $row->consultation_count,
                'revenue' => (float) $row->revenue,
            ])
            ->all();

        return [
            'appointments' => $query->paginate(20)->withQueryString()->through(fn (Appointment $appointment): array => $this->appointmentRow($appointment)),
            'summary' => [
                'totalConsultations' => $totalConsultations,
                'completedConsultations' => $completedConsultations,
                'paidTransactions' => (int) ($paidAggregates?->paid_count ?? 0),
                'grossRevenue' => (float) ($paidAggregates?->gross_revenue ?? 0),
                'netPlatformFee' => (float) ($paidAggregates?->net_platform_fee ?? 0),
                'expertEarnings' => (float) ($paidAggregates?->expert_earnings ?? 0),
            ],
            'trendData' => $trendData,
            'topSkills' => $topSkills,
            'filters' => $this->normalizedAppointmentFilters($filters),
            'statusOptions' => array_map(fn (AppointmentStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], AppointmentStatus::cases()),
        ];
    }

    public function exportPdf(array $filters): \Illuminate\Http\Response
    {
        $query = $this->appointmentBaseQuery()
            ->with('transaction:transactions.id,transactions.appointment_id,transactions.payment_status,transactions.amount,transactions.platform_fee_amount,transactions.expert_earning,transactions.payment_method')
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time');

        $this->applyAppointmentFilters($query, $filters);

        $summaryBaseQuery = (clone $query)->getQuery();

        $totalConsultations = (clone $query)->count();
        $completedConsultations = (clone $query)->where('status', AppointmentStatus::Completed)->count();

        $paidAggregates = Appointment::query()
            ->fromSub($summaryBaseQuery, 'fa')
            ->join('transactions', function ($join) {
                $join->on('transactions.appointment_id', '=', 'fa.id')
                    ->where('transactions.payment_status', PaymentStatus::Paid->value);
            })
            ->selectRaw('COUNT(*) as paid_count')
            ->selectRaw('COALESCE(SUM(transactions.amount), 0) as gross_revenue')
            ->selectRaw('COALESCE(SUM(transactions.platform_fee_amount), 0) as net_platform_fee')
            ->selectRaw('COALESCE(SUM(transactions.expert_earning), 0) as expert_earnings')
            ->first();

        $appointments = $query->get();

        $summary = [
            'totalConsultations' => $totalConsultations,
            'completedConsultations' => $completedConsultations,
            'paidTransactions' => (int) ($paidAggregates?->paid_count ?? 0),
            'grossRevenue' => (float) ($paidAggregates?->gross_revenue ?? 0),
            'netPlatformFee' => (float) ($paidAggregates?->net_platform_fee ?? 0),
            'expertEarnings' => (float) ($paidAggregates?->expert_earnings ?? 0),
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.reports.consultations-pdf', [
            'appointments' => $appointments,
            'summary' => $summary,
            'filters' => $filters,
            'dateExported' => now()->format('d M Y H:i'),
        ]);

        $pdf->setPaper('a4', 'landscape');

        $filename = 'laporan-konsultasi-' . now()->format('Y-m-d') . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function exportCsv(array $filters): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $query = $this->appointmentBaseQuery()
            ->with('transaction:transactions.id,transactions.appointment_id,transactions.payment_status,transactions.amount,transactions.platform_fee_amount,transactions.expert_earning,transactions.payment_method')
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time');

        $this->applyAppointmentFilters($query, $filters);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-konsultasi-' . now()->format('Y-m-d') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return new \Symfony\Component\HttpFoundation\StreamedResponse(function () use ($query, $filters) {
            $handle = fopen('php://output', 'w');

            // BOM for Excel UTF-8 compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Metadata header rows
            fputcsv($handle, ['KONEKTO - LAPORAN KONSULTASI']);
            fputcsv($handle, ['Tanggal Ekspor', now()->format('d M Y H:i')]);
            fputcsv($handle, ['Periode', ($filters['from'] ?? 'Awal') . ' s/d ' . ($filters['to'] ?? 'Hari Ini')]);
            fputcsv($handle, ['Status Filter', $filters['status'] ?? 'Semua']);
            fputcsv($handle, []); // blank separator row

            // Column headers
            fputcsv($handle, [
                'No',
                'Kode Booking',
                'Skill / Judul',
                'Nama Klien',
                'Email Klien',
                'Nama Konsultan',
                'Tanggal',
                'Jam Mulai',
                'Jam Selesai',
                'Durasi (Menit)',
                'Status Konsultasi',
                'Harga (IDR)',
                'Status Pembayaran',
                'Platform Fee (IDR)',
                'Expert Earning (IDR)',
                'Metode Bayar',
            ]);

            $rowNumber = 0;
            $query->chunk(100, function ($appointments) use ($handle, &$rowNumber) {
                foreach ($appointments as $appointment) {
                    $rowNumber++;
                    fputcsv($handle, [
                        $rowNumber,
                        $appointment->bookingCode(),
                        $appointment->skill?->name ?? $appointment->title ?? '-',
                        $appointment->user?->name ?? '-',
                        $appointment->user?->email ?? '-',
                        $appointment->expert?->user?->name ?? '-',
                        $appointment->appointment_date?->format('d M Y') ?? '-',
                        $appointment->start_time ?? '-',
                        $appointment->end_time ?? '-',
                        $appointment->duration_minutes ?? 0,
                        $appointment->status?->label() ?? '-',
                        (float) $appointment->price,
                        $appointment->transaction?->payment_status?->label() ?? '-',
                        (float) ($appointment->transaction?->platform_fee_amount ?? 0),
                        (float) ($appointment->transaction?->expert_earning ?? 0),
                        $appointment->transaction?->payment_method?->value ?? '-',
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    public function exportXlsx(array $filters): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $query = $this->appointmentBaseQuery()
            ->with('transaction:transactions.id,transactions.appointment_id,transactions.payment_status,transactions.amount,transactions.platform_fee_amount,transactions.expert_earning,transactions.payment_method')
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time');

        $this->applyAppointmentFilters($query, $filters);

        // Compute summary aggregates for the XLSX summary section
        $summaryBaseQuery = (clone $query)->getQuery();

        $totalConsultations = (clone $query)->count();
        $completedConsultations = (clone $query)->where('status', AppointmentStatus::Completed)->count();

        $paidAggregates = Appointment::query()
            ->fromSub($summaryBaseQuery, 'fa')
            ->join('transactions', function ($join) {
                $join->on('transactions.appointment_id', '=', 'fa.id')
                    ->where('transactions.payment_status', PaymentStatus::Paid->value);
            })
            ->selectRaw('COUNT(*) as paid_count')
            ->selectRaw('COALESCE(SUM(transactions.amount), 0) as gross_revenue')
            ->selectRaw('COALESCE(SUM(transactions.platform_fee_amount), 0) as net_platform_fee')
            ->selectRaw('COALESCE(SUM(transactions.expert_earning), 0) as expert_earnings')
            ->first();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Konsultasi');

        // ── Color constants ──
        $brandPrimary = '1A56DB';
        $brandDark = '1E293B';
        $headerBg = 'F1F5F9';
        $borderColor = 'CBD5E1';
        $currencyFormat = '#,##0';
        $altRowBg = 'F8FAFC';
        $summaryLabelBg = 'EFF6FF';

        // ── Title section (rows 1-2) ──
        $sheet->mergeCells('A1:P1');
        $sheet->setCellValue('A1', 'KONEKTO - LAPORAN KONSULTASI');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $brandPrimary]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(36);

        $sheet->mergeCells('A2:P2');
        $sheet->setCellValue('A2', 'Tanggal Ekspor: ' . now()->format('d M Y H:i') . '  |  Periode: ' . ($filters['from'] ?? 'Awal') . ' s/d ' . ($filters['to'] ?? 'Hari Ini') . '  |  Status: ' . ($filters['status'] ?? 'Semua'));
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => 'FFFFFF'], 'italic' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $brandDark]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        // ── Summary cards (rows 4-5) ──
        $summaryLabels = ['Total Konsultasi', 'Selesai', 'Transaksi Paid', 'Gross Revenue (IDR)', 'Platform Fee (IDR)', 'Expert Earnings (IDR)'];
        $summaryValues = [
            $totalConsultations,
            $completedConsultations,
            (int) ($paidAggregates?->paid_count ?? 0),
            (float) ($paidAggregates?->gross_revenue ?? 0),
            (float) ($paidAggregates?->net_platform_fee ?? 0),
            (float) ($paidAggregates?->expert_earnings ?? 0),
        ];

        $summaryColumns = ['A', 'C', 'E', 'G', 'I', 'K'];
        $mergeEndCols = ['B', 'D', 'F', 'H', 'J', 'L'];

        foreach ($summaryLabels as $idx => $label) {
            $col = $summaryColumns[$idx];
            $endCol = $mergeEndCols[$idx];

            $sheet->mergeCells("{$col}4:{$endCol}4");
            $sheet->setCellValue("{$col}4", $label);
            $sheet->getStyle("{$col}4")->applyFromArray([
                'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '475569']],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $summaryLabelBg]],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => $borderColor]]],
            ]);

            $sheet->mergeCells("{$col}5:{$endCol}5");
            $sheet->setCellValue("{$col}5", $summaryValues[$idx]);
            $style5 = ['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => $brandDark]], 'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER], 'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => $borderColor]]]];
            $sheet->getStyle("{$col}5")->applyFromArray($style5);

            if ($idx >= 3) {
                $sheet->getStyle("{$col}5")->getNumberFormat()->setFormatCode($currencyFormat);
            }
        }
        $sheet->getRowDimension(4)->setRowHeight(22);
        $sheet->getRowDimension(5)->setRowHeight(28);

        // ── Data table header (row 7) ──
        $dataHeaders = [
            'No', 'Kode Booking', 'Skill / Judul', 'Nama Klien', 'Email Klien',
            'Nama Konsultan', 'Tanggal', 'Jam Mulai', 'Jam Selesai', 'Durasi (Menit)',
            'Status Konsultasi', 'Harga (IDR)', 'Status Pembayaran',
            'Platform Fee (IDR)', 'Expert Earning (IDR)', 'Metode Bayar',
        ];

        $dataStartRow = 7;
        $columns = range('A', 'P');

        foreach ($dataHeaders as $idx => $header) {
            $cell = $columns[$idx] . $dataStartRow;
            $sheet->setCellValue($cell, $header);
        }

        $headerRange = 'A' . $dataStartRow . ':P' . $dataStartRow;
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $brandPrimary]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => $borderColor]]],
        ]);
        $sheet->getRowDimension($dataStartRow)->setRowHeight(28);

        // ── Data rows ──
        $currentRow = $dataStartRow + 1;
        $rowNumber = 0;

        $query->chunk(100, function ($appointments) use ($sheet, &$currentRow, &$rowNumber, $columns, $currencyFormat, $altRowBg, $borderColor) {
            foreach ($appointments as $appointment) {
                $rowNumber++;
                $rowData = [
                    $rowNumber,
                    $appointment->bookingCode(),
                    $appointment->skill?->name ?? $appointment->title ?? '-',
                    $appointment->user?->name ?? '-',
                    $appointment->user?->email ?? '-',
                    $appointment->expert?->user?->name ?? '-',
                    $appointment->appointment_date?->format('d M Y') ?? '-',
                    $appointment->start_time ?? '-',
                    $appointment->end_time ?? '-',
                    $appointment->duration_minutes ?? 0,
                    $appointment->status?->label() ?? '-',
                    (float) $appointment->price,
                    $appointment->transaction?->payment_status?->label() ?? '-',
                    (float) ($appointment->transaction?->platform_fee_amount ?? 0),
                    (float) ($appointment->transaction?->expert_earning ?? 0),
                    $appointment->transaction?->payment_method?->value ?? '-',
                ];

                foreach ($rowData as $colIdx => $value) {
                    $sheet->setCellValue($columns[$colIdx] . $currentRow, $value);
                }

                // Apply currency format to monetary columns (L=Harga, N=Platform Fee, O=Expert Earning)
                foreach (['L', 'N', 'O'] as $moneyCol) {
                    $sheet->getStyle($moneyCol . $currentRow)->getNumberFormat()->setFormatCode($currencyFormat);
                }

                // Alternating row background
                if ($rowNumber % 2 === 0) {
                    $sheet->getStyle("A{$currentRow}:P{$currentRow}")->applyFromArray([
                        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $altRowBg]],
                    ]);
                }

                // Thin borders for all data cells
                $sheet->getStyle("A{$currentRow}:P{$currentRow}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => $borderColor]]],
                    'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
                ]);

                $currentRow++;
            }
        });

        // ── Auto-filter on the data table ──
        $lastDataRow = $currentRow - 1;
        if ($lastDataRow >= $dataStartRow) {
            $sheet->setAutoFilter("A{$dataStartRow}:P{$lastDataRow}");
        }

        // ── Freeze panes (freeze header row) ──
        $sheet->freezePane('A' . ($dataStartRow + 1));

        // ── Auto-size columns ──
        foreach ($columns as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // ── Print setup ──
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.5);
        $sheet->getPageMargins()->setBottom(0.5);
        $sheet->getPageMargins()->setLeft(0.4);
        $sheet->getPageMargins()->setRight(0.4);

        // ── Stream the response ──
        $filename = 'laporan-konsultasi-' . now()->format('Y-m-d') . '.xlsx';

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ];

        return new \Symfony\Component\HttpFoundation\StreamedResponse(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 200, $headers);
    }


    /**
     * @return array<string, mixed>
     */
    public function roleAccess(?string $selectedRoleName = null): array
    {
        $excludedRoles = ['client_owner', 'employee'];

        /** @var \Illuminate\Database\Eloquent\Collection<int, Role> $roles */
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->whereNotIn('name', $excludedRoles)
            ->orderBy('name')
            ->get();

        $selectedRoleName ??= $roles->first()?->name;

        /** @var Role|null $currentRole */
        $currentRole = $roles->firstWhere('name', $selectedRoleName);

        $allPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        return [
            'roles' => $roles->map(fn (Role $role): array => [
                'name' => $role->name,
                'permissionCount' => $role->permissions()->count(),
            ])->values()->all(),
            'selectedRole' => $currentRole !== null ? [
                'name' => $currentRole->name,
                'permissions' => $currentRole->permissions()->pluck('name')->sort()->values()->all(),
            ] : null,
            'permissionGroups' => $allPermissions
                ->groupBy(fn (Permission $permission): string => str($permission->name)->before('.')->headline()->toString())
                ->map(fn (Collection $permissions): array => $permissions
                    ->map(fn (Permission $permission): array => [
                        'name' => $permission->name,
                        'label' => str($permission->name)->after('.')->headline()->toString(),
                    ])
                    ->values()
                    ->all())
                ->all(),
        ];
    }

    /**
     * @return Collection<int, Permission>
     */
    public function delegableOperationsAdminPermissions(): Collection
    {
        $allowedNames = [
            'experts.view',
            'experts.verify',
            'appointments.view',
            'appointments.update',
            'transactions.view',
            'transactions.refund',
            'reports.view',
            'reports.print',
        ];

        return Permission::query()
            ->select(['id', 'name', 'guard_name'])
            ->where('guard_name', 'web')
            ->whereIn('name', $allowedNames)
            ->orderBy('name')
            ->get();
    }

    private function applyUserFilters(Builder $query, array $filters): void
    {
        if (($filters['search'] ?? null) === null) {
            return;
        }

        $search = trim((string) $filters['search']);
        $query->where(fn (Builder $builder) => $builder
            ->where('name', 'like', "%{$search}%")
            ->orWhere('email', 'like', "%{$search}%")
            ->orWhere('username', 'like', "%{$search}%"));
    }

    private function appointmentBaseQuery(): Builder
    {
        return Appointment::query()
            ->select([
                'id',
                'user_id',
                'expert_id',
                'skill_id',
                'title',
                'appointment_date',
                'start_time',
                'end_time',
                'duration_minutes',
                'status',
                'price',
                'currency',
                'created_at',
            ])
            ->with([
                'user:id,name,email',
                'expert:id,user_id',
                'expert.user:id,name,email',
                'skill:id,name',
            ]);
    }

    private function applyAppointmentFilters(Builder $query, array $filters): void
    {
        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        if ($this->isValidDate($filters['from'] ?? null)) {
            $query->whereDate('appointment_date', '>=', CarbonImmutable::parse((string) $filters['from'])->toDateString());
        }

        if ($this->isValidDate($filters['to'] ?? null)) {
            $query->whereDate('appointment_date', '<=', CarbonImmutable::parse((string) $filters['to'])->toDateString());
        }

        if (($filters['search'] ?? null) !== null) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
                ->orWhereHas('expert.user', fn (Builder $expertUser) => $expertUser
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")));
        }
    }

    private function isValidDate(mixed $value): bool
    {
        if ($value === null || !is_string($value) || trim($value) === '') {
            return false;
        }

        try {
            CarbonImmutable::parse($value);
            return true;
        } catch (\Exception) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function appointmentRow(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'bookingCode' => $appointment->bookingCode(),
            'title' => $appointment->title,
            'userName' => $appointment->user?->name,
            'userEmail' => $appointment->user?->email,
            'expertName' => $appointment->expert?->user?->name,
            'skillName' => $appointment->skill?->name,
            'appointmentDate' => $appointment->appointment_date?->format('d M Y'),
            'startTime' => $appointment->start_time,
            'endTime' => $appointment->end_time,
            'durationMinutes' => $appointment->duration_minutes,
            'status' => $appointment->status?->value,
            'statusLabel' => $appointment->status?->label(),
            'price' => (float) $appointment->price,
            'currency' => $appointment->currency,
            'paymentStatus' => $appointment->transaction?->payment_status?->value,
            'transactionAmount' => $appointment->transaction?->amount !== null ? (float) $appointment->transaction->amount : null,
            'createdAt' => $appointment->created_at?->format('d M Y H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizedAppointmentFilters(array $filters): array
    {
        return [
            'search' => $filters['search'] ?? null,
            'status' => $filters['status'] ?? null,
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
        ];
    }
}
