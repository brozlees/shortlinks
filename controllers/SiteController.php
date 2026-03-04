<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\Link;
use app\components\helpers\QrHelper;
use yii\validators\UrlValidator;
use yii\helpers\Url;

/**
 * Site controller
 *
 * Основной контроллер для работы с главной страницей и создания коротких ссылок
 *
 * @package app\controllers
 */
class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
        ];
    }

    /**
     * Отображает главную страницу с формой для ввода URL
     *
     * @return string HTML страницы
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Создает короткую ссылку и QR код для переданного URL
     *
     * Обрабатывает AJAX запрос с главной страницы:
     * 1. Валидирует URL
     * 2. Проверяет доступность ресурса
     * 3. Генерирует уникальный короткий код
     * 4. Сохраняет ссылку в БД
     * 5. Генерирует QR код
     *
     * @return array JSON ответ с результатом операции
     *
     * @response array ['success' => bool, 'message' => string, 'short_url' => string, 'qr_code' => string]
     */
    public function actionCreateShortLink()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $url = Yii::$app->request->post('url');

        if (!$url) {
            return [
                'success' => false,
                'message' => 'URL не может быть пустым'
            ];
        }

        // Валидация URL
        $validator = new UrlValidator([
            'validSchemes' => ['http', 'https'],
            'defaultScheme' => 'http',
        ]);

        if (!$validator->validate($url, $error)) {
            return [
                'success' => false,
                'message' => 'Неверный формат URL'
            ];
        }

        // Проверка доступности URL
        if (!$this->checkUrlAvailability($url)) {
            return [
                'success' => false,
                'message' => 'Данный URL не доступен'
            ];
        }

        // Генерация короткой ссылки
        $shortCode = Link::generateShortCode();

        // Сохранение в базу
        $link = new Link();
        $link->original_url = $url;
        $link->short_code = $shortCode;

        if ($link->save()) {
            // Удаляем старый QR код если был
            QrHelper::deleteOldQr($link->qr_code);

            // Генерация QR кода через хелпер
            $qrCodePath = QrHelper::generateForLink($shortCode, $link->id);

            if ($qrCodePath) {
                $link->qr_code = $qrCodePath;
                $link->save();
            }

            return [
                'success' => true,
                'short_url' => Url::to(['redirect/go', 'code' => $shortCode], true),
                'qr_code' => $qrCodePath ? Url::to('@web/'.$qrCodePath, true) : null,
            ];
        }

        return [
            'success' => false,
            'message' => 'Ошибка при сохранении ссылки'
        ];
    }

    /**
     * Проверяет доступность URL ресурса
     *
     * Выполняет HTTP запрос к указанному URL и проверяет код ответа.
     * Ресурс считается доступным при HTTP коде 200-399.
     *
     * @param string $url URL для проверки
     * @return bool true если ресурс доступен, false в противном случае
     */
    private function checkUrlAvailability($url)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode >= 200 && $httpCode < 400;
    }

    /**
     * Получает статистику переходов по короткой ссылке
     *
     * Возвращает общее количество переходов и список последних 5 переходов
     * с IP адресами и датами.
     *
     * @param string $code Короткий код ссылки
     * @return array JSON ответ со статистикой
     *
     * @response array [
     *   'success' => bool,
     *   'clicks' => int,
     *   'logs' => array [
     *     ['ip' => string, 'date' => string]
     *   ]
     * ]
     */
    public function actionStats($code)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $link = Link::find()
            ->where(['short_code' => $code])
            ->one();

        if (!$link) {
            return ['success' => false];
        }

        return [
            'success' => true,
            'clicks' => $link->clicks,
            'logs' => array_map(function($log) {
                return [
                    'ip' => $log->ip_address,
                    'date' => date('Y-m-d H:i:s', $log->clicked_at),
                ];
            }, $link->linkLogs),
        ];
    }
}