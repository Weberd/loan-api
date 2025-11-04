<?php

namespace app\controllers;

use app\interfaces\LoanRequestProcessingServiceInterface;
use Yii;
use yii\web\Controller;
use yii\web\Response;

/**
 * Контроллер для обработки заявок на займ
 */
class ProcessorController extends Controller
{
    // Задержка в секундах по умолчанию, когда параметр delay не указан
    private const DEFAULT_DELAY = 0;

    public function __construct($id, $module, private LoanRequestProcessingServiceInterface $loanRequestProcessingService, $config = [])
    {
        parent::__construct($id, $module, $config);
    }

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
     */
    public function actionProcess(): array
    {
        // Проверяем метод запроса
        if (!Yii::$app->request->isGet) {
            Yii::$app->response->statusCode = 405;
            return ['result' => false];
        }

        $delay = Yii::$app->request->get('delay', self::DEFAULT_DELAY);

        if (!is_numeric($delay) || $delay < 0) {
            Yii::$app->response->statusCode = 400;
            return ['result' => false];
        }

        $this->loanRequestProcessingService->processRequests((int)$delay);

        Yii::$app->response->statusCode = 200;
        return ['result' => true];
    }
}