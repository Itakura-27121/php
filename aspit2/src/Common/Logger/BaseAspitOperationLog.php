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
use Cake\Core\Configure;

/**
 * オペレーションログの基底クラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 アプリの場合固定文言を変えるように修正 by 吉村
 */
abstract class BaseAspitOperationLog extends BaseAspitFileLog
{
    /** @var string ログ出力フォルダ名 */
    protected $dirName = '';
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
        // ログファイル出力先パスの設定　※ファイル名設定は継承先で行う
        $this->dirName = Configure::read('Aspit.path.log.operation');

        if ($aspitSession instanceof AspitAppAccessData) {
            // 固定文言を設定
            $list = [
                $aspitSession->kigyoCode(),
                $aspitSession->tenpoCode(),
                $aspitSession->employeeCode(),
                $_SERVER['REMOTE_ADDR'],
                $aspitSession->accessToken(),
                $programId,
            ];
            $this->fixedMessage = implode(",", $list);
            // ヘッダ文言設定
            $this->headerLine = '企業CD,店舗CD,社員CD,クライアントIP,アクセストークン,プログラムID,操作日時,操作情報';
        } else {
            // 固定文言を設定
            $this->fixedMessage .= $aspitSession->workComCode();
            $this->fixedMessage .= ',' . $aspitSession->workBrcCode();
            $this->fixedMessage .= ',' . $aspitSession->logonUserId();
            if (($aspitSession->workUserType() === $aspitSession->logonUserType()) && ($aspitSession->adminUserType() === UserType::ASPIT)) {
                // 管理者のユーザログオン時、管理者ユーザIDも出力
                $this->fixedMessage .= '(' . $aspitSession->adminUserId() . ')';
            }
            $this->fixedMessage .= ',' . $_SERVER['REMOTE_ADDR'];
            $this->fixedMessage .= ',' . $aspitSession->aspitId();
            if ($aspitSession->workUserType() === $aspitSession->logonUserType()) {
                if ($aspitSession->workUserType()) {
                    $this->fixedMessage .= ',' . UserType::getList()[$aspitSession->workUserType()];
                } else {
                    $this->fixedMessage .= ',UNKNOWN';
                }
                if ($aspitSession->adminUserType() === UserType::ASPIT) {
                    // 管理者のユーザログオン時、管理者名称も出力
                    $this->fixedMessage .= '(' . UserType::getList()[UserType::ASPIT] . ')';
                }
            } else {
                $this->fixedMessage .= ',' . UserType::getList()[UserType::ASPIT];
            }
            $this->fixedMessage .= ',' . $programId;

            // ヘッダ文言設定
            $this->headerLine = '企業CD,店舗CD,ログオンユーザID,クライアントIP,セッションID,ユーザ種別,プログラムID,操作日時,操作情報';
        }

        // 文字コード指定(ShiftJIS) ※CSVをエクセルで開くと文字化けするため
        $this->charCode = 'sjis';
    }

    /**
     * ログ出力。
     *
     * @param string $message ログ文言。
     */
    public function writeOperationLog(string $message)
    {
        $line = $this->fixedMessage;
        $line .= ',[' . date_create('now')->format('Y/m/d H:i:s') . '],';
        $line .= $message;
        $this->writeLogBase($line);
    }

}
