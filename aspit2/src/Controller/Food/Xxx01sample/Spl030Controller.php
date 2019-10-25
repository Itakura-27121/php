<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitXxx01sampleController;
use App\Controller\Food\Xxx01sample\Dao\Spl030Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「ソース更新用画面」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx01sample/spl030/ と対応。
 *
 * @category Controller
 * @version  Rev 19.10.16 No.YY_nnn Git導入 新規作成 by 吉村
 */
class Spl030Controller extends BaseAspitXxx01sampleController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.10.16';
    /** 履歴表示件数　直近15件 */
    const HISTORY_LIMIT_COUNT = 15;
    //endregion

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //ツール機能なのでログオンチェック無し
        $this->AspitAuth->disableLogonValidator();
        $this->AspitAuth->disableAuthorizeValidator();
        /** @noinspection SpellCheckingInspection */
        if (!in_array(strtolower(gethostname()), ['cos1151', 'aspitapdev2012'])) {
            //特定のマシン以外からのアクセスをＮＧとしておく
            throw new UnauthorizedAccessException('');
        }
    }


    /**
     * ソース更新用画面初期表示。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl030/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('ソース更新用画面初期表示');
        $this->logger->debug('Spl030Controller->index：ソース更新用画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            $this->mainTitle = 'ソース更新用画面';
            $this->subTitle = 'Exe起動サンプル(簡易)も兼ねる';

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_KICK_EXE_PULL', 'spl030', 'kickExePull');
            $this->addJsUrlParameter('URL_WAIT_PULL', 'spl030', 'waitPull');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'spl030', 'loadHistoryLayer');
        } catch (AspitException $e) {
            $this->logger->error('Spl030Controller->index：ソース更新用画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 最新化要求。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl030/kickExePull で呼ばれる。
     */
    public function kickExePull()
    {
        $this->logger->operation('最新化要求');
        $this->logger->debug('Spl030Controller->kickExePull：最新化要求' . var_export($this->request->getData(), TRUE));

        //・最新化要求バッチを起動： SPL090/SPL090.exe バッチ処理ID (php|php-hard|asp|asp-hard)
        $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL090' . DS . 'SPL090.exe {batchId} ' . $this->request->getData('target');
        $this->logger->debug('Spl030Controller->kickExePull：バッチ起動：' . $command);
        $result = $this->requestBatchCommand($command);
        $batchId = $result['batchId'];
        if ($batchId === '') {
            $resultCode = $result['resultCode'];
        } else {
            $resultCode = CODE_SUCCESSFUL;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'batchId'));
    }

    /**
     * Php最新化待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl030/waitPull で呼ばれる。
     */
    public function waitPull()
    {
        $this->logger->operation('Php最新化待ち合わせ処理');
        $this->logger->debug('Spl030Controller->waitPull：Php最新化待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・待ち合わせ処理
        $result = $this->selectBatchStatus($this->request->getData('batchId'));

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl030/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Spl030Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Spl030Dao($this);
        $limitCount = Spl030Controller::HISTORY_LIMIT_COUNT;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・[Z_バッチ起動サービス管理]のレコード取得
            $this->logger->debug('Spl030Controller->loadHistoryLayer：[Z_バッチ起動サービス管理]のレコード取得');
            $historyList = $dao->selectHistory($limitCount);

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($historyList as $history) {
                if ($history['バッチ処理進捗率'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($history['実行日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Spl030Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'historyList', 'existsProcessing', 'openTimestamp', 'limitCount'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        //if ($this->isSmartphone()) {
        //    $this->viewTheme = 'Smartphone';
        //}
        //if ($this->isTablet()) {
        //    $this->viewTheme = 'Tablet';
        //}
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        return '';
    }

    //endregion
}
