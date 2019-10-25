<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao;

//インポート
use App\Common\Enum\RecompileOption;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitPDOException;
use App\Common\Item\AspitItem;
use App\Common\Item\AspitSession;
use App\Common\Logger\AspitLogger;
use PDO;
use PDOException;


/**
 * Aspit基盤用DAOの基底クラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.10.22 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) prepareForBatch()を追加 by 吉村
 */
abstract class BaseAspitDao
{
    /** @var string プログラムID。 */
    protected $programId;
    /** @var int 接続番号 */
    protected $connectionNo;
    /** @var PDO データベースコネクション。 */
    protected $conn;
    /** @var AspitLogger ロガー。 */
    protected $logger;
    /** @var AspitItem Aspit基盤情報。 */
    protected $info;
    /** @var int RecompileOption。 */
    protected $recompileOption = RecompileOption::ANALYZE;

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info         Aspit基盤情報。
     * @param int       $connectionNo 接続番号
     */
    public function __construct(AspitItem $info, int $connectionNo = 0)
    {
        $this->programId = $info->getProgramId();
        $this->connectionNo = $connectionNo;
        $this->conn = $info->getConn($connectionNo);
        $this->logger = $info->getLogger();
        $this->info = $info;
    }

    /**
     * デストラクタ。
     *
     * 念のため、データベースコネクションの参照を明示的に開放する。
     */
    function __destruct()
    {
        $this->conn = NULL;
    }

    /**
     * 接続番号。
     *
     * @return int 接続番号
     */
    public function getConnectionNo(): int
    {
        return $this->connectionNo;
    }

    /**
     * AspitIDの取得処理。
     *
     * @return string AspitID。
     */
    protected function getAspitID(): string
    {
        return $this->info->getAspitSession()->aspitId();
    }

    /**
     * セッションオブジェクトの返却。
     *
     * @return AspitSession セッションオブジェクト。
     */
    protected function getAspitSession(): AspitSession
    {
        return $this->info->getAspitSession();
    }

    /**
     * メッセージの取得処理。
     *
     * @param int   $code       メッセージのコード。
     * @param mixed $parameters 置換用のパラメータ。
     * @return string 取得メッセージ。
     */
    protected function getMessage(int $code, ...$parameters): string
    {
        return getAspitMessage($code, ...$parameters);
    }

    /**
     * 指定された値が空でないかどうか、判定する。
     *
     * !empty($value) に近いが、文字列は '' のみがfalseのため '0' はtrueを返す。
     *
     * @param mixed $value 判定対象の値
     * @return bool 指定された値が空でない場合にtrue
     */
    protected function notEmpty($value): bool
    {
        if (is_string($value)) {
            return ($value !== '');
        } else {
            return ($value) ? true : false;
        }
    }

