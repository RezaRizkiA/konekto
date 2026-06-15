<?php

declare(strict_types=1);

namespace App\Support;

final class AppointmentWorkflowStatus
{
    /**
     * @return list<string>
     */
    public static function activeRequestStatuses(): array
    {
        return [
            'open',
            'in_review',
            'pending_counterparty',
            'pending_expert',
            'pending_user',
            'processing_gateway',
            'failed_gateway',
        ];
    }

    public static function label(?string $status): string
    {
        return match ($status) {
            'approved' => 'Disetujui',
            'cancelled' => 'Dibatalkan',
            'closed' => 'Ditutup',
            'declined' => 'Ditolak',
            'expired' => 'Kedaluwarsa',
            'failed' => 'Gagal',
            'failed_gateway' => 'Refund gagal di payment gateway',
            'in_review' => 'Sedang ditinjau',
            'open' => 'Menunggu review',
            'pending_counterparty' => 'Menunggu persetujuan',
            'pending_expert' => 'Menunggu persetujuan expert',
            'pending_user' => 'Menunggu persetujuan user',
            'processing_gateway' => 'Diproses payment gateway',
            'partial_refunded' => 'Refund sebagian selesai',
            'refunded' => 'Refund selesai',
            'resolved' => 'Selesai',
            default => $status ? str($status)->replace(['_', '-'], ' ')->title()->toString() : 'Status belum tersedia',
        };
    }

    public static function supportCategoryLabel(?string $category): string
    {
        return match ($category) {
            'expert_response' => 'Expert belum merespons',
            'meeting_access' => 'Akses meeting',
            'payment' => 'Pembayaran',
            'technical_issue' => 'Kendala teknis',
            'refund' => 'Refund',
            'reschedule' => 'Reschedule',
            'other' => 'Lainnya',
            default => $category ? str($category)->replace(['_', '-'], ' ')->title()->toString() : 'Support',
        };
    }

    public static function waitingOnLabel(?string $waitingOn): ?string
    {
        return match ($waitingOn) {
            'admin' => 'Menunggu support/admin',
            'expert' => 'Menunggu expert',
            'user' => 'Menunggu user',
            default => null,
        };
    }
}
