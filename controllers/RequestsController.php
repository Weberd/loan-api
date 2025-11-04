<?php

namespace app\controllers;

use app\interfaces\LoanRequestServiceInterface;
use Exception;
use InvalidArgumentException;
use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\LoanRequest;

/**
 * Контроллер для обработки заявок на займ
 */
class RequestsController extends Controller
{
    public function __construct($id, $module, private LoanRequestServiceInterface $loanRequestService, $config = [])
    {
        parent::__construct($id, $module, $config);
    }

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
     */
    public function actionCreate(): array
    {
        // Проверяем метод запроса
        if (!Yii::$app->request->isPost) {
            Yii::$app->response->statusCode = 405;
            return ['result' => false];
        }

        // Загружаем данные из JSON body
        $data = Yii::$app->request->bodyParams;

        try {
            $id = $this->loanRequestService->create($data);

            Yii::$app->response->statusCode = 201;
            return [
                'result' => true,
                'id' => $id,
            ];
        } catch (InvalidArgumentException $e) {
            Yii::$app->response->statusCode = 400;
            return ['result' => false];
        } catch (Exception $e) {
            Yii::$app->response->statusCode = 500;
            Yii::error('Error creating loan request: ' . $e->getMessage());
            return ['result' => false];
        }
    }
}