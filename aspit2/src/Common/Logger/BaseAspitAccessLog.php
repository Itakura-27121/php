<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Enum\UserType;
use App\Common\Item\AspitSession;
use Cake\Core\Configure;

/**
 * アクセスログの基底クラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 */
abstract class BaseAspitAccessLog extends BaseAspitFileLog
{
    /** 管理者判定IPアドレス */
    private const ADMIN_ACCESS_IP = '202.215.89.3';

    /** @var bool 管理者フラグ */
    protected $flagAdmin = false;
    /** @var string ログ固定文言部 */
    protected $fixedMessage = '';

    /**
     * コンストラクタ。
     *
     * @param string       $programId    プログラムID。
     * @param AspitSession $aspitSession セッション情報オブジェクト。
     */
    public function __construct(string $programId, AspitSession $aspitSession)
    {
        // 管理者判定
        $adminUserId = '';
        if (($aspitSession->logonUserType() === UserType::ASPIT) || ($aspitSession->workUserType() === UserType::ASPIT)) {
            $adminUserId = $aspitSession->logonUserId();
        } elseif ($aspitSession->adminUserType() === UserType::ASPIT) {
            $adminUserId = $aspitSession->adminUserId();
        }
        $clientIP = $_SERVER['REMOTE_ADDR'];
        if ($clientIP === self::ADMIN_ACCESS_IP) {
            $adminUserId = $aspitSession->logonUserId();
        }
        $this->flagAdmin = ($adminUserId !== '');

        // ログファイルパス設定は継承先で実施

        // 固定文言設定
        if ($this->flagAdmin) {
            $this->fixedMessage .= $adminUserId . ',';
        }
        $this->fixedMessage .= $aspitSession->logonUserId() . ',';
        $this->fixedMessage .= $aspitSession->workComCode() . ',';
        $this->fixedMessage .= $clientIP . ',';
        $this->fixedMessage .= $programId . ',';
        $this->fixedMessage .= '[' . date_create('now')->format('Y/m/d H:i:s') . ']';

        // ヘッダ文言設定
        if ($this->flagAdmin) {
            $this->headerLine = '管理者ユーザID,';
        }
        $this->headerLine .= 'ユーザID,ユーザ企業CD,クライアントIP,プログラムID,出力日時,出力情報,件数';

        // 文字コード指定(ShiftJIS)
        $this->charCode = 'sjis';
    }

    /**
     * ログ出力先フォルダ名を取得。
     */
    protected function getDirName()
    {
        if ($this->flagAdmin) {
            return Configure::read('Aspit.path.log.accessAdmin');
        } else {
            return Configure::read('Aspit.path.log.accessUser');
        }
    }

    /**
     * ログファイルの先頭文字を取得。
     */
    protected function getFilePrefixChar()
    {
        if ($this->flagAdmin) {
            return 'A';
        } else {
            return 'U';
        }
    }

    /**
     * ファイルパスを元にバックアップ先のファイルパスを取得。
     *
     * @param string $path バックアップ元ファイルパス
     * @return string バックアップ先ファイルパス
     */
    protected function getBackupFilePath(string $path): string
    {
        $backupDir = dirname($path) . DS . 'backup';
        if (file_exists($backupDir) === false) {
            mkdir($backupDir);
        }
        $backupPath = $backupDir . DS . basename($path);
        $index = 1;
        $tempFileName = explode('.', basename($backupPath));
        while (file_exists($backupPath) === true) {
            $backupPath = $backupDir . DS . $tempFileName[0] . '_' . $index++ . '.' . $tempFileName[1];
        }
        return $backupPath;
    }
}
