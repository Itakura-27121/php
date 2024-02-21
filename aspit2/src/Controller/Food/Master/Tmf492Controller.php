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
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf490Dao;


/**
 * 「ダウンロード出力項目設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf492/ と対応。
 *
 * @category Controller
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 23.5.25  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.12.25  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 中間
 */
class Tmf492Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '24.2.21';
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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf492/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('「ダウンロード出力項目設定」画面初期表示');
        $this->logger->debug('Tmf492Controller->index：設定画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13057, 2);

            //・変数初期化処理
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $dao = new Tmf490Dao($this);

            //表示制御用の設定リスト取得
            $settingList = $dao->selectDisplaySetting('download');

            // 帳合先専用ﾓｼﾞｭｰﾙ判定
            $isChoai = $this->isChoai();

            //店舗毎単価ダウンロードボタン表示有無の取得
            if ($isChoai) {
                // 帳合ﾓｼﾞｭｰﾙの場合、帳合仕入先は受注仕入先ではないため、M_企業仕入先の設定は確認しない
                $isDisplayPerTenpoDownloadButton = false;
            } else {
                $isDisplayPerTenpoDownloadButton = $settingList['店舗毎単価ダウンロードボタン表示有無'] > 0;
            }
            $PerTenpoDlSetting = $settingList['店舗毎単価項目設定'] > 0;

            //すべての表示項目の取得
            $showTable_All = $dao->selectShowTable_All($settingList, 'download');
            if (!$showTable_All) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '表示項目が存在しません。');
                return;
            }
            //標準表示項目の取得
            $showTable_Default = $dao->selectShowTable_Default($settingList, 'download');

            if ($settingList['項目設定']) {
                // 表示項目設定ありの場合
                $showTable_Setting = $dao->selectShowTable_Setting($settingList, 'download');
            } else {
                // 表示項目設定なしの場合
                $showTable_Setting = $showTable_Default;
            }

            //$showTable_Allに表示項目設定有無を反映
            $countAll = count($showTable_All);
            for ($idx = 0; $idx < $countAll; $idx++) {
                $columnId = $showTable_All[$idx]['項目ID'];
                $showTable_All[$idx]['設定有無'] = array_reduce($showTable_Setting, function (bool $carry, array $item) use ($columnId) {
                    if ($item['項目ID'] === $columnId) {
                        $carry = true;
                    }
                    return $carry;
                }, false);
                $showTable_All[$idx]['標準有無'] = array_reduce($showTable_Default, function (bool $carry, array $item) use ($columnId) {
                    if ($item['項目ID'] === $columnId) {
                        $carry = true;
                    }
                    return $carry;
                }, false);
            }

            $showTable_All_PerTenpo = [];
            $showTable_Setting_PerTenpo = [];
            if ($isDisplayPerTenpoDownloadButton or $isChoai) {
                //店舗毎単価のすべての表示項目の取得
                $showTable_All_PerTenpo = $dao->selectShowTable_All_PerTenpo();
                if ($PerTenpoDlSetting) {
                    // 店舗毎単価の表示項目設定ありの場合
                    $showTable_Setting_PerTenpo = $dao->selectShowTable_Setting_PerTenpo();
                } else {
                    // 店舗毎単価の表示項目設定なしの場合
                    $showTable_Setting_PerTenpo = $showTable_All_PerTenpo;
                }

                //$showTable_All_PerTenpoに表示項目設定有無を反映
                $countAll = count($showTable_All_PerTenpo);
                for ($idx = 0; $idx < $countAll; $idx++) {
                    $columnId = $showTable_All_PerTenpo[$idx]['項目ID'];
                    $showTable_All_PerTenpo[$idx]['設定有無'] = array_reduce($showTable_Setting_PerTenpo, function (bool $carry, array $item) use ($columnId) {
                        if ($item['項目ID'] === $columnId) {
                            $carry = true;
                        }
                        return $carry;
                    }, false);
                    $showTable_All_PerTenpo[$idx]['標準有無'] = array_reduce($showTable_Setting_PerTenpo, function (bool $carry, array $item) use ($columnId) {
                        if ($item['項目ID'] === $columnId) {
                            $carry = true;
                        }
                        return $carry;
                    }, false);
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'tmf492', 'update');
            $this->addJsStringParameter('VIEW_MODE', $settingList['項目設定'] ? 'edit' : 'show');
            $this->addJsStringParameter('VIEW_MODE_PER_TENPO', $settingList['店舗毎単価項目設定'] ? 'edit' : 'show');
            $this->addJsBoolParameter('IS_CHOAI', $isChoai);

            //・画面固有View変数の初期化
            $this->set(compact('showTable_All', 'showTable_All_PerTenpo', 'showTable_Setting', 'showTable_Setting_PerTenpo', 'showTable_Default', 'settingList', 'isDisplayPerTenpoDownloadButton', 'isChoai'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf492Controller->index：設定画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf492/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmf492Controller->update：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf490Dao($this);
        $requestData = $this->request->getData();
        $mode = $requestData['mode'];
        if ($mode === 'download') {
            $maxKey = $requestData['maxKey'];
            $isEdited = $requestData['isEdited'];
        } else {
            $maxKey = $requestData['maxKeyPerTenpo'];
            $isEdited = $requestData['isEditedPerTenpo'];
        }
        if ($isEdited) {
            //編集あり
            $tableData = [];
            for ($key = 0; $key <= $maxKey; $key++) {
                if (array_key_exists('id_' . $key, $requestData)) {
                    //表示対象区分は0固定
                    $tableData[] = [
                        'colId'    => $requestData['id_' . $key],
                        'seqValue' => $requestData['seq_' . $key],
                        'fixed'    => 0,
                        'format'   => $requestData['format_' . $key],
                    ];
                }
            }

            //・更新処理
            try {
                $this->transaction(function () use ($dao, $tableData, $mode) {
                    $dao->updateTableData($tableData, $mode);
                }, $dao->getConnectionNo());
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                $this->logger->debug('Tmf492Controller->update：[M_企業食材一覧表示項目設定]データ更新');

            } catch (AspitException $e) {
                $this->logger->error('Tmf492Controller->update：更新失敗', $e);
                $resultCode = $e->getCode();
                if ($resultCode == CODE_DB_ERROR) {
                    $resultMessage = $this->getMessage(CODE_UPDATE_FAILED);
                } else {
                    $resultMessage = $e->getMessage();
                }
            }
        } else {
            //標準表示項目＝＞削除処理
            try {
                $dao->deleteTableData($mode);
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                $this->logger->debug('Tmf492Controller->update：[M_企業食材一覧表示項目設定]データ更新');
            } catch (AspitDatabaseException $e) {
                $this->logger->error('Tmf492Controller->update：更新失敗', $e);
                $resultCode = $e->getCode();
                if ($resultCode == CODE_DB_ERROR) {
                    $resultMessage = $this->getMessage(CODE_UPDATE_FAILED);
                } else {
                    $resultMessage = $e->getMessage();
                }
            }
        }

        //返却形式をJSON指定
        $this->response->withType('json');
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
