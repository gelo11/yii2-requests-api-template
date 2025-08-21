<?php

namespace app\controllers;

use app\models\Request as RequestModel;
use Yii;
use yii\filters\ContentNegotiator;
use yii\filters\Cors;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;
use yii\helpers\ArrayHelper;

class ApiController extends Controller
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();

        // CORS для API
        $behaviors['cors'] = [
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Allow-Credentials' => null,
                'Access-Control-Max-Age' => 86400,
                'Access-Control-Expose-Headers' => [],
            ],
        ];

        // Поддержка JSON
        $behaviors['contentNegotiator'] = [
            'class' => ContentNegotiator::class,
            'formats' => [
                'application/json' => Response::FORMAT_JSON,
            ],
        ];

        return $behaviors;
    }

    /**
     * GET /requests
     * Получение списка заявок с фильтрацией
     */
    public function actionIndex(): array
    {
        $status = Yii::$app->request->get('status');
        $from = Yii::$app->request->get('from');
        $to = Yii::$app->request->get('to');

        $query = RequestModel::find();

        if ($status !== null) {
            $query->andWhere(['status' => (int)$status]);
        }

        if ($from) {
            $query->andWhere(['>=', 'created_at', $from]);
        }
        if ($to) {
            $query->andWhere(['<=', 'created_at', $to]);
        }

        return $query->orderBy(['created_at' => SORT_DESC])->all();
    }

    /**
     * POST /requests
     * Создание новой заявки пользователем
     */
    public function actionCreate(): Response|array
    {
        $model = new RequestModel();
        $data = Yii::$app->request->post();

        $model->load($data, '');
        $model->status = RequestModel::STATUS_ACTIVE;

        if ($model->save()) {
            return [
                'success' => true,
                'data' => $model,
            ];
        }

        return $this->asJson([
            'success' => false,
            'errors' => $model->getErrors(),
        ]);
    }

    /**
     * PUT /requests/{id}
     * Ответ на заявку ответственным лицом
     */
    public function actionUpdate($id): Response|array
    {
        $model = RequestModel::findOne($id);

        if (!$model) {
            throw new NotFoundHttpException('Заявка не найдена.');
        }

        $data = Yii::$app->request->bodyParams;
        $model->load($data, '');

        if ($model->status == RequestModel::STATUS_RESOLVED) {
            $model->updated_at = date('Y-m-d H:i:s');
        }

        if ($model->save()) {
            // Отправляем email пользователю
            $this->sendEmail($model);

            return [
                'success' => true,
                'data' => $model,
            ];
        }

        return $this->asJson([
            'success' => false,
            'errors' => $model->getErrors(),
        ]);
    }

    /**
     * Отправка email пользователю
     */
    private function sendEmail(RequestModel $model): void
    {
        $subject = 'Ваша заявка рассмотрена';
        $body = "Здравствуйте, {$model->name}!\n\n";
        $body .= "Ваша заявка была рассмотрена.\n\n";
        $body .= "Сообщение: {$model->message}\n\n";
        $body .= "Ответ: {$model->comment}\n\n";
        $body .= "С уважением,\nСлужба поддержки";

        // Используем встроенный mail() или настройте SMTP
        Yii::$app->mailer->compose()
            ->setTo($model->email)
            ->setFrom([Yii::$app->params['supportEmail'] => 'Поддержка'])
            ->setSubject($subject)
            ->setTextBody($body)
            ->send();
    }
}