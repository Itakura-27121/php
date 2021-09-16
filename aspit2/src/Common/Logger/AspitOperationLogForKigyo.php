<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Enum\UserType;
use App\Common\Item\AspitAppAccessData;
use App\Common\Item\AspitSession;

/**
 * 企業別オペレーションログクラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 アプリの場合別ファイルに出力するように修正 by 吉村
 */
class AspitOperationLogForKigyo extends BaseAspitOperationLog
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
            switch ($aspitSession->workUserType()) {
                case UserType::ASPIT:
                    $this->filePath = $this->dirName . '\\ASPIT_' . date_create('now')->format('Ymd') . '.csv';
                    break;
                case UserType::SHIIRE:
                    $this->filePath = $this->dirName . '\\S' . $aspitSession->workComCode() . '_' . date_create('now')->format('Ymd') . '.csv';
                    break;
                case UserType::MAKER:
                    $this->filePath = $this->dirName . '\\M' . $aspitSession->workComCode() . '_' . date_create('now')->format('Ymd') . '.csv';
                    break;
                default:
                    if ($aspitSession instanceof AspitAppAccessData) {
                        $this->filePath = $this->dirName . '\\APP' . $aspitSession->workComCode() . '_' . date_create('now')->format('Ymd') . '.csv';
                    } else {
                        $this->filePath = $this->dirName . '\\K' . $aspitSession->workComCode() . '_' . date_create('now')->format('Ymd') . '.csv';
                    }
                    break;
            }
        }
    }
}
