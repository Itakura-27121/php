<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl51Dao;


/**
 * 「食材承認担当登録」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/Tmfl51/ と対応。
 *
 * @category Controller
 * @version  Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
class Tmfl51Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.10.18';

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
        //PCのみ
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        //ポップアップ画面
        $this->setIsPopup();
    }


    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/Tmfl51/index で呼ばれる。
     *
     */
    public function index()
    {
        $this->logger->operation('「食材承認担当登録」画面初期表示');
        $this->logger->debug('Tmfl51Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            $formData = $this->request->getData()
                + [
                    'hiddenShonintantoCode' => '',
                    'hiddenShonintantoName' => '',
                    'relation'              => ''
                ];
            if ($formData['hiddenShonintantoCode'] === "") {
                parent::initializeForIndexPage(13058, 1);
            } else {
                parent::initializeForIndexPage(13058, 2);
            }

            //・変数初期化処理
            $this->getBaseDate();
            //企業マスタ情報を取得
            $tmfl51dao = new Tmfl51Dao($this);
            try {
                $this->saveSessionCache('食材承認ルート設定使用有無', $tmfl51dao->selectMRouteSetting());
            } catch (AspitNoRecordException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            } catch (AspitDatabaseException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $e->isSystemRetryPossible() ? $this->getMessage(CODE_SQL_TIMEOUT) : $this->getMessage(CODE_DB_ERROR));
                return;
            }

            if ($formData['hiddenShonintantoCode'] !== "") {
                $shoninRouteData = $tmfl51dao->selectExistShonintanto($formData['hiddenShonintantoCode']);
                if (!$shoninRouteData) {
                    //更新モードかつ食材承認担当が存在しない：コード削除エラー
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_DELETED, '食材承認ルート', $formData['hiddenShonintantoCode']));
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_SHONINTANTO_LAYER', 'Tmfl51', 'loadShonintantoLayer');
            $this->addJsUrlParameter('URL_UPDATE', 'Tmfl51', 'update');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'Tmfl51', 'loadMeisai');
            $this->addJsUrlParameter('URL_DELETE', 'tmfl51', 'delete');

            //・画面固有View変数の初期化
            $this->set(compact('formData'));
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/Tmfl51/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmfl50Controller->loadMeisai：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'         => '',
                'userId'                 => '',
                'userName_honbuName'     => '',
                'relation_information'   => '',
                'settingShonintantoCode' => '',
            ];

        $dao = new Tmfl51Dao($this);
        try {
            $meisaiData = $dao->selectMeisaiData($meisaiFormData);
            if ($meisaiData) {
                $tempUser = array_column($meisaiData, 'ﾕｰｻﾞID');
                //表示外関連付けユーザ存在フラグ取得
                $routeRelationUserExistFlg = $dao->selectRouteRelationUserExistFlg($meisaiFormData, $tempUser);
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiData', 'meisaiFormData', 'routeRelationUserExistFlg'));
    }

    /**
     * 承認担当レイヤー表示処理。
     *
     * URL:/ASPIT_BASE/food/master/Tmfl51/loadShonintantoLayer で呼ばれる。
     */
    public function loadShonintantoLayer()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmfl51Controller->loadShonintantoLayer：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'userId'                 => '',
                'settingShonintantoCode' => '',
            ];
        $dao = new Tmfl51Dao($this);
        try {
            $shonintantoData = $dao->selectShonintantoData($meisaiFormData);
            if ($shonintantoData) {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_SUCCESSFUL);
            } else {
                $resultCode = CODE_NO_RECORD;
                $resultMessage = "表示対象のデータがありませんでした。（他ユーザにより設定が解除されています）";
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = str_replace("\n", "<br>", $e->isSystemRetryPossible() ? $this->getMessage(CODE_SQL_TIMEOUT) : $this->getMessage(CODE_DB_ERROR));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'shonintantoData', 'meisaiFormData'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl51/delete で呼ばれる。
     *
     */
    public function delete()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfl51Controller->delete：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'settingShonintantoCode' => '',
            ];
        $dao = new Tmfl51Dao($this);
        try {
            //削除対象の食材承認担当が、食材承認ルート上に設定されていないかチェック
            $routeRelationData = $dao->selectRouteRelationData($meisaiFormData['settingShonintantoCode']);

            if ($routeRelationData[0]['食材承認ﾙｰﾄﾏｽﾀとの関連付け'] === "0") {
                //ルート設定無し
                $this->transaction(function () use ($dao, $meisaiFormData) {
                    //[M_食材承認担当ユーザ関連付け] からの削除処理。
                    $dao->deleteUserRelation($meisaiFormData);
                    //[M_食材承認担当] からの削除処理。
                    $dao->deleteShonintanto($meisaiFormData);
                }, $dao->getConnectionNo());

                $resultCode = CODE_DELETE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);


            } else if ($routeRelationData[0]['食材承認ﾙｰﾄﾏｽﾀとの関連付け'] === "1") {
                //ルート設定有り
                $resultMessage = "食材承認ルート上に設定されているため、削除できません。";
            } else {
                //コード削除エラー
                $resultMessage = $this->getMessage(CODE_DELETED, '食材承認担当', $meisaiFormData['settingShonintantoCode']);
            }

        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            //ログ
            $this->logger->error('Tmfl51Controller->delete：dao->deleteTranData失敗：' . strval($e));
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'resultCode'));
    }

    /**
     * 登録/更新処理。
     *
     * URL:/ASPIT_BASE/food/master/Tmfl51/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfl51Controller->update：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $inputFormData = $this->request->getData()
            + [
                'settingShonintantoCode' => '',
            ];
        $insertUserList = explode(",", $inputFormData['insertList']);
        $deleteUserList = explode(',', $inputFormData['deleteList']);

        $dao = new Tmfl51Dao($this);
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);
        //・更新処理
        try {
            //食材承認担当存在チェック
            $shonintantoData = $dao->selectExistShonintanto($inputFormData['shonintantoCode']);
            //削除対象の食材承認担当が、食材承認ルート上に設定されていないかチェック
            $routeRelationData = $dao->selectRouteRelationData($inputFormData['shonintantoCode']);
            if (!$inputFormData["settingShonintantoCode"] && $shonintantoData) {
                //登録モードかつ食材承認担当が存在する：コード重複エラー
                $resultMessage = $this->getMessage(CODE_INSERTED, '食材承認担当', $inputFormData['shonintantoCode']);
                $resultCode = CODE_INSERTED;
            } elseif ($inputFormData["settingShonintantoCode"] && !$shonintantoData) {
                //更新モードかつ食材承認担当が存在しない：コード削除エラー
                $resultMessage = $this->getMessage(CODE_DELETED, '食材承認担当', $inputFormData['shonintantoCode']);
                $resultCode = CODE_DELETED;
            } elseif ($routeRelationData[0]['食材承認ﾙｰﾄﾏｽﾀとの関連付け'] === "1" && $inputFormData['routeRelationUserExistFlg'] === "0" && $inputFormData['relationUserSetting'] === "0") {
                //「ルート設定有り」かつ「表示外関連付けユーザが存在しない」かつ「選択ユーザが一人もなし」
                $resultMessage = "ROUTE_SETTING_ERROR";
            } else {
                if (!$inputFormData["settingShonintantoCode"]) {
                    //更新実行：登録モード
                    $this->transaction(function () use ($dao, $inputFormData, $createDateTime, $insertUserList) {
                        //[M_食材承認担当] の該当データを登録する
                        $dao->shonintantoInsert($inputFormData, $createDateTime);
                        //[M_食材承認担当ユーザ関連付け] の該当データを登録する
                        if ($insertUserList[0] !== "") {
                            $dao->shonintantoUserRelationInsert($inputFormData, $createDateTime, $insertUserList);
                        }
                    }, $dao->getConnectionNo());
                } else {
                    //更新実行：更新モード
                    $this->transaction(function () use ($dao, $inputFormData, $createDateTime, $deleteUserList, $insertUserList) {
                        //[M_食材承認担当] の該当データを更新する
                        $dao->shonintantoUpdate($inputFormData, $createDateTime);
                        if ($deleteUserList[0] !== "") {
                            //[M_食材承認担当ユーザ関連付け] の削除対象データを削除する
                            $dao->deleteUserRelationChange($inputFormData, $deleteUserList);
                        }
                        if ($insertUserList[0] !== "") {
                            //[M_食材承認担当ユーザ関連付け] の登録対象データを登録する
                            $dao->shonintantoUserRelationInsert($inputFormData, $createDateTime, $insertUserList);
                        }
                    }, $dao->getConnectionNo());
                }
                $shoninRouteSetting = $this->loadSessionCache('食材承認ルート設定使用有無');
                if ($shoninRouteSetting === "0") {
                    $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL)
                        . "<br><br>食材承認担当設定、食材承認ルートマスタの設定を使用するためには、アスピット管理者での作業が必要となります。"
                        . "<br>お手数ですが、アスピットまでご連絡ください。";
                } else {
                    $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                }
            }
        } catch
        (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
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
