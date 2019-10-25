<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Enum\Device;
use App\Common\Item\AspitSession;
use Cake\Core\Configure;

/**
 * ファイルログクラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 */
class AspitFileLog extends BaseAspitFileLog
{
    /** @var string ログ固定文言部 */
    private $fixedMessage = '';

    /**
     * コンストラクタ。
     *
     * @param string       $programId    プログラムID。
     * @param AspitSession $aspitSession セッション情報オブジェクト。
     */
    public function __construct(string $programId, AspitSession $aspitSession)
    {
        // ログファイルパス設定
        $dirName = Configure::read('Aspit.path.log.fileLog');
        if (file_exists($dirName)) {
            $this->filePath = $dirName . '\\' . $programId . '.log';
        }

        // ログ固定部文言設定
        $this->fixedMessage .= '【USER】' . $aspitSession->logonUserId();
        $this->fixedMessage .= '【ComCD】' . $aspitSession->workComCode();
        $deviceList = Device::getList();
        /** @noinspection PhpDeprecationInspection 共通処理なのでdeviceNumber()参照可 */
        if (($aspitSession->deviceNumber() !== strval(Device::PC)) && (array_key_exists($aspitSession->deviceNumber(), $deviceList))) {
            /** @noinspection PhpDeprecationInspection 共通処理なのでdeviceNumber()参照可 */
            $this->fixedMessage .= '【Device】' . $deviceList[$aspitSession->deviceNumber()];
        }

        // 改行コードをLFに変更
        $this->breakLine = "\n";
    }

    /**
     * ファイルパスを元にバックアップ先のファイルパスを取得。
     *
     * @param string $path バックアップ元ファイルパス
     * @return string バックアップ先ファイルパス
     */
    protected function getBackupFilePath(string $path): string
    {
        $backupDir = dirname($path) . DS . 'bkup';
        if (file_exists($backupDir) === false) {
            mkdir($backupDir);
        }
        $tempFileName = explode('.', basename($path));
        $backupPath = $backupDir . DS . $tempFileName[0] . '_' . date_create('now')->format('YmdHis') . '.' . $tempFileName[1];
        $index = 1;
        $tempFileName = explode('.', basename($backupPath));
        while (file_exists($backupPath) === true) {
            $backupPath = $backupDir . DS . $tempFileName[0] . '_' . $index++ . '.' . $tempFileName[1];
        }
        return $backupPath;
    }

    /**
     * infoログ出力。
     *
     * @param string $message ログ文言。
     */
    public function writeInfoLog(string $message)
    {
        $this->writeLog('Info', $message);
    }

    /**
     * debugログ出力。
     *
     * @param string $message ログ文言。
     */
    public function writeDebugLog(string $message)
    {
        $this->writeLog('Debug', $message);
    }

    /**
     * traceログ出力。
     *
     * @param string $message ログ文言。
     */
    public function writeTraceLog(string $message)
    {
        $this->writeLog('Trace', $message);
    }

    /**
     * errorログ出力。
     *
     * @param string $message ログ文言。
     */
    public function writeErrorLog(string $message)
    {
        $this->writeLog('Error', $message);
    }

    /**
     * infoログ出力。
     *
     * @param string $mode    出力モード。
     * @param string $message ログ文言。
     */
    private function writeLog(string $mode, string $message)
    {
        $line = '【' . str_pad($mode, 5) . '】';
        $line .= date_create('now')->format('Y/m/d H:i:s');
        $line .= $this->fixedMessage;
        $line .= '【詳細】' . $message;
        $this->writeLogBase($line);
    }

}
