<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use app\models\Link;
use app\models\LinkLog;

class RedirectController extends Controller
{
    // Отключаем CSRF валидацию для этого контроллера
    public $enableCsrfValidation = false;

    // Отключаем сессию для этого контроллера (для производительности)
    public function beforeAction($action)
    {
        $this->enableCsrfValidation = false;
        return parent::beforeAction($action);
    }

    /**
     * Обработка переходов
     * @param string $code
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionGo($code)
    {
        // Ищем ссылку по короткому коду
        $link = Link::find()
            ->where(['short_code' => $code])
            ->one();

        // Если ссылка не найдена - 404
        if (!$link) {
            throw new NotFoundHttpException('Ссылка не найдена или устарела');
        }

        // Логируем переход
        $this->logRedirect($link);

        // Увеличиваем счетчик
        $link->updateCounters(['clicks' => 1]);

        // Выполняем редирект на оригинальный URL
        return $this->redirect($link->original_url);
    }

    /**
     * Логирование информации о переходе
     * @param Link $link
     */
    private function logRedirect($link)
    {
        $log = new LinkLog();
        $log->link_id = $link->id;
        $log->ip_address = Yii::$app->request->userIP;
        $log->user_agent = Yii::$app->request->userAgent;
        $log->clicked_at = time();
        $log->save();
    }
}