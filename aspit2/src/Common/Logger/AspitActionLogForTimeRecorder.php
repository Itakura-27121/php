<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Enum\UserType;
use App\Common\Utility\DateTimeUtility;

/**
 * タイムレコーダー用アクションログクラス。
 *
 * @category Logger
 * @version  Rev 18.4.12  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 */
class AspitActionLogForTimeRecorder extends BaseAspitActionLog
{
    /** @var string ログフォーマット */
    private $format = '';

    /**
     * コンストラクタ。
     *
     * @param string $kigyoCode 企業CD。
     * @param string $tenpoCode 店舗CD。
     * @param bool   $isLocal   ローカルログの場合true
     */
    public function __construct(string $kigyoCode, string $tenpoCode, bool $isLocal = false)
    {
        parent::__construct(UserType::TENPO, $kigyoCode);

        // ファイルパス設定
        if ($this->dirNameLog !== '') {
            $this->filePath = $this->dirNameLog . DS . 'TimeRecorderLog' . str_pad($tenpoCode, 4, '0', STR_PAD_LEFT) . $this->fileExtension;
        }

        // ログフォーマットを設定
        $this->format = '出力内容:【環境】' . ($isLocal ? 'ローカル' : 'サーバー') . '【ｻｰﾊﾞｰ日時】%s【内容】%s';
    }

    /**
     * ローカルログ出力。
     *
     * @param string $message ログ本文。
     */
    public function writeLog(string $message)
    {
        $this->writeLogBase(sprintf($this->format, date_create('now')->format(DateTimeUtility::DATE_TIME), $message));
    }
}
