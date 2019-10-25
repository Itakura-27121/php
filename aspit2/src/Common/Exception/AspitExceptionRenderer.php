<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use App\Common\Enum\ConnectionNo;
use Cake\Core\Configure;
use Cake\Error\ExceptionRenderer;
use Cake\Log\Log;
use Cake\View\Exception\MissingLayoutException;
use Cake\View\Exception\MissingTemplateException;
use Exception;
use PDO;


/**
 * Aspit独自のException Renderer。
 *
 * 殆ど、Cake\Error\ExceptionRendererのまま。
 *
 * @category ExceptionRenderer
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class AspitExceptionRenderer extends ExceptionRenderer
{

    /**
     * Get template for rendering exception info.
     *
     * @param \Exception $exception Exception instance.
     * @param string     $method    Method name.
     * @param int        $code      Error code.
     * @return string Template name
     */
    protected function _template(Exception $exception, $method, $code)
    {
        if ($exception instanceof SessionTimeoutException) {
            //SessionTimeoutExceptionの場合、デバッグモードか否かを問わず、session_timeout.ctpを使う。
            return 'sessionTimeout';
        }
        if ($exception instanceof UnauthorizedAccessException) {
            //UnauthorizedAccessException、デバッグモードか否かを問わず、unauthorized_access.ctpを使う。
            return 'unauthorizedAccess';
        }
        if ($exception instanceof UnusableDeviceException) {
            //UnusableDeviceException、デバッグモードか否かを問わず、unusable_device.ctpを使う。
            return 'unusableDevice';
        }
        if ($exception instanceof LogonInitializeException) {
            //LogonInitializeException、デバッグモードか否かを問わず、logon_initialize.ctpを使う。
            return 'logonInitialize';
        }
        if (Configure::read('debug')) {
            if ($exception instanceof MissingTemplateException || $exception instanceof MissingLayoutException) {
                return parent::_template($exception, $method, $code);
            }
        }
        if ($code >= 500) {
            if ($this->insertLErrorInfoF($exception) === 0) {
                return 'sessionTimeout';
            }
        }
        return parent::_template($exception, $method, $code);
    }

    /**
     * Generate the response using the controller object.
     *
     * @param string $template The template to render.
     * @return \Cake\Http\Response A response object that can be sent.
     */
    protected function _outputMessage($template)
    {
        if ($this->error instanceof SessionTimeoutException) {
            if ($this->error->getActionUrl()) {
                $this->controller->set('spCode', 1);
            } else {
                $this->controller->set('spCode', 2);
            }
            $this->controller->viewVars['_serialize'][] = 'spCode';
        }
        return parent::_outputMessage($template);
    }


    /**
     * [L_エラー情報F]へのエラー情報登録処理。
     *
     * ※別トランザクションとするため、自前でPDOオブジェクトを再度生成して登録する。
     *
     * @param Exception $e 発生例外。
     * @return int 登録件数。データベースエラー時は-1。
     */
    private function insertLErrorInfoF(Exception $e): int
    {
        $programId = 'error';
        try {
            if ($this->controller->name) {
                $programId = mb_strtolower($this->controller->name);
            }
            $place = basename($e->getFile()) . ':' . $e->getLine();
            $aspitID = $this->controller->request->getCookie('AspitID');
            //SQL構築
            /** @noinspection SpellCheckingInspection 「GrobalIP」はスペルミスだがDB項目なのでやむなし */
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
) 
SELECT
 1 AS [エラー区分]
,CONVERT(NUMERIC, :errorCode) AS [エラーコード]
,CONVERT(VARCHAR(400), :errorDetail) AS [エラー詳細]
,CONVERT(VARCHAR(100), :errorSource) AS [エラーソース]
,CONVERT(VARCHAR(100), :place) AS [発生個所]
,CONVERT(VARCHAR(20), :serverName) AS [サーバー名]
,CONVERT(NUMERIC, [Session_ComCD]) AS [ログオン企業CD]
,CONVERT(VARCHAR(8), [Session_LogonId]) AS [ログオンユーザID]
,CONVERT(NUMERIC, [Session_ComType]) AS [ログオン利用者区分]
,CONVERT(VARCHAR(8), [Session_Admin_LogonID]) AS [管理者ユーザID]
,CONVERT(VARCHAR(20), [GrobalIP]) AS [クライアントIP]
,CONVERT(VARCHAR(20), [AspitID]) AS [SESSIONID]
,CONVERT(VARCHAR(8), :ProgramId) AS [プログラムID]
,CONVERT(NUMERIC, [Session_WK_ComType]) AS [利用者区分]
,CONVERT(NUMERIC, [Session_WK_ComCD]) AS [企業CD]
,CONVERT(NUMERIC, [Session_WK_BrcCD]) AS [店舗CD]
 FROM [Z_ログオン情報]
 WHERE [AspitID] = :AspitID
 AND [有効期限日時] > GETDATE()
SQL;
            $parameters = [
                ':errorCode'   => $e->getCode(),
                ':errorDetail' => $e->getMessage(),
                ':errorSource' => get_class($e),
                ':place'       => $place,
                ':serverName'  => gethostname(),
                ':ProgramId'   => $programId,
                ':AspitID'     => $aspitID,
            ];
            $traceParameters = array_map(function ($value) {
                return "'" . str_replace("'", "''", $value) . "'";
            }, $parameters);
            //SQL発行
            $info = ConnectionNo::getConnectionInformation(ConnectionNo::STANDARD);
            $pdo = new PDO($info['dsn'], $info['user'], $info['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
            $stmt = $pdo->prepare($sql);
            try {
                if ($stmt->execute($parameters)) {
                    return $stmt->rowCount();
                } else {
                    $this->sqlError($sql, $traceParameters, $programId);
                    return -1;
                }
            } finally {
                $stmt = NULL;
                $pdo = NULL;
            }
        } catch (Exception $ex) {
            //最終防衛線なのでException何でもcatch
            Log::error($ex->getMessage(), ['scope' => [$programId]]);
            Log::error($ex->getTraceAsString(), ['scope' => [$programId]]);
            return -1;
        }
        return -1;
    }

    /**
     * SQL出力内容の詳細エラーログ出力処理。
     *
     * @param string $queryString SQLクエリ文字列。
     * @param array  $parameters  バインドされたパラメータ。
     * @param string $programId   プログラムID。
     */
    private function sqlError(string $queryString, array $parameters, string $programId)
    {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
        $function = basename($backtrace[2]['class']) . $backtrace[2]['type'] . $backtrace[2]['function'];
        $place = basename($backtrace[1]['file']) . ':' . $backtrace[1]['line'];
        $sql = str_replace(array_keys($parameters), array_values($parameters), $queryString);
        Log::error($function . '(' . $place . ')' . ' SQL：' . PHP_EOL . $sql . PHP_EOL, ['scope' => [$programId]]);
    }
}
