<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\LoanRequest;

/**
 * Контроллер для обработки заявок на займ
 */
class RequestsController extends Controller
{
    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        // Отключаем CSRF валидацию для API
        $this->enableCsrfValidation = false;
        Yii::$app->response->format = Response::FORMAT_JSON;

        return parent::beforeAction($action);
    }

    /**
     * Создание новой заявки на займ
     *
     * POST /requests
     *
     * Ожидаемый формат запроса:
     * {
     *   "user_id": 1,
     *   "amount": 3000,
     *   "term": 30
     * }
     *
     * @return array
     */
    public function actionCreate()
    {
        // Проверяем метод запроса
        if (!Yii::$app->request->isPost) {
            Yii::$app->response->statusCode = 405;
            return ['result' => false];
        }

        $model = new LoanRequest();

        // Загружаем данные из JSON body
        $data = Yii::$app->request->bodyParams;

        // Загружаем атрибуты напрямую
        $model->user_id = $data['user_id'] ?? null;
        $model->amount = $data['amount'] ?? null;
        $model->term = $data['term'] ?? null;

        // Валидируем и сохраняем
        if ($model->validate() && $model->save()) {
            Yii::$app->response->statusCode = 201;
            return [
                'result' => true,
                'id' => $model->id,
            ];
        }

        // Возвращаем ошибку валидации
        Yii::$app->response->statusCode = 400;

        // Логируем ошибки для отладки
        Yii::error('Loan request validation failed: ' . json_encode($model->errors));

        return ['result' => false];
    }
}