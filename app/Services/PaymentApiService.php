<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PaymentApiService
{
    /**
     * Get payment history with filtering and pagination.
     *
     * @param array $filters
     * @return LengthAwarePaginator
     */
    public function getPaymentHistory(array $filters): LengthAwarePaginator;
}
