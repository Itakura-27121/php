<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitXxx01sampleController;
use App\Controller\Food\Xxx01sample\Dao\Spl100Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「リリースファイル対象案件管理」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx01sample/spl100/ と対応。
 *
 * @category Controller
 * @version  Rev 19.12.24 No.52 社内環境対応 新規作成 by 吉村
 */
class Spl100Controller extends BaseAspitXxx01sampleController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.12.24';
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
     * リリースファイル対象案件管理画面初期表示。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl100/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('リリースファイル対象案件管理画面初期表示');
        $this->logger->debug('Spl100Controller->index：リリースファイル対象案件管理画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            $this->mainTitle = 'リリースファイル対象案件管理';
            $this->subTitle = '[管理_リリース案件マスタ]に『案件No』を登録するための画面です。重複ＮＧ。';
            $this->browserTitle = 'リリースファイル対象案件管理';

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MAIN', 'spl100', 'loadMain');
            $this->addJsUrlParameter('URL_UPDATE_RECORD', 'spl100', 'updateRecord');
            $this->addJsUrlParameter('URL_SPL110', 'spl110', 'index');
        } catch (AspitException $e) {
            $this->logger->error('Spl100Controller->index：リリースファイル対象案件管理画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * メイン部ロード。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl100/loadMain で呼ばれる。
     */
    public function loadMain()
    {
        $this->logger->operation('メイン部ロード');
        $this->logger->debug('Spl100Controller->loadMain：メイン部ロード' . var_export($this->request->getData(), TRUE));

        $dao = new Spl100Dao($this);
        try {
            $mainDataList = $dao->selectMainDataList();
            if ($mainDataList) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Spl100Controller->loadMain：メイン部ロードエラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'mainDataList'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl100/updateRecord で呼ばれる。
     */
    public function updateRecord()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Spl100Controller->updateRecord：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Spl100Dao($this);

        //・更新処理
        try {
            $result = $this->transaction(function () use ($dao, $requestData) {
                $result = $requestData + ['resultCode' => CODE_DB_ERROR];
                switch ($requestData['action']) {
                    case 'insert':
                        $this->logger->debug('Spl100Controller->updateRecord：[管理_リリース案件マスタ]登録');
                        $dao->insertRecord($requestData['newNo'], $requestData['newName'], $requestData['keyId']);
                        $result['resultCode'] = CODE_SUCCESSFUL;
                        break;
                    case 'update':
                        $this->logger->debug('Spl100Controller->updateRecord：[管理_リリース案件マスタ]更新');
                        $dao->updateRecord($requestData['backupNo'], $requestData['newNo'], $requestData['newName']);
                        $result['resultCode'] = CODE_SUCCESSFUL;
                        break;
                    case 'delete':
                        $this->logger->debug('Spl100Controller->updateRecord：[管理_リリース案件マスタ]削除');
                        $dao->deleteRecord($requestData['backupNo']);
                        $result['resultCode'] = CODE_SUCCESSFUL;
                        break;
                }
                return $result;
            }, $dao->getConnectionNo());

            $this->logger->debug('Spl100Controller->updateRecord：更新処理成功');
        } catch (AspitException $e) {
            $this->logger->error('Spl100Controller->updateRecord：更新処理エラー', $e);
            $result = $requestData;
            $result['resultCode'] = $e->getCode();
            switch ($requestData['action']) {
                case 'insert':
                    $result['resultMessage'] = $this->getMessage(CODE_INSERT_FAILED);
                    break;
                case 'update':
                    $result['resultMessage'] = $this->getMessage(CODE_UPDATE_FAILED);
                    break;
                case 'delete':
                    $result['resultMessage'] = $this->getMessage(CODE_DELETE_FAILED);
                    break;
            }
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set($result);
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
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
