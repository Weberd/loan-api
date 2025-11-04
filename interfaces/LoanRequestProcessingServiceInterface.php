<?php

namespace app\interfaces;

interface LoanRequestProcessingServiceInterface
{
    public function processRequests(int $delay): void;
}