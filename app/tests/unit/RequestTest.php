<?php

namespace app\tests\unit;

use app\models\Request as RequestModel;
use PHPUnit\Framework\TestCase;

class RequestTest extends TestCase
{
    public function testRequiredFields()
    {
        $model = new RequestModel();
        $this->assertFalse($model->validate());

        $errors = $model->getErrors();
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('message', $errors);
    }

    public function testValidEmail()
    {
        $model = new RequestModel([
            'name' => 'Test',
            'email' => 'invalid-email',
            'message' => 'Hello',
        ]);

        $this->assertFalse($model->validate(['email']));
        $this->assertArrayHasKey('email', $model->getErrors());

        $model->email = 'valid@example.com';
        $this->assertTrue($model->validate(['email']));
    }

    public function testCommentRequiredWhenResolved()
    {
        $model = new RequestModel([
            'name' => 'Test',
            'email' => 'test@example.com',
            'message' => 'Hello',
            'status' => RequestModel::STATUS_RESOLVED,
        ]);

        $this->assertFalse($model->validate());
        $this->assertArrayHasKey('comment', $model->getErrors());

        $model->comment = 'Fixed';
        $this->assertTrue($model->validate());
    }

    public function testActiveStatusDoesNotRequireComment()
    {
        $model = new RequestModel([
            'name' => 'Test',
            'email' => 'test@example.com',
            'message' => 'Hello',
            'status' => RequestModel::STATUS_ACTIVE,
            'comment' => null,
        ]);

        $this->assertTrue($model->validate());
    }

    public function testCreatedAtIsSet()
    {
        $model = new RequestModel([
            'name' => 'Test',
            'email' => 'test@example.com',
            'message' => 'Hello',
            'status' => RequestModel::STATUS_ACTIVE,
        ]);

        $model->save(false); // Пропускаем валидацию
        $this->assertNotNull($model->created_at);
    }
}