<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * Модель заявки на займ
 *
 * @property int $id
 * @property int $user_id
 * @property int $amount
 * @property int $term
 * @property string $status
 * @property string $created_at
 * @property string $updated_at
 */
class LoanRequest extends ActiveRecord
{
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_APPROVED = 'approved';
    const STATUS_DECLINED = 'declined';

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'loan_requests';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => new Expression('NOW()'),
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['user_id', 'amount', 'term'], 'required'],
            [['user_id', 'amount', 'term'], 'integer'],
            [['user_id'], 'integer', 'min' => 1],
            [['amount'], 'integer', 'min' => 1],
            [['term'], 'integer', 'min' => 1],
            [['status'], 'string', 'max' => 20],
            [['status'], 'default', 'value' => self::STATUS_PENDING],
            [['status'], 'in', 'range' => [
                self::STATUS_PENDING,
                self::STATUS_PROCESSING,
                self::STATUS_APPROVED,
                self::STATUS_DECLINED
            ]],
            ['user_id', 'validateNoApprovedRequests'],
        ];
    }

    /**
     * Валидатор: проверяет, что у пользователя нет одобренных заявок
     *
     * @param string $attribute
     * @param array $params
     */
    public function validateNoApprovedRequests($attribute, $params)
    {
        if ($this->hasErrors()) {
            return;
        }

        $approvedRequest = self::find()
            ->where(['user_id' => $this->user_id, 'status' => self::STATUS_APPROVED])
            ->exists();

        if ($approvedRequest) {
            $this->addError($attribute, 'User already has an approved loan request.');
        }
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'amount' => 'Amount',
            'term' => 'Term',
            'status' => 'Status',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Получить все необработанные заявки для обработки
     *
     * @return LoanRequest[]
     */
    public static function getPendingRequests()
    {
        return self::find()
            ->where(['status' => self::STATUS_PENDING])
            ->orderBy(['id' => SORT_ASC])
            ->all();
    }

    /**
     * Попытка захватить заявку для обработки (с блокировкой)
     * Использует SELECT FOR UPDATE SKIP LOCKED для параллельной обработки
     *
     * @param int $requestId
     * @return LoanRequest|null
     */
    public static function lockRequestForProcessing($requestId)
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            // Захватываем заявку с блокировкой, пропуская уже заблокированные строки
            $request = self::find()
                ->where(['id' => $requestId, 'status' => self::STATUS_PENDING])
                ->createCommand()
                ->setSql('SELECT * FROM loan_requests WHERE id = :id AND status = :status FOR UPDATE SKIP LOCKED')
                ->bindValue(':id', $requestId)
                ->bindValue(':status', self::STATUS_PENDING)
                ->queryOne();

            if (!$request) {
                $transaction->rollBack();
                return null;
            }

            // Обновляем статус на "processing"
            $model = self::findOne($requestId);
            if ($model) {
                $model->status = self::STATUS_PROCESSING;
                $model->save(false);
                $transaction->commit();
                return $model;
            }

            $transaction->rollBack();
            return null;
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error("Error locking request {$requestId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Обработка заявки с рандомным решением
     *
     * @param int $delay Задержка в секундах
     * @return bool
     */
    public function processRequest($delay)
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            // Вероятность одобрения 10%
            $isApproved = (mt_rand(1, 100) <= 10);

            // Эмулируем продолжительное время обработки
            sleep($delay);

            if ($isApproved) {
                // Проверяем, нет ли уже одобренной заявки у этого пользователя
                $existingApproved = self::find()
                    ->where([
                        'user_id' => $this->user_id,
                        'status' => self::STATUS_APPROVED
                    ])
                    ->andWhere(['!=', 'id', $this->id])
                    ->exists();

                if ($existingApproved) {
                    // Если у пользователя уже есть одобренная заявка, отклоняем текущую
                    $this->status = self::STATUS_DECLINED;
                } else {
                    $this->status = self::STATUS_APPROVED;
                }
            } else {
                $this->status = self::STATUS_DECLINED;
            }

            $result = $this->save(false);
            $transaction->commit();

            return $result;
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error("Error processing request {$this->id}: " . $e->getMessage());
            return false;
        }
    }
}