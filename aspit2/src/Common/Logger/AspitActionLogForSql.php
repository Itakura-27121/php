<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Enum\Device;
use App\Common\Item\AspitSession;

/**
 * ＳＱＬ用アクションログクラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 */
class AspitActionLogForSql extends BaseAspitActionLog
{
    /** @var string ログ固定文言部 */
    private $fixedMessageSql = '';

    /**
     * コンストラクタ。
     *
     * @param string       $fileName     ファイル名。
     * @param string       $programId    プログラムID。
     * @param AspitSession $aspitSession セッション情報オブジェクト。
     */
    public function __construct(string $fileName, string $programId, AspitSession $aspitSession)
    {
        parent::__construct($aspitSession->workUserType(), $aspitSession->workComCode());

        // ファイルパスを設定
        if ($this->dirNameLog !== '') {
            $this->filePath = $this->dirNameLog . DS . $fileName . $this->fileExtension;
        }

        // SQLログの固定文言部を設定
        $this->fixedMessageSql .= 'ﾌﾟﾛｸﾞﾗﾑID:' . $programId;
        $this->fixedMessageSql .= '　ﾕｰｻﾞID:' . $aspitSession->logonUserId();
        $deviceList = Device::getList();
        /** @noinspection PhpDeprecationInspection 共通処理なのでdeviceNumber()参照可 */
        if (($aspitSession->deviceNumber() !== strval(Device::PC)) && (array_key_exists($aspitSession->deviceNumber(), $deviceList))) {
            /** @noinspection PhpDeprecationInspection 共通処理なのでdeviceNumber()参照可 */
            $this->fixedMessageSql .= '　端末名:' . $deviceList[$aspitSession->deviceNumber()];
        }
    }

    /**
     * マスタ以外のテーブルを登録・更新・削除する際のデバッグ用ログ。
     *
     * @param string $actionName  処理名。（登録、更新、削除）
     * @param string $queryString SQLクエリ文字列。
     * @param array  $parameters  バインドされたパラメータ。
     */
    public function writeLog(string $actionName, string $queryString, array $parameters)
    {
        $message = $this->fixedMessageSql;
        $message .= '　発生時間:' . date_create('now')->format('Y/m/d H:i:s');
        $message .= '　処理区分:' . $actionName;
        $message .= '　SQL:' . str_replace(array_keys($parameters), array_values($parameters), $queryString);
        $this->writeLogBase($message);
    }

}
