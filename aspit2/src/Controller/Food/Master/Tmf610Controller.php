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
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf610Dao;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;
use Exception;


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
 */
class Tmf610Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '23.10.26';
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

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tmf610', 'loadView02');
        $this->addJsUrlParameter('URL_UPDATE_FOR_APPROVAL', 'tmf610', 'updateForApproval');
        $this->addJsUrlParameter('URL_DELETE', 'tmf610', 'delete');
        $this->addJsUrlParameter('URL_INSERT_DOWNLOAD', 'tmf610', 'insertDownload');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_DOWNLOAD', 'tmf610', 'updateCheckDownload');
        $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
        $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);
        $this->addJsStringParameter('ALL_TENPO_ALL', Tmf610Dao::ALL_TENPO_ALL);
        $this->addJsStringParameter('ALL_TENPO_SHAIN', Tmf610Dao::ALL_TENPO_SHAIN);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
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
        $searchFormData = $this->request->getData() + [
                'createDateTime'  => '',
                'headerItem'      => '',
                'fixedHeaderItem' => '',
                'fixedDateItem'   => '',

            ];
        $searchFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
        $dao = new Tmf610Dao($this);

        try {
            //CSVダウンロードに必要なワークおよびログテーブルを登録
            $this->logger->debug('Tmf610Controller->insertDownload：CSVダウンロードに必要なワークおよびログテーブルを登録');
            $shoriId = $this->transaction(function () use ($dao, $searchFormData) {

                //SQL用に文字列を配列にする
                if (!is_array($searchFormData['busho'])) {
                    $searchFormData['busho'] = explode(',', $searchFormData['busho']);
                }
                if (!is_array($searchFormData['kanriKubun'])) {
                    $searchFormData['kanriKubun'] = explode(',', $searchFormData['kanriKubun']);
                }

                $employeeSql = $dao->createSqlTargetEmployeeInfo($searchFormData);
                $dao->insertTargetEmployee($searchFormData, $employeeSql);

                //[MNT_従業員マスタ所定時間DL企業]の存在チェックを行う
                $existFixedDownloadKigyo = $dao->selectExistFixedDownloadKigyo($searchFormData);
                if ($existFixedDownloadKigyo) {
                    //・変数初期化処理
                    $fixedHeaderItemName = [];
                    $fixedDate = [];
                    //昨年度の取得（YYYY）
                    $fixedYear = (int)date_create_immutable(date_create_immutable('today')->format(DateTimeUtility::DATE))->modify('-1 year')->format('Y');

                    //ダウンロード対象店舗取得
                    $downloadTenpoArray = $dao->selectTenpoCode($searchFormData, $employeeSql);
                    $downloadTenpoCode = implode(',', $downloadTenpoArray);

                    //人件費累計開始日を取得
                    $fixedMonth = $dao->selectTotalCostStartDate($searchFormData, $downloadTenpoCode);

                    //FC企業とザー企業の人件費累計開始日同一チェック
                    if (count($fixedMonth) == 1) {
                        //YYYY年度MM月度所定時間、YYYY年度MM月度所定日数の項目追加処理
                        $fixedMonthNum = (int)$fixedMonth[0];
                        //システム年の前後含めた3年度分の項目をセット
                        for ($fixedYearAdd = 0; $fixedYearAdd < 3; $fixedYearAdd++) {
                            //１年度につき12か月分の項目をセット（開始月は人件費累計開始日による）
                            for ($fixedMonthAdd = 0; $fixedMonthAdd < 12; $fixedMonthAdd++) {
                                //13月度以降は、+1年度の1月度に変換
                                if ($fixedMonthNum + $fixedMonthAdd > 12) {
                                    for ($fixedMonthResetAdd = 0; $fixedMonthResetAdd < ($fixedMonthNum - 1); $fixedMonthResetAdd++) {
                                        //「YYYY年度MM月度_所定時間」
                                        //CSVファイルのヘッダー項目に追加
                                        $this->employeeMasterItemList[] = ($fixedYear + $fixedYearAdd) . '年度' . ($fixedMonthResetAdd + 1) . '月度_所定時間';
                                        //SQL用に文字列を配列にする
                                        $fixedHeaderItemName[] = ($fixedYear + $fixedYearAdd) . '年度' . ($fixedMonthResetAdd + 1) . '月度_所定時間';

                                        //「YYYY年度MM月度_所定日数」
                                        //CSVファイルのヘッダー項目に追加
                                        $this->employeeMasterItemList[] = ($fixedYear + $fixedYearAdd) . '年度' . ($fixedMonthResetAdd + 1) . '月度_所定日数';
                                        //SQL用に文字列を配列にする
                                        $fixedHeaderItemName[] = ($fixedYear + $fixedYearAdd) . '年度' . ($fixedMonthResetAdd + 1) . '月度_所定日数';

                                        //年月「YYYY/MM」
                                        //SQL用に文字列を配列にする
                                        $fixedDate[] = ($fixedYear + $fixedYearAdd) . '/' . sprintf('%02d', ($fixedMonthResetAdd + 1));
                                    }
                                    break;
                                } else {
                                    //「YYYY年度MM月度_所定時間」
                                    //CSVファイルのヘッダー項目に追加
                                    $this->employeeMasterItemList[] = ($fixedYear + $fixedYearAdd) . '年度' . ($fixedMonthNum + $fixedMonthAdd) . '月度_所定時間';
                                    //SQL用に文字列を配列にする
                                    $fixedHeaderItemName[] = ($fixedYear + $fixedYearAdd) . '年度' . ($fixedMonthNum + $fixedMonthAdd) . '月度_所定時間';

                                    //「YYYY年度MM月度_所定日数」
                                    //CSVファイルのヘッダー項目に追加
                                    $this->employeeMasterItemList[] = ($fixedYear + $fixedYearAdd) . '年度' . ($fixedMonthNum + $fixedMonthAdd) . '月度_所定日数';
                                    //SQL用に文字列を配列にする
                                    $fixedHeaderItemName[] = ($fixedYear + $fixedYearAdd) . '年度' . ($fixedMonthNum + $fixedMonthAdd) . '月度_所定日数';

                                    //年月「YYYY/MM」
                                    //SQL用に文字列を配列にする
                                    $fixedDate[] = ($fixedYear + $fixedYearAdd) . '/' . sprintf('%02d', ($fixedMonthNum + $fixedMonthAdd));
                                }
                            }
                        }
                    }
                    $searchFormData['headerItem'] = implode(',', $this->employeeMasterItemList);
                    $searchFormData['fixedHeaderItem'] = implode(',', $fixedHeaderItemName);
                    $searchFormData['fixedDateItem'] = implode(',', $fixedDate);
                }
                return $dao->insertDataForCsvDownload($searchFormData);
            }, $dao->getConnectionNo());

            //バッチ起動
            $command = Configure::read('Aspit.path.batch.dotNet') . '\TWP460\TWP460.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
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
    public function downloadFile()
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
        } catch (Exception $e) {
            $this->logger->error('Tmf610Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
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
