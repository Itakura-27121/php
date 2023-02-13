<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal;

//CakePHP
use Cake\Core\Configure;
use Cake\Event\Event;

//App\Common
use App\Common\Exception\AspitException;

//App\Controller
use App\Controller\BaseAspitController;
use App\Controller\Portal\Dao\HeaderDao;
use App\Common\Enum\UserType;
use Cake\Routing\Router;
use App\Common\Utility\AspitPath;
use App\Common\Utility\Portal\PortalResponse;
use App\Common\Dao\Food\MntSubtitleDao;
use App\Common\Dao\Food\ZBatchServiceDao;
use App\Common\Exception\AspitSocketException;

/**
 * Aspitポータル基盤コントローラー。
 *
 * PHP版の暫定版。
 *
 * @category Controller
 */
abstract class BaseAspitPortalFastController extends BaseAspitPortalController
{
    /** @var string 画面タイトル部メインタイトル文字列。 */
    protected $mainTitle = '';
    /** @var string 画面タイトル部サブタイトル文字列。 */
    protected $subTitle = '';

    /**
     * 画面初期表示処理用の共通処理。
     *
     * index()アクションの中で呼び出されることを想定。
     *
     * @param string $browserTitle ブラウザタイトル
     */
    protected function initializeForPortalFastIndex(int $titleId, int $titleNo)
    {
        // タイトル取得
        $dao = new MntSubtitleDao($this);
        $row = $dao->selectTitle($titleId,$titleNo);
        $browserTitle = $row['ﾌﾟﾛｸﾞﾗﾑ名'];
        $this->mainTitle = $row['ﾌﾟﾛｸﾞﾗﾑ名'];
        $this->subTitle = $row['ｻﾌﾞﾀｲﾄﾙ'];
        parent::initializeForPortalIndex($browserTitle);
    }

    /**
     * コマンド起動要求処理。(※BaseAspitFoodControllerよりコピー)
     *
     * コマンドに{batchId}が含まれる場合、バッチ処理ID で置換します。
     *
     * @param string $command コマンド
     * @return mixed[] ['resultCode'=>結果コード,'resultMessage'=>結果メッセージ,'batchId'=>バッチ処理ID]
     */
    protected function requestBatchCommand(string $command): array
    {
        try {
            //[Z_バッチ起動サービス管理]にレコード登録＆処理ID取得
            $batchId = $this->insertBatchCommand($command);
        } catch (AspitException $e) {
            $this->logger->error("requestBatchCommand failed. code={$e->getCode()}, message={$e->getMessage()}");
            return ['resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR), 'batchId' => ''];
        }
        //AspitBatchStartServiceに処理IDを通知
        return $this->requestBatchCommandByBatchId($batchId);
    }

    /**
     * [Z_バッチ起動サービス管理]へのコマンド登録処理。(※BaseAspitFoodControllerよりコピー)
     *
     * コマンドに{batchId}が含まれる場合、バッチ処理ID で置換します。
     *
     * @param string $command コマンド
     * @return string バッチ処理ID
     * @throws AspitException DBエラー発生時
     */
    protected function insertBatchCommand(string $command): string
    {
        //[Z_バッチ起動サービス管理]にレコード登録＆処理ID取得
        $batchDao = new ZBatchServiceDao($this);
        return $batchDao->insertCommand($this->getProgramId(), $command);
    }

    /**
     * バッチ処理IDによるコマンド起動要求処理。(※BaseAspitFoodControllerよりコピー)
     *
     * @param string $batchId バッチ処理ID
     * @return mixed[] ['resultCode'=>結果コード,'resultMessage'=>結果メッセージ,'batchId'=>バッチ処理ID]
     */
    protected function requestBatchCommandByBatchId(string $batchId): array
    {
        try {
            //AspitBatchStartServiceに処理IDを通知
            $ip = Configure::read('Aspit.batch.StartService.ip');
            $port = Configure::read('Aspit.batch.StartService.port');
            // ソケット接続
            if (($socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP)) === false) {
                //ソケットの作成に失敗
                $socketErrorCode = socket_last_error();
                $message = 'ソケットの作成に失敗しました。' . "コード={$socketErrorCode}：";
                $message .= trim(mb_convert_encoding(socket_strerror($socketErrorCode), 'UTF-8', 'SJIS,ASCII,JIS,EUC-JP,UTF-8'));
                throw new AspitSocketException($message);
            }
            if (socket_connect($socket, $ip, $port) === false) {
                //ソケットの接続に失敗
                $socketErrorCode = socket_last_error();
                $message = 'AspitBatchStartServiceへの接続に失敗しました。' . "コード={$socketErrorCode}：";
                $message .= trim(mb_convert_encoding(socket_strerror($socketErrorCode), 'UTF-8', 'SJIS,ASCII,JIS,EUC-JP,UTF-8'));
                throw new AspitSocketException($message);
            }
            // 非ブロックモードに設定
            socket_set_nonblock($socket);
            //処理ID送信
            socket_write($socket, $batchId, strlen($batchId));
            //通信終了
            socket_close($socket);
            //結果返却
            return ['resultCode' => CODE_SUCCESSFUL, 'resultMessage' => '', 'batchId' => $batchId];
        } catch (AspitException $e) {
            $this->logger->error("requestBatchCommand failed. code={$e->getCode()}, message={$e->getMessage()}");
            return ['resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR), 'batchId' => ''];
        }
    }

    /**
     * 画面JavaScriptの文字列変数初期化用パラメータ追加処理。(※BaseAspitFoodControllerよりコピー)
     *
     * @param string $parameterName JavaScript変数名
     * @param string $value         値
     */
    protected function addJsStringParameter(string $parameterName, string $value)
    {
        if ($this->validateJsParameterName($parameterName)) {
            $this->jsParameters['string'][] = ['const' => $parameterName, 'value' => $value];
        }
    }

}
