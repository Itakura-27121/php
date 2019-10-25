<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Item\AspitSession;

/**
 * 機能別オペレーションログクラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 */
class AspitOperationLogForProgram extends BaseAspitOperationLog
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

        // ログファイル出力先パスを設定
        if (($this->dirName != '') && (file_exists($this->dirName))) {
            $this->filePath = $this->dirName . '\\' . $programId . '_' . date_create('now')->format('Ymd') . '.csv';
        }

    }
}
