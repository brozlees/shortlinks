<?php
namespace app\models;

use yii\db\ActiveRecord;
use yii\db\ActiveQuery;

/**
 * Модель для логирования переходов по коротким ссылкам
 *
 * Содержит информацию о каждом переходе: IP адрес, user agent и время перехода.
 * Используется для сбора статистики и аналитики по ссылкам.
 *
 * @property int $id ID записи лога
 * @property int $link_id ID связанной ссылки из таблицы links
 * @property string $ip_address IP адрес пользователя (поддержка IPv4 и IPv6)
 * @property string|null $user_agent User Agent браузера пользователя
 * @property int $clicked_at Timestamp момента перехода по ссылке
 *
 * @property-read Link $link Связанная модель Link
 */
class LinkLog extends ActiveRecord
{
    /**
     * {@inheritdoc}
     *
     * @return string Имя таблицы в базе данных
     */
    public static function tableName()
    {
        return 'link_logs';
    }

    /**
     * {@inheritdoc}
     *
     * Правила валидации для полей модели:
     * - link_id, ip_address, clicked_at - обязательные поля
     * - link_id, clicked_at - целые числа
     * - ip_address - строка до 45 символов (для поддержки IPv6)
     * - user_agent - строка до 500 символов
     *
     * @return array Массив правил валидации
     */
    public function rules()
    {
        return [
            [['link_id', 'ip_address', 'clicked_at'], 'required'],
            [['link_id', 'clicked_at'], 'integer'],
            [['ip_address'], 'string', 'max' => 45],
            [['user_agent'], 'string', 'max' => 500],
        ];
    }

    /**
     * Получить связанную модель Link
     *
     * Связь с моделью Link для получения информации
     * о ссылке, по которой был совершен переход.
     *
     * @return ActiveQuery
     */
    public function getLink()
    {
        return $this->hasOne(Link::class, ['id' => 'link_id']);
    }
}