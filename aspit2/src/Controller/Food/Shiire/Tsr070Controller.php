<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire;

//インポート
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\PreviewCriteria;
use App\Common\Item\Food\PreviewLog;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBumonDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitShiireController;
use App\Controller\Food\Shiire\Dao\Tsr070Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「分類別仕入実績表」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/shiire/tsr070/ と対応。
 *
 * @category Controller
 * @version  Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
class Tsr070Controller extends BaseAspitShiireController
{
    /** 画面Revision。 */
    const REVISION = '18.4.6';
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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr070/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「分類別仕入実績表」画面初期表示');
        $this->logger->debug('Tsr070Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(18005, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $now = date_create_immutable('now');
        $getsudoDate = $this->getGetsudoDateByDate($now->format(DateTimeUtility::DATE), '99');
        $maxYear = $now->modify('+1 year')->format('Y');
        $minYear = $now->modify('-2 year')->format('Y');
        $searchFormData = [
            'pageLimit'           => self::PAGE_LIMIT_DEFAULT,
            'targetRangeDateFrom' => $getsudoDate['from'],
            'targetRangeDateTo'   => $getsudoDate['to'],
            'targetDate'          => $now->format(DateTimeUtility::DATE),
            'fcmode'              => $this->getFCMode(),
        ];

        //・「仕入日」ラベルの取得
        $dao = new Tsr070Dao($this);
        $shiireDateLabel = $dao->selectShiireDateLabel();

        //・店舗の存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        if (!$selectboxTenpoDao->selectExistList($searchFormData)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
            return;
        }