    /**
     * SQL文を実行する準備を行い、プリペアドステートメントクラスのオブジェクトを返す。
     *
     * @param string $sql                SQL文。
     * @param int    $queryTimeoutSecond タイムアウト秒数
     * @param int    $recompileOption    RecompileOptionの定数（NONE(1):RECOMPILEなし、ANALYZE(2):要否を解析、FORCE(3):RECOMPILEあり）
     * @param array  $options            PDO::prepareのdriver_optionsを参照。
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function prepare(string $sql, int $queryTimeoutSecond = 0, int $recompileOption = 0, array $options = []): AspitStatement
    {
        if ($recompileOption === 0) {
            $recompileOption = $this->recompileOption;
        }
        $sql = $this->addSqlToOptionRecompile($sql, $recompileOption);
        if ($queryTimeoutSecond > 0) {
            $options += [PDO::SQLSRV_ATTR_QUERY_TIMEOUT => $queryTimeoutSecond];
        }
        try {
            $stmt = $this->conn->prepare($sql, $options);
        } catch (PDOException $e) {
            throw new AspitPDOException($e);
        }
        if ($stmt) {
            return new AspitStatement($stmt, $this->info);
        } else {
            //こちらには来ないはず。
            throw new AspitDatabaseException('PDO::prepare失敗：' . implode(",", $this->conn->errorInfo()));
        }
    }

    /**
     * AspitStatementForBatchを返却するprepare()メソッド。
     *
     * @param string $sql                SQL文。
     * @param int    $queryTimeoutSecond タイムアウト秒数
     * @param int    $recompileOption    RecompileOptionの定数（NONE(1):RECOMPILEなし、ANALYZE(2):要否を解析、FORCE(3):RECOMPILEあり）
     * @param array  $options            PDO::prepareのdriver_optionsを参照。
     * @return AspitStatementForBatch プリペアドステートメントクラスのオブジェクト。
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function prepareForBatch(string $sql, int $queryTimeoutSecond = 0, int $recompileOption = 0, array $options = []): AspitStatementForBatch
    {
        if ($recompileOption === 0) {
            $recompileOption = $this->recompileOption;
        }
        $sql = $this->addSqlToOptionRecompile($sql, $recompileOption);
        if ($queryTimeoutSecond > 0) {
            $options += [PDO::SQLSRV_ATTR_QUERY_TIMEOUT => $queryTimeoutSecond];
        }
        try {
            $stmt = $this->conn->prepare($sql, $options);
        } catch (PDOException $e) {
            throw new AspitPDOException($e);
        }
        if ($stmt) {
            return new AspitStatementForBatch($stmt, $this->info);
        } else {
            //こちらには来ないはず。
            throw new AspitDatabaseException('PDO::prepare失敗：' . implode(",", $this->conn->errorInfo()));
        }
    }

    /**
     * SQL文にOPTION(RECOMPILE)句を付与して返却する。
     *
     * @param string $sql             SQL文。
     * @param int    $recompileOption RecompileOption。
     * @return string SQL文。
     */
    private function addSqlToOptionRecompile(string $sql, int $recompileOption): string
    {
        if ($recompileOption === RecompileOption::NONE) {
            return $sql;
        }
        if (strContains($sql, 'OPTION')) {
            //既にOPTIONがあるなら、RECOMPILEの追加なし
            return $sql;
        }
        if ($recompileOption === RecompileOption::ANALYZE) {
            preg_match_all('/(FROM|JOIN)/i', $sql, $match);
            if (count($match[0]) <= 1) {
                //FROMとJOINが合わせて1個以下の場合、RECOMPILEの追加なし
                return $sql;
            }
        }
        //OPTION(RECOMPILE)の付与
        $sql = trim($sql);
        if (substr($sql, -1) === ';') {
            return substr($sql, 0, -1) . ' OPTION(RECOMPILE);';
        } else {
            return $sql . ' OPTION(RECOMPILE)';
        }
    }

    /**
     * SQLの曖昧LIKE検索用の文字列にフォーマットする。
     *
     * @param string $value 入力文字列。
     * @return string 曖昧LIKE検索用の文字列。
     */
    protected function formatToFuzzySearch(string $value): string
    {
        return '%' . preg_replace(['/\[/', '/_/', '/%/'], ['[[]', '[_]', '[%]'], $value) . '%';
    }

    /**
     * SQLの前方一致LIKE検索用の文字列にフォーマットする。
     *
     * @param string $value 入力文字列。
     * @return string 前方一致LIKE検索用の文字列。
     */
    protected function formatToForwardMatch(string $value): string
    {
        return preg_replace(['/\[/', '/_/', '/%/'], ['[[]', '[_]', '[%]'], $value) . '%';
    }

    /**
     * SQLの後方一致LIKE検索用の文字列にフォーマットする。
     *
     * @param string $value 入力文字列。
     * @return string 後方一致LIKE検索用の文字列。
     */
    protected function formatToBackwardMatch(string $value): string
    {
        return '%' . preg_replace(['/\[/', '/_/', '/%/'], ['[[]', '[_]', '[%]'], $value);
    }
}
