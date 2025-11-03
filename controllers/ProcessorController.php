<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\LoanRequest;

/**
 * Контроллер для обработки заявок на займ
 */
class ProcessorController extends Controller
{
    /**
     * @inheritdoc
     */
    public function beforeAction($action): bool
    {
        // Отключаем CSRF валидацию для API
        $this->enableCsrfValidation = false;
        Yii::$app->response->format = Response::FORMAT_JSON;

        return parent::beforeAction($action);
    }

    /**
     * Запуск обработки заявок
     *
     * GET /processor?delay=5
     *
     * Обрабатывает все необработанные заявки.
     * Использует блокировки для корректной параллельной обработки.
     *
     * @return array
     */
    public function actionProcess(): array
    {
        // Проверяем метод запроса
        if (!Yii::$app->request->isGet) {
            Yii::$app->response->statusCode = 405;
            return ['result' => false];
        }

        $delay = Yii::$app->request->get('delay', 0);

        if (!is_numeric($delay) || $delay < 0) {
            Yii::$app->response->statusCode = 400;
            return ['result' => false];
        }

        $delay = (int)$delay;

        $pendingRequests = LoanRequest::getPendingRequests();

        if (empty($pendingRequests)) {
            Yii::$app->response->statusCode = 200;
            return ['result' => true];
        }

        foreach ($pendingRequests as $request) {
            // Пытаемся захватить заявку для обработки
            $lockedRequest = LoanRequest::lockRequestForProcessing($request->id);

            // Если заявка уже обрабатывается другим процессом, пропускаем её
            if ($lockedRequest === null) {
                continue;
            }

            // Обрабатываем заявку
            $lockedRequest->processRequest($delay);
        }

        Yii::$app->response->statusCode = 200;
        return ['result' => true];
    }
}