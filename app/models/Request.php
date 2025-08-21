<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property int $status
 * @property string $message
 * @property string|null $comment
 * @property string $created_at
 * @property string|null $updated_at
 */
class Request extends ActiveRecord
{
    const int STATUS_ACTIVE = 0;
    const int STATUS_RESOLVED = 1;

    public static function tableName(): string
    {
        return 'request';
    }

    public function rules(): array
    {
        return [
            [['name', 'email', 'message'], 'required'],
            ['email', 'email'],
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_RESOLVED]],
            ['message', 'string'],
            ['comment', 'string'],
            ['comment', 'required', 'when' => function ($model) {
                return $model->status == self::STATUS_RESOLVED;
            }],
            [['name', 'email'], 'string', 'max' => 255],
            [['created_at', 'updated_at'], 'safe'],
        ];
    }

    public function beforeSave($insert): bool
    {
        if (parent::beforeSave($insert)) {
            if ($this->status == self::STATUS_RESOLVED && $this->updated_at === null) {
                $this->updated_at = date('Y-m-d H:i:s');
            }
            return true;
        }
        return false;
    }

    public function fields(): array
    {
        return [
            'id',
            'name',
            'email',
            'status' => function () {
                return $this->status == self::STATUS_RESOLVED ? 'Resolved' : 'Active';
            },
            'message',
            'comment',
            'created_at',
            'updated_at',
        ];
    }
}