<?php

namespace app\services;

use app\interfaces\LoanRequestProcessingServiceInterface;
use app\models\LoanRequest;
use Exception;
use Yii;

class LoanRequestProcessingService implements LoanRequestProcessingServiceInterface
{
    // Вероятность одобрения процентах
    private const APPROVEMENT_CHANCE = 10;

    public function __construct(private LoanRequestService $loanRequestService)
    {
    }

    public function processRequests(int $delay): void
    {
        $pendingRequests = $this->loanRequestService->getPendingRequests();

        foreach ($pendingRequests as $request) {
            // Пытаемся захватить заявку для обработки
            $lockedRequest = $this->lockRequestForProcessing($request->id);

            // Если заявка уже обрабатывается другим процессом, пропускаем её
            if ($lockedRequest === null) {
                continue;
            }

            // Обрабатываем заявку
            $this->processRequest($lockedRequest, $delay);
        }
    }

    /**
     * Попытка захватить заявку для обработки (с блокировкой)
     * Использует SELECT FOR UPDATE SKIP LOCKED для параллельной обработки
     */
    private function lockRequestForProcessing(int $requestId): ?LoanRequest
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            // Захватываем заявку с блокировкой, пропуская уже заблокированные строки
            $request = LoanRequest::find()
                ->where(['id' => $requestId, 'status' => LoanRequest::STATUS_PENDING])
                ->createCommand()
                ->setSql('SELECT * FROM loan_requests WHERE id = :id AND status = :status FOR UPDATE SKIP LOCKED')
                ->bindValue(':id', $requestId)
                ->bindValue(':status', LoanRequest::STATUS_PENDING)
                ->queryOne();

            if (!$request) {
                $transaction->rollBack();
                return null;
            }

            // Обновляем статус на "processing"
            $model = LoanRequest::findOne($requestId);

            if ($model) {
                $model->status = LoanRequest::STATUS_PROCESSING;
                $model->save(false);
                $transaction->commit();
                return $model;
            }

            $transaction->rollBack();
            return null;
        } catch (Exception $e) {
            $transaction->rollBack();
            Yii::error("Error locking request {$requestId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Обработка заявки с рандомным решением
     */
    private function processRequest(LoanRequest $loanRequest, int $delay): void
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $isApproved = (mt_rand(1, 100) <= self::APPROVEMENT_CHANCE);

            // Эмулируем продолжительное время обработки
            sleep($delay);

            if ($isApproved) {
                // Проверяем, нет ли уже одобренной заявки у этого пользователя
                $existingApproved = LoanRequest::find()
                    ->where([
                        'user_id' => $loanRequest->user_id,
                        'status' => LoanRequest::STATUS_APPROVED
                    ])
                    ->andWhere(['!=', 'id', $loanRequest->id])
                    ->exists();

                if ($existingApproved) {
                    // Если у пользователя уже есть одобренная заявка, отклоняем текущую
                    $loanRequest->status = LoanRequest::STATUS_DECLINED;
                } else {
                    $loanRequest->status = LoanRequest::STATUS_APPROVED;
                }
            } else {
                $loanRequest->status = LoanRequest::STATUS_DECLINED;
            }

            $loanRequest->save(false);
            $transaction->commit();
        } catch (Exception $e) {
            $transaction->rollBack();
            Yii::error("Error processing request {$loanRequest->id}: " . $e->getMessage());
        }
    }
}