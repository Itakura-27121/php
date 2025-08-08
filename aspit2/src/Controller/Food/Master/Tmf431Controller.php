<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\Master\HanseihinKubun;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf431Dao;


/**
 * 「食材変更履歴（企業食材マスタ）」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf431/ と対応。
 *
 * 食材マスタの項目修正・追加時にやるべきことメモ
 * ・類似項目名の物理名と表示名をsrc配下とwebroot配下で全検索（PhpStormでは「Ctrl+Shift+F」が便利）
 * ・履歴テーブルの列情報は、Tmf431Dao->selectColumnInfoList() で管理されているので対応必要
 * ・列幅は'class'毎にTmf431.cssとTmf431Controller->getHistoryTableWidth() で管理されているので'class'追加時は要対応
 * ・DB値をそのまま表示でない場合は、Tmf431Dao->convertHistoryDataList() および Tmf431Controller->formatValue() を確認
 *
 * @category Controller
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @version  Rev 19.1.17  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version  Rev 19.10.7  保守対応・20191004 食材マスタの変更履歴不具合対応・Tmf431Dao->selectShokuzaiHistoryDataList()の判断処理修正 by 吉村
 * @version  Rev 23.9.14  V2A9-450 レスポンス向上対応 第2フェーズ（s-1208）Tmf431Dao->selectKigyoShokuzaiHistoryListのSQLを修正 by 阿部
 */
