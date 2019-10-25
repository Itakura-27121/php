<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire;

//インポート
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitSession;
use App\Common\Item\Food\PreviewCriteria;
use App\Common\Item\Food\PreviewLog;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\BaseAspitShiireController;
use App\Controller\Food\Shiire\Dao\Tsr310Dao;


/**
 * 「割戻確認」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/shiire/tsr310/ と対応。
 *
 * @category Controller
 * @version  Rev 17.12.26 No.17_073 センターフィー機能改修(s-790) 新規作成 by 松尾
 * @version  Rev 18.6.1   月度判定不具合対応・初期値を修正 by 吉村
 * @version  Rev 19.7.24  No.18_015 軽減税率対応(s-57) by 松尾
 */
class Tsr310Controller extends BaseAspitShiireController
{
    /** 画面Revision。 */
    const REVISION = '19.9.18';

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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr310/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('割戻確認画面初期表示');
        $this->logger->debug('Tsr310Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(18012, 0);

        //・変数初期化処理
        $minYear = date_create('now')->modify('-1 year')->format('Y');
        $maxYear = date_create('now')->modify('+1 year')->format('Y');
        $initialDate = DateTimeUtility::modifySameDay('today', '-1 month');
        $nowGetsudoDate = $this->getGetsudoDateByDate($initialDate->format('Y/m/d'), '99');
        $aspitSession = new AspitSession($this->request->session());

        $searchFormData = [
            'targetYear'     => (int)$initialDate->format('Y'),
            'targetMonth'    => (int)$initialDate->format('m'),
            'targetDateFrom' => $nowGetsudoDate['from'],
            'targetDateTo'   => $nowGetsudoDate['to'],
            'workUserType'   => $aspitSession->workUserType(),
        ];

        try {
            //・企業 / 仕入先セレクトボックスのリストデータ生成
            $dao = new Tsr310Dao($this);
            $existBumonFlag = false;
            $targetList = [];
            if ($searchFormData['workUserType'] === UserType::SHIIRE) {
                //企業データの抽出と取得企業の部門存在チェック
                $targetList += ['0' => '全ての企業'];
                $targetList += $dao->selectKigyoDataList();
                foreach (array_keys($targetList) as $kigyoCode) {
                    //部門存在チェック
                    if ($kigyoCode !== 0 && $dao->existKigyoBumon((string)$kigyoCode)) {
                        $existBumonFlag = true;
                        break;
                    }
                }
            } else {
                //仕入先データの抽出とログオン企業の部門存在チェック
                $targetList += ['0' => '全ての仕入先'];
                $targetList += $dao->selectShiiresakiDataList();
                $existBumonFlag = $dao->existKigyoBumon($this->getWorkComCode());
            }
        } catch (AspitException $e) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
            return;
        }

        //セレクトボックスの要素をチェック
        if (count($targetList) <= 1) {
            //割戻基本設定のある企業(仕入先)が存在しない
            $this->viewBuilder()->setTemplate('error');
            if ($searchFormData['workUserType'] === UserType::SHIIRE) {
                $this->set('resultMessage', '割戻基本設定のある企業が存在しません。');
            } else {
                $this->set('resultMessage', '割戻基本設定のある仕入先が存在しません。');
            }
            return;
        }

        //出力単位の選択項目生成
        if ($searchFormData['workUserType'] === UserType::SHIIRE) {
            $outputUnitList = [0 => '企業合計'];
        } else {
            $outputUnitList = [0 => '仕入先合計'];
        }
        if ($existBumonFlag) {
            $outputUnitList += [1 => '店舗部門合計', 2 => '食材明細'];
        } else {
            $outputUnitList += [1 => '店舗合計', 2 => '食材明細'];
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tsr310', 'loadView02');
        $this->addJsUrlParameter('URL_PREVIEW', 'tsr310', 'preview');
        $this->addJsUrlParameter('URL_WAIT_PDF', 'tsr310', 'waitPdf');
        $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER', 'tsr310', 'loadSearchLayer');
        $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER_MEISAI', 'tsr310', 'loadSearchLayerMeisai');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);
        //・画面固有View変数の初期化
        $this->set(compact('minYear', 'maxYear', 'searchFormData', 'targetList', 'outputUnitList', 'existBumonFlag'));
    }

