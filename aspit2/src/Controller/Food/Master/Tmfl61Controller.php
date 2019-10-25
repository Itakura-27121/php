<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl61Dao;


/**
 * 「食材承認ルートマスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl61/ と対応。
 *
 * @category Controller
 * @version  Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
class Tmfl61Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.10.18';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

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
        $this->setIsPopup();
    }


    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl61/index で呼ばれる。
     *
     */
    public function index()
    {
        $this->logger->operation('「食材承認ルート登録」画面初期表示');
        $this->logger->debug('Tmfl61Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            $formData = $this->request->getData()
                + [
                    'inputShoninRouteCode'      => '',
                    'shonintantoCodeFrom'       => '',
                    'shonintantoCodeTo'         => '',
                    'shonintantoName'           => '',
                    'shoninRouteRelationMethod' => ExistsFilter::ALL,
                ];
            if ($formData['initialShoninRouteCode'] === "") {
                parent::initializeForIndexPage(13059, 1);
            } else {
                parent::initializeForIndexPage(13059, 2);
            }

            //・変数初期化処理
            $this->getBaseDate();

            //企業マスタ情報を取得
            $tmfl61dao = new Tmfl61Dao($this);
            try {
                $this->saveSessionCache('食材承認ルート設定使用有無', $tmfl61dao->selectMRouteSetting());
            } catch (AspitNoRecordException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            } catch (AspitDatabaseException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $e->isSystemRetryPossible() ? $this->getMessage(CODE_SQL_TIMEOUT) : $this->getMessage(CODE_DB_ERROR));
                return;
            }

            if ($formData['initialShoninRouteCode'] !== "") {
                $shoninRouteData = $tmfl61dao->selectExistShoninRoute($formData['initialShoninRouteCode']);
                if (!$shoninRouteData) {
                    //更新モードかつ食材承認ルートが存在しない：コード削除エラー
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_DELETED, '食材承認ルート', $formData['initialShoninRouteCode']));
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'tmfl61', 'update');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'Tmfl61', 'loadMeisai');
            $this->addJsUrlParameter('URL_DELETE', 'tmfl61', 'delete');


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
     * URL:/ASPIT_BASE/food/master/tmfl61/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmfl61Controller->loadMeisai：明細表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'shonintantoCodeFrom'       => '',
                'shonintantoCodeTo'         => '',
                'shonintantoName'           => '',
                'shoninRouteRelationMethod' => '',
            ];

        $dao = new Tmfl61Dao($this);
        try {
            $meisaiData = $dao->selectMeisaiData($meisaiFormData);
            $masterShoninRouteSetting = $this->loadSessionCache('食材承認ルート設定使用有無');
            if ($meisaiData) {
                $tempShonintantoCd = array_column($meisaiData, '食材承認担当CD');
                $selectOtherRouteSettingFlg = $dao->selectOtherRouteSettingFlg($meisaiFormData, $tempShonintantoCd);
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiData', 'meisaiFormData', 'masterShoninRouteSetting', 'selectOtherRouteSettingFlg'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl61/delete で呼ばれる。
     *
     */
    public function delete()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfl61Controller->delete：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'inputShoninRouteCode' => '',
            ];
        $dao = new Tmfl61Dao($this);
        try {
            //削除対象の食材承認ルートが、仕入先設定にルート設定されていないかチェック
            $shiiresakiRouteSettingData = $dao->selectShiiresakiRouteSettingData($meisaiFormData['inputShoninRouteCode']);
            //削除対象の食材承認ルートが、食材マスタにルート設定されていないかチェック
            $ShokuzaiMasterRouteSettingData = $dao->selectShokuzaiMasterRouteSettingData($meisaiFormData['inputShoninRouteCode']);

            if ($shiiresakiRouteSettingData === "0" && $ShokuzaiMasterRouteSettingData === "0") {
                //ルート設定無し
                $this->transaction(function () use ($dao, $meisaiFormData) {
                    //[M_食材承認ルート設定] からの削除処理。
                    $dao->deleteShoninRouteSetting($meisaiFormData);
                    //[M_食材承認ルート] からの削除処理。
                    $dao->deleteShoninRoute($meisaiFormData);
                }, $dao->getConnectionNo());

                $resultCode = CODE_DELETE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);


            } else if ($shiiresakiRouteSettingData !== "0") {
                //ルート設定有り
                $resultMessage = "既に仕入先ルート設定に設定されているため、削除できません。";
            } else if ($ShokuzaiMasterRouteSettingData !== "0") {
                $resultMessage = "既に食材マスタにルート設定されているため、削除できません。";
            }

        } catch (AspitNoRecordException $e) {
            //コード削除エラー
            $resultMessage = $this->getMessage(CODE_DELETED, '食材承認ルートコード', $meisaiFormData['inputShoninRouteCode']);
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            //ログ
            $this->logger->error('Tmfl61Controller->delete：dao->deleteTranData失敗：' . strval($e));
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'resultCode'));
    }

    /**
     * 登録/更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl61/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfl61Controller->update：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $inputFormData = $this->request->getData()
            + [
                'inputShoninRouteCode'   => '',
                'initialShoninRouteCode' => '',
                'insertShonintantoCode1' => '',
                'insertShonintantoCode2' => '',
                'routeSetting1Flag'      => '0',
                'routeSetting2Flag'      => '0',
            ];
        $deleteShonintantoCodeList = explode(',', $inputFormData['deleteList']);
        $dao = new Tmfl61Dao($this);
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);

        //・更新処理
        try {
            $validateFlag = true;
            //更新(登録)対象の食材承認ルートの存在チェック
            $shoninRouteData = $dao->selectExistShoninRoute($inputFormData['inputShoninRouteCode']);
            //企業マスタの食材承認ルート設定使用段階取得
            $shoninRouteSetting = $dao->selectMRouteSetting();

            if ($inputFormData['routeSetting2Flag'] === "1" && $shoninRouteSetting === "1") {
                //2段階承認にチェック有かつ企業マスタの食材承認ルート設定使用段階が1：承認段階使用区分エラー
                $resultMessage = "<br>食材承認ルートについて「1段階承認のみ使用する」に設定されているため、"
                    . $this->getMessage(CODE_UPDATE_FAILED)
                    . "<br>２段階承認を使用するためには、アスピット管理者での作業が必要となります。"
                    . "<br>お手数ですが、アスピットまでご連絡ください。";
                $resultCode = CODE_UPDATE_FAILED;
                $validateFlag = false;
            }

            if (!$inputFormData["initialShoninRouteCode"]) {
                //登録モード
                if ($shoninRouteData) {
                    //登録モードかつ食材承認ルートが存在する：コード重複エラー
                    $resultMessage = $this->getMessage(CODE_INSERTED, '食材承認ルート', $inputFormData['inputShoninRouteCode']);
                    $resultCode = CODE_INSERTED;
                    $validateFlag = false;
                }
            } else {
                //更新モード
                if (!$shoninRouteData) {
                    //更新モードかつ食材承認ルートが存在しない：コード削除エラー
                    $resultMessage = $this->getMessage(CODE_DELETED, '食材承認ルート', $inputFormData['inputShoninRouteCode']);
                    $resultCode = CODE_DELETED;
                    $validateFlag = false;
                } else {
                    //食材マスタルート設定取得
                    $ShokuzaiMasterRouteSettingData = $dao->selectShokuzaiMasterRouteSettingData($inputFormData['inputShoninRouteCode']);
                    //仕入先設定ルート設定取得
                    $shiiresakiRouteSettingData = $dao->selectShiiresakiRouteSettingData($inputFormData['inputShoninRouteCode']);
                    if ($inputFormData['routeSetting1Flag'] == "0" && $inputFormData['otherRouteSettingFlag1'] == "0" && $ShokuzaiMasterRouteSettingData !== "0") {
                        //全て未設定かつ食材マスタにルート設定されている
                        $resultMessage = $this->getMessage(CODE_UPDATE_FAILED)
                            . "<br>既に食材マスタにルート設定されているため、食材承認担当の設定を外すことはできません。";
                        $resultCode = CODE_UPDATE_FAILED;
                        $validateFlag = false;
                    } else if ($inputFormData['routeSetting1Flag'] == "0" && $inputFormData['otherRouteSettingFlag1'] == "0" && $shiiresakiRouteSettingData !== "0") {
                        //全て未設定かつ仕入先マスタにルート設定されている
                        $resultMessage = $this->getMessage(CODE_UPDATE_FAILED)
                            . "<br>既に仕入先ルート設定に設定されているため、食材承認担当の設定を外すことはできません。";
                        $resultCode = CODE_UPDATE_FAILED;
                        $validateFlag = false;
                    }
                }
            }

            if ($validateFlag) {
                //チェックOK
                if (!$inputFormData["initialShoninRouteCode"]) {
                    //更新実行:登録モード
                    $this->transaction(function () use ($dao, $inputFormData, $createDateTime) {
                        //[M_食材承認ルート] の該当データを登録する
                        $dao->shoninRouteInsert($inputFormData, $createDateTime);
                        if ($inputFormData["insertShonintantoCode1"]) {
                            //[M_食材承認ルート設定] の該当データを登録する
                            $dao->shoninRouteSettingInsert($inputFormData, $createDateTime);
                        }
                    }, $dao->getConnectionNo());
                } else {
                    //更新実行:更新モード
                    $this->transaction(function () use ($dao, $inputFormData, $createDateTime, $deleteShonintantoCodeList) {
                        //[M_食材承認ルート] の該当データを更新する
                        $dao->shoninRouteUpdate($inputFormData, $createDateTime);
                        //[M_食材承認ルート設定] の該当データを削除する
                        if ($deleteShonintantoCodeList[0] !== "") {
                            $dao->deleteShoninRouteSettingChange($inputFormData, $deleteShonintantoCodeList);
                        }
                        if ($inputFormData["insertShonintantoCode1"] || $inputFormData["insertShonintantoCode2"]) {
                            //[M_食材承認ルート設定] の該当データを登録する
                            $dao->shoninRouteSettingInsert($inputFormData, $createDateTime);
                        }
                    }, $dao->getConnectionNo());
                }
                if ($shoninRouteSetting === "0") {
                    $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL)
                        . "<br><br>食材承認担当設定、食材承認ルートマスタの設定を使用するためには、アスピット管理者での作業が必要となります。"
                        . "<br>お手数ですが、アスピットまでご連絡ください。";
                } else {
                    $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                }
            }
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $this->logger->error('Tmfl61Controller->update：更新失敗', $e);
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