class Tmf431Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '19.10.7';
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
        //画面利用可否チェックは不要
        $this->AspitAuth->disableAuthorizeValidator();
        //ポップアップ画面
        $this->setIsPopup();
    }


    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf431/index で呼ばれる。
     *
     * 他画面からの遷移時に受け取るパラメータは以下の通り。
     *・hidFcMode                            ：fcMode
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('「食材変更履歴（企業食材マスタ）」画面初期表示');
        $this->logger->debug('Tmf431Controller->index：初期表示');

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13061, 4);
        //・変数初期化処理
        if ($this->request->is('post')) {
            $requestData = $this->request->getData();
        } else {
            $requestData = $this->request->getQuery();
        }
        $requestData += [
            'hidFcMode'         => $this->getAspitSession()->workComCode(),
            'hanseihinKubun'    => '',
            'shokuzaiId'        => '',
            'kigyoCode'         => '',
            'kigyoShokuzaiCode' => '',
        ];

        $dao = new Tmf431Dao($this);

        //・パラメータチェック
        switch ($requestData['hanseihinKubun']) {
            case HanseihinKubun::SHOKUZAI:
                if (!$requestData['shokuzaiId']) {
                    //食材IDは必須
                    $this->logger->error('Tmf431Controller->index：食材ID未指定');
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
                    return;
                }
                break;
            case HanseihinKubun::HANSEIHIN:
                if (!$requestData['kigyoCode'] || !$this->notEmpty($requestData['kigyoShokuzaiCode'])) {
                    //企業CD、企業食材CDは必須
                    $this->logger->error('Tmf431Controller->index：企業CD、企業食材CD未指定');
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
                    return;
                }
                break;
            default:
                //ＮＧ
                $this->logger->error('Tmf431Controller->index：半製品区分が不正');
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
                return;
        }


        try {
            //・表示制御関連情報の取得
            $controlInfo = $dao->selectControlInfo($requestData);

            //・履歴テーブルの列情報リストの取得
            $columnInfoList = $dao->selectColumnInfoList($requestData['hanseihinKubun'], $controlInfo);
            $historyTableWidth = Tmf431Controller::getHistoryTableWidth($columnInfoList);

            //・画面表示用情報の取得
            switch ($requestData['hanseihinKubun']) {
                case HanseihinKubun::SHOKUZAI:
                    //○食材の場合
                    //・[M_業者企業食材_承認履歴].[ステータス] の取得
                    $shoninStatus = $dao->selectShoninStatus($requestData['shokuzaiId']);

                    //・企業食材情報の取得
                    $kigyoShokuzaiData = $dao->selectKigyoShokuzaiData($requestData['shokuzaiId'], $controlInfo);

                    //・履歴データリストの取得
                    $historyDataList = $dao->selectShokuzaiHistoryDataList($requestData['shokuzaiId'], $controlInfo, $shoninStatus, $kigyoShokuzaiData, $requestData['kigyoCode'], $requestData['kigyoShokuzaiCode']);

                    break;
                case HanseihinKubun::HANSEIHIN:
                    //・企業食材情報の取得
                    $kigyoShokuzaiData = $dao->selectHanseihinShokuzaiData($requestData['kigyoCode'], $requestData['kigyoShokuzaiCode']);

                    //・履歴データリストの取得
                    $historyDataList = $dao->selectHanseihinHistoryDataList($requestData['kigyoCode'], $requestData['kigyoShokuzaiCode'], $kigyoShokuzaiData);

                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            //・区分値を変換
            $historyDataList = $dao->convertHistoryDataList($requestData['hanseihinKubun'], $controlInfo, $historyDataList);

        } catch (AspitNoRecordException $e) {
            //食材情報が見つからない
            $this->logger->error('Tmf431Controller->index：食材情報が見つからない：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_NO_RECORD));
            return;
        } catch (AspitDatabaseException $e) {
            //DBエラー
            $this->logger->error('Tmf431Controller->index：表示情報取得失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
            return;
        }

        //・変更情報リストの取得
        $changedDataList = Tmf431Controller::getChangedDataList($columnInfoList, $historyDataList);
        $historyDataList = array_filter($historyDataList, function ($historyData) {
            return $historyData['visible'];
        });
        $historyCount = count($historyDataList);
        if ($historyCount > self::PAGE_LIMIT_DEFAULT) {
            $currentCount = self::PAGE_LIMIT_DEFAULT;
        } else {
            $currentCount = $historyCount;
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsNumberParameter('historyCount', $historyCount);

        //・画面固有View変数の初期化
        $this->set(compact('kigyoShokuzaiData', 'historyCount', 'currentCount', 'historyTableWidth', 'columnInfoList', 'historyDataList', 'changedDataList'));
    }

    /**
     * 変更情報リストの取得処理。
     *
     * ※この処理はTmf211からも呼び出されます。
     *
     * @param array $columnInfoList  履歴テーブルの列情報リスト
     * @param array $historyDataList 履歴データリスト
     * @return array 変更情報リスト（一つ過去の履歴と違う値の場合、値を'changed'とする）
     */
    public static function getChangedDataList(array $columnInfoList, array $historyDataList): array
    {
        //管理項目及び、Tmf211のFDB情報は差分を無視する
        $ignores = ['updateDateTime', 'updateUserType', 'updateMethod', 'updateUserId', 'fdbShohinName', 'fdbShohinUnit'];
        $changedDataList = [];
        $historyCount = count($historyDataList);
        for ($idx = 0; $idx < $historyCount; $idx++) {
            $historyData = $historyDataList[$idx];
            $nextData = ($idx + 1 < $historyCount) ? $historyDataList[$idx + 1] : [];
            $changedData = [];
            foreach ($columnInfoList as $columnInfo) {
                $colName = $columnInfo['key'];
                //※""とnullは同一扱いのため「!===」でなく「!=」
                if ($nextData && !in_array($colName, $ignores) && $historyData[$colName] != $nextData[$colName]) {
                    $changedData[$colName] = 'changed';
                } else {
                    $changedData[$colName] = '';
                }
            }
            $changedDataList[] = $changedData;
        }
        return $changedDataList;
    }

    /**
     * 履歴テーブル幅の取得処理。
     *
     * ※この処理はTmf211からも呼び出されます。
     *
     * @param array $columnInfoList 履歴テーブルの列情報リスト
     * @return string 履歴テーブル幅（9999px形式）
     */
    public static function getHistoryTableWidth(array $columnInfoList): string
    {
        //パディングと罫線幅を考慮して項目数×11pxが初期値
        $width = count($columnInfoList) * 11;
        foreach ($columnInfoList as $columnInfo) {
            //Tmf431.css の「履歴テーブルの列幅定義」を参照
            switch ($columnInfo['class']) {
                case 'date-time':
                    $width += 120;
                    break;
                case 'user-type':
                    $width += 60;
                    break;
                case 'update-method':
                    $width += 150;
                    break;
                case 'user-id':
                    $width += 60;
                    break;
                case 'shokuzai-code':
                    $width += 90;
                    break;
                case 'shokuzai-name':
                    $width += 200;
                    break;
                case 'hanseihin-kubun':
                    $width += 50;
                    break;
                case 'bunrui-name':
                    $width += 140;
                    break;
                case 'date':
                    $width += 70;
                    break;
                case 'kubun-name-short':
                    $width += 45;
                    break;
                case 'kubun-name-normal':
                    $width += 60;
                    break;
                case 'kubun-name-long':
                    $width += 90;
                    break;
                case 'tanaban':
                    $width += 40;
                    break;
                case 'jisha-kanri-item':
                    $width += 200;
                    break;
                case 'loss-kanri-target-kubun':
                    $width += 140;
                    break;
                case 'shiiresaki-name':
                    $width += 140;
                    break;
                case 'kigyo-name':
                    $width += 140;
                    break;
                case 'kikaku':
                    $width += 150;
                    break;
                case 'short-name':
                    $width += 130;
                    break;
                case 'delivery-pattern-additional':
                    $width += 300;
                    break;
                case 'shonin-route':
                    $width += 140;
                    break;
                case 'tanka':
                    $width += 70;
                    break;
                case 'irisu':
                    $width += 60;
                    break;
                case 'biko':
                    $width += 400;
                    break;
                case 'file-name':
                    $width += 400;
                    break;
                case 'cook-rate':
                    $width += 70;
                    break;
                case 'loss-rate':
                    $width += 70;
                    break;
                case 'delivery-bumon-name':
                    $width += 200;
                    break;
                default:
                    //とりあえず不明なclassは120px
                    $width += 120;
            }
        }
        return $width . 'px';
    }

    /**
     * 項目の出力フォーマット用。
     *
     * ※この処理はTmf211からも呼び出されます。
     *
     * @param mixed  $value 出力値
     * @param string $class 項目の種類
     * @return string フォーマット済み文字列
     */
    public static function formatValue($value, string $class)
    {
        if (is_numeric($value)) {
            $number = (float)$value;
            if ($class === 'tanka') {
                return number_format($number, 2, '.', ',');
            } else if ($class === 'irisu') {
                return number_format($number, 3, '.', ',');
            } else if ($class === 'cook-rate') {
                return number_format($number, 3, '.', ',');
            } else if ($class === 'loss-rate') {
                return number_format($number, 1, '.', ',');
            }
        }
        if ($class === 'date') {
            if ($value === '9999/99/99') {
                return '';
            }
        }
        return h($value);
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
