<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case CreditCard = 'credit_card';
    case BankTransfer = 'bank_transfer';
    case EWallet = 'ewallet';
    case QRIS = 'qris';
    case Balance = 'balance';

    public function label(): string
    {
        return match ($this) {
            self::CreditCard => 'Kartu Kredit',
            self::BankTransfer => 'Transfer Bank',
            self::EWallet => 'E-Wallet',
            self::QRIS => 'QRIS',
            self::Balance => 'Saldo',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::CreditCard => 'credit-card',
            self::BankTransfer => 'building-library',
            self::EWallet => 'device-phone-mobile',
            self::QRIS => 'qr-code',
            self::Balance => 'wallet',
        };
    }
}
