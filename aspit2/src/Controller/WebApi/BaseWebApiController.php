<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\AspitSession;
use App\Common\Item\AspitWebApiAccessData;
use App\Common\Logger\AspitLogger;
use App\Controller\Component\AspitWebApiAuthComponent;
use Cake\Controller\Controller;
use Cake\Event\Event;
use Cake\Http\Response;
use Exception;
use PDO;
use Throwable;

/**
 * WebAPIの基盤コントローラー。
 *
 * 画面やモバイルアプリとは大幅に事情が違うので、BaseAspitControllerやBaseAppApiControllerを継承しない。
 *
 * @property AspitWebApiAuthComponent $AspitWebApiAuth
 * @category Controller
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
abstract class BaseWebApiController extends Controller implements AspitItem
{
    //region 定数
    /** SQLクエリのタイムアウト秒数のデフォルト値（30秒） */
    private const QUERY_TIMEOUT_SECOND_DEFAULT = 30;
    //endregion

    //region フィールド
    /** @var string プログラムID */
    private $programId = '';
    /** @var array データベースコネクションのリスト */
    private $_connectionList = [];
    /** @var AspitLogger ロガー。 */
    protected $logger;
    /** @var AspitWebApiAccessData アクセスAPIユーザ情報。 */
    protected $aspitWebApiAccessData;
    //endregion

    //region サブクラスに実装を要求するメソッド

    /**
     * 必要な『利用機能』を返却するメソッド。
     *
     * 必要機能なしの場合は、空文字を返却する。
     *
     * @return string 必要な『利用機能』
     */
    public abstract function getScope(): string;

    //endregion

    //region メソッド

    /**
     * 初期処理
     *
     * @throws Exception
     */
    public function initialize()
    {
        //・Controllerの処理を呼ぶ
        parent::initialize();

        //・アクセストークン認証用コンポーネントのロード
        $this->loadComponent('AspitWebApiAuth');

        //・パラメータ初期化
        $this->programId = mb_strtolower($this->name);

        //・ログ初期化
        $this->logger = new AspitLogger($this);

        //・アクセスAPIユーザ情報クラス初期化
        $this->aspitWebApiAccessData = new AspitWebApiAccessData();
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event): ?Response
    {
        //・DB接続（通常接続）
        $this->connectDatabase(ConnectionNo::STANDARD);

        return parent::beforeFilter($event);
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・DB接続解放
        $this->_connectionList = [];

        //・Controllerの処理を呼ぶ
        return parent::beforeRender($event);
    }


    /**
     * AspitWebApiAccessDataの返却
     *
     * @return AspitWebApiAccessData アクセスAPIユーザ情報。
     */
    public function getAspitWebApiAccessData(): AspitWebApiAccessData
    {
        return $this->aspitWebApiAccessData;
    }

    /**
     * DB接続処理。
     *
     * @param int $connectionNo 接続番号。
     * @return PDO 接続した、または保持していたデータベースコネクション。
     * @throws AspitException DBエラー発生時
     */
    protected function connectDatabase(int $connectionNo): PDO
    {
        try {
            if (!array_key_exists($connectionNo, $this->_connectionList)) {
                //未接続の場合、DB接続する
                $info = ConnectionNo::getConnectionInformation($connectionNo);
                $options = [
                    PDO::ATTR_ERRMODE              => PDO::ERRMODE_EXCEPTION,
                    PDO::SQLSRV_ATTR_QUERY_TIMEOUT => self::QUERY_TIMEOUT_SECOND_DEFAULT,
                    PDO::SQLSRV_ATTR_ENCODING      => PDO::SQLSRV_ENCODING_UTF8,
                ];
                $this->_connectionList[$connectionNo] = new PDO($info['dsn'], $info['user'], $info['pass'], $options);
            }
            return $this->_connectionList[$connectionNo];
        } catch (Exception $e) {
            throw new AspitException('DB接続に失敗しました。', 0, $e);
        }
    }

    /**
     * トランザクション処理。
     *
     * 自動的にトランザクションを開始した後、$callback を呼び出す。
     * 処理後、エラーが無ければ自動的にコミットし、エラーがあればロールバックする。
     *
     * @param callable $callback     トランザクションとして実行したい処理。
     * @param int      $connectionNo 接続番号
     * @return mixed $callbackの戻り値をそのまま返却する。
     * @throws AspitException エラーが発生した場合。
     */
    protected function transaction(callable $callback, int $connectionNo = 0)
    {
        $pdo = $this->getConn($connectionNo);
        $pdo->beginTransaction();
        try {
            $return = $callback();
            $pdo->commit();
            return $return;
        } catch (Throwable $e) {
            $pdo->rollBack();
            if ($e instanceof AspitDatabaseException) {
                throw $e;
            } else {
                $this->insertLErrorInfoF($e);
                if ($e instanceof AspitException) {
                    throw $e;
                } else {
                    $code = $e->getCode();
                    if (!is_int($code)) {
                        $code = CODE_UNEXPECTED_ERROR;
                    }
                    throw new AspitException(getAspitMessage(CODE_UNEXPECTED_ERROR), $code, $e);
                }
            }
        }
    }

    /**
     * [L_エラー情報F]へのエラー情報登録処理。
     *
     * ※別トランザクションとするため、自前でPDOオブジェクトを再度生成して登録する。
     *
     * @param Throwable $e 発生例外。
     */
    private function insertLErrorInfoF(Throwable $e)
    {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
        $place = basename($backtrace[1]['file']) . ':' . $backtrace[1]['line'];
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_エラー情報F]
([エラー区分]
,[エラーコード]
,[エラー詳細]
,[エラーソース]
,[発生個所]
,[サーバー名]
,[ログオン企業CD]
,[ログオンユーザID]
,[ログオン利用者区分]
,[管理者ユーザID]
,[クライアントIP]
,[SESSIONID]
,[プログラムID]
,[利用者区分]
,[企業CD]
,[店舗CD]
) VALUES
(2
,CONVERT(NUMERIC, :errorCode)
,CONVERT(VARCHAR(400), :errorDetail)
,CONVERT(VARCHAR(100), :errorSource)
,CONVERT(VARCHAR(100), :place)
,CONVERT(VARCHAR(20), :serverName)
,CONVERT(NUMERIC, :AspitComCode)
,CONVERT(VARCHAR(8), :AspitUserId)
,CONVERT(NUMERIC, :AspitUserType)
,CONVERT(VARCHAR(8), :AdminUserId)
,CONVERT(VARCHAR(20), :ClientIp)
,CONVERT(VARCHAR(20), :AspitID)
,CONVERT(VARCHAR(8), :ProgramId)
,CONVERT(NUMERIC, :WorkUserType)
,CONVERT(NUMERIC, :WorkComCode)
,CONVERT(NUMERIC, :WorkBrcCode)
)
SQL;
        $aspitWebApiAccessData = $this->getAspitWebApiAccessData();
        $errorCode = $e->getCode();
        $errorDetail = $e->getMessage();
        if (!ctype_digit($errorCode)) {
            $errorDetail = $errorCode . ':' . $errorDetail;
            $errorCode = 0;
        }
        $parameters = [
            ':errorCode'     => $errorCode,
            ':errorDetail'   => $errorDetail,
            ':errorSource'   => get_class($e),
            ':place'         => $place,
            ':serverName'    => gethostname(),
            ':AspitComCode'  => $aspitWebApiAccessData->logonComCode(),
            ':AspitUserId'   => $aspitWebApiAccessData->logonUserId(),
            ':AspitUserType' => $aspitWebApiAccessData->logonUserType(),
            ':AdminUserId'   => $aspitWebApiAccessData->adminUserId(),
            ':ClientIp'      => env('REMOTE_ADDR'),
            ':AspitID'       => $aspitWebApiAccessData->aspitId(),
            ':ProgramId'     => $this->getProgramId(),
            ':WorkUserType'  => $aspitWebApiAccessData->workUserType(),
            ':WorkComCode'   => $aspitWebApiAccessData->workComCode(),
            ':WorkBrcCode'   => $aspitWebApiAccessData->workBrcCode(),
        ];
        if ($parameters[':AspitComCode'] === '') $parameters[':AspitComCode'] = 0;
        if ($parameters[':AspitUserType'] === '') $parameters[':AspitUserType'] = 0;
        if ($parameters[':WorkUserType'] === '') $parameters[':WorkUserType'] = 0;
        if ($parameters[':WorkComCode'] === '') $parameters[':WorkComCode'] = 0;
        if ($parameters[':WorkBrcCode'] === '') $parameters[':WorkBrcCode'] = 0;
        $traceParameters = array_map(function ($value) {
            return "'" . str_replace("'", "''", $value) . "'";
        }, $parameters);

        //SQL発行
        try {
            $info = ConnectionNo::getConnectionInformation(ConnectionNo::STANDARD);
            $pdo = new PDO($info['dsn'], $info['user'], $info['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute($parameters)) {
                $this->logger->sqlTrace($sql, $traceParameters);
            } else {
                $this->logger->sqlError($sql, $traceParameters);
            }
            $stmt = NULL;
            $pdo = NULL;
        } catch (Exception $e) {
            //ignore
        }
    }


    //endregion

    //region AspitItemとして実装が必要なメソッド群
    /**
     * 保持しているプログラムIDの返却。
     *
     * @return string 保持しているプログラムID。
     * @see AspitItem
     */
    public function getProgramId(): string
    {
        return $this->programId;
    }

    /**
     * 保持しているデータベースコネクションの返却。
     *
     * @param int $connectionNo 接続番号
     * @return PDO 保持しているデータベースコネクション。
     * @see AspitItem
     */
    public function getConn(int $connectionNo = 0): PDO
    {
        if (!$connectionNo) {
            $connectionNo = ConnectionNo::STANDARD;
        }
        return $this->_connectionList[$connectionNo];
    }

    /**
     * 保持しているロガーの返却。
     *
     * @return AspitLogger 保持しているロガー。
     * @see AspitItem
     */
    public function getLogger(): AspitLogger
    {
        return $this->logger;
    }

    /**
     * セッションオブジェクトの返却（代用オブジェクトの返却）。
     *
     * @return AspitSession セッションオブジェクト（代用）。
     * @see AspitItem
     */
    public function getAspitSession(): AspitSession
    {
        return $this->getAspitWebApiAccessData();
    }
    //endregion
}