    /**
     * 企業の検索レイヤ表示
     *
     * URL:/ASPIT_BASE/food/shiire/tsr310/load-search-layer で呼ばれる。
     */
    public function loadSearchLayer()
    {
        $this->logger->debug('Tsr310Controller->loadSearchLayer：企業の検索レイヤ表示');
        $requestData = $this->request->getData();
        $workUserType = $this->getAspitSession()->workUserType();
        $this->set(compact('requestData', 'workUserType'));
    }

    /**
     * 企業の検索レイヤ明細表示
     *
     * URL:/ASPIT_BASE/food/shiire/tsr310/load-search-layer-meisai で呼ばれる。
     */
    public function loadSearchLayerMeisai()
    {
        $this->logger->debug('Tsr310Controller->loadSearchLayerMeisai：企業の検索レイヤ明細表示');
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        $currentSelected = explode(',', $requestData['currentSelected']);
        $resultMessage = '';
        $dao = new Tsr310Dao($this);
        // リストデータ取得処理
        try {
            $pagingData = new PagingItem();
            if (!($requestData['limit'])) {
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }
            //pagingDataの取得
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                $pagingData = $dao->selectPageDataForShiiresakiLogon($requestData, $pagingData, $this->getWorkComCode());
            } else {
                $pagingData = $dao->selectPageDataForKigyoLogon($requestData, $pagingData, $this->getWorkComCode());
            }
            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total === 0) {
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            }
            $this->set(compact('requestData', 'pagingData', 'currentSelected', 'resultMessage'));
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }


    /**
     * プレビュー履歴情報作成処理
     *
     * URL:/ASPIT_BASE/food/shiire/tsr310/preview で呼ばれる。
     */
    public function preview()
    {
        $this->logger->operation('プレビュー履歴情報作成処理');
        $this->logger->debug('Tsr310Controller->preview：プレビュー履歴情報作成処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $aspitSession = new AspitSession($this->request->session());
        $createDateTime = date_create('now');
        $searchFormData = [
            'createDateTime' => $createDateTime->format('Y/m/d H:i:s'),
            'updateDateTime' => date_sub($createDateTime, date_interval_create_from_date_string('10 minutes'))->format('Y/m/d H:i:s'),
            'logonKigyoCode' => $this->getWorkComCode(),
            'logonMode'      => $aspitSession->workUserType() === UserType::SHIIRE ? 0 : 1,
            'logonUserId'    => $aspitSession->logonUserId(),
        ];
        $searchFormData += $this->request->getData();
        $dao = new Tsr310Dao($this);
        $previewLogDao = new LPreviewLogDao($this);

        try {
            //対象期間が範囲指定の場合、新旧フォーマット混在チェック
            if ($searchFormData['targetRangeDateKubun'] === '1') {
                if (!$this->validateRangeDate($searchFormData, $dao)) {
                    //チェックＮＧ
                    $result = [
                        'resultCode'    => CODE_VALIDATE_RANGE_DATE,
                        'resultMessage' => "軽減税率開始日（2019年10月1日）を含む月度以降と、それよりも前の月度を\n同一帳票内に含むよう出力することはできません。",
                        'batchId'       => '',
                    ];
                    //返却形式をJSON指定
                    $this->response->type('json');
                    //結果返却
                    $this->set($result);
                    return;
                }
            }

            //・[L_プレビューログF] 登録処理と処理IDの取得
            $previewShoriId = $previewLogDao->insertPreviewLog($searchFormData['createDateTime'], 'tsr310', '');
            //・[L_プレビュー検索条件F] 登録処理
            $criteriaList = [
                ['name'  => $searchFormData['kigyoOrShiiresakiRowName'],
                 'value' => $searchFormData['targetKigyoName']],
                ['name'  => '対象期間',
                 'value' => $searchFormData['stringTargetDateForSVS']],
            ];
            switch ($searchFormData['outputUnitKubun']) {
                case '0':
                    if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                        $criteriaList[] = ['name' => '出力単位', 'value' => '企業合計'];
                    } else {
                        $criteriaList[] = ['name' => '出力単位', 'value' => '仕入先合計'];
                    }
                    break;
                case '1':
                    $criteriaList[] = ['name' => '出力単位', 'value' => '店舗部門合計'];
                    break;
                case'2':
                    $criteriaList[] = ['name' => '出力単位', 'value' => '食材明細'];
                    break;
            }
            $criteriaList[] = ['name' => '出力項目', 'value' => $searchFormData['stringOutputFlag']];
            if ($searchFormData['displayTaxKubun'] === '0') {
                $criteriaList[] = ['name' => '消費税', 'value' => '表示しない'];
            } else {
                $criteriaList[] = ['name' => '消費税', 'value' => '表示する'];
            }
            $previewLogDao->insertPreviewCriteria($previewShoriId, $searchFormData['createDateTime'], $criteriaList);
            //・[L_割戻計算処理ログ] 登録処理と処理IDの取得
            $calcShoriId = $dao->insertCalcRebateShoriLog($searchFormData, $previewShoriId);
        } catch (AspitException $e) {
            $this->logger->error('Tsr310Controller->preview：帳票出力要求失敗：' . strval($e));
            $result = [
                'resultCode'    => $e->getCode(),
                'resultMessage' => $e->getMessage(),
                'batchId'       => '',
            ];
            //返却形式をJSON指定
            $this->response->type('json');
            //結果返却
            $this->set($result);
            return;
        }
        //バッチ起動
        $command = AspitPath::getPathOfBatchDotNet() . '\TSP310\TSP310.exe ' . $calcShoriId . ' ' . $previewShoriId;
        $result = $this->requestBatchCommand($command);
        $result += [
            'calcShoriId'    => $calcShoriId,
            'previewShoriId' => $previewShoriId,
            'createDateTime' => $searchFormData['createDateTime'],
        ];

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
        return;
    }

    /**
     * 新旧フォーマット混在チェック
     *
     * @param array     $searchFormData 検索フォームデータ
     * @param Tsr310Dao $dao            Tsr310用のDAOクラス
     * @return bool チェック結果
     * @throws AspitDatabaseException DBエラー時
     */
    private function validateRangeDate(array $searchFormData, Tsr310Dao $dao): bool
    {
        //締日リストの取得
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //仕入先ログオン時
            $shimeDayList = $dao->selectShimeDayListForShiiresakiLogon($searchFormData);
        } else {
            //企業ログオン時
            $shimeDayList = $dao->selectShimeDayListForKigyoLogon($searchFormData);
        }
        //新旧フォーマット混在チェック
        $reducedTaxRateBeginDate = $dao->selectReducedTaxRateBeginDate();
        $isNewFormat = false;
        $isOldFormat = false;
        foreach ($shimeDayList as $shimeDay) {
            //対象期間From、Toそれぞれの日付から月度開始、終了日を取得
            $fromGetsudoDate = $this->getGetsudoDateByDate($searchFormData['targetDateFrom'], $shimeDay);
            $toGetsudoDate = $this->getGetsudoDateByDate($searchFormData['targetDateTo'], $shimeDay);
            //開始月度終了日と終了月度終了日が、軽減税率開始日を跨いでいればチェックＮＧ
            if ($fromGetsudoDate['to'] < $reducedTaxRateBeginDate && $toGetsudoDate['to'] >= $reducedTaxRateBeginDate) {
                return false;
            } else if ($fromGetsudoDate['to'] < $reducedTaxRateBeginDate) {
                $isOldFormat = true;
            } else {
                $isNewFormat = true;
            }
        }
        if ($isNewFormat && $isOldFormat) {
            //新旧混在
            return false;
        }
        //チェックＯＫ
        return true;
    }

    /**
     * プレビュー履歴レイヤ表示。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr310/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('プレビュー履歴レイヤ表示処理');
        $this->logger->debug('Tsr310Controller->loadView02Layer：プレビュー履歴レイヤ表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData();
        $searchFormData += [
            'previewShoriId' => '0',
            'logonKigyoCode' => $this->getWorkComCode(),
            'fromDateTime'   => '',
        ];
        $searchFormData['fromDateTime'] = date_create($searchFormData['createDateTime'])->modify('-3 day')->format('Y/m/d H:i:s');
        $dao = new LPreviewLogDao($this);
        $resultCode = CODE_SUCCESSFUL;

        try {
            //[L_プレビューログF], [L_プレビュー検索条件F] からプレビュー履歴情報を取得
            $this->logger->debug('Tsr310Controller->loadView02：[L_プレビューログF], [L_プレビュー検索条件F]プレビュー履歴取得');
            //$workHistoryOfPreviewDataList = $dao->selectHistoryOfPreview($searchFormData);
            $previewLogList = $dao->selectListOfPreviewLog($this->getFCMode(), 'tsr310', 3);
            $previewCriteriaList = $dao->selectListOfPreviewCriteria($this->getFCMode(), 'tsr310', 3);

            //Viewに渡すデータの生成
            $rowNumber = 1;
            $historyOfPreviewDataList = [];
            $searchConditionDataList = [];
            $searchConditionData = [];
            $processFlag = false;   //ログオンユーザの実行中レコードを見つけるとTrueになる
            /** @var PreviewLog $previewLog */
            foreach ($previewLogList as $previewLog) {
                //プレビュー履歴にデータを追加
                $historyOfPreviewData = [
                    '作成日時'       => $previewLog['作成日時'],
                    '実行ﾕｰｻﾞID'   => $previewLog['実行ﾕｰｻﾞID'],
                    '処理ｽﾃｰﾀｽ'    => $previewLog['処理ｽﾃｰﾀｽ'],
                    '保存先ﾌｧｲﾙﾊﾟｽ' => $previewLog['保存先ﾌｧｲﾙﾊﾟｽ'],
                    'ﾌｧｲﾙ名'      => $previewLog['ﾌｧｲﾙ名'],
                ];
                /** @var PreviewCriteria $previewCriteria */
                foreach ($previewCriteriaList[$previewLog['処理ID']] as $previewCriteria) {
                    $historyOfPreviewDataList += [
                        $rowNumber => $historyOfPreviewData,
                    ];
                    //今回の実行分が処理中ならば自動更新
                    if ((int)$historyOfPreviewData['処理ｽﾃｰﾀｽ'] < 100 &&
                        $previewLog['処理ID'] === $searchFormData['PreviewShoriID']) {
                        $processFlag = true;
                    }
                    //検索条件データの生成
                    switch ($previewCriteria['検索条件名']) {
                        case '企業名':
                        case '仕入先名':
                            $searchConditionData += [
                                '企業/仕入先名項目名称' => $previewCriteria['検索条件名'],
                                '企業/仕入先名'     => $previewCriteria['検索条件値'],
                            ];
                            break;
                        case '出力項目':
                            $outputFlag = explode(' ', $previewCriteria['検索条件値']);
                            if (in_array('店舗', $outputFlag)) {
                                $searchConditionData += ['店舗選択' => '店舗選択あり'];
                            } else {
                                $searchConditionData += ['店舗選択' => '店舗選択なし'];
                            }
                            if (in_array('部門', $outputFlag)) {
                                $searchConditionData += ['部門選択' => '部門選択あり'];
                            } else {
                                $searchConditionData += ['部門選択' => '部門選択なし'];
                            }
                            if (in_array('大分類', $outputFlag)) {
                                $searchConditionData += ['大分類選択' => '大分類選択あり'];
                            } else {
                                $searchConditionData += ['大分類選択' => '大分類選択なし'];
                            }
                            if (in_array('食材', $outputFlag)) {
                                $searchConditionData += ['食材選択' => '食材選択あり'];
                            } else {
                                $searchConditionData += ['食材選択' => '食材選択なし'];
                            }
                            break;
                        default:
                            $searchConditionData += [
                                $previewCriteria['検索条件名'] => $previewCriteria['検索条件値'],
                            ];
                    }
                }
                //検索条件履歴にデータを追加
                $searchConditionDataList += [
                    $rowNumber => $searchConditionData,
                ];
                $searchConditionData = [];
                $rowNumber++;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsr310Controller->preview：帳票出力要求失敗：' . strval($e));
            $resultCode = $e->getCode();
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'historyOfPreviewDataList', 'searchConditionDataList', 'searchFormData', 'processFlag'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/prototype/download-file で呼ばれる。
     */
    public function downloadFile()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('PrototypeController->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        $fileName = $this->request->getData('fileName');
        $isFileServer = boolval($this->request->getData('isFileServer'));
        $filePath = '';
        if ($fileName) {
            if ($isFileServer) {
                $filePath = AspitPath::getPathOfFileServerPdf() . DS . $fileName;
            } else {
                $filePath = AspitPath::getPathOfPdf() . DS . $fileName;
            }
        }

        $response = $this->response->withFile($filePath, ['download' => true, 'name' => $fileName]);
        return $response;
    }

    //↓以下の３つは各画面で個別に実装する事。

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodController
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
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @throws AspitException DBエラー発生時
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }

    //トレイトの追加
    use GetsudoTrait;
}
