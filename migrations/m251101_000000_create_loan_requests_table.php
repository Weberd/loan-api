<?php

use yii\db\Migration;

/**
 * Миграция для создания таблицы loan_requests
 */
class m251101_000000_create_loan_requests_table extends Migration
{
    /**
     * @inheritdoc
     */
    public function safeUp()
    {
        // Создаем таблицу loan_requests
        $this->createTable('loan_requests', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'amount' => $this->integer()->notNull(),
            'term' => $this->integer()->notNull(),
            'status' => $this->string(20)->notNull()->defaultValue('pending'),
            'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
        ]);

        // Создаем индексы для оптимизации запросов
        $this->createIndex(
            'idx-loan_requests-status',
            'loan_requests',
            'status'
        );

        $this->createIndex(
            'idx-loan_requests-user_id',
            'loan_requests',
            'user_id'
        );

        $this->createIndex(
            'idx-loan_requests-user_id-status',
            'loan_requests',
            ['user_id', 'status']
        );

        // Добавляем комментарии к таблице и колонкам (для документации)
        $this->addCommentOnColumn('loan_requests', 'id', 'Primary key');
        $this->addCommentOnColumn('loan_requests', 'user_id', 'ID пользователя');
        $this->addCommentOnColumn('loan_requests', 'amount', 'Сумма займа');
        $this->addCommentOnColumn('loan_requests', 'term', 'Срок займа в днях');
        $this->addCommentOnColumn('loan_requests', 'status', 'Статус: pending, processing, approved, declined');
        $this->addCommentOnColumn('loan_requests', 'created_at', 'Дата создания');
        $this->addCommentOnColumn('loan_requests', 'updated_at', 'Дата обновления');
    }

    /**
     * @inheritdoc
     */
    public function safeDown()
    {
        // Удаляем индексы
        $this->dropIndex('idx-loan_requests-user_id-status', 'loan_requests');
        $this->dropIndex('idx-loan_requests-user_id', 'loan_requests');
        $this->dropIndex('idx-loan_requests-status', 'loan_requests');

        // Удаляем таблицу
        $this->dropTable('loan_requests');
    }
}