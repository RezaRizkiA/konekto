<?php

declare(strict_types=1);

namespace App\Http\Controllers\OperationsAdmin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class TransactionController extends Controller
{
    /**
     * Display a listing of transactions for operations admin.
     */
    public function index(): Response
    {
        return Inertia::render('OperationsAdmin/Transactions/Index');
    }
}
