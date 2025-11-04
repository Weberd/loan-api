<?php

namespace app\interfaces;

interface LoanRequestServiceInterface
{
    public static function getPendingRequests(): array;
    public function create(array $data): ?int;
}