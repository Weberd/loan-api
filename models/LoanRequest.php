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
    public function rules(): array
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
}