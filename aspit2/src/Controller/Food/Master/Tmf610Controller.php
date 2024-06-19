<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf610Dao;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Cake\Network\Exception\NotFoundException;


/**
 * 「従業員マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf610/ と対応。
 *
 * @category Controller
 * @version  Rev 18.4.9   No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version  Rev 18.11.29 No.17_088 勤怠大改修PJ_2次 アップロード、ダウンロード機能追加 by 岩武
 * @version  Rev 20.4.13  【保守】No.137 従業員ダウンロードで項目名しか出力されない件について by 松尾
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 23.9.10  【保守対応】V2A9-888 勤怠シフトアプリのパスワード初期化・変更時の処理追加対応（help-9243、help-9739） by 松尾
 * @version  Rev 23.10.26  V2A9-371 勤怠管理 変形労働設定の追加改修（s-1165） by 吉田
 * @version  Rev 24.6.10   V2A9-955 人事労務管理システムとの従業員マスタ連携（s-1254） by 伊藤
 */
class Tmf610Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '24.6.10';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** プログラムID */
    const PROGRAM_ID = 'tmf610';

    /** L_CSVダウンロード管理F．処理ステータス */
    /** 正常終了 */
    const SHORI_STATUS_NORMAL = '100';
    /** 対象データなし */
    const SHORI_STATUS_NO_RECORD = '998';
    /** 異常終了 */
    const SHORI_STATUS_NO_ERROR = '999';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** ダウンロード履歴表示　直近3日 */
    const DOWNLOAD_HISTORY_LIMIT = 3;

    /** アップロード履歴表示　直近3日 */
    const UPLOAD_HISTORY_LIMIT = 3;

    /** アップロードファイル名。 */
    const UPLOAD_FILE_NAME_JUGYOIN = 'jugyoin.csv';
    const UPLOAD_FILE_NAME_YUKYU   = 'yukyu.csv';

    /** アップロード履歴表示件数　直近30件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 30;

    /** @var array 社員マスタ項目リスト。 */
    private $employeeMasterItemList = [
        '企業CD',
        '社員CD',
        '社員区分',
        '氏名',
        'ｶﾅ氏名',
        '性別',
        '既婚情報',
        '控除',
        '応援区分',
        'ｼﾌﾄ用ﾗﾝｸ',
        '出退勤管理区分',
        '生年月日',
        '郵便番号',
        '住所1',
        '住所2',
        '電話番号',
        '携帯電話番号',
        'ﾒｰﾙｱﾄﾞﾚｽ',
        '入社年月日',
        '退社年月日',
        '新店舗開始日',
        '店舗CD',
        '部署CD',
        '新店舗CD',
        '新部署CD',
        '給与区分',
        '新単価開始日',
        '日給',
        '基本単価',
        '単価1',
        '単価2',
        '単価3',
        '単価4',
        '単価UP適用区分',
        '新日給',
        '新基本単価',
        '新単価1',
        '新単価2',
        '新単価3',
        '新単価4',
        '新単価UP適用区分',
        '交通費区分',
        '交通費',
        '出勤時間開始0',
        '出勤時間終了0',
        '出勤時間開始1',
        '出勤時間終了1',
        '出勤時間開始2',
        '出勤時間終了2',
        '出勤時間開始3',
        '出勤時間終了3',
        '出勤時間開始4',
        '出勤時間終了4',
        '出勤時間開始5',
        '出勤時間終了5',
        '出勤時間開始6',
        '出勤時間終了6',
        '出勤時間開始7',
        '出勤時間終了7',
        '基本開始時間0',
        '基本終了時間0',
        '基本勤務時間0',
        '基本開始時間1',
        '基本終了時間1',
        '基本勤務時間1',
        '基本開始時間2',
        '基本終了時間2',
        '基本勤務時間2',
        '基本開始時間3',
        '基本終了時間3',
        '基本勤務時間3',
        '基本開始時間4',
        '基本終了時間4',
        '基本勤務時間4',
        '基本開始時間5',
        '基本終了時間5',
        '基本勤務時間5',
        '基本開始時間6',
        '基本終了時間6',
        '基本勤務時間6',
        '基本開始時間7',
        '基本終了時間7',
        '基本勤務時間7',
        '休憩開始時間0',
        '休憩終了時間0',
        '休憩開始時間1',
        '休憩終了時間1',
        '休憩開始時間2',
        '休憩終了時間2',
        '休憩開始時間3',
        '休憩終了時間3',
        '休憩開始時間4',
        '休憩終了時間4',
        '休憩開始時間5',
        '休憩終了時間5',
        '休憩開始時間6',
        '休憩終了時間6',
        '休憩開始時間7',
        '休憩終了時間7',
        '本部承認区分',
        '管理区分',
        '月給',
        '新月給',
        '備考',
        '管理区分2',
        '管理区分3',
        '評価',
        '交通費上限',
        '研修者区分',
        '研修完了日',
        '研修期間設定区分',
        '研修期間区分',
        '研修在籍期間月日区分',
        '研修期間',
        '出勤ｼﾌﾄﾊﾟﾀｰﾝCD0',
        '出勤ｼﾌﾄﾊﾟﾀｰﾝCD1',
        '出勤ｼﾌﾄﾊﾟﾀｰﾝCD2',
        '出勤ｼﾌﾄﾊﾟﾀｰﾝCD3',
        '出勤ｼﾌﾄﾊﾟﾀｰﾝCD4',
        '出勤ｼﾌﾄﾊﾟﾀｰﾝCD5',
        '出勤ｼﾌﾄﾊﾟﾀｰﾝCD6',
        '出勤ｼﾌﾄﾊﾟﾀｰﾝCD7',
        '休憩開始時間0_2',
        '休憩終了時間0_2',
        '休憩開始時間0_3',
        '休憩終了時間0_3',
        '休憩開始時間1_2',
        '休憩終了時間1_2',
        '休憩開始時間1_3',
        '休憩終了時間1_3',
        '休憩開始時間2_2',
        '休憩終了時間2_2',
        '休憩開始時間2_3',
        '休憩終了時間2_3',
        '休憩開始時間3_2',
        '休憩終了時間3_2',
        '休憩開始時間3_3',
        '休憩終了時間3_3',
        '休憩開始時間4_2',
        '休憩終了時間4_2',
        '休憩開始時間4_3',
        '休憩終了時間4_3',
        '休憩開始時間5_2',
        '休憩終了時間5_2',
        '休憩開始時間5_3',
        '休憩終了時間5_3',
        '休憩開始時間6_2',
        '休憩終了時間6_2',
        '休憩開始時間6_3',
        '休憩終了時間6_3',
        '休憩開始時間7_2',
        '休憩終了時間7_2',
        '休憩開始時間7_3',
        '休憩終了時間7_3',
        '労働時間警告管理設定CD',
        '人件費警告金額_万円',
        'パスポート有効期間開始',
        'パスポート有効期間終了',
        'ビザ有効期間開始',
        'ビザ有効期間終了',
        '在留有効期間開始',
        '在留有効期間終了',
        '新交通費開始日',
        '新交通費',
        '変動単価対象外金額',
        '定額残業金額',
        '定額残業時間',
        '手当1金額',
        '手当2金額',
        '手当3金額',
        '手当4金額',
        '手当5金額',
        '控除1金額',
        '控除2金額',
        '控除3金額',
        '控除4金額',
        '控除5金額',
        '交通費適用区分',
        '通勤距離',
        '研修単価区分',
        '研修時給',
        '研修日給',
        '変形労働ﾊﾟﾀｰﾝCD',
        '所定時間',
        '有休ﾊﾟﾀｰﾝCD',
    ];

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
        if ($this->getFCMode() <> FcMode::FC_SEE) {
            //ジー機能でない場合は”勤怠申請店舗承認フラグ”の項目を追加
            $this->employeeMasterItemList[] = '勤怠申請店舗承認フラグ';
        }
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
     * URL:/ASPIT_BASE/food/master/tmf610/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「従業員マスタ」画面初期表示');
        $this->logger->debug('Tmf610Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13053, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
            'minYear'   => 1900,
            'maxYear'   => 2999,
            'fcMode'    => $this->getFCMode(),
        ];

        //・必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        if ($this->getFCMode() === FcMode::FC_SEE) {
            //企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
        }
        //店舗リストの存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
            return;
        }
        //部署リストの存在チェック
        $selectboxBushoDao = new SelectboxBushoDao($this);
        if (!$selectboxBushoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '部署'));
            return;
        }
        //[M_勤怠基本]の存在チェック
        $dao = new Tmf610Dao($this);
        $existKintaiMaster = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$existKintaiMaster) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }
        //店舗区分取得
        $searchFormData['店舗区分'] = $dao->selectTenpoKubun($this->getWorkComCode(), $this->getWorkBrcCode());
        //[TMP_店舗別勤怠基本]のリスト取得
        $KintaiMasterDao = new KintaiMasterDao($this);
        $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
        //本部承認区分取得
        $searchFormData['本部承認区分'] = $dao->selectApproveKubun($this->getWorkComCode(), $this->getWorkBrcCode());
        if ($searchFormData['店舗区分'] === '1' && $searchFormData['本部承認区分'] === '1') {
            $searchFormData['承認フラグ'] = TRUE;
            $searchFormData['colSpan'] = '1';
        } else {
            $searchFormData['承認フラグ'] = FALSE;
            $searchFormData['colSpan'] = '3';
        }
        //勤怠シフトアプリ使用フラグ取得
        $searchFormData['勤怠シフトアプリ使用フラグ'] = $dao->selectKintaiApplicationUseFlag($this->getWorkComCode());
        //表示順の初期値をセット
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオンの場合、表示順：従業員CD
            $searchFormData['displayOrderDefault'] = Tmf610Dao::DISPLAY_ORDER_SHAIN;
        } else {
            //それ以外の場合、表示順：店舗CD
            $searchFormData['displayOrderDefault'] = Tmf610Dao::DISPLAY_ORDER_TENPO;
        }

        //有休管理設定ﾌﾗｸﾞ取得
        $paidHolidayFlg = $dao->selectIsYukyuKanri($this->getBaseDate(), $this->getTenpoKubun());

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tmf610', 'loadView02');
        $this->addJsUrlParameter('URL_UPDATE_FOR_APPROVAL', 'tmf610', 'updateForApproval');
        $this->addJsUrlParameter('URL_DELETE', 'tmf610', 'delete');
        $this->addJsUrlParameter('URL_INSERT_DOWNLOAD', 'tmf610', 'insertDownload');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_DOWNLOAD', 'tmf610', 'updateCheckDownload');
        $this->addJsUrlParameter('URL_LOAD_LAYER_DL_UL_HISTORY', 'tmf610', 'loadLayerDlUlHistory');
        $this->addJsUrlParameter('URL_LOAD_LAYER_UPLOAD', 'tmf610', 'loadLayerUpload');
        $this->addJsUrlParameter('URL_UPLOAD_FORM', 'tmf610', 'uploadForm');
        $this->addJsUrlParameter('URL_WAIT_UPLOAD', 'tmf610', 'waitUpload');
        $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tmf610', 'loadHistoryLayer');
        $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tmf610', 'waitDownload');
        $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
        $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);
        $this->addJsStringParameter('ALL_TENPO_ALL', Tmf610Dao::ALL_TENPO_ALL);
        $this->addJsStringParameter('ALL_TENPO_SHAIN', Tmf610Dao::ALL_TENPO_SHAIN);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'paidHolidayFlg'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmf610Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => '',
            ];
        $employeeCodeArray = [];

        //企業CDを取得する
        if (!array_key_exists('kigyo', $meisaiFormData)) {
            $meisaiFormData['kigyo'] = $this->getWorkComCode();
        }
        //店舗CDを取得する
        if (!key_exists('tenpoPkey', $meisaiFormData)) {
            $meisaiFormData['tenpoPkey'] = $meisaiFormData['tenpo'];
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオンの場合、ログオン店舗CDをセット
            $meisaiFormData['tenpo'] = $this->getWorkBrcCode();
        } else {
            if ($meisaiFormData['tenpo'] !== Tmf610Dao::ALL_TENPO_ALL && $meisaiFormData['tenpo'] !== Tmf610Dao::ALL_TENPO_SHAIN) {
                //店舗が選択されていれば、セット
                $meisaiFormData['tenpo'] = substr($meisaiFormData['tenpo'], -4);
            }
        }
        if ($meisaiFormData['displayOrder'] === Tmf610Dao::DISPLAY_ORDER_TENPO) {
            //表示順：店舗CDの場合、グループヘッダーを表示する
            $meisaiFormData['showGroupHeader'] = TRUE;
        } else {
            $meisaiFormData['showGroupHeader'] = FALSE;
        }
        if ($meisaiFormData['age'] !== '') {
            //検索対象の生年月日を取得する
            if (substr($meisaiFormData['ageBaseDate'], -5) === '02/29') {
                $birthdayTo_Y = date_create_immutable($meisaiFormData['ageBaseDate'])->modify('-' . $meisaiFormData['age'] . ' year')->format('Y');
                $meisaiFormData['birthdayTo'] = $birthdayTo_Y . '/02/29';
                $meisaiFormData['birthdayFrom'] = (string)((int)$birthdayTo_Y - 1) . '/03/01';
            } else {
                $meisaiFormData['birthdayTo'] = date_create_immutable($meisaiFormData['ageBaseDate'])->modify('-' . $meisaiFormData['age'] . ' year')->format(DateTimeUtility::DATE);
                $meisaiFormData['birthdayFrom'] = date_create_immutable($meisaiFormData['birthdayTo'])->modify('-1 year')->modify('+1 day')->format(DateTimeUtility::DATE);
            }
        }
        //明細のcolSpanを取得する
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオン
            $meisaiFormData['colSpan'] = '5';
        } elseif ($meisaiFormData['fcmode'] === FcMode::FC_SEE) {
            //ジーログオン
            $meisaiFormData['colSpan'] = '8';
        } else {
            //本部ログオン
            $meisaiFormData['colSpan'] = '7';
        }
        //承認結果が非表示の場合、初期値をセット
        if (!array_key_exists('approvalResult', $meisaiFormData)) {
            $meisaiFormData['approvalResult'] = '';
        }
        if ($meisaiFormData['approvalResult'] === '1') {
            //承認結果：未承認のみ
            $meisaiFormData['colSpan'] = (string)((int)($meisaiFormData['colSpan']) + 1);
            $meisaiFormData['承認フラグ'] = TRUE;
        } else {
            $meisaiFormData['承認フラグ'] = FALSE;
        }
        //従業員コード：値指定の場合、従業員コードToに初期値をセット
        if ($meisaiFormData['employeeCodeMethod'] === CodeMethod::VALUE) {
            $meisaiFormData['employeeCodeTo'] = '';
        }

        $dao = new Tmf610Dao($this);
        $pagingData = new PagingItem();

        try {
            //[TMP_店舗別勤怠基本]を生成
            $criteria = ['fcmode' => $meisaiFormData['fcmode'], 'tenpoKubun' => $this->getTenpoKubun()];
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            $KintaiMasterDao = new KintaiMasterDao($this);
            $temp = $selectboxTenpoDao->selectList($criteria);
            $tenpoCodeList = [];
            $tenpoCodeList[] = '0'; //0は企業設定
            foreach ($temp as $key => $row) {
                $tenpoCodeList[] = $row['code'];
            }
            $KintaiMasterDao->selectTmpKintaiMaster($meisaiFormData['kigyo'], $tenpoCodeList);
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
                $firstFlag = TRUE;
                //アクセスログの出力
                $this->logger->access('従業員検索');
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
                $firstFlag = FALSE;
            }
            //SQL用に文字列を配列にする
            if (!is_array($meisaiFormData['busho'])) {
                $meisaiFormData['busho'] = explode(',', $meisaiFormData['busho']);
            }
            if (!is_array($meisaiFormData['kanriKubun'])) {
                $meisaiFormData['kanriKubun'] = explode(',', $meisaiFormData['kanriKubun']);
            }

            //従業員データリストを取得する
            $this->logger->debug('Tmf610Controller->loadView02：従業員データリストを取得する');
            $employeeSql = $dao->createSqlTargetEmployeeInfo($meisaiFormData);
            $pagingData = $dao->selectEmployeePagingItem($meisaiFormData, $pagingData, $employeeCodeArray, $employeeSql);

            //社員CDリストをカンマ区切り文字列に変換
            $employeeCodeList = implode(',', array_unique($employeeCodeArray));

            //hidden値用に配列を文字列にする
            if (is_array($meisaiFormData['busho'])) {
                $meisaiFormData['busho'] = implode(',', $meisaiFormData['busho']);
            }
            if (is_array($meisaiFormData['kanriKubun'])) {
                $meisaiFormData['kanriKubun'] = implode(',', $meisaiFormData['kanriKubun']);
            }
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
                if ($firstFlag) {
                    //データ取得成功時アクセスログの出力
                    $this->logger->accessSuccess('従業員検索');
                }
                if ($meisaiFormData['承認フラグ']) {
                    //承認リストの初期値をセットする
                    foreach ($pagingData->data as $data) {
                        $approveList[$data['企業CD社員CD']] = '0';
                    }
                    //承認対象のデータを承認リストに追加する
                    $approveKeys = array_keys($meisaiFormData, 'approve', true);
                    foreach ($approveKeys as $key) {
                        $approveList[explode('_', $key)[1]] = '1';
                    }
                    //承認対象外のデータを承認リストに追加する
                    $notApproveKeys = array_keys($meisaiFormData, 'notApprove', true);
                    foreach ($notApproveKeys as $key) {
                        $approveList[explode('_', $key)[1]] = '0';
                    }
                }
                if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
                    //削除リストの初期値をセットする
                    foreach ($pagingData->data as $data) {
                        $deleteList[$data['企業CD社員CD']] = '0';
                    }
                    //削除対象のデータを削除リストに追加する
                    $deleteKeys = array_keys($meisaiFormData, 'delete', true);
                    foreach ($deleteKeys as $key) {
                        $deleteList[explode('_', $key)[1]] = '1';
                    }
                    //削除対象外のデータを削除リストに追加する
                    $notDeleteKeys = array_keys($meisaiFormData, 'notDelete', true);
                    foreach ($notDeleteKeys as $key) {
                        $deleteList[explode('_', $key)[1]] = '0';
                    }
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData', 'approveList', 'deleteList', 'employeeCodeList'));
    }

    /**
     * 承認処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/updateForApproval で呼ばれる。
     *
     */
    public function updateForApproval()
    {
        $this->logger->operation('承認処理');
        $this->logger->debug('Tmf610Controller->updateForApproval：承認処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $createDateTime = $this->request->getData('createDateTime');
        $dao = new Tmf610Dao($this);
        $requestData = $this->request->getData();

        //承認対象のキーを取得する
        $approveKeys = array_keys($requestData, 'approve', true);
        $keys = [];
        foreach ($approveKeys as $key) {
            $keys[] = explode('_', $key)[1];
        }
        try {
            $rowCount = $this->transaction(function () use ($dao, $createDateTime, $keys) {
                //[M_社員].[本部承認区分]の更新処理。
                $this->logger->debug('Tmf610Controller->updateForApproval：[M_社員].[本部承認区分]の更新処理。');
                return $dao->updateShainApproveKubun($keys, $createDateTime);
            }, $dao->getConnectionNo());
            if ($rowCount > 0) {
                //承認成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '承認が終了しました。';
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf610Controller->updateForApproval：dao->approveTranData失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 明細削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/delete で呼ばれる。
     *
     */
    public function delete()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('明細削除処理');
        $this->logger->debug('Tmf610Controller->delete：明細削除処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $createDateTime = $this->request->getData('createDateTime');
        $dao = new Tmf610Dao($this);
        $requestData = $this->request->getData();

        //削除対象のキーを取得する
        $deleteKeys = array_keys($requestData, 'delete', true);
        $keys = [];
        foreach ($deleteKeys as $key) {
            $keys[] = explode('_', $key)[1];
        }
        try {
            $rowCount = $this->transaction(function () use ($dao, $createDateTime, $keys) {
                //従業員の応援先店舗リスト取得(更新前)
                $this->logger->debug('Tmf610Controller->delete：従業員の応援先店舗リスト取得(更新前)');
                $ouenTenpoList = $dao->selectOuenTenpoList($keys);
                //[M_従業員別応援先店舗]の削除処理
                $this->logger->debug('Tmf610Controller->delete：[M_従業員別応援先店舗]の削除処理。');
                $deleteCount = $dao->deleteOuenTenpo($keys);
                //[M_社員]の削除処理
                $this->logger->debug('Tmf610Controller->delete：[M_社員]の削除処理。');
                $deleteCount += $dao->deleteShainMaster($keys);
                //[M_勤怠申請承認設定]の削除処理
                $this->logger->debug('Tmf610Controller->delete：[M_勤怠申請承認設定]の削除処理。');
                $deleteCount += $dao->deleteKintaiShinseiApprovalMaster($keys);
                //[M_APPパスワード]の削除処理
                $this->logger->debug('Tmf610Controller->delete：[M_APPパスワード]の削除処理。');
                $deleteCount += $dao->deleteAppPasswordMaster($keys);
                //[Z_APPログオン情報]の削除処理
                $this->logger->debug('Tmf610Controller->delete：[Z_APPログオン情報]の削除処理。');
                $deleteCount += $dao->deleteZAppLogonInformation($keys);
                //[M_従業員別月別所定時間所定日数設定]の削除処理
                $this->logger->debug('Tmf610Controller->delete：[M_従業員別月別所定時間所定日数設定]の削除処理。');
                $deleteCount += $dao->deleteShainFixedTimeSettings($keys, []);
                if ($deleteCount === 0) {
                    //想定外のエラー
                    return 0;
                }
                foreach ($ouenTenpoList as $ouenTenpo) {
                    //[Z_従業員情報更新管理]の存在チェックを行う
                    $this->logger->debug('Tmf610Controller->delete：[Z_従業員情報更新管理]の存在チェックを行う');
                    $existShainInfoUpdateKanri = $dao->selectExistShainInfoUpdateKanri($ouenTenpo['企業CD'], $ouenTenpo['店舗CD']);
                    if ($existShainInfoUpdateKanri) {
                        //[Z_従業員情報更新管理]の更新処理
                        $this->logger->debug('Tmf610Controller->delete：[Z_従業員情報更新管理]の更新処理。');
                        $dao->updateShainInfoUpdateKanri($ouenTenpo['企業CD'], $ouenTenpo['店舗CD'], $createDateTime);
                    } else {
                        //[Z_従業員情報更新管理]の登録処理
                        $this->logger->debug('Tmf610Controller->delete：[Z_従業員情報更新管理]の登録処理。');
                        $dao->insertShainInfoUpdateKanri($ouenTenpo['企業CD'], $ouenTenpo['店舗CD'], $createDateTime);
                    }
                }
                return $deleteCount;
            }, $dao->getConnectionNo());
            if ($rowCount > 0) {
                //削除成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf610Controller->delete：dao->deleteTranData失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //region ダウンロード関連

    /**
     * 登録実行処理(ダウンロード)。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/insertDownload で呼ばれる。
     */
    public function insertDownload()
    {
        $this->logger->operation('登録実行処理(ダウンロード)');
        $this->logger->debug('Tmf610Controller->insertDownload：登録実行処理(ダウンロード)：' . var_export($this->request->getData(), TRUE));
        $this->logger->access('従業員マスタ(ダウンロード)');

        //・変数初期化処理
        $requestData = $this->request->getData() + self::getSearchFormDefault();
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        $headerItemList = $this->employeeMasterItemList;
        $dao = new Tmf610Dao($this);

        try {
            //CSVダウンロードに必要なワークおよびログテーブルを登録
            $this->logger->debug('Tmf610Controller->insertDownload：CSVダウンロードに必要なワークおよびログテーブルを登録');
            $shoriId = $this->transaction(function () use ($dao, $requestData, $createDateTime, $headerItemList) {

                //SQL用に文字列を配列にする
                if (!is_array($requestData['busho'])) {
                    $requestData['busho'] = explode(',', $requestData['busho']);
                }
                if (!is_array($requestData['kanriKubun'])) {
                    $requestData['kanriKubun'] = explode(',', $requestData['kanriKubun']);
                }

                $employeeSql = $dao->createSqlTargetEmployeeInfo($requestData);
                $dao->insertTargetEmployee($requestData, $employeeSql);

                $nendoAndGetsudoMonthList = [];
                //[MNT_従業員マスタ所定時間DL企業]の存在チェック
                if ($dao->selectExistFixedDownloadKigyo($this->getWorkComCode())) {
                    //昨年度の取得（YYYY）
                    $fixedYear = (int)date_create_immutable('today -1 year')->format('Y');
                    //人件費累計開始日を取得
                    $fixedMonth = $dao->selectTotalCostStartDate($requestData);
                    //FC企業とザー企業の人件費累計開始日同一チェック
                    if (count($fixedMonth) == 1) {
                        $tmpDate = date_create_immutable($fixedYear . '/' . $fixedMonth[0] . '/01');
                        for ($diffY = 0; $diffY < 3; $diffY++) {
                            $nendo = $fixedYear + $diffY;
                            for ($diffM = 0; $diffM < 12; $diffM++) {
                                //年度、月度の月を取得
                                $nendoAndGetsudoMonthList[] = ['nendo' => $nendo, 'month' => $tmpDate->modify("+ $diffM month")->format('n')];
                            }
                        }
                    } else {
                        //FC企業とザー企業の人件費累計開始日が異なる場合
                        return 'fixedError';
                    }
                }
                return $dao->insertDataForCsvDownload($requestData, $createDateTime, $headerItemList, $nendoAndGetsudoMonthList);
            }, $dao->getConnectionNo());

            if ($shoriId <> 'fixedError') {
                //バッチ起動
                //[L_ダウンロード検索条件F]に保存
                $dao->insertDownloadLogTables($createDateTime, $requestData, $shoriId);
                $command = Configure::read('Aspit.path.batch.dotNet') . '\TWP460\TWP460.exe ' . $shoriId;
                $result = $this->requestBatchCommand($command);
                $batchId = $result['batchId'];

                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            } else {
                //FC企業とザー企業の人件費累計開始日が異なる場合
                $resultMessage = "所定時間の出力範囲が異なる従業員がいます。\n検索条件で店舗または従業員を指定し、再度検索実行処理を行ってください。";
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf610Controller->insertDownload：データ登録失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId'));
    }

    /**
     * 処理ステータス更新チェック処理(ダウンロード)。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/updateCheckDownload で呼ばれる。
     */
    public function updateCheckDownload()
    {
        $this->logger->operation('処理ステータス更新チェック処理(ダウンロード)');
        $this->logger->debug('Tmf610Controller->updateCheckDownload：処理ステータス更新チェック処理(ダウンロード)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData();
        $dao = new Tmf610Dao($this);

        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($searchFormData['batchId'])) {
                $result = $this->selectBatchStatus($searchFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tmf610Controller->updateCheckDownload：バッチ起動失敗：' . $result['resultMessage']);
                    $exeStatusFlag = 'retry';
                    $resultMessage = $result['resultMessage'];
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'exeStatusFlag'));
                    return;
                }
            }

            //[L_CSVダウンロード管理F]より処理ステータスを取得
            $this->logger->debug('Tmf610Controller->updateCheckDownload：[L_CSVダウンロード管理F]より処理ステータスを取得');
            $shoriStatus = $dao->selectCsvDownloadManagement($searchFormData['shoriId']);

            //データチェック
            switch ($shoriStatus['処理ステータス']) {
                case self::SHORI_STATUS_NORMAL:
                    $exeStatusFlag = 'success';
                    $resultMessage = '';
                    $fileName = $shoriStatus['ファイル名称'];
                    $filePath = $shoriStatus['保存先ファイルパス'];
                    $this->logger->accessSuccessCount('従業員マスタ(ダウンロード)', (int)$shoriStatus['レコード件数']);
                    break;
                case self::SHORI_STATUS_NO_RECORD:
                    $exeStatusFlag = 'error';
                    $resultMessage = $this->getMessage(CODE_NO_RECORD);
                    break;
                case self::SHORI_STATUS_NO_ERROR:
                    $exeStatusFlag = 'error';
                    $resultMessage = $this->getMessage(CODE_DB_ERROR);
                    break;
                default:
                    $exeStatusFlag = 'process';
                    $resultMessage = '';
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf610Controller->updateCheckDownload：処理ステータス取得失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'exeStatusFlag', 'fileName', 'filePath'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/downloadFile で呼ばれる。
     */
    public function downloadFile(): ?Response
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tmf610Controller->downloadFile：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $downloadFileFormData = $this->request->getData();

        try {
            $filePath = $downloadFileFormData['filePath'];
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => 'jugyoin.csv']);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch
        (Exception $e) {
            $this->logger->error('Tmf610Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tmf610Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            $dao = new Tmf610Dao($this);
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //処理IDをもとに処理ステータスを取得
                    $status = $dao->selectDownloadStatus($shoriId);
                    break;
                default:
                    //バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //[L_ダウンロードログF].[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf610Controller->waitDownload：ダウンロード待ち合わせ要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }
    //endregion

    /**
     * DL/UL履歴レイヤーHTML読み込み処理
     *
     * URL:/ASPIT_BASE/food/master/tmf610/loadLayerDlUlHistory で呼ばれる。
     */
    public function loadLayerDlUlHistory()
    {
        $this->logger->operation('DL/UL履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Tmf610Controller->loadLayerDlUlHistory：DL/UL履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;
        try {

            //・変数初期化処理
            $dao = new Tmf610Dao($this);

            //[L_ダウンロードログF]のレコード取得
            $this->logger->debug('Tmf610Controller->loadLayerDownloadHistory：[L_ダウンロードログF]のレコード取得');
            $downloadLogList = $dao->selectDownloadLog(self::DOWNLOAD_HISTORY_LIMIT);
            if ($downloadLogList) {
                //[L_ダウンロード検索条件F]のレコード取得
                $this->logger->debug('Tmf610Controller->loadLayerDownloadHistory：[L_ダウンロード検索条件F]のレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria(self::DOWNLOAD_HISTORY_LIMIT);
            }

            //[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員]のレコード取得
            $uploadLogList = $dao->selectUploadHistory(self::UPLOAD_HISTORY_LIMIT);

            //現在日時-1時間のタイムスタンプ
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();

            foreach ($downloadLogList as $downloadLog) {
                if ($downloadLog['処理ステータス'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($downloadLog['実行日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }
            if (!$existsProcessing) {
                foreach ($uploadLogList as $uploadLog) {
                    if ($uploadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($uploadLog['実行日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }
            }

            $fcmode = $this->getFCMode();

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('Tmf610Controller->loadLayerDlUlHistory：レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'uploadLogList', 'existsProcessing', 'openTimestamp', 'fcmode'));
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

    //region アップロード関連
    /**
     * アップロードレイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/loadLayerUpload で呼ばれる。
     *
     *
     */
    public function loadLayerUpload()
    {
        $this->logger->operation('アップロードレイヤHTML読み込み処理');
        //・変数初期化処理
        $dao = new Tmf610Dao($this);
        //[M_勤怠基本]データ取得
        $this->logger->debug('Tmf610Controller->index：[M_勤怠基本]データ取得');
        $kintaiBase = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$kintaiBase) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }

        try {
            //制御用の項目（有休管理設定ﾌﾗｸﾞ）取得
            $this->logger->debug('Tmf610Controller->uploadForm：制御用の項目（有休管理設定ﾌﾗｸﾞ）取得');
            $paidHolidayFlg = $dao->selectIsYukyuKanri($this->getBaseDate(), $this->getTenpoKubun());
            $subTitle = $dao->selectSubTitle($this->subTitle, $paidHolidayFlg);
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf610Controller->uploadForm：アップロードフォームHTML読み込み処理エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR));
            return;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultMessage', 'paidHolidayFlg', 'subTitle'));
    }

    /**
     * アップロードフォームHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/uploadForm で呼ばれる。
     *
     * <iframe>内。
     */
    public function uploadForm()
    {
        $this->logger->operation('アップロードフォームHTML読み込み処理');
        //・変数初期化処理
        $dao = new Tmf610Dao($this);
        $paidHolidayFlg = '';

        //・iFrame専用の共通初期化処理を実施
        $this->initializeForIFrame();
        $fcmode = $this->getFCMode();

        try {
            //制御用の項目（有休管理設定ﾌﾗｸﾞ）取得
            $this->logger->debug('Tmf610Controller->uploadForm：制御用の項目（有休管理設定ﾌﾗｸﾞ）取得');
            $paidHolidayFlg = $dao->selectIsYukyuKanri($this->getBaseDate(), $this->getTenpoKubun());
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf610Controller->uploadForm：アップロードフォームHTML読み込み処理エラー', $e);
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
        }

        //・画面固有View変数の初期化
        $this->set(compact('paidHolidayFlg', 'fcmode', 'resultMessage'));
    }

    /**
     * ファイルアップロード処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/uploadFile で呼ばれる。
     */
    public function uploadFile()
    {
        $this->logger->operation('ファイルアップロード処理');
        $this->logger->debug('Tmf610Controller->uploadFile：ファイルアップロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dataType = $requestData['dataType'];
        $dao = new Tmf610Dao($this);
        $shoriId = '';
        $batchId = '';

        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData, $dataType) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS);
                //・アップロードフォルダパスを準備
                $uploadFolder = self::getUploadFolderPath();
                if (!file_exists($uploadFolder)) {
                    mkdir($uploadFolder, 0777, TRUE);
                }
                $uploadFile = $requestData['uploadFile'];
                switch ($dataType) {
                    case null: //データ種別非表示
                    case 1: //従業員マスタ
                        $uploadFilePath = $uploadFolder . self::UPLOAD_FILE_NAME_JUGYOIN;
                        break;
                    case 2: //有休情報
                        if ($uploadFile['size'] === 0) {
                            throw new AspitUnexpectedException();
                        }
                        $uploadFilePath = $uploadFolder . self::UPLOAD_FILE_NAME_YUKYU;
                        break;
                    default:
                        throw new AspitArgumentException($dataType);
                }

                //・一時ファイルをアップロードフォルダへ移動する
                move_uploaded_file($uploadFile['tmp_name'], $uploadFilePath);

                switch ($dataType) {
                    case null: //データ種別非表示
                    case 1: //従業員マスタ
                        //[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員]登録
                        $this->logger->debug('Tmf610Controller->index：[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員]登録');
                        return $dao->insertUploadLogForEmployee($createDateTime, $uploadFilePath);
                    case 2: //有休情報
                        //[L_アップロードログF_社員有休]登録
                        $this->logger->debug('Tmf610Controller->index：[L_アップロードログF_社員有休]登録');
                        return $dao->insertUploadLogForEmployeePaidHoliday($createDateTime, $uploadFilePath);
                    default:
                        throw new AspitArgumentException($dataType);
                }

            }, $dao->getConnectionNo());
            //バッチ起動
            switch ($dataType) {
                case null: //データ種別非表示
                case 1: //従業員マスタ
                    //・従業員アップロードバッチを起動： TMP671/TMP671.exe 処理ID
                    $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMP671' . DS . 'TMP671.exe ' . $shoriId;
                    $this->logger->debug('Tmf610Controller->uploadFile：TMP671バッチ起動：' . $command);
                    $result = $this->requestBatchCommand($command);
                    if ($result['batchId'] === '') {
                        $this->logger->debug('Tmf610Controller->uploadFile：TMP671バッチ起動エラー');
                        $resultCode = $result['resultCode'];
                        $resultMessage = $result['resultMessage'];
                    } else {
                        $batchId = $result['batchId'];
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = '';
                    }
                    if ($resultCode !== CODE_SUCCESSFUL) {
                        //・バッチ起動リクエストのエラー時、ステータスを異常終了に更新
                        $dao->updateUploadLogStatusFailed($shoriId);
                    }
                    break;
                case 2: //有休情報
                    //・有休アップロードバッチを起動： TMP680/TMP680.exe 処理ID
                    $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMP680' . DS . 'TMP680.exe ' . $shoriId;
                    $this->logger->debug('Tmf610Controller->uploadFile：TMP680バッチ起動：' . $command);
                    $result = $this->requestBatchCommand($command);
                    if ($result['batchId'] === '') {
                        $this->logger->debug('Tmf610Controller->uploadFile：TMP680バッチ起動エラー');
                        $resultCode = $result['resultCode'];
                        $resultMessage = $result['resultMessage'];
                    } else {
                        $batchId = $result['batchId'];
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = '';
                    }
                    if ($resultCode !== CODE_SUCCESSFUL) {
                        //・バッチ起動リクエストのエラー時、ステータスを異常終了に更新
                        $dao->updateUploadLogStatusFailedYukyu($shoriId);
                    }
                    break;
                default:
                    throw new AspitArgumentException($dataType);
            }
        } catch (AspitArgumentException $e) {
            $resultCode = CODE_INVALID_ARGUMENT;
            $resultMessage = $this->getMessage(CODE_INVALID_ARGUMENT);
        } catch (AspitException $e) {
            $this->logger->error('Tmf610Controller->uploadFile：ファイルアップロード処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・iFrame専用の共通初期化処理を実施
        parent::initializeForIFrame();

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'dataType'));
    }

    /**
     * アップロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/waitUpload で呼ばれる。
     */
    public function waitUpload()
    {
        $this->logger->operation('アップロード待ち合わせ処理');
        $this->logger->debug('Tmf610Controller->waitUpload：アップロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $dataType = $requestData['dataType'];
        $dao = new Tmf610Dao($this);
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectUploadLogStatus($shoriId, $dataType);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・アップロードログテーブルの[処理ステータス]を999(異常終了)に更新
                    $dao->updateUploadLogStatus_ProcessingToFailed($shoriId, $dataType);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf610Controller->waitUpload：アップロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }
    //endregion

    /**
     * 有給情報履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tmf610Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf610Dao($this);
        $uploadLogList = [];
        $uploadFileName = '';
        $limitCount = Tmf610Controller::UPLOAD_HISTORY_LIMIT_COUNT;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Tmf610Controller->loadHistoryLayer：アップロードログテーブルのレコード取得');
            $uploadLogList = $dao->selectUploadYukyuHistory($limitCount);
            $uploadFileName = self::UPLOAD_FILE_NAME_YUKYU;

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($uploadLogList as $uploadLog) {
                if ($uploadLog['処理ステータス'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($uploadLog['実行日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf610Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'uploadLogList', 'existsProcessing', 'openTimestamp', 'limitCount', 'uploadFileName'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/master/tmf610/downloadFileYukyu で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFileYukyu(): ?Response
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tbf200Controller->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $downloadFileFormData = $this->request->getData();
        $dao = new Tmf610Dao($this);
        $filePath = '';
        $fileName = '';

        try {
            //[L_アップロードログF_社員有休]よりダウンロードファイルに関する情報を取得
            switch ($downloadFileFormData['sourceType']) {
                case 'template':
                    $filePath = AspitPath::getPathOfFileServerUpload() . DS . 'tmf670' . DS . self::UPLOAD_FILE_NAME_YUKYU;
                    $fileName = self::UPLOAD_FILE_NAME_YUKYU;
                    break;
                case 'upload':
                case 'uploadError':
                    $this->logger->debug('Tmf610Controller->downloadFile：[L_アップロードログF_社員有休]よりダウンロードファイルに関する情報を取得');
                    $downloadInfo = $dao->selectDownloadFileInfo($downloadFileFormData['shoriId']);
                    switch ($downloadFileFormData['sourceType']) {
                        case 'upload':
                            $filePath = $downloadInfo['バックアップファイルパス'];
                            $fileName = self::UPLOAD_FILE_NAME_YUKYU;
                            break;
                        case 'uploadError':
                            $filePath = $downloadInfo['エラーファイルパス'];
                            $fileName = pathinfo($filePath, PATHINFO_BASENAME);
                            break;
                    }
                    break;
            }
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf610Controller->download：ダウンロード失敗：' . $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 指定ファイルのダウンロードレスポンス生成
     *
     * URL:/ASPIT_BASE/food/master/tmf610/downloadFileFormDlUlHistory で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     * @throws AspitException ダウンロードファイル取得エラー時
     */
    public function downloadFileFormDlUlHistory()
    {
        $this->logger->operation('ファイルダウンロード処理');
        $this->logger->debug('Tmf610Controller->downloadFileFormDlUlHistory：ファイルダウンロード処理：' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();

        try {
            $dao = new Tmf610Dao($this);

            //処理IDをもとにﾌｧｲﾙ名・保存先ファイルパスを取得
            switch ($requestData['sourceType']) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFilePaths($requestData['shoriId'], $this->getProgramId());
                    break;
                case 'upload':
                    list($fileName, $filePath) = $dao->selectUploadFileInfo($requestData['shoriId']);
                    break;
                case 'uploadError':
                    list($fileName, $filePath) = $dao->selectUploadErrorFileInfo($requestData['shoriId']);
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Tmf610Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }
            if (!$file->readable()) {
                $this->logger->error('Tmf610Controller->downloadFile：ダウンロード失敗：ファイルの読み込みができません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmf610Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (NotFoundException $e) {
            $this->logger->error('Tmf610Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 検索条件フォームの初期値を返す（未定義対策用）。
     *
     * @return array
     */
    private function getSearchFormDefault(): array
    {
        return [
            'createDateTime'       => date_create_immutable('now')->format(DateTimeUtility::DATE_TIME),
            'limit'                => self::PAGE_LIMIT_DEFAULT,
            'displayOrder'         => 0,
            'kigyo'                => $this->getWorkComCode(),
            'tenpo'                => Tmf610Dao::ALL_TENPO_ALL,
            'busho'                => 0,
            'kanriKubunConditions' => 0,
            'kanriKubun'           => 0,
            'kanriKubun1'          => 0,
            'kanriKubun2'          => 0,
            'kanriKubun3'          => 0,
            'employeeCodeFrom'     => '',
            'employeeCodeTo'       => '',
            'employeeCodeMethod'   => 4,
            'employeeName'         => '',
            'employeeNameMethod'   => 1,
            'ageBaseDate'          => '',
            'age'                  => '',
            'ageConditions'        => 1,
            'kintaiDataMonth'      => '',
            'retireeDisplay'       => 0,
            'approvalResult'       => 1,
            'foreignerDisplay'     => 3,
            'expirationDate'       => '',
            'appPassword'          => '',

        ];
    }
}
