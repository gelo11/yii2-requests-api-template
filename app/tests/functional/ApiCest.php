<?php

namespace app\tests\functional;

use app\models\Request as RequestModel;
use yii\helpers\Json;

class ApiCest
{
    public function _before($I)
    {
        // Очистка БД
        RequestModel::deleteAll();
    }

    // POST /requests — создание заявки
    public function createRequest($I)
    {
        $I->sendPOST('/requests', [
            'name' => 'Иван',
            'email' => 'ivan@example.com',
            'message' => 'Проблема с формой'
        ]);

        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('success');
        $I->seeResponseContains('Иван');

        $I->seeInDatabase('request', [
            'name' => 'Иван',
            'email' => 'ivan@example.com',
            'status' => RequestModel::STATUS_ACTIVE,
        ]);
    }

    // POST /requests — ошибка при невалидных данных
    public function createRequestInvalid($I)
    {
        $I->sendPOST('/requests', [
            'name' => '',
            'email' => 'invalid',
            'message' => ''
        ]);

        $I->seeResponseCodeIs(422);
        $I->seeResponseContains('errors');
    }

    // GET /requests — получение списка
    public function listRequests($I)
    {
        $req1 = new RequestModel();
        $req1->name = 'User1';
        $req1->email = 'u1@example.com';
        $req1->message = 'Msg1';
        $req1->status = RequestModel::STATUS_ACTIVE;
        $req1->save(false);

        $req2 = new RequestModel();
        $req2->name = 'User2';
        $req2->email = 'u2@example.com';
        $req2->message = 'Msg2';
        $req2->status = RequestModel::STATUS_RESOLVED;
        $req2->comment = 'Done';
        $req2->save(false);

        $I->sendGET('/requests');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('User1');
        $I->seeResponseContains('User2');

        // Фильтр по статусу
        $I->sendGET('/requests', ['status' => RequestModel::STATUS_RESOLVED]);
        $I->seeResponseContains('User2');
        $I->dontSeeResponseContains('User1');
    }

    // PUT /requests/{id} — ответ на заявку
    public function resolveRequest($I)
    {
        $model = new RequestModel();
        $model->name = 'Alice';
        $model->email = 'alice@example.com';
        $model->message = 'Help me';
        $model->status = RequestModel::STATUS_ACTIVE;
        $model->save(false);

        $I->sendPUT("/requests/{$model->id}", [
            'status' => RequestModel::STATUS_RESOLVED,
            'comment' => 'Issue resolved.'
        ]);

        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('Resolved');

        $I->seeInDatabase('request', [
            'id' => $model->id,
            'status' => RequestModel::STATUS_RESOLVED,
            'comment' => 'Issue resolved.',
        ]);

        // Проверка, что updated_at обновился
        $updated = RequestModel::findOne($model->id);
        $this->assertNotNull($updated->updated_at);
    }

    // PUT /requests/{id} — ошибка без комментария
    public function resolveRequestWithoutComment($I)
    {
        $model = new RequestModel();
        $model->name = 'Bob';
        $model->email = 'bob@example.com';
        $model->message = 'Bug';
        $model->save(false);

        $I->sendPUT("/requests/{$model->id}", [
            'status' => RequestModel::STATUS_RESOLVED,
            'comment' => ''
        ]);

        $I->seeResponseCodeIs(422);
        $I->seeResponseContains('comment');
    }

    // Проверка отправки email
    public function emailIsSentOnResolve($I)
    {
        $model = new RequestModel();
        $model->name = 'Carol';
        $model->email = 'carol@example.com';
        $model->message = 'Question';
        $model->save(false);

        $I->sendPUT("/requests/{$model->id}", [
            'status' => RequestModel::STATUS_RESOLVED,
            'comment' => 'Answered'
        ]);

        $I->seeResponseCodeIs(200);

        // Проверяем, что файл письма создан (useFileTransport = true)
        $path = Yii::getAlias('@runtime/mail');
        $files = glob("$path/*.eml");
        $this->assertNotEmpty($files);

        $content = file_get_contents($files[0]);
        $this->assertStringContainsString('carol@example.com', $content);
        $this->assertStringContainsString('Answered', $content);
    }
}