<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfm21Dao;


/**
 * 「原価分析グループ登録」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfm21/ と対応。
 *
 * @category Controller
 * @version  Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */
class Tmfm21Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.7.5';
    //endregion

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //対応不可端末処理
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        //ポップアップ画面設定
        $this->setIsPopup();
    }


    /**
     * 初期表示処理
     *
     * URL:/ASPIT_BASE/food/master/tmfm21/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('ポップアップ画面初期表示');
        $this->logger->debug('Tmfm21Controller->index：ポップアップ画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13073, 1);

            //・変数初期化処理
            $requestData = $this->request->getData();
            $dao = new Tmfm21Dao($this);

            //・必須マスタ存在チェック
            if (!$dao->selectExistKigyo()) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            if (!$dao->selectExistMenuGroup()) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'メニューグループ'));
                return;
            }
            if (!$dao->selectExistDaibunrui()) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'));
                return;
            }

            //・入力番号チェック
            if ($requestData['groupCode']) {
                //更新の場合
                $requestData['insertFlag'] = false;
                try {
                    $groupName = $dao->selectGroupName($requestData['groupCode']);
                } catch (AspitNoRecordException $e) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_DELETED, '分析グループ', $requestData['groupCode']));
                    return;
                }
            } else {
                //登録の場合
                $requestData['insertFlag'] = true;
                $groupName = '';
                try {
                    $dao->selectUnusedNumber();
                } catch (AspitNoRecordException $e) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', '原価分析グループはこれ以上作成できません。');
                    return;
                }
            }

            //・初期値取得
            $menuGroupMeisaiData = $dao->selectMenuGroupMeisai($requestData['groupCode']);
            $daibunruiMeisaiData = $dao->selectDaibunruiMeisai($requestData['groupCode']);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tmfm21', 'updateRecords');

            //・画面固有View変数の初期化
            $this->set(compact('requestData', 'menuGroupMeisaiData', 'daibunruiMeisaiData', 'groupName'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfm21Controller->index：ポップアップ画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * データ更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm21/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfm21Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();
        $dao = new Tmfm21Dao($this);

        try {
            list($resultCode, $resultMessage) = $this->transaction(function () use ($dao, $requestData) {
                $resultCode = "";
                $resultMessage = "";
                switch ($requestData['action']) {
                    case "insert":
                        //空き番号取得処理
                        try {
                            $requestData['groupCode'] = $dao->selectUnusedNumber();
                        } catch (AspitNoRecordException $e) {
                            $resultCode = CODE_INSERT_NO_RECORD;
                            $resultMessage = "原価分析グループの作成が重複しました。\nもう一度新規作成ボタンからやり直してください。";
                            break;
                        }
                        //分析グループ登録
                        $dao->insertGenka($requestData['groupCode'], $requestData['groupName']);
                        //メニューグループ登録
                        $dao->deleteMenuGroup_beforeInsert($requestData['groupCode']);
                        $dao->insertMenuGroup($requestData);
                        $dao->deleteMenuGroup_afterInsert($requestData['groupCode']);
                        //大分類登録
                        $dao->deleteDaibunrui_beforeInsert($requestData['groupCode']);
                        $dao->insertDaibunrui($requestData);
                        $dao->deleteDaibunrui_afterInsert($requestData['groupCode']);
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
                        break;
                    case "update":
                        //分析グループ存在チェック
                        if (!$dao->selectExistGroupCode($requestData['groupCode'])) {
                            $resultCode = CODE_DELETED;
                            $resultMessage = $this->getMessage(CODE_DELETED, '分析グループ', $requestData['groupCode']);
                            break;
                        }
                        //名称の更新
                        $dao->updateGroupName($requestData['groupCode'], $requestData['groupName']);
                        //メニューグループ登録
                        $dao->deleteMenuGroup_beforeInsert($requestData['groupCode']);
                        $dao->insertMenuGroup($requestData);
                        $dao->deleteMenuGroup_afterInsert($requestData['groupCode']);
                        //大分類登録
                        $dao->deleteDaibunrui_beforeInsert($requestData['groupCode']);
                        $dao->insertDaibunrui($requestData);
                        $dao->deleteDaibunrui_afterInsert($requestData['groupCode']);
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                        break;
                    case "delete":
                        //削除処理
                        if ($dao->deleteGenka($requestData['groupCode']) > 0) {
                            $dao->deleteMenuGroup($requestData['groupCode']);
                            $dao->deleteDaibunrui($requestData['groupCode']);
                            $resultCode = CODE_SUCCESSFUL;
                            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
                        } else {
                            $resultCode = CODE_DELETED;
                            $resultMessage = $this->getMessage(CODE_DELETED, '分析グループ', $requestData['groupCode']);
                        }
                        break;
                }
                return [$resultCode, $resultMessage];
            }, $dao->getConnectionNo());
        } catch (AspitException $e) {
            $this->logger->error('Tmfm21Controller->updateRecord：データ更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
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
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
