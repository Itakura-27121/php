<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitXxx01sampleController;
use App\Controller\Food\Xxx01sample\Dao\Spl110Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「リリース対象（SVF・TABLE）登録」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx01sample/spl110/ と対応。
 *
 * @category Controller
 * @version  Rev 20.1.9   No.52 社内環境対応 新規作成 by 吉村
 */
class Spl110Controller extends BaseAspitXxx01sampleController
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
        if (!in_array(strtolower(gethostname()), ['cos1151', 'aspitapdev2019'])) {
            //特定のマシン以外からのアクセスをＮＧとしておく
            throw new UnauthorizedAccessException('');
        }
        $this->setIsPopup();
    }


    /**
     * リリース対象（SVF・TABLE）登録画面初期表示。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl110/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('リリース対象（SVF・TABLE）登録画面初期表示');
        $this->logger->debug('Spl110Controller->index：リリース対象（SVF・TABLE）登録画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            $this->mainTitle = 'リリース対象（SVF・TABLE）登録';
            $this->subTitle = 'リリース対象（SVF・TABLE）を[管理_リリース案件SVFマスタ],[管理_リリース案件テーブルマスタ]に登録するための画面です。';
            $this->browserTitle = 'リリース対象（SVF・TABLE）登録';

            //・変数初期化処理
            $matterNo = $this->request->getQuery('no');
            $dao = new Spl110Dao($this);
            $fileInfoListList = $dao->selectFileInfoListList($matterNo);


            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE_RECORD', 'spl110', 'updateRecord');

            $this->addJsStringParameter('MATTER_NO', $matterNo);

            //・画面固有View変数の初期化
            $this->set(compact('matterNo', 'fileInfoListList'));
        } catch (AspitException $e) {
            $this->logger->error('Spl110Controller->index：リリース対象（SVF・TABLE）登録画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/spl110/updateRecord で呼ばれる。
     */
    public function updateRecord()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Spl110Controller->updateRecord：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Spl110Dao($this);

        //・更新処理
        try {
            $result = $this->transaction(function () use ($dao, $requestData) {
                $result = $requestData + ['resultCode' => CODE_DB_ERROR];
                switch ($requestData['action']) {
                    case 'insertSvf':
                        $this->logger->debug('Spl110Controller->updateRecord：[管理_リリース案件SVFマスタ]登録');
                        $dao->insertSvfRecord($requestData['matterNo'], $requestData['fileName'], $requestData['remarks']);
                        $result['resultCode'] = CODE_SUCCESSFUL;
                        break;
                    case 'updateSvf':
                        $this->logger->debug('Spl110Controller->updateRecord：[管理_リリース案件SVFマスタ]更新');
                        $dao->updateSvfRecord($requestData['matterNo'], $requestData['fileName'], $requestData['remarks']);
                        $result['resultCode'] = CODE_SUCCESSFUL;
                        break;
                    case 'deleteSvf':
                        $this->logger->debug('Spl110Controller->updateRecord：[管理_リリース案件SVFマスタ]削除');
                        $dao->deleteSvfRecord($requestData['matterNo'], $requestData['fileName']);
                        $result['resultCode'] = CODE_SUCCESSFUL;
                        break;
                    case 'insertTable':
                        $this->logger->debug('Spl110Controller->updateRecord：[管理_リリース案件テーブルマスタ]登録');
                        $dao->insertTableRecord($requestData['matterNo'], $requestData['tableName'], $requestData['content']);
                        $result['resultCode'] = CODE_SUCCESSFUL;
                        break;
                    case 'updateTable':
                        $this->logger->debug('Spl110Controller->updateRecord：[管理_リリース案件テーブルマスタ]更新');
                        $dao->updateTableRecord($requestData['matterNo'], $requestData['tableName'], $requestData['content']);
                        $result['resultCode'] = CODE_SUCCESSFUL;
                        break;
                    case 'deleteTable':
                        $this->logger->debug('Spl110Controller->updateRecord：[管理_リリース案件テーブルマスタ]削除');
                        $dao->deleteTableRecord($requestData['matterNo'], $requestData['tableName']);
                        $result['resultCode'] = CODE_SUCCESSFUL;
                        break;
                }
                return $result;
            }, $dao->getConnectionNo());

            $this->logger->debug('Spl110Controller->updateRecord：更新処理成功');
        } catch (AspitException $e) {
            $this->logger->error('Spl110Controller->updateRecord：更新処理エラー', $e);
            $result = $requestData;
            $result['resultCode'] = $e->getCode();
            switch ($requestData['action']) {
                case 'insertSvf':
                case 'insertTable':
                    $result['resultMessage'] = $this->getMessage(CODE_INSERT_FAILED);
                    break;
                case 'updateSvf':
                case 'updateTable':
                    $result['resultMessage'] = $this->getMessage(CODE_UPDATE_FAILED);
                    break;
                case 'deleteSvf':
                case 'deleteTable':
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
