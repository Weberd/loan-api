<?php

namespace app\services;

use app\interfaces\LoanRequestServiceInterface;
use app\models\LoanRequest;
use InvalidArgumentException;
use Yii;
use yii\db\Exception;

class LoanRequestService implements LoanRequestServiceInterface
{
    public static function getPendingRequests(): array
    {
        return LoanRequest::find()
            ->where(['status' => LoanRequest::STATUS_PENDING])
            ->orderBy(['id' => SORT_ASC])
            ->all();
    }

    /**
     * Создание новой заявки на займ
     *
     * @throws InvalidArgumentException
     * @throws Exception
     */
    public function create(array $data): int
    {
        $loanRequest = new LoanRequest();

        $loanRequest->user_id = $data['user_id'] ?? null;
        $loanRequest->amount = $data['amount'] ?? null;
        $loanRequest->term = $data['term'] ?? null;

        if (!$loanRequest->validate()) {
            // Логируем ошибки валидации для отладки
            Yii::error('Loan request validation failed: ' . json_encode($loanRequest->errors));
            throw new InvalidArgumentException(json_encode($loanRequest->errors));
        }

        $loanRequest->save();
        return $loanRequest->id;
    }
}