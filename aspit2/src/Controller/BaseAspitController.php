<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\AspitSession;
use App\Common\Logger\AspitLogger;
use App\Common\Utility\BrowserTrait;
use App\Common\Utility\DeviceTrait;
use App\Controller\Component\AspitAuthComponent;
use App\Controller\Component\AspitCsrfComponent;
use Cake\Controller\Controller;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;
use Cake\Routing\Router;
use Exception;
use PDO;
use Throwable;


/**
 * Aspit基盤コントローラー。
 *
 * Aspitの業務画面で汎用的な部分を一通り実装。
 *
 * @property AspitAuthComponent $AspitAuth
 * @property AspitCsrfComponent $AspitCsrf
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.2.6   No.17_086 isDebug()追加 by 吉村
 * @version  Rev 18.6.20  No.18_014 ポータル機能強化・updateAspitSession()を削除 by 吉村
 * @version  Rev 18.8.8   No.17_001 勤怠大改修PJ_1次（s-682） 制限ログオン処理への対応 by 吉村
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
abstract class BaseAspitController extends Controller implements AspitItem
{
    /** SQLクエリのタイムアウト秒数のデフォルト値（30秒） */
    private const QUERY_TIMEOUT_SECOND_DEFAULT = 30;

    /** @var string プログラムID */
    private $programId = '';
    /** @var array データベースコネクションのリスト */
    private $_connectionList = [];
    /** @var AspitLogger ロガー。 */
    protected $logger;
    /** @var string 画面Revision。 */
    protected $revision = '';
    /** @var bool ポップアップ画面か否か。 */
    private $_isPopup = false;

    /**
     * Aspit基盤コントローラーの初期処理。
     */
    public function initialize()
    {
        //・Controllerの処理を呼ぶ
        parent::initialize();

        //・リクエストハンドリング用コンポーネントのロード
        $this->loadComponent('RequestHandler');
        //・Cookieコンポーネントのロード（※ドメインクッキーの設定）
        $this->loadComponent('Cookie');
        $this->Cookie->configKey(AspitAuthComponent::COOKIE_ASPIT_ID, ['expires' => 0, 'path' => '/', 'secure' => $this->isHttps(), 'httpOnly' => TRUE, 'encryption' => FALSE]);
        $this->Cookie->configKey(AspitAuthComponent::COOKIE_LOGON_PAGE_TYPE, ['expires' => 0, 'path' => '/', 'secure' => FALSE, 'httpOnly' => TRUE, 'encryption' => FALSE]);
        $this->Cookie->configKey(AspitAuthComponent::COOKIE_MENU_ID, ['expires' => 0, 'path' => '/', 'secure' => FALSE, 'httpOnly' => TRUE, 'encryption' => FALSE]);
        $this->Cookie->configKey(AspitAuthComponent::COOKIE_SESSION_UPDATE, ['expires' => 0, 'path' => '/', 'secure' => FALSE, 'httpOnly' => TRUE, 'encryption' => FALSE]);
        //・認証用コンポーネントのロード
        $this->loadComponent('AspitAuth');
        //・CSRFコンポーネントのロード
        $this->loadComponent('AspitCsrf');

        //・パラメータ初期化
        $this->programId = mb_strtolower($this->name);

        //・ログ初期化
        $this->logger = new AspitLogger($this);
    }

    /**
     * HTTPSアクセスかどうかの判定処理。
     *
     * AspitIdのCookieのsecure属性設定用。
     *
     * @return bool HTTPSアクセスの場合true。
     */
    private function isHttps(): bool
    {
        $isHttps = in_array($_SERVER['SERVER_PORT'], Configure::read('Aspit.https'));
        return $isHttps;
    }

    /**
     * 制限ログオンキーの設定処理。
     *
     * この処理はコントローラーのinitialize()で呼び出す必要がある。
     *
     * @param string $restrictedLogonKey 制限ログオンキー
     */
    protected function setRestrictedLogonKey(string $restrictedLogonKey)
    {
        $this->AspitAuth->setRestrictedLogonKey($restrictedLogonKey);
        $this->Cookie->configKey($restrictedLogonKey, ['expires' => '+20 years', 'path' => '/', 'secure' => $this->isHttps(), 'httpOnly' => TRUE, 'encryption' => FALSE]);
        // 制限ログオン用のCookie設定の上書き
        $this->Cookie->setConfig($this->Cookie->configKey($restrictedLogonKey));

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
    public function beforeFilter(Event $event)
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
    public function beforeRender(Event $event)
    {
        //・DB接続解放
        $this->_connectionList = [];

        //・Aspit基盤View変数の初期化
        $this->set('programId', $this->getProgramId());

        if (!array_key_exists('_serialize', $this->viewVars) &&
            in_array($this->response->type(), ['application/json', 'application/xml'])) {
            //'application/json'の場合はシリアライズする
            $this->set('_serialize', TRUE);
        }

        //・Controllerの処理を呼ぶ
        return parent::beforeRender($event);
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
                /* @noinspection PhpUndefinedClassConstantInspection SQLServerドライバの定数が見つけてもらえないので。 */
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
        $aspitSession = $this->getAspitSession();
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
            ':AspitComCode'  => $aspitSession->logonComCode(),
            ':AspitUserId'   => $aspitSession->logonUserId(),
            ':AspitUserType' => $aspitSession->logonUserType(),
            ':AdminUserId'   => $aspitSession->adminUserId(),
            ':ClientIp'      => env('REMOTE_ADDR'),
            ':AspitID'       => $aspitSession->aspitId(),
            ':ProgramId'     => $this->getProgramId(),
            ':WorkUserType'  => $aspitSession->workUserType(),
            ':WorkComCode'   => $aspitSession->workComCode(),
            ':WorkBrcCode'   => $aspitSession->workBrcCode(),
        ];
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

    /**
     * ポップアップ画面か否かを返却する。
     *
     * @return bool ポップアップ画面か否か
     */
    public function isPopup(): bool
    {
        return $this->_isPopup;
    }

    /**
     * ポップアップ画面として設定する。
     */
    protected function setIsPopup(): void
    {
        $this->_isPopup = true;
    }

    /**
     * 指定した文字列・ファイル名・コンテンツタイプでダウンロードさせる。
     *
     * @param string $string      ダウンロード内容の文字列。
     * @param string $fileName    ファイル名。
     * @param string $contentType コンテンツタイプ（csvなど）
     * @return Response|null|static ダウンロード用のレスポンス。
     */
    protected function getDownloadResponseByString(string $string, string $fileName, string $contentType)
    {
        $response = $this->response;
        $response = $response->withType($contentType);
        // ダウンロードファイル名をセット
        $response = $response->withDownload(mb_convert_encoding($fileName, "SJIS", "UTF-8"));
        // ボディーをセット
        /* @var Response $response */
        $response = $response->withStringBody(mb_convert_encoding($string, "SJIS", "UTF-8"));
        return $response;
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
     * @return bool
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
     * デバッグモードの場合true。
     *
     * @return bool デバッグモードの場合true。
     */
    public function isDebug(): bool
    {
        return boolval(Configure::read('debug'));
    }

    /**
     * Controller->redirect()のオーバーライドメソッド。
     *
     * Redirects to given $url, after turning off $this->autoRender.
     *
     * @param string|array $url    A string or array-based URL pointing to another location within the app,
     *                             or an absolute URL
     * @param int          $status HTTP status code (eg: 301)
     * @param bool         $base   ベースパス指定済みの場合true。Controller->redirect()と同じ挙動にする場合はfalse。
     * @return Response|null
     */
    public function redirect($url, $status = 302, $base = false)
    {
        $this->autoRender = false;

        $response = $this->response;
        if ($status) {
            $response = $response->withStatus($status);
        }

        $event = $this->dispatchEvent('Controller.beforeRedirect', [$url, $response]);
        if ($event->getResult() instanceof Response) {
            return $this->response = $event->getResult();
        }
        if ($event->isStopped()) {
            return null;
        }

        if (!$response->getHeaderLine('Location')) {
            if ($base) {
                $location = $url;
            } else {
                $location = Router::url($url, true);
            }
            $response = $response->withLocation($location);
        }

        return $this->response = $response;
    }


    /**
     * 簡単ログオン向けのブラウザタイトル取得処理。
     *
     * @return string ブラウザタイトル
     */
    public function getBrowserTitle(): string
    {
        return '';
    }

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
     * セッションオブジェクトの返却。
     *
     * @return AspitSession セッションオブジェクト。
     * @see AspitItem
     */
    public function getAspitSession(): AspitSession
    {
        return new AspitSession($this->request->session());
    }

    //isPc()とisSmartphone()とisTablet()とeqDeviceType()を追加
    use DeviceTrait;

    //isEdge()を追加
    use BrowserTrait;
}
