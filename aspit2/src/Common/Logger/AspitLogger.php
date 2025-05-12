<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Logger;

//インポート
use App\Common\Item\AspitItem;
use Cake\Core\Configure;
use PDOException;
use Throwable;

/**
 * Aspit用のロガークラス。
 *
 * @category Logger
 * @version  Rev 18.1.9   No.17_034 PHP共通処理 新規作成 by 鈴木
 * @version  Rev 18.4.12  No.17_001 勤怠大改修PJ（s-682） getActionLogObjectForTimeRecorder() by 吉村
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class AspitLogger
{
    /**
     * （定数）ログ種別
     */
    /** ファイルログ */
    public const LOG_TYPE_FILE = 'file';
    /** 企業単位オペレーションログ */
    public const LOG_TYPE_OPERATION_FOR_KIGYO = 'operationForKigyo';
    /** 機能単位オペレーションログ */
    public const LOG_TYPE_OPERATION_FOR_PROGRAM = 'operationForProgram';
    /** アクセスログ */
    public const LOG_TYPE_ACCESS = 'access';
    /** 成功時アクセスログ */
    public const LOG_TYPE_ACCESS_FOR_SUCCESS = 'accessForSuccess';
    /** アクションログ */
    public const LOG_TYPE_ACTION = 'action';

    /**
     * （定数）ログレベル
     */
    /** ERROR */
    private const LOG_LEVEL_ERROR = 0;
    /** INFO */
    private const LOG_LEVEL_INFO = 1;
    /** DEBUG */
    private const LOG_LEVEL_DEBUG = 2;
    /** TRACE */
    private const LOG_LEVEL_TRACE = 3;

    /** @var AspitItem Aspit基盤情報。 */
    protected $info;
    /** @var string プログラムID */
    protected $programId = '';
    /** @var int ログレベル */
    private $level = false;

    /** @var AspitFileLog ファイルログクラスオブジェクト */
    private $fileLog = null;
    /** @var AspitOperationLogForKigyo 企業単位オペレーションログクラスオブジェクト */
    private $operationLogForKigyo = null;
    /** @var AspitOperationLogForProgram 機能単位オペレーションログクラスオブジェクト */
    private $operationLogForProgram = null;
    /** @var AspitAccessLog アクセスログクラスオブジェクト */
    private $accessLog = null;
    /** @var AspitAccessLogForSuccess アクセスログクラスオブジェクト */
    private $accessLogForSuccess = null;
    /** @var AspitActionLog アクションログクラスオブジェクト */
    private $actionLog = null;

    /** @var array ログオブジェクト初期化フラグ */
    private $flagInitLog = [
        self::LOG_TYPE_FILE                  => false,
        self::LOG_TYPE_OPERATION_FOR_KIGYO   => false,
        self::LOG_TYPE_OPERATION_FOR_PROGRAM => false,
        self::LOG_TYPE_ACCESS                => false,
        self::LOG_TYPE_ACCESS_FOR_SUCCESS    => false,
        self::LOG_TYPE_ACTION                => false,
    ];


    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit業務基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        $this->info = $info;
        $this->programId = $info->getProgramId();

        $tempLevel = Configure::read('Aspit.log.' . $this->programId . '.level');
        if ($tempLevel == NULL) {
            $tempLevel = Configure::read('Aspit.log.level');
        }
        switch ($tempLevel) {
            case 'debug':
                $this->level = self::LOG_LEVEL_DEBUG;
                break;
            case 'trace':
                $this->level = self::LOG_LEVEL_TRACE;
                break;
            case 'info':
            default:
                $this->level = self::LOG_LEVEL_INFO;
                break;
        }
    }

    /**
     * ログオブジェクトの初期化。
     *
     * @param string $logType ログタイプ
     * @return bool ログ出力可否
     */
    private function initLogObject(string $logType): bool
    {
        // ログオブジェクトの生成（初回時のみ）
        if ($this->flagInitLog[$logType] === false) {
            switch ($logType) {
                case self::LOG_TYPE_FILE:
                    $this->fileLog = new AspitFileLog($this->programId, $this->info->getAspitSession());
                    break;
                case self::LOG_TYPE_OPERATION_FOR_KIGYO:
                    $this->operationLogForKigyo = new AspitOperationLogForKigyo($this->programId, $this->info->getAspitSession());
                    break;
                case self::LOG_TYPE_OPERATION_FOR_PROGRAM:
                    $this->operationLogForProgram = new AspitOperationLogForProgram($this->programId, $this->info->getAspitSession());
                    break;
                case self::LOG_TYPE_ACCESS:
                    $this->accessLog = new AspitAccessLog($this->programId, $this->info->getAspitSession());
                    break;
                case self::LOG_TYPE_ACCESS_FOR_SUCCESS:
                    $this->accessLogForSuccess = new AspitAccessLogForSuccess($this->programId, $this->info->getAspitSession());
                    break;
                case self::LOG_TYPE_ACTION:
                    $this->actionLog = new AspitActionLog($this->programId, $this->info->getAspitSession());
                    break;
            }
            $this->flagInitLog[$logType] = true;
        }

        return ($this->getLogObject($logType)->getFilePath() !== '');
    }

    /**
     * 指定タイプのログオブジェクトを取得。
     *
     * @param string $logType ログタイプ
     * @return BaseAspitFileLog|null ファイルログオブジェクト
     */
    private function getLogObject(string $logType): ?BaseAspitFileLog
    {
        switch ($logType) {
            case self::LOG_TYPE_FILE:
                return $this->fileLog;
            case self::LOG_TYPE_OPERATION_FOR_KIGYO:
                return $this->operationLogForKigyo;
            case self::LOG_TYPE_OPERATION_FOR_PROGRAM:
                return $this->operationLogForProgram;
            case self::LOG_TYPE_ACCESS:
                return $this->accessLog;
            case self::LOG_TYPE_ACCESS_FOR_SUCCESS:
                return $this->accessLogForSuccess;
            case self::LOG_TYPE_ACTION:
                return $this->actionLog;
            default:
                return null;
        }
    }

    /**
     * 画面用のエラーログ出力処理。
     * ※ASPの「csWriteErrorLog」に相当
     *
     * @param string         $message 出力メッセージ
     * @param Throwable|null $e       例外オブジェクト
     */
    public function error(string $message, Throwable $e = null)
    {
        if (($this->level >= self::LOG_LEVEL_ERROR) && ($this->initLogObject(self::LOG_TYPE_FILE))) {
            if ($e !== null) {
                $message .= $this->fileLog->getBreakLine() . strval($e);
            }
            $this->fileLog->writeErrorLog($message);
        }
    }

    /**
     * 画面用の通知情報ログ出力処理。
     * ※ASPに相当関数無し
     *
     * @param string $message 出力メッセージ
     */
    public function info(string $message)
    {
        if (($this->level >= self::LOG_LEVEL_INFO) && ($this->initLogObject(self::LOG_TYPE_FILE))) {
            $this->fileLog->writeInfoLog($message);
        }
    }

    /**
     * 画面用のデバッグ情報出力処理。
     * ※ASPの「csWriteDebugLog」に相当
     *
     * @param string $message 出力メッセージ
     */
    public function debug(string $message)
    {
        if (($this->level >= self::LOG_LEVEL_DEBUG) && ($this->initLogObject(self::LOG_TYPE_FILE))) {
            $this->fileLog->writeDebugLog($message);
        }
    }

    /**
     * パラメータセットされたSQLを取得。
     *
     * @param string $queryString SQLクエリ文字列。
     * @param array  $parameters  バインドされたパラメータ。
     * @return string SQL文
     */
    private function getParameterSolvedSql(string $queryString, array $parameters): string
    {
        return str_replace(array_keys($parameters), array_values($parameters), $queryString);
    }

    /**
     * SQL出力内容の詳細エラーログ出力処理。
     *
     * AspitStatement専用。
     *
     * @param string            $queryString SQLクエリ文字列。
     * @param array             $parameters  バインドされたパラメータ。
     * @param PDOException|null $e           発生例外。
     */
    public function sqlError(string $queryString, array $parameters, PDOException $e = null)
    {
        if (($this->level >= self::LOG_LEVEL_ERROR) && ($this->initLogObject(self::LOG_TYPE_FILE))) {
            $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
            $function = basename($backtrace[2]['class']) . $backtrace[2]['type'] . $backtrace[2]['function'];
            $place = basename($backtrace[1]['file']) . ':' . $backtrace[1]['line'];
            $sql = $this->getParameterSolvedSql($queryString, $parameters);
            $message = $function . '(' . $place . ') ';
            if ($e) {
                $message .= $e->getCode() . ' : ' . $e->getMessage() . ' : ';
            }
            $message .= 'SQL：' . $this->fileLog->getBreakLine() . $sql;
            $this->fileLog->writeErrorLog($message);
        }
    }

    /**
     * SQL出力内容の詳細デバッグログ出力処理。
     *
     * AspitStatement専用。
     *
     * @param string $queryString SQLクエリ文字列。
     * @param array  $parameters  バインドされたパラメータ。
     */
    public function sqlTrace(string $queryString, array $parameters)
    {
        if (($this->level >= self::LOG_LEVEL_TRACE) && (($this->initLogObject(self::LOG_TYPE_FILE)))) {
            $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
            $function = basename($backtrace[2]['class']) . $backtrace[2]['type'] . $backtrace[2]['function'];
            $place = basename($backtrace[1]['file']) . ':' . $backtrace[1]['line'];
            $sql = $this->getParameterSolvedSql($queryString, $parameters);
            // SQL文から改行コードを除去
            $sql = str_replace("\n", " ", str_replace("\r", " ", $sql));
            $message = $function . '(' . $place . ')' . ' SQL：' . $this->fileLog->getBreakLine() . $sql;
            $this->fileLog->writeTraceLog($message);
        }
    }

    /**
     * オペレーションログ（ユーザー操作履歴）の出力処理。
     * ※ASPの「csCollectOperationLog」に相当
     *
     * @param string $message 出力メッセージ
     */
    public function operation(string $message)
    {
        // 企業毎と仕入先毎の２ファイルに出力
        if ($this->initLogObject(self::LOG_TYPE_OPERATION_FOR_KIGYO)) {
            $this->operationLogForKigyo->writeOperationLog($message);
        }
        if ($this->initLogObject(self::LOG_TYPE_OPERATION_FOR_PROGRAM)) {
            $this->operationLogForProgram->writeOperationLog($message);
        }
    }

    /**
     * アクセスログ出力処理
     * ※ASPの「csWriteAccessLog」に相当
     *
     * @param string $message 出力メッセージ
     */
    public function action(string $message)
    {
        if ($this->initLogObject(self::LOG_TYPE_ACTION)) {
            $this->actionLog->writeLog($message);
        }
    }

    /**
     * アクセスログ出力処理
     * ※ASPの「csWriteAccessLog」に相当
     *
     * @param string $message 出力メッセージ
     */
    public function access(string $message)
    {
        if ($this->initLogObject(self::LOG_TYPE_ACCESS)) {
            $this->accessLog->writeLog($message);
        }
    }

    /**
     * アクセスログ出力処理（情報アクセス成功時用）
     * ※ASPの「csWriteAccessLogSuccess」に相当
     *
     * @param string $message 出力メッセージ
     */
    public function accessSuccess(string $message)
    {
        if ($this->initLogObject(self::LOG_TYPE_ACCESS_FOR_SUCCESS)) {
            $this->accessLogForSuccess->writeLog($message);
        }
    }

    /**
     * アクセスログ出力処理（情報アクセス成功時用・件数付き）
     * ※ASPの「csWriteAccessLogSuccessCount」に相当
     *
     * @param string $message 出力メッセージ
     * @param int    $count   件数
     */
    public function accessSuccessCount(string $message, int $count)
    {
        if ($this->initLogObject(self::LOG_TYPE_ACCESS_FOR_SUCCESS)) {
            $this->accessLogForSuccess->writeLog($message, $count);
        }
    }


    /**
     * ローカル用アクションログのオブジェクトを返却
     *
     * @param string $kigyoCd 企業CD。
     * @param string $tenpoCd 店舗CD。
     * @return AspitActionLogForLocal  アクションログのオブジェクト。
     */
    public function getActionLogObjectForLocal(string $kigyoCd, string $tenpoCd): AspitActionLogForLocal
    {
        return new AspitActionLogForLocal($kigyoCd, $tenpoCd);
    }

    /**
     * ＳＱＬ用アクションログのオブジェクトを返却
     *
     * @param string $fileName 出力ファイル名。
     * @return AspitActionLogForSql  アクションログのオブジェクト。
     */
    public function getActionLogObjectForSql(string $fileName): AspitActionLogForSql
    {
        return new AspitActionLogForSql($fileName, $this->programId, $this->info->getAspitSession());
    }

    /**
     * ローカル用アクションログのオブジェクトを返却
     *
     * @param string $kigyoCode 企業CD。
     * @param string $tenpoCode 店舗CD。
     * @param bool   $isLocal   ローカルログの場合true
     * @return AspitActionLogForTimeRecorder  アクションログのオブジェクト。
     */
    public function getActionLogObjectForTimeRecorder(string $kigyoCode, string $tenpoCode, bool $isLocal = false): AspitActionLogForTimeRecorder
    {
        return new AspitActionLogForTimeRecorder($kigyoCode, $tenpoCode, $isLocal);
    }
}
