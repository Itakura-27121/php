<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Enum\UserType;
use Cake\Core\Configure;
use Throwable;

/**
 * アクションログの基底クラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 * @version  Rev 23.2.13  V2A9-458 請求システムID発行・紐付け機能の開発（s-1203） by 吉村
 */
abstract class BaseAspitActionLog extends BaseAspitFileLog
{
    /** @var string ファイル拡張子 */
    protected $fileExtension = '.log';
    /** @var string ログ出力先のフォルダ名 */
    protected $dirNameLog = '';
    /** @var string バックアップフォルダ名 */
    protected $dirNameBackup = '';
    /** @var string 利用者フォルダ名 */
    protected $userFolderName = '';

    /**
     * コンストラクタ。
     *
     * @param string $userType 利用者区分。
     * @param string $comCode  企業CD。
     */
    public function __construct(string $userType, string $comCode)
    {
        // ファイルパス設定
        try {
            $dirName = Configure::read('Aspit.path.log.action');
            if (($dirName !== '') && (file_exists($dirName))) {
                // 利用者フォルダ名を設定
                switch ($userType) {
                    case UserType::MAKER:
                        $this->userFolderName = 'M' . $comCode;
                        break;
                    case UserType::SHIIRE:
                        $this->userFolderName = 'S' . $comCode;
                        break;
                    default:
                        //case UserType::ASPIT: //前例無し？
                        //case UserType::HONBU:
                        //case UserType::TENPO:
                        //case UserType::SVR: //前例無し？
                        //case UserType::SEIKYU_ONLY: //使わないかも？
                        $this->userFolderName = 'K' . $comCode;
                        break;
                }

                // ログ出力先フォルダ名を設定
                $this->dirNameLog = $dirName . DS . $this->userFolderName;
                if (!file_exists($this->dirNameLog)) {
                    mkdir($this->dirNameLog);
                }

                // バックアップ先フォルダ名を設定
                $this->dirNameBackup = $dirName . DS . "bkup";
                if (!file_exists($this->dirNameBackup)) {
                    mkdir($this->dirNameBackup);
                }
            }

        } catch (Throwable $e) {
            // フォルダ初期化時の例外は無視する
            $this->dirNameLog = '';
            $this->dirNameBackup = '';
        }

        // 文字コード指定(ShiftJIS) ※ASPと同一ファイルへの書き込みが発生するため
        $this->charCode = 'sjis';
    }

    /**
     * ファイルパスを元にバックアップ先のファイルパスを取得。
     *
     * @param string $path バックアップ元ファイルパス
     * @return string バックアップ先ファイルパス
     */
    protected function getBackupFilePath(string $path): string
    {
        $backupFileName = $this->userFolderName . '_' . basename($path, $this->fileExtension) . '_' . date_create()->format('YmdHis') . $this->fileExtension;
        return $this->dirNameBackup . DS . $backupFileName;
    }


}
