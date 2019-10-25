<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Item\AspitSession;

/**
 * アクセスログクラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 */
class AspitAccessLog extends BaseAspitAccessLog
{
    /**
     * コンストラクタ。
     *
     * @param string       $programId    プログラムID。
     * @param AspitSession $aspitSession セッション情報オブジェクト。
     */
    public function __construct(string $programId, AspitSession $aspitSession)
    {
        parent::__construct($programId, $aspitSession);

        // ログファイルパス設定
        $dirName = $this->getDirName();
        if (file_exists($dirName)) {
            $this->filePath = $dirName . '\\' . $this->getFilePrefixChar() . '_accesslog_' . date_create('now')->format('Ymd') . '.csv';
        }
    }

    /**
     * ログ出力。
     *
     * @param string $message ログ文言。
     */
    public function writeLog(string $message)
    {
        $line = $this->fixedMessage;
        $line .= ',' . $message;
        $line .= ',-1';
        $this->writeLogBase($line);
    }

}
