<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Enum\UserType;

/**
 * ローカル用アクションログクラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 */
class AspitActionLogForLocal extends BaseAspitActionLog
{
    /**
     * コンストラクタ。
     *
     * @param string $kigyoCd 企業CD。
     * @param string $tenpoCd 店舗CD。
     */
    public function __construct(string $kigyoCd, string $tenpoCd)
    {
        parent::__construct(UserType::TENPO, $kigyoCd);

        // ファイルパス設定
        if ($this->dirNameLog !== '') {
            $this->filePath = $this->dirNameLog . DS . 'LocalLog' . str_pad($tenpoCd, 4, '0', STR_PAD_LEFT) . $this->fileExtension;
        }
    }

    /**
     * ローカルログ出力。
     *
     * @param string $message ログ本文。
     */
    public function writeLog(string $message)
    {
        $this->writeLogBase($message);
    }

}
