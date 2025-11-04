<?php

return [
    'definitions' => [
    ],

    'singletons' => [
        app\interfaces\LoanRequestServiceInterface::class => [
            'class' => app\services\LoanRequestService::class,
        ],
        app\interfaces\LoanRequestProcessingServiceInterface::class => [
            'class' => app\services\LoanRequestProcessingService::class,
        ],
    ],
];