        //・部門の存在チェック
        $selectBoxBumonDao = new SelectboxBumonDao($this);
        $bumonExistsFlag = $selectBoxBumonDao->selectExistList($searchFormData);
        //・集計分類の存在チェック
        $summaryBunruiExistsFlag = $dao->selectExistSummaryBunrui($this->fcMode);

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tsr070', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tsr070', 'loadView03');
        $this->addJsUrlParameter('URL_PREVIEW', 'tsr070', 'preview');
        $this->addJsUrlParameter('URL_WAIT_PDF', 'tsr070', 'waitPdf');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'minYear', 'maxYear', 'bumonExistsFlag', 'summaryBunruiExistsFlag',
            'kigyoNameList', 'shiireDateLabel'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr070/loadView02 で呼ばれる。
     * formTypeは検索時 'search', ページ遷移時 'meisai'
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tsr070Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $formData = $this->request->getData()
            + [
                'summaryUnit'         => '0',
                'outputUnit'          => '0',
                'meisaiUnit'          => '0',
                'summaryOnOff'        => '0',
                'kigyoCode'           => '0',
                'stringKigyoName'     => '',
                'now'                 => date_create_immutable('now')->format(DateTimeUtility::DATE),
                'targetRangeDateFrom' => '',
                'selectTenpoList'     => '',
                'pageCode'            => '',
                'pagingType'          => '',
            ];
        if ($formData['targetRangeDateFrom'] === '') {
            $formData += [
                'targetRangeDateKubun' => '0',
                'targetRangeDateFrom'  => $formData['targetDate'],
                'targetRangeDateTo'    => $formData['targetDate'],
            ];
        } else {
            $formData += ['targetRangeDateKubun' => '1'];
        }
        $dao = new Tsr070Dao($this);
        try {
            if ($formData['formType'] === 'search') {
                //バッチ起動チェック
                $batchStatus = $this->selectBatchStatus($formData['batchId']);
                if ($batchStatus['resultCode'] === CODE_COMMAND_ERROR) {
                    //バッチ起動失敗
                    $dao->updateShoriLogToError($formData['previewShoriId']);
                    $resultMessage = $batchStatus['resultMessage'];
                    $resultCode = $batchStatus['resultCode'];
                    $this->logger->error('Tsr070Controller->updateCheckView02：バッチ起動失敗：' . $resultMessage);
                    $exeStatus = 'error';
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'resultCode', 'exeStatus'));
                    return;
                }
                //バッチの処理ステータスチェック
                $status = $dao->selectReportDataByShoriId($formData['previewShoriId']);
                if ((int)$status['処理ｽﾃｰﾀｽ'] < 100) {
                    //バッチ処理待機
                    $resultMessage = '';
                    $resultCode = CODE_PROCESSING;
                    $exeStatus = '';
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'resultCode', 'exeStatus'));
                    return;
                } else if ((int)$status['処理ｽﾃｰﾀｽ'] === 999) {
                    //バッチ処理異常終了
                    $resultMessage = $this->getMessage(CODE_DB_ERROR);
                    $resultCode = $status['処理ｽﾃｰﾀｽ'];
                    $exeStatus = 'error';
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'resultCode', 'exeStatus'));
                    return;
                }
            }
            if ($this->isSmartphone()) {
                //スマホの場合は表示用の仕入日をセットする
                if ($formData['targetRangeDateKubun'] === '0') {
                    $date = date_create_immutable($formData['targetDate']);
                    $targetRangeDateFirstRow = $date->format('Y年m月d日(') . DateTimeUtility::getWeekdayAbbr($date) . ')';
                    $targetRangeDateSecondRow = '';
                } else {
                    $from = date_create_immutable($formData['targetRangeDateFrom']);
                    $to = date_create_immutable($formData['targetRangeDateTo']);
                    $targetRangeDateFirstRow = $from->format('Y年m月d日(') . DateTimeUtility::getWeekdayAbbr($from) . ') ～';
                    $targetRangeDateSecondRow = $to->format('Y年m月d日(') . DateTimeUtility::getWeekdayAbbr($to) . ')';
                }
            } else {
                $targetRangeDateFirstRow = '';
                $targetRangeDateSecondRow = '';
            }

            //・L_プレビュー検索条件Fから検索条件を取得
            $criteriaDataList = $dao->selectLPreviewCriteriaInformation($formData['previewShoriId']);
            //・取得したリストを $criteriaList[key] = {項目名, 値} の形に整形
            $criteriaList = $this->createCriteriaList($formData, $criteriaDataList);

            //・createCriteriaList()で確保した選択企業リストに値をセットする
            if ($this->notEmpty($formData['kigyoCode'])) {
                $kigyoList = $dao->selectSelectedKigyoList($formData['PDFWorkTableShoriId']);
                $criteriaList['kigyoCode']['value'] = $kigyoList;
                $criteriaList['kigyoCode']['hidden'] = $formData['kigyoCode'];
                //・初回のみ初期値のセット
                $formData += ['selectKigyoList' => key($kigyoList)];
            }
            if ($this->notEmpty($formData['selectKigyoList'])) {
                //・改ページリストの作成
                if ($this->isSmartphone()) {
                    //スマホの場合、PagingListは空、PageCodeは空文字
                    $pagingList = [];
                    $formData['pageCode'] = '';
                } else {
                    $pagingList = $dao->selectPagingList($formData['PDFWorkTableShoriId'], (string)$formData['selectKigyoList']);
                    if ($formData['totalOnOff'] === '1') {
                        $pagingList += ['99999' => '総合計'];
                    }
                    if ($formData['summaryOnOff'] === '1') {
                        switch ($formData['outputUnit']) {
                            case '1':
                                $pagingList += ['00000' => '全ての地区'];
                                break;
                            case '2':
                                $pagingList += ['00000' => '全ての業態'];
                        }
                    }
                    //・ページコードの取得
                    end($pagingList);
                    $lastPageCode = key($pagingList);
                    reset($pagingList);
                    $firstPageCode = key($pagingList);
                    if ($formData['pagingType'] === '' || $formData['pagingType'] === 'kigyo') {
                        $formData['pageCode'] = $firstPageCode;
                    } else {
                        //・配列の内部ポインタを現在のところまで進める
                        if ($formData['pagingType'] === 'prev' || $formData['pagingType'] === 'next') {
                            while ((string)key($pagingList) !== $formData['pageCode']) {
                                next($pagingList);
                            }
                        }
                        switch ($formData['pagingType']) {
                            case 'first':
                                $formData['pageCode'] = $firstPageCode;
                                break;
                            case 'prev':
                                prev($pagingList);
                                $formData['pageCode'] = key($pagingList);
                                break;
                            case 'next':
                                next($pagingList);
                                $formData['pageCode'] = key($pagingList);
                                break;
                            case 'last':
                                $formData['pageCode'] = $lastPageCode;
                                break;
                            case 'select':
                            case 'tenpo':
                                $formData['pageCode'] = $formData['selectPagingList'];
                        }
                    }
                }
                //・createCriteriaList()で確保した選択店舗リストに値をセットする
                if ($this->notEmpty($formData['tenpoPkey'])) {
                    $tenpoList = [];
                    if ($formData['meisaiUnit'] !== '4') {
                        $tenpoList = $dao->selectSelectedTenpoList(null, $formData['PDFWorkTableShoriId'], $this->isSmartphone() ? 'search' : (string)$formData['pageCode'], $formData);
                    }
                    //・地区(業態)合計項目の追加
                    if ($formData['summaryOnOff'] === '1') {
                        $tenpoList += ['99999' => $formData['outputUnit'] === '1' ? '地区合計' : '業態合計'];
                    }
                    $criteriaList['tenpoPkey']['value'] = $tenpoList;
                    $criteriaList['tenpoPkey']['hidden'] = $formData['tenpoPkey'];
                    //・ページネーション遷移時は店舗CD初期化、それ以外は初回のみ初期値のセット
                    if (($formData['pagingType'] !== '' && $formData['pagingType'] !== 'tenpo') || $formData['selectTenpoList'] === '') {
                        $formData['selectTenpoList'] = key($tenpoList);
                    } else {
                        $formData += [
                            'selectTenpoList' => key($tenpoList)
                        ];
                    }
                }
            }
            //・データの存在チェック
            $deviceType = $this->isSmartphone() ? 'smartphone' : 'pc';
            $TempReportDataList = $dao->selectViewDataList($formData['PDFWorkTableShoriId'], 'check', 'check', 'check', $deviceType);
            if (count($TempReportDataList) <= 0) {
                $resultCode = CODE_NO_RECORD;
                $resultMessage = $this->getMessage($resultCode);
                $reportDataList = [];
            } else {
                //・表示データの抽出
                $TempReportDataList = $dao->selectViewDataList($formData['PDFWorkTableShoriId'], (string)$formData['selectKigyoList'], (string)$formData['selectTenpoList'], (string)$formData['pageCode'], $deviceType);
                //・取得したデータをView02表示用のデータ構造に再構築
                if (count($TempReportDataList) > 0) {
                    $reportDataList = $this->createReportDataList($TempReportDataList, $formData['outputUnit'], $formData['fcMode']);
                } else {
                    $reportDataList = [];
                }
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'criteriaList',
            'pagingList', 'firstPageCode', 'lastPageCode', 'reportDataList', 'formData',
            'targetRangeDateFirstRow', 'targetRangeDateSecondRow'));
    }

    /**
     * 検索条件のリストを整形して返す。
     *
     * @param array $formData
     * @param array $criteriaDataList L_プレビュー検索条件Fから抽出したデータ
     * @return array
     */
    private function createCriteriaList(array $formData, array $criteriaDataList): array
    {
        //・keyの値はsearchFormと同じように値が取れるようにname属性に合わせる
        //・該当項目が無い場合、要素を追加しない
        $criteriaList = [];
        $criteriaListKey = '';
        for ($loop = 0; $loop < 10; $loop++) {
            switch ($loop) {
                case 0:
                    if ($formData['targetRangeDateKubun'] === '0') {
                        $criteriaListKey = 'targetDate';
                    } else {
                        $criteriaListKey = 'targetRangeDate';
                    }
                    break;
                case 1:
                    if ($formData['summaryUnit'] === '0') {
                        continue;
                    } else {
                        $criteriaListKey = 'summaryUnit';
                    }
                    break;
                case 2:
                    if ($formData['outputUnit'] === '0') {
                        continue;
                    } else {
                        $criteriaListKey = 'outputUnit';
                    }
                    break;
                case 3:
                    if ($formData['meisaiUnit'] === '0') {
                        continue;
                    } else {
                        $criteriaListKey = 'meisaiUnit';
                    }
                    break;
                case 4:
                    if ($formData['summaryOnOff'] === '0') {
                        continue;
                    } else {
                        $criteriaListKey = 'summaryOnOff';
                    }
                    break;
                case 5:
                    $criteriaListKey = 'totalOnOff';
                    break;
                case 6:
                    $criteriaListKey = 'kamokuSummaryType';
                    break;
                case 7:
                    $criteriaListKey = 'daibunruiRatioType';
                    break;
                case 8:
                    if (!$this->notEmpty($formData['kigyoCode'])) {
                        continue;
                    } else {
                        //・企業リストのvalueはarray型なので、後の処理でセットする
                        $criteriaListKey = 'kigyoCode';
                        $criteriaListValue = [
                            'name'   => '企業名',
                            'value'  => [],
                            'hidden' => [],
                        ];
                        $criteriaList += [$criteriaListKey => $criteriaListValue];
                    }
                    break;
                case 9:
                    if ($this->notEmpty($formData['tenpoPkey'])) {
                        //・店舗リストのvalueはarray型なので、後の処理でセットする
                        $criteriaListKey = 'tenpoPkey';
                        $criteriaListValue = [
                            'name'   => '店舗名',
                            'value'  => [],
                            'hidden' => [],
                        ];
                        $criteriaList += [$criteriaListKey => $criteriaListValue];
                    }
                    continue;
            }
            $criteriaListValue = [
                'name'   => $criteriaListKey === 'daibunruiRatioType' ? '構成比' : key($criteriaDataList),
                'value'  => current($criteriaDataList),
                'hidden' => $criteriaListKey === 'targetRangeDate' ? $formData['targetRangeDateFrom'] . $formData['targetRangeDateTo'] : $formData[$criteriaListKey],
            ];
            $criteriaList += [$criteriaListKey => $criteriaListValue];
            //・リストを一つ進める
            next($criteriaDataList);
        }
        return $criteriaList;
    }

    /**
     * 抽出した表示データをPC用に整形する。
     *
     * @param array  $inputArray
     * @param string $outputUnit
     * @param string $fcMode
     * @return array
     */
    private function createReportDataList(array $inputArray, string $outputUnit, string $fcMode): array
    {
        //・3階層構造の配列になる（店舗部門(地区計/総合計) -> 科目計 -> 分類ごとの明細）
        //$reportDataList[0,1,2...]     （level 1：企業CD + 地区CD + 店舗CD + 部門CDごと）
        //  = {項目左(店舗CD(企業CD/地区CD/空白) + 店舗名(企業名/地区名/総合計)),
        //     項目中(部門CD + 部門名(部門CD = 99999のとき空白)),
        //     項目右(店舗合計金額),
        //     レコードタイプ(部門計/店舗計/地区計/総合計),
        //     地区ID（企業CD(8桁0埋め) + 地区CD(4桁0埋め)→スマホ画面の「＋」ボタン用）, $kamokuList}
        //$kamokuList[0,1,2...]         （level 2：科目CDごと）
        //  = {科目CD + 科目名, 科目合計金額, 構成比, $meisaiList}
        //$meisaiList[0,1,2...]         （level 3：1レコードごと）
        //  = {大分類名1～8, 比率1～8, 仕入額1～8}
        $tempKigyoChikuTenpoBumonCode = '';
        $tempKamokuCode = '';

        $meisaiList = [];
        $kamokuList = [];
        $reportDataList = [];

        //最後のデータセットのためのダミー要素
        $inputArray += ['dummy' => 'dummy'];

        foreach ($inputArray as $key => $item) {
            //・ダミー要素の場合は最後のデータをセットしてループを抜ける
            if ($key === 'dummy') {
                $kamokuList[count($kamokuList) - 1] += ['明細リスト' => $meisaiList];
                $reportDataList[count($reportDataList) - 1] += ['科目リスト' => $kamokuList];
                break;
            }

            //・ブレイクによるリストのセット
            if ($tempKamokuCode !== $item['科目CD'] || $tempKigyoChikuTenpoBumonCode !== $item['企業CD'] . $item['地区CD'] . $item['店舗CD'] . $item['部門CD']) {
                if ($tempKamokuCode !== '') {
                    //・ブレイクする前の科目データに明細リストをセット
                    $kamokuList[count($kamokuList) - 1] += ['明細リスト' => $meisaiList];
                    $meisaiList = [];
                }
                //・level 1がブレイクしていれば帳票データのセット
                if ($tempKigyoChikuTenpoBumonCode !== $item['企業CD'] . $item['地区CD'] . $item['店舗CD'] . $item['部門CD']) {
                    if ($tempKigyoChikuTenpoBumonCode !== '') {
                        //・ブレイクする前の帳票データに科目リストをセット
                        $reportDataList[count($reportDataList) - 1] += ['科目リスト' => $kamokuList];
                        $kamokuList = [];
                    }
                }
            }
            //・ブレイクによるセットで初期化されたリストに新たな要素を追加
            if ($tempKamokuCode !== $item['科目CD'] || $tempKigyoChikuTenpoBumonCode !== $item['企業CD'] . $item['地区CD'] . $item['店舗CD'] . $item['部門CD']) {
                //・科目データのセット
                if (!$this->isSmartphone()) {
                    $kamokuList += [
                        count($kamokuList) => [
                            '科目名'  => $item['科目名'] === '' ? '' : '科目名 : ' . $item['科目CD'] . '  ' . $item['科目名'],
                            '合計金額' => '合計金額 : ' . number_format((float)$item['科目合計金額']),
                            '構成比'  => (string)('構成比 : ' . (substr($item['構成比'], 0, 1) === '.' ? '0' : '') . $item['構成比'] . '%'),
                        ]
                    ];
                } else {
                    $kamokuList += [
                        count($kamokuList) => [
                            '科目名'  => $item['科目名'] === '' ? '' : $item['科目CD'] . '  ' . $item['科目名'],
                            '合計金額' => number_format((float)$item['科目合計金額']),
                            '構成比'  => (string)((substr($item['構成比'], 0, 1) === '.' ? '0' : '') . $item['構成比'] . '%'),
                        ]
                    ];
                }
                //・level 1がブレイクしていれば帳票データのセット
                if ($tempKigyoChikuTenpoBumonCode !== $item['企業CD'] . $item['地区CD'] . $item['店舗CD'] . $item['部門CD']) {
                    $index = count($reportDataList);
                    //・帳票データのセット
                    $reportDataList += [
                        $index => [
                            '項目中' => $item['部門CD'] === '99999' || ($this->isSmartphone() && $item['地区CD'] === '-1') ? '' : '部門名 : ' . ($item['部門CD'] === '0' ? '' : ($item['部門CD'] . '  ' . $item['部門名'])),
                            '項目右' => '仕入総合計 : ' . number_format((float)$item['店舗合計金額']),
                        ]
                    ];
                    if ($item['地区CD'] === '99999' || ($this->isSmartphone() && $item['地区CD'] === '-1')) {
                        switch ($fcMode) {
                            case FcMode::FC_SEE:
                                $reportDataList[$index] += ['項目左' => '企業名(R) : ' . $item['企業名称']];
                                break;
                            case FcMode::FC_SER:
                                $reportDataList[$index] += ['項目左' => '企業名(E) : ' . $item['企業名称']];
                                break;
                            default:
                                $reportDataList[$index] += ['項目左' => '総合計'];
                        }
                        $reportDataList[$index] += ['レコードタイプ' => '総合計'];
                        $reportDataList[$index] += ['地区ID' => ''];
                    } elseif ($item['店舗CD'] === '99999' || ($this->isSmartphone() && $item['店舗CD'] === '-1')) {
                        $reportDataList[$index] += ['項目左' => ($outputUnit === '1' ? '地区名' : '業態名') . ' : ' . $item['地区CD'] . '  ' . $item['地区名']];
                        $reportDataList[$index] += ['レコードタイプ' => '地区計'];
                        $reportDataList[$index] += ['地区ID' => str_pad($item['企業CD'], 8, '0', STR_PAD_LEFT) .
                            str_pad($item['地区CD'], 4, '0', STR_PAD_LEFT)];
                    } elseif ($item['部門CD'] === '99999' || ($this->isSmartphone() && $item['部門CD'] === '-1')) {
                        $reportDataList[$index] += ['項目左' => '店舗名 : ' . $item['店舗CD'] . '  ' . $item['店舗名']];
                        $reportDataList[$index] += ['レコードタイプ' => '店舗計'];
                        $reportDataList[$index] += ['地区ID' => str_pad($item['企業CD'], 8, '0', STR_PAD_LEFT) .
                            str_pad($item['地区CD'], 4, '0', STR_PAD_LEFT)];
                    } else {
                        $reportDataList[$index] += ['項目左' => '店舗名 : ' . $item['店舗CD'] . '  ' . $item['店舗名']];
                        $reportDataList[$index] += ['レコードタイプ' => '部門計'];
                        $reportDataList[$index] += ['地区ID' => str_pad($item['企業CD'], 8, '0', STR_PAD_LEFT) .
                            str_pad($item['地区CD'], 4, '0', STR_PAD_LEFT)];
                    }
                }
            }
            //・明細データのセット
            $meisaiData = [];
            for ($loop = 0; $loop < 8; $loop++) {
                $meisaiData += [
                    '大分類名' . ($loop + 1) => $item['大分類名' . ($loop + 1)],
                    '比率' . ($loop + 1)   => '',
                    '仕入額' . ($loop + 1)  => '',
                ];
                if ($meisaiData['大分類名' . ($loop + 1)] !== '') {
                    $meisaiData['比率' . ($loop + 1)] = (string)((substr($item['比率' . ($loop + 1)], 0, 1) === '.' ? '0' : '') . $item['比率' . ($loop + 1)] . '%');
                    $meisaiData['仕入額' . ($loop + 1)] = number_format((float)$item['仕入額' . ($loop + 1)]);
                }
            }
            $meisaiList += [count($meisaiList) => $meisaiData];

            //一時データの更新
            $tempKigyoChikuTenpoBumonCode = $item['企業CD'] . $item['地区CD'] . $item['店舗CD'] . $item['部門CD'];
            $tempKamokuCode = $item['科目CD'];
        }
        return $reportDataList;
    }

    /**
     * プレビュー処理（バッチ起動）。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr070/preview で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function preview()
    {
        $this->logger->operation('プレビュー処理');
        $this->logger->debug('Tsr070Controller->preview：プレビュー処理：' . var_export($this->request->getData(), TRUE));

        try {
            //・変数初期化処理
            $dao = new Tsr070Dao($this);
            $searchFormData = $this->request->getData();
            $searchFormData += [
                'summaryUnit'     => '0',
                'pageCode'        => '0',
                'outputUnit'      => '0',
                'meisaiUnit'      => '0',
                'summaryOnOff'    => '0',
                'kigyoCode'       => $this->getAspitSession()->workComCode(),
                'stringKigyoName' => '',
                'now'             => date_create_immutable('now')->format(DateTimeUtility::DATE),
            ];
            //・検索データの登録
            $previewLog = null;
            switch ($searchFormData['outputType']) {
                case 'preview':
                    $executeKubun = 2;  //WK作成 & PDF出力
                    $previewLog = $this->insertPreviewLog($searchFormData);
                    break;
                case 'all':
                    $searchFormData['pageCode'] = '11111';  //全データ出力（TSP070内の判断で使用）
                    $executeKubun = 1;  //PDF出力のみ
                    break;
                case 'selected':
                    if (strlen($searchFormData['pageCode']) < 5 && $searchFormData['selectTenpoList'] !== '99999') {
                        //総合計, (全ての)地区/業態合計以外のときWK再作成
                        $executeKubun = 3;  //WK作成 & PDF出力（選択データ出力）
                        $searchFormData['pageCode'] = '22222';  //選択データ出力（店舗選択）
                        $previewLog = $this->insertPreviewLog($searchFormData);
                        //検索条件欄に店舗セレクトボックスがある場合、そちらのリストを処理対象とする
                        $searchFormData['tenpoPkey'] = [$searchFormData['selectTenpoList']];
                    } else {
                        $executeKubun = 1;  //PDF出力のみ
                    }
                    break;
                default:
                    $executeKubun = 0;  //WK作成のみ
                    $previewLog = $this->insertPreviewLog($searchFormData);
            }
            // L_プレビューログFのキー情報セット
            if (is_null($previewLog)) {
                $previewShoriId = $searchFormData['previewShoriId'];
                $previewCreateDateTime = $searchFormData['previewCreateDateTime'];
                $previewSessionId = $searchFormData['previewSessionId'];
            } else {
                $previewShoriId = $previewLog->getShoriId();
                $previewCreateDateTime = $previewLog->getCreateDateTime();
                $previewSessionId = substr($previewLog->getSessionId(), 0, 20);
            }
            // 帳票出力用ワークテーブルに情報セット
            $PDFWorkTableShoriId = $dao->insertPDFWorkTable($searchFormData, $executeKubun, $previewCreateDateTime, $previewSessionId);
            $searchFormData['previewShoriId'] = $previewShoriId;
            if ($searchFormData['outputType'] !== 'all' && $searchFormData['outputType'] !== 'selected') {
                // 検索実行時 または プレビュー押下時 -> 再計算対象をワークに登録
                $recalculateFlag = $this->insertRecalculateTarget($dao, $searchFormData, $previewCreateDateTime, $previewSessionId);
            }

            //バッチ起動
            $command = AspitPath::getPathOfBatchDotNet() . '\TSP070\TSP070.exe ' . $previewShoriId . ' ' . $PDFWorkTableShoriId;
            $result = $this->requestBatchCommand($command);
            $resultCode = $result['resultCode'];
            $resultMessage = $result['resultMessage'];
            $batchId = $result['batchId'];
            if ($resultCode !== CODE_SUCCESSFUL) {
                $dao->updateShoriLogToError($previewShoriId);
            }
        } catch (AspitDatabaseException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId',
            'previewShoriId', 'previewCreateDateTime', 'previewSessionId', 'PDFWorkTableShoriId', 'recalculateFlag'));
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr070/wait-pdf で呼ばれる。
     * @throws AspitException DBエラー時
     */
    public function waitPdf()
    {
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('Tsr070Controller->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        //[L_プレビューログF]から処理状況ステータスを取得する
        $dao = new Tsr070Dao($this);
        $requestData = $this->request->getData();
        $result = $dao->selectReportDataByShoriId($requestData['shoriId']);

        $resultMessage = '';
        $fileName = '';
        if ((int)$result['処理ｽﾃｰﾀｽ'] < 100) {
            $resultCode = CODE_PROCESSING;
        } elseif ($result['処理ｽﾃｰﾀｽ'] === '100' && $result['ﾌｧｲﾙ名'] !== '') {
            $resultCode = CODE_SUCCESSFUL;
            $fileName = $result['ﾌｧｲﾙ名'];
        } elseif ($result['処理ｽﾃｰﾀｽ'] === '998') {
            $resultCode = CODE_NO_RECORD;
            $resultMessage = $this->getMessage($resultCode);
        } else {
            $resultCode = CODE_PDF_FAILED;
            $resultMessage = $this->getMessage($resultCode);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'fileName'));
    }

    /**
     * 出力履歴レイヤ表示。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr070/loadView03 で呼ばれる。
     * @throws AspitException DBエラー時
     */
    public function loadView03()
    {
        $this->logger->operation('出力履歴レイヤ表示');
        $this->logger->debug('Tsr070Controller->loadView03：レイヤ表示処理');

        //・変数初期化処理
        $searchFormData = $this->request->getData();
        $searchFormData += [
            'previewShoriId' => '',
            'fromDateTime'   => '',
        ];
        $searchFormData['fromDateTime'] = date_create_immutable('now')->modify('-3 day')->format('Y/m/d H:i:s');
        $dao = new Tsr070Dao($this);
        $previewLogDao = new LPreviewLogDao($this);
        $resultCode = CODE_SUCCESSFUL;

        try {
            if ($searchFormData['previewShoriId'] !== '') {
                //バッチ起動チェック
                $batchStatus = $this->selectBatchStatus($searchFormData['batchId']);
                if ($batchStatus['resultCode'] === CODE_COMMAND_ERROR) {
                    //バッチ起動失敗
                    $dao->updateShoriLogToError($searchFormData['previewShoriId']);
                    $resultMessage = $batchStatus['resultMessage'];
                    $this->logger->error('Tsr070Controller->updateCheckView03：バッチ起動失敗：' . $resultMessage);
                    $exeStatus = 'error';
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'exeStatus'));
                    return;
                }
            }
            //[L_プレビューログF], [L_プレビュー検索条件F] からプレビュー履歴情報を取得
            $this->logger->debug('Tsr310Controller->loadView02：[L_プレビューログF], [L_プレビュー検索条件F]プレビュー履歴取得');
            $select = $previewLogDao->selectHistoryArray($searchFormData['fromDateTime']);

            //Viewに渡すデータの生成
            $rowNumber = 1;
            $historyOfPreviewDataList = [];
            $searchCriteriaDataList = [];
            $searchConditionData = [];
            $processFlag = false;   //ログオンユーザの実行中レコードを見つけるとTrueになる
            /** @var PreviewLog $previewLog */
            foreach ($select as $previewLog) {
                //・プレビューログFからの情報取得
                $historyOfPreviewData = [
                    '作成日時'       => $previewLog->getCreateDateTime(),
                    '実行ﾕｰｻﾞID'   => $previewLog->getUserId(),
                    'ComType'    => $previewLog->getComType(),
                    '処理ｽﾃｰﾀｽ'    => $previewLog->getStatus(),
                    '保存先ﾌｧｲﾙﾊﾟｽ' => $previewLog->getFilePath(),
                    'ﾌｧｲﾙ名'      => $previewLog->getFileName(),
                ];
                //・処理ステータスのセットとデータリストへの追加
                if ($historyOfPreviewData['ComType'] === $this->getAspitSession()->logonUserType() ||
                    $historyOfPreviewData['ComType'] === $this->getAspitSession()->workUserType()) {
                    if ($previewLog->getStatus() === '0') {
                        $historyOfPreviewData += ['処理ステータステキスト' => '処理開始'];
                    } elseif ($previewLog->getStatus() === '1') {
                        $historyOfPreviewData += ['処理ステータステキスト' => '処理中'];
                    } elseif ($previewLog->getStatus() === '2') {
                        $historyOfPreviewData += ['処理ステータステキスト' => '処理中'];
                    } elseif ($previewLog->getStatus() === '3') {
                        $historyOfPreviewData += ['処理ステータステキスト' => '処理中'];
                    } elseif ($previewLog->getStatus() === '4') {
                        $historyOfPreviewData += ['処理ステータステキスト' => '処理中'];
                    } elseif ($previewLog->getStatus() === '100') {
                        $historyOfPreviewData += ['処理ステータステキスト' => '正常終了'];
                    } elseif ($previewLog->getStatus() === '998') {
                        $historyOfPreviewData += ['処理ステータステキスト' => '対象データ無し'];
                    } elseif ($previewLog->getStatus() === '999') {
                        $historyOfPreviewData += ['処理ステータステキスト' => '異常終了'];
                    }
                    if (!($historyOfPreviewData['処理ステータステキスト'] === '正常終了' && $historyOfPreviewData['保存先ﾌｧｲﾙﾊﾟｽ'] === '')) {
                        $historyOfPreviewDataList += [
                            $rowNumber => $historyOfPreviewData,
                        ];
                    }
                    //今回実行した内容が処理開始または処理中のとき5秒後に更新するためフラグを立てる
                    if (($historyOfPreviewData['処理ステータステキスト'] === '処理開始' ||
                            $historyOfPreviewData['処理ステータステキスト'] === '処理中') &&
                        $previewLog->getShoriId() === $searchFormData['previewShoriId']) {
                        $processFlag = true;
                    }
                }
                /** @var PreviewCriteria $previewCriteria */
                foreach ($previewLog->getPreviewCriteriaList() as $previewCriteria) {
                    //検索条件データの生成
                    $searchConditionData += [
                        $previewCriteria->getCriteriaName() => $previewCriteria->getCriteriaValue(),
                    ];
                }
                //選択店舗のリスト生成
                if ($dao->checkSelectedTenpo($previewLog)) {
                    $selectedTenpoList = $dao->selectSelectedTenpoList($previewLog, '', 'preview', $searchFormData);
                } else {
                    $selectedTenpoList = ['0' => '全ての店舗'];
                }
                $searchConditionData += [
                    '選択店舗' => $selectedTenpoList,
                    '店舗件数' => count($selectedTenpoList),
                ];
                //検索条件履歴にデータを追加
                $searchCriteriaDataList += [
                    $rowNumber => $searchConditionData,
                ];
                $searchConditionData = [];
                $rowNumber++;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsr310Controller->preview：帳票出力要求失敗：' . strval($e));
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'historyOfPreviewDataList', 'searchCriteriaDataList', 'searchFormData', 'processFlag'));
    }

    /**
     * 再計算対象をワークに追加する。
     * @param Tsr070Dao $dao
     * @param array     $searchFormData
     * @param string    $createDateTime
     * @param string    $sessionId
     * @return string 再計算対象の有無
     * @throws AspitException DBエラー発生時
     */
    private function insertRecalculateTarget(Tsr070Dao $dao, array $searchFormData, string $createDateTime, string $sessionId)
    {
        $tenpoSubQuery = new SelectboxTenpoDao($this);
        $targetTenpoList = [];
        if ($searchFormData['fcMode'] !== FcMode::NORMAL && $searchFormData['selectedTenpo'] === '0') {
            // FC区分 = SEE, SER, SVR のいずれか かつ 「全ての店舗」指定時、閉店店舗を含めた店舗リストを生成
            $targetTenpoList = $tenpoSubQuery->selectList(['fcmode' => $searchFormData['fcMode']]);
        }
        //・再計算対象をワークに追加
        $dao->insertRecalculateTarget($searchFormData, $targetTenpoList, $createDateTime, $sessionId);
        //・再計算対象が有無判断
        if ($dao->selectExistsRecalculateTarget($searchFormData, $targetTenpoList, $createDateTime, $sessionId)) {
            return '1';
        }
        return '0';
    }

    /**
     * プレビューログF、プレビュー検索条件Fにデータを登録する。
     * @param array $searchFormData
     * @return PreviewLog previewLogアイテム
     * @throws AspitDatabaseException
     */
    private function insertPreviewLog(array $searchFormData): PreviewLog
    {
        //・[L_プレビューログF], [L_プレビュー検索条件F] 登録処理と処理IDの取得
        $previewLogDao = new LPreviewLogDao($this);
        $item = new PreviewLog($this);
        $item->addPreviewCriteria('1', $searchFormData['shiireDateLabel'],
            $searchFormData['targetRangeDateKubun'] === '0' ?
                date_create_immutable($searchFormData['targetDate'])->format("Y年m月d日") :
                date_create_immutable($searchFormData['targetRangeDateFrom'])->format("Y年m月d日") . '～' . date_create_immutable($searchFormData['targetRangeDateTo'])->format("Y年m月d日"));
        switch ($searchFormData['summaryUnit']) {
            case '0':
                $item->addPreviewCriteria('2', '集計単位', '');
                break;
            case '1':
                $item->addPreviewCriteria('2', '集計単位', '大分類');
                break;
            case '2':
                $item->addPreviewCriteria('2', '集計単位', '集計分類');
        }
        switch ($searchFormData['outputUnit']) {
            case '0':
                $item->addPreviewCriteria('3', '出力単位', '');
                break;
            case '1':
                $item->addPreviewCriteria('3', '出力単位', '地区別');
                break;
            case '2':
                $item->addPreviewCriteria('3', '出力単位', '業態別');
        }
        switch ($searchFormData['meisaiUnit']) {
            case '0':
                $item->addPreviewCriteria('4', '明細単位', '');
                break;
            case '1':
                $item->addPreviewCriteria('4', '明細単位', '店舗');
                break;
            case '2':
                $item->addPreviewCriteria('4', '明細単位', '部門');
                break;
            case '3':
                $item->addPreviewCriteria('4', '明細単位', '店舗/部門');
                break;
            case '4':
                $item->addPreviewCriteria('4', '明細単位', '無');
        }
        switch ($searchFormData['summaryOnOff']) {
            case '0':
                $item->addPreviewCriteria('5', $searchFormData['outputUnit'] === '1' ? '地区計' : '業態計', '');
                break;
            case '1':
                $item->addPreviewCriteria('5', $searchFormData['outputUnit'] === '1' ? '地区計' : '業態計', '有');
                break;
            case '2':
                $item->addPreviewCriteria('5', $searchFormData['outputUnit'] === '1' ? '地区計' : '業態計', '無');
        }
        $item->addPreviewCriteria('6', '総合計',
            $searchFormData['totalOnOff'] === '1' ? '有' : '無');
        switch ($searchFormData['kamokuSummaryType']) {
            case '1':
                $item->addPreviewCriteria('7', '科目集計', '実績');
                break;
            case'2':
                $item->addPreviewCriteria('7', '科目集計', 'マスタ');
                break;
            case'3':
                $item->addPreviewCriteria('7', '科目集計', '無');
        }
        $item->addPreviewCriteria('8', '大分類構成比',
            $searchFormData['daibunruiRatioType'] === '1' ? '科目合計比' : '仕入合計比');
        $item->addPreviewCriteria('9', '企業名', $searchFormData['stringKigyoName']);

        return $previewLogDao->insert($item);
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

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定
        if ($this->isSmartphone()) {
            $this->viewTheme = 'Smartphone';
        }
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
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
