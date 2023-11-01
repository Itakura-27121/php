<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl21Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「変形労働パターン設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl21/ と対応。
 *
 * @category Controller
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version  Rev 23.7.14  V2A9-753 残業時間算出の整合性向上の改修(s-1249) by 吉田
 * @version  Rev 23.10.30 V2A9-371 勤怠管理 変形労働設定の追加改修（s-1165） by 松本
 */
class Tmfl21Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '23.7.14';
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
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * 保持しているプログラムIDの返却。
     * ※画面としては「変形労働基本設定」内の1画面となるためtmfl20を返す形へオーバーライド
     *
     * @return string 「変形労働基本設定」のプログラムID
     * @see AspitItem
     */
    public function getProgramId(): string
    {
        return 'tmfl20';
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl21/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「変形労働パターン設定」画面初期表示');
        $this->logger->debug('Tmfl21Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13069, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfl21', 'loadMeisai');
        $this->addJsUrlParameter('URL_LOAD_LAYER_PATTERN_SETTING', 'tmfl21', 'loadLayerPatternSetting');
        $this->addJsUrlParameter('URL_UPDATE', 'tmfl21', 'update');
        $this->addJsStringParameter('INSERT_PATTERN', Tmfl21Dao::EXEC_MODE_INSERT);
        $this->addJsStringParameter('UPDATE_PATTERN', Tmfl21Dao::EXEC_MODE_UPDATE);
        $this->addJsStringParameter('DELETE_PATTERN', Tmfl21Dao::EXEC_MODE_DELETE);
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl21/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmfl21Controller->loadMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'    => '',
                'patternCodeFrom'   => '',
                'patternCodeTo'     => '',
                'patternCodeMethod' => '',
                'patternName'       => '',
                'patternNameMethod' => '',
            ];

        $dao = new Tmfl21Dao($this);
        $pagingData = new PagingItem();
        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            }
            $pagingData = $dao->selectPatternPagingData($meisaiFormData, $pagingData);

            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData'));
    }

    /**
     * 変形労働パターン設定レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl21/loadLayerPatternSetting で呼ばれる。
     */
    public function loadLayerPatternSetting()
    {
        $this->logger->operation('変形労働パターン設定レイヤ表示');
        $this->logger->debug('Tmfl21Controller->loadLayerPatternSetting：変形労働パターン設定レイヤ表示処理');

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'      => '',
                'selectedPatternCode' => '0',
                'selectedPatternName' => '',
                'kigyoCode'           => '0',
                'execMode'            => Tmfl21Dao::EXEC_MODE_INSERT,
            ];
        $dao = new Tmfl21Dao($this);
        $patternData = [];
        $getsudoList = [];
        $resultMessage = '';
        try {
            $patternData = $dao->selectChangeWorkSetting($meisaiFormData);
            if ($patternData['変形労働種別'] = Tmfl21Dao::CHANGE_WORK_TYPE_MONTH) {
                $getsudoList = $this->createGetsudoList();
                //TODO 所定時間の取得（変形労働種別が月変形の場合のみ）
            }
        } catch (AspitException $e) {
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl21Controller->loadLayerPatternSetting：dao->selectChangeWorkSetting失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('patternData', 'meisaiFormData', 'getsudoList', 'resultMessage'));
    }

    /**
     * 月度リスト作成処理。
     *
     * @return array 年度 × 月度 × (年月,開始日,終了日,範囲,日数)の３次元配列
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function createGetsudoList(): array
    {
        $kigyoMaster = new MKigyoDao($this);
        $baseDao = new KintaiDao($this);

        //TMP_店舗別勤怠基本の作成
        $kintaiMasterDao = new KintaiMasterDao($this);
        $tenpoCode = '0';
        $kintaiMaster = $kintaiMasterDao->selectTmpKintaiMaster($this->getAspitSession()->workComCode(), ['0' => $tenpoCode])[$tenpoCode];

        //年度ループ
        for ($nendoIdx = 0; $nendoIdx < 3; $nendoIdx++) {
            //年度を設定（前年 → 当年 → 翌年）
            $nendo[$nendoIdx] = bcadd(date_create_immutable()->format('Y'), (string)($nendoIdx - 1));
            //年度開始月度を取得
            $nendoStartGetsudo = $baseDao->getNendoGetsudoByNendoForKintai($nendo[$nendoIdx], $kintaiMaster->getByColName('人件費累計開始日'), $kigyoMaster->selectByKigyoCode($this->getAspitSession()->workComCode())['年度ﾌﾗｸﾞ'])['from'];

            $tempYear = substr($nendoStartGetsudo, 0, 4);
            $tempMonth = $kintaiMaster->getByColName('人件費累計開始日');
            //月度ループ
            for ($getsudoIdx = 0; $getsudoIdx < 12; $getsudoIdx++) {
                $tempMonth = str_pad($tempMonth, 2, '0', STR_PAD_LEFT);
                $tempGetsudo = $tempYear . '/' . $tempMonth;
                $getsudoList[$nendoIdx][$getsudoIdx]['年月'] = $nendo[$nendoIdx] . '/' . $tempMonth;
                $tempGetsudoDate = $this->getGetsudoDate($tempGetsudo, $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ'));
                $getsudoList[$nendoIdx][$getsudoIdx]['開始日'] = $tempGetsudoDate['from'];
                $getsudoList[$nendoIdx][$getsudoIdx]['終了日'] = $tempGetsudoDate['to'];
                $getsudoList[$nendoIdx][$getsudoIdx]['範囲'] = $tempGetsudoDate['from'] . ' ～ ' . $tempGetsudoDate['to'];
                $getsudoList[$nendoIdx][$getsudoIdx]['日数'] = (string)(date_diff(date_create($tempGetsudoDate['to']), date_create($tempGetsudoDate['from']))->days + 1);
                //次月へ進む
                if ($tempMonth === '12') {
                    $tempMonth = '1';
                    $tempYear = bcadd($tempYear, '1', 0);
                } else {
                    $tempMonth = bcadd($tempMonth, '1', 0);
                }
            }
        }
        return $getsudoList;
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl21/update で呼ばれる。
     *
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfl21Controller->update：更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfl21Dao($this);

        try {
            //[M_変形労働ﾊﾟﾀｰﾝ]の更新トランザクション処理
            $resultCode = $this->transaction(function () use ($dao, $requestData) {
                return $dao->updateChangeWorkPatternData($requestData, date_create_immutable()->format(DateTimeUtility::DATE_TIME));
                //TODO [M_変形労働別月別所定時間設定]更新処理（変形労働種別が月変形の場合のみ）
            }, $dao->getConnectionNo());
            if ($resultCode === 0) {
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else if ($resultCode === -1) {
                //データ重複エラー
                $resultCode = CODE_DB_ERROR;
                $resultMessage = "入力されたパターンコードは既に登録されています。";
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl21Controller->update：dao->updateByWork失敗：' . strval($e));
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
