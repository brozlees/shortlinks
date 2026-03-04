<?php
namespace app\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;

/**
 * Модель для работы с таблицей links
 *
 * @property int $id ID записи
 * @property string $original_url Оригинальный длинный URL
 * @property string $short_code Уникальный короткий код ссылки
 * @property string|null $qr_code Путь к файлу с QR кодом
 * @property int $created_at Timestamp создания записи
 * @property int $clicks Количество переходов по ссылке
 *
 * @property-read LinkLog[] $linkLogs Связанные записи логов переходов
 */
class Link extends ActiveRecord
{
    /**
     * {@inheritdoc}
     *
     * @return string Имя таблицы в базе данных
     */
    public static function tableName()
    {
        return 'links';
    }

    /**
     * {@inheritdoc}
     *
     * @return array Конфигурация поведений
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => null,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     *
     * @return array Правила валидации
     */
    public function rules()
    {
        return [
            [['original_url', 'short_code'], 'required'],
            [['original_url'], 'string', 'max' => 500],
            [['original_url'], 'url', 'defaultScheme' => 'http'],
            [['short_code'], 'string', 'max' => 50],
            [['short_code'], 'unique'],
            [['qr_code'], 'string', 'max' => 255],
            [['clicks'], 'integer'],
        ];
    }

    /**
     * {@inheritdoc}
     *
     * @return array Названия полей для отображения
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'original_url' => 'Оригинальный URL',
            'short_code' => 'Короткий код',
            'qr_code' => 'QR код',
            'created_at' => 'Дата создания',
            'clicks' => 'Количество переходов',
        ];
    }

    /**
     * Получить логи переходов по ссылке
     *
     * Связь с моделью LinkLog для получения всех записей
     * о переходах по данной короткой ссылке
     *
     * @return ActiveQuery
     */
    public function getLinkLogs(): ActiveQuery
    {
        return $this->hasMany(LinkLog::class, ['link_id' => 'id']);
    }

    /**
     * Генерирует уникальный короткий код для ссылки
     *
     * Создает случайную строку из 6 символов (буквы и цифры).
     * Проверяет уникальность кода в базе данных и рекурсивно
     * генерирует новый код, если такой уже существует.
     *
     * @return string Уникальный короткий код
     */
    public static function generateShortCode(): string
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $characters[rand(0, strlen($characters) - 1)];
        }

        // Проверяем уникальность
        if (self::find()->where(['short_code' => $code])->exists()) {
            return self::generateShortCode();
        }

        return $code;
    }

    /**
     * Увеличивает счетчик переходов по ссылке
     *
     * Инкрементирует поле clicks и сохраняет изменения без валидации.
     * Используется при каждом переходе по короткой ссылке.
     *
     * @return bool Результат сохранения
     */
    public function incrementClicks(): bool
    {
        $this->clicks++;
        return $this->save(false);
    }

    /**
     * {@inheritdoc}
     *
     * @return array Конфигурация индексов
     */
    public static function primaryKey()
    {
        return ['id'];
    }
}