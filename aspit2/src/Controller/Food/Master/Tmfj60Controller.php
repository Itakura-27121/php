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
use App\Controller\Food\Master\Dao\Tmfj60Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「パターン設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfj60/ と対応。
 *
 * TODO: 以降は、以下の手順での作業を「推奨」します
 * TODO: ・「CTPファイル＆CSSファイル」だけを修正し、CTPファイルに書いたダミー値で見た目だけ作成 → コミット
 * TODO: ・「CTPファイル＆CSSファイル＆JSファイル」だけを修正し、見た目の動きを作成＆修正 → コミット
 * TODO: ・「CTPファイル＆Controller」だけを修正し、CTPファイルに書いたダミー値をController側へ引っ越し＆簡単なController処理を実装 → コミット
 * TODO: ・「JSファイル＆Controller」だけを修正し、JSファイルとControllerの入出力を定義 → コミット
 * TODO: ・「Controller＆Dao」だけを修正し、ＤＢ呼び出しの入出力を作成（※ＳＱＬはまだ書かずダミー処理とする） → コミット
 * TODO: ・「Dao」だけを修正し、ＳＱＬを実装 → コミット
 * TODO: ・何かしら実装漏れやミスがあるはずなので修正 → コミット
 * TODO: ※プログラム内の画面数が多い場合は、一度に実装せずに上記の流れを複数回繰り返すこと
 * TODO: ※PHPエラーや警告が無い状態であれば、画面が完成していなくてもマージしても良い。
 * TODO: ※コミットが重なると差分が大きくなるため、適切な頻度でプッシュ～マージを心がける。
 *
 * TODO: 製造に取り掛かる前に…
 * TODO: ・以下のURLから、ソースコードやコメントなどのルールを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/242436 - サンプルコード/PHP
 *
 * @category Controller
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
class Tmfj60Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.2.5';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string 固定出力区分：計算式 */
    const FIXED_OUTPUT_KUBUN_FORMULA = '5';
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
        //タブレット不可
        $this->AspitAuth->disableTablet();
        //スマホ不可
        $this->AspitAuth->disableSmartphone();
        //TODO: tmfj50から起動の場合、ポップアップ
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * パターン設定画面（初期表示）初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfj60/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('パターン設定画面（初期表示）初期表示');
        $this->logger->debug('Tmfj60Controller->index：パターン設定画面（初期表示）初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13090, 0);

            //・変数初期化処理
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $dao = new Tmfj60Dao($this);

            //・必須マスタ存在チェック
            //店舗セレクトがあるため、店舗リストの存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //-->店舗リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }

            //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]データ取得
            $this->logger->debug('Tmfj60Controller->index：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]データ取得');
            $patternList = $dao->selectPatternList();

            //メッセージを表示するための処理モードを取得
            $requestData = $this->request->getData()
                + [
                    'shoriMode' => '',
                ];
            $shoriMode = $requestData['shoriMode'];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_SELECTING_ITEM', 'tmfj60', 'loadSelectingItem');
            $this->addJsUrlParameter('URL_LOAD_DETAIL_SETTING', 'tmfj60', 'loadDetailSetting');
            $this->addJsUrlParameter('URL_LOAD_CRITERIA_SETTING', 'tmfj60', 'loadCriteriaSetting');
            $this->addJsUrlParameter('URL_DELETE_PATTERN', 'tmfj60', 'deletePattern');
            $this->addJsUrlParameter('URL_UPDATE_PATTERN', 'tmfj60', 'updatePattern');
            $this->addJsUrlParameter('URL_LOAD_LAYER_MAIL_SAMPLES', 'tmfj60', 'loadLayerMailSamples');
            $this->addJsUrlParameter('URL_LOAD_LAYER_FORMULA_SETTING', 'tmfj60', 'loadLayerFormulaSetting');
            $this->addJsUrlParameter('URL_UPDATE_FORMULA_SETTING', 'tmfj60', 'updateFormulaSetting');
            $this->addJsStringParameter('SHORI_MODE_EDIT', Tmfj60Dao::SHORI_MODE_EDIT);
            $this->addJsStringParameter('SHORI_MODE_EDIT_TEXT', Tmfj60Dao::SHORI_MODE_EDIT_TEXT);
            $this->addJsStringParameter('SHORI_MODE_COPY', Tmfj60Dao::SHORI_MODE_COPY);
            $this->addJsStringParameter('SHORI_MODE_COPY_TEXT', Tmfj60Dao::SHORI_MODE_COPY_TEXT);
            $this->addJsStringParameter('SHORI_MODE_DELETE', Tmfj60Dao::SHORI_MODE_DELETE);
            $this->addJsNumberParameter('MAX_COL_INDEX', Tmfj60Dao::MAX_COL_INDEX);

            //・画面固有View変数の初期化
            $this->set(compact('patternList', 'shoriMode'));

        } catch (AspitException $e) {
            $this->logger->error('Tmfj60Controller->index：パターン設定画面（初期表示）初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 項目選択画面（ステップ２）HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfj60/loadSelectingItem で呼ばれる。
     */
    public function loadSelectingItem()
    {
        $this->logger->operation('項目選択画面（ステップ２）HTML読み込み処理');
        $this->logger->debug('Tmfj60Controller->loadSelectingItem：項目選択画面（ステップ２）HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData()
            + [
                //TODO:$dao->selectDatabaseTime()使うだったりする？
                'createDateTime' => date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS),
                'kigyoCode'      => '0',
                'patternCode'    => '0',
            ];
        $dao = new Tmfj60Dao($this);

        //取得対象のKeyを取得
        if ($searchFormData['moveMotoStep'] === '3' || $searchFormData['moveMotoStep'] === '2') {
            //STEP3から戻ってきた場合またはSTEP2で並び替えの場合
            $searchFormData['patternCode'] = $this->request->getData('hidPatternCode');
            $searchFormData['createDateTime'] = $this->request->getData('hidCreateDateTime');
        } else {
            //STEP1から進んできた場合
            $idx = $this->request->getData('idx');
            $searchFormData['patternCode'] = $this->request->getData('hidPatternCode_' . $idx);
        }

        try {
            //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]のレコード取得
            $this->logger->debug('Tmfj60Controller->loadSelectingItem：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]のレコード取得');

            $pattern = $dao->selectPatternMasterForItemSelect($searchFormData['patternCode']);
            //[M_DL項目設定]のレコード取得
            $this->logger->debug('Tmfj60Controller->loadSelectingItem：[M_DL項目設定]のレコード取得');
            $itemList = $dao->selectItemList($pattern['対象Viewﾃｰﾌﾞﾙ名']);
            if ($searchFormData['moveMotoStep'] === '3' || $searchFormData['moveMotoStep'] === '2') {
                //STEP3から戻ってきた場合またはSTEP2で並び替えの場合
                //パターン詳細ワーク更新処理
                $this->logger->debug('Tmfj60Controller->loadSelectingItem：パターン詳細ワーク更新処理');
                $dao->updateWorkTableForPatternDetail($searchFormData);
            } else {
                //STEP1から進んできた場合
                //パターン詳細ワーク登録処理
                $this->logger->debug('Tmfj60Controller->loadSelectingItem：パターン詳細ワーク登録処理');
                //[M_抽出条件].[オプション条件]のデフォルト値
                //TODO 必要な値にする
                $searchFormData['optionCriteria'] = [
                    'kigyo'                   => '0',
                    'displayTenpoKubun'       => '2',
                    'employeeKubun_Shain'     => '1',
                    'employeeKubun_Part'      => '1',
                    'employeeKubun_Arbeit'    => '1',
                    'retireeDisplay'          => '1',
                    'employeeCode_From'       => '',
                    'employeeCode_To'         => '',
                    'employeeCode_Method'     => '1',
                    'employeeName'            => '',
                    'employeeName_Method'     => '1',
                    'outputNoWork'            => '0',
                    'dlTarget'                => '0',
                    'dlTarget_Error'          => '0',
                    'dlTarget_Modify'         => '0',
                    'dlTarget_NotExistDakoku' => '0',
                    'existRecord_Tenpo'       => '0',
                    'existRecord_Busho'       => '0',
                    'existRecord_KanriKubun'  => '0',
                ];
                $dao->insertPatternDetailToWorkTable($searchFormData);
            }

            //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]のレコード取得
            $this->logger->debug('Tmfj60Controller->loadSelectingItem：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]のレコード取得');
            $patternDetail = $dao->selectPatternDetailWork($searchFormData['createDateTime'], $searchFormData['patternCode']);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitNoRecordException $e) {
            $resultCode = CODE_NO_RECORD;

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfj60Controller->loadSelectingItem：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pattern', 'itemList', 'patternDetail', 'searchFormData'));
    }

    /**
     * 詳細設定画面（ステップ３）HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfj60/loadDetailSetting で呼ばれる。
     */
    public function loadDetailSetting()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('詳細設定画面（ステップ３）HTML読み込み処理');
        $this->logger->debug('Tmfj60Controller->loadDetailSetting：詳細設定画面（ステップ３）HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmfj60Dao($this);
        $searchFormData = $this->request->getData();

        try {
            //パターン詳細ワーク更新処理
            $this->logger->debug('Tmfj60Controller->loadDetailSetting：パターン詳細ワーク更新処理');
            $dao->updateWorkTableForPatternDetail($searchFormData);
            //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]のレコード取得
            $this->logger->debug('Tmfj60Controller->loadDetailSetting：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]のレコード取得');
            $pattern = $dao->selectPatternWork($searchFormData['hidCreateDateTime'], $searchFormData['hidPatternCode']);
            //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]のレコード取得
            $this->logger->debug('Tmfj60Controller->loadDetailSetting：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]のレコード取得');
            $patternDetail = $dao->selectPatternDetailWork($searchFormData['hidCreateDateTime'], $searchFormData['hidPatternCode']);
            //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]のレコード取得
            $this->logger->debug('Tmfj60Controller->loadDetailSetting：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]のレコード取得');
            $convertListForSelect = $dao->selectDataConvertKubun();
            $convertListForSelect = ['' => ''] + $convertListForSelect;

            //小数点以下端数処理桁数セレクト用の配列を作成
            $fractionDigit = [
                '0' => '',
                '1' => '第一位',
                '2' => '第二位',
                '3' => '第三位',
                '4' => '第四位',
                '5' => '第五位',
            ];

            //小数点以下端数処理区分セレクト用の配列を作成
            $fractionKubun = [
                '0' => '',
                '1' => '切り上げ',
                '2' => '四捨五入',
                '3' => '切り捨て',
            ];

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfj60Controller->loadDetailSetting：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'searchFormData', 'pattern', 'patternDetail', 'convertListForSelect', 'fractionDigit',
            'fractionKubun'));
    }

    /**
     * パターン設定画面（ステップ４）HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfj60/loadCriteriaSetting で呼ばれる。
     */
    public function loadCriteriaSetting()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('パターン設定画面（ステップ４）HTML読み込み処理');
        $this->logger->debug('Tmfj60Controller->loadCriteriaSetting：パターン設定画面（ステップ４）HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tmfj60Dao($this);

        try {
            //・設定リストの取得
            $settingList = $dao->selectSettingList();
            if ($settingList) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfj60Controller->loadCriteriaSetting：HTML読み込みデータ取得処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'settingList'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfj60/deletePattern で呼ばれる。
     */
    public function deletePattern()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfj60Controller->deletePattern：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $dao = new Tmfj60Dao($this);

        //・削除処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $this->transaction(function () use ($dao) {
                return $dao->delete();
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfj60Controller->deletePattern：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * パターン設定更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfj60/updatePattern で呼ばれる。
     */
    public function updatePattern()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('パターン設定更新処理');
        $this->logger->debug('Tmfj60Controller->updatePattern：パターン設定更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tmfj60Dao($this);

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecord($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmfj60Controller->updatePattern：パターン設定更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmfj60Controller->updatePattern：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfj60Controller->updatePattern：パターン設定更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * メール本文サンプルレイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfj60/loadLayerMailSamples で呼ばれる。
     */
    public function loadLayerMailSamples()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('メール本文サンプルレイヤHTML読み込み処理');
        $this->logger->debug('Tmfj60Controller->loadLayerMailSamples：メール本文サンプルレイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tmfj60Dao($this);
        $settingList = [];

        try {
            //TODO: 画面表示に必要な情報の取得
            $settingList = $dao->selectSettingList();

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfj60Controller->loadLayerMailSamples：メール本文サンプルレイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'settingList'));
    }

    /**
     * 計算式設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfj60/loadLayerFormulaSetting で呼ばれる。
     */
    public function loadLayerFormulaSetting()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('計算式設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmfj60Controller->loadLayerFormulaSetting：計算式設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmfj60Dao($this);
        $meisaiFormData = $this->request->getData();

        try {
            //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]取得
            $calculationDataList = $dao->selectPatternDetailWork_Calculation($meisaiFormData);
            $calculationItemList = [];
            foreach ($calculationDataList as $calculationData) {

                if ($calculationData['計算View項目名'] === '(入力値)') {
                    $calculationData['計算入力値活性フラグ'] = false;
                    $calculationData['計算入力値'] = (float)$calculationData['計算入力値'];
                } else {
                    $calculationData['計算入力値活性フラグ'] = true;
                    $calculationData['計算入力値'] = '';
                }
                //計算項目順ごとの配列
                $calculationItemList[$calculationData['計算項目順']] = $calculationData;
            }
            //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]にレコードが無い場合、初期値をセット
            $tempCalculationItemList = [];
            for ($i = 1; $i <= Tmfj60Dao::MAX_COL_INDEX; $i++) {
                $tempCalculationItemList[$i] = [
                    '計算項目順'           => $i,
                    '計算View項目名'       => '',
                    '計算入力値'           => '',
                    '計算演算子'           => '1',
                    '左括弧'               => '0',
                    '右括弧'               => '0',
                    '計算入力値活性フラグ' => true,
                ];
            }
            $calculationItemList += $tempCalculationItemList;

            //計算View項目リスト取得
            $this->logger->debug('Tmfj60Controller->loadLayerFormulaSetting：計算View項目リスト取得');
            $viewItemList = $dao->selectCalculationViewItemList($meisaiFormData['hidTargetViewName']);
            //計算項目セレクト用の配列を作成
            $viewItemListForSelect = [];
            foreach ($viewItemList as $key => $row) {
                $viewItemListForSelect[$row['項目名']] = $row['項目名'];
            }
            $viewItemListForSelect = ['' => ''] + $viewItemListForSelect;
            //括弧セレクト用の配列を作成
            for ($idx = 1; $idx < Tmfj60Dao::MAX_COL_INDEX; $idx++) {
                $leftBracket[$idx] = [
                    '0' => '',
                ];
                $rightBracket[$idx] = [
                    '0' => '',
                ];
                $tempLeftBracket = '';
                $tempRightBracket = '';
                for ($subIdx = 1; $subIdx <= $idx; $subIdx++) {
                    $tempLeftBracket .= '(';
                    $tempRightBracket .= ')';
                    $leftBracket[$idx] += [
                        $subIdx => $tempLeftBracket,
                    ];
                    $rightBracket[$idx] += [
                        $subIdx => $tempRightBracket,
                    ];
                }
            }
            //演算子セレクト用の配列を作成
            $operator = [
                '1' => '＋',
                '2' => '－',
                '3' => '×',
                '4' => '÷',
            ];
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfj60Controller->loadLayerFormulaSetting：計算式設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'leftBracket', 'rightBracket',
            'viewItemListForSelect', 'operator', 'calculationItemList'));
    }

    /**
     * 計算式設定更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfj60/updateFormulaSetting で呼ばれる。
     */
    public function updateFormulaSetting()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('計算式設定更新処理');
        $this->logger->debug('Tmfj60Controller->updateFormulaSetting：計算式設定更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tmfj60Dao($this);

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecord($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmfj60Controller->updateFormulaSetting：計算式設定更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmfj60Controller->updateFormulaSetting：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfj60Controller->updateFormulaSetting：計算式設定更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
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
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
