<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート


/**
 * ファイルログの基底クラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 */
abstract class BaseAspitFileLog
{
    /**
     * パス関連
     */
    /** @var string 出力先ファイルパス */
    protected $filePath = '';

    /**
     * ログ内容関連
     */
    /** デフォルト文字コード */
    private const DEFAULT_CHAR_CODE = 'utf-8';
    /** @var string 文字コード */
    protected $charCode = self::DEFAULT_CHAR_CODE;
    /** @var string 改行文字 */
    protected $breakLine = "\r\n";
    /** @var string ヘッダ行文字列 */
    protected $headerLine = '';

    /**
     * ファイルローテート関連
     */
    /** @var bool ローテート実行フラグ */
    protected $flagRotate = true;
    /** @var int ログファイルサイズ上限（1M） */
    protected $limitFileSize = 1048576;

    /**
     * @return string
     */
    public function getBreakLine(): string
    {
        return $this->breakLine;
    }

    /**
     * @return string
     */
    public function getFilePath(): string
    {
        return $this->filePath;
    }

    /**
     * ファイルパスを元にバックアップ先のファイルパスを取得。
     *
     * @param string $path バックアップ元ファイルパス
     * @return string バックアップ先ファイルパス
     */
    protected function getBackupFilePath(string $path): string
    {
        $backupDir = dirname($path);
        $tempFileName = explode('.', basename($path));
        $index = 1;
        $backupPath = $backupDir . DS . $tempFileName[0] . '_' . $index . '.' . $tempFileName[1];
        while (file_exists($backupPath) === true) {
            $backupPath = $backupDir . DS . $tempFileName[0] . '_' . $index++ . '.' . $tempFileName[1];
        }
        return $backupPath;
    }

    /**
     * テキストファイルにログを出力する。
     *
     * @param string $message ログ文言
     */
    protected function writeLogBase(string $message)
    {
        if ($this->filePath === '') {
            return;
        }

        try {
            // 事前準備
            if (file_exists($this->filePath)) {
                // ファイルローテート
                if (($this->flagRotate) && (filesize($this->filePath) >= $this->limitFileSize)) {
                    rename($this->filePath, $this->getBackupFilePath($this->filePath));
                    // ヘッダ行が必要であれば出力
                    if ($this->headerLine !== '') {
                        $this->appendLine($this->headerLine);
                    }
                }
            } else {
                // ファイルが存在しない ⇒ ヘッダ行が必要であれば出力
                if ($this->headerLine !== '') {
                    $this->appendLine($this->headerLine);
                }
            }
            // ログ書込み
            $this->appendLine($message);

        } catch (\Throwable $e) {
            // ログファイル操作時の例外は無視する
        }

    }


    /**
     * ファイルに指定文言を書き込み改行する。
     *
     * @param string $message 文言
     */
    private function appendLine(string $message)
    {
        if ($this->charCode === self::DEFAULT_CHAR_CODE) {
            $line = $message;
        } else {
            // デフォルト文字コード以外が指定されている場合、指定文字コードに変換
            $line = mb_convert_encoding($message, $this->charCode, self::DEFAULT_CHAR_CODE);
        }
        file_put_contents($this->filePath, $line . $this->breakLine, FILE_APPEND | LOCK_EX);
    }

}
