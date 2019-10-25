<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Item\AspitSession;

/**
 * アクションログクラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 */
class AspitActionLog extends BaseAspitActionLog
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
        parent::__construct($aspitSession->workUserType(), $aspitSession->workComCode());

        // ファイルパス設定
        if ($this->dirNameLog !== '') {
            $this->filePath = $this->dirNameLog . DS . 'user_action_' . $aspitSession->logonUserId() . $this->fileExtension;
        }

        // 操作ログの固定文言部を設定
        $this->fixedMessage .= '【SESSIONID】' . $aspitSession->aspitId();
        $this->fixedMessage .= '【PGID】' . $programId;
        if ($aspitSession->ssoLogonID() != '') {
            $this->fixedMessage .= '【SSO】' . $aspitSession->ssoLogonID();
        }
    }

    /**
     * ユーザ操作ログ出力。
     *
     * @param string $message ログ本文。
     */
    public function writeLog(string $message)
    {
        $line = $this->fixedMessage;
        $line .= '【日時】' . date_create('now')->format('Y/m/d H:i:s');
        $line .= '【詳細】' . $message;
        $this->writeLogBase($line);
    }

}
