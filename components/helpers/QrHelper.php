<?php
namespace app\components\helpers;

use Yii;
use yii\helpers\Url;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Exception;

/**
 * Вспомогательный класс для работы с QR кодами
 *
 * Предоставляет методы для генерации и удаления QR кодов,
 * используемых для коротких ссылок сервиса.
 *
 * @package app\components\helpers
 */
class QrHelper
{
    /**
     * Генерирует QR код для короткой ссылки
     *
     * Создает QR код, содержащий URL для редиректа по короткой ссылке.
     * QR код сохраняется в директорию @webroot/uploads/qr/ с именем,
     * содержащим ID ссылки и временную метку.
     *
     * @param string $code Короткий код ссылки (например: "abc123")
     * @param int $linkId ID записи ссылки в базе данных
     * @return string|null Относительный путь к файлу QR кода (например: "uploads/qr/qr_5_1234567890.png")
     *                     или null в случае ошибки генерации
     *
     * @throws Exception В случае ошибки при работе с файловой системой или библиотекой QR
     */
    public static function generateForLink($code, $linkId)
    {
        $url = Url::to(['redirect/go', 'code' => $code], true);

        // Создаем директорию для QR кодов
        $qrDir = Yii::getAlias('@webroot/uploads/qr/');
        if (!file_exists($qrDir)) {
            mkdir($qrDir, 0777, true);
        }

        $filename = 'qr_' . $linkId . '_' . time() . '.png';
        $filepath = $qrDir . $filename;

        try {
            if (class_exists('Endroid\QrCode\QrCode')) {
                $qrCode = QrCode::create($url);
                $qrCode->setSize(300);
                $qrCode->setMargin(10);

                $writer = new PngWriter();
                $result = $writer->write($qrCode);
                $result->saveToFile($filepath);

                return 'uploads/qr/' . $filename;
            }

            return null;

        } catch (Exception $e) {
            Yii::error('QR Code generation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Удаляет файл старого QR кода с диска
     *
     * Выполняет безопасное удаление файла QR кода.
     * Если файл не существует или путь пустой, метод считает операцию успешной.
     *
     * @param string|null $qrCodePath Относительный путь к файлу QR кода
     *                                 (например: "uploads/qr/qr_5_1234567890.png")
     * @return bool true если файл успешно удален или не существовал,
     *              false если произошла ошибка при удалении
     *
     * @example
     * QrHelper::deleteOldQr('uploads/qr/qr_5_1234567890.png');
     */
    public static function deleteOldQr($qrCodePath)
    {
        if (!$qrCodePath) {
            return true;
        }

        $fullPath = Yii::getAlias('@webroot/' . $qrCodePath);
        if (file_exists($fullPath) && is_file($fullPath)) {
            return unlink($fullPath);
        }

        return true;
    }
}