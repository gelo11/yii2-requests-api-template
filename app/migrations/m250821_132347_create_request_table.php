<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%request}}`.
 */
class m250821_132347_create_request_table extends Migration
{
    public function up(): void
    {
        $this->createTable('request', [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'email' => $this->string()->notNull(),
            'status' => $this->smallInteger()->defaultValue(0)->notNull(),
            'message' => $this->text()->notNull(),
            'comment' => $this->text(),
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->null(),
        ]);

        $this->createIndex('idx-request-status', 'request', 'status');
        $this->createIndex('idx-request-created_at', 'request', 'created_at');
    }

    public function down(): void
    {
        $this->dropTable('request');
    }
}
