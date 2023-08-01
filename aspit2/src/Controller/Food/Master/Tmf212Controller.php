<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode;
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Master\ShoriPhase;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf212Dao;
use App\Controller\Food\Master\Item\Tmf212Define;


/**
 * 「店舗毎単価設定（仕入先食材マスタ）」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf212/ と対応。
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
 * @category Controller
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） 新規作成 by 川村
 */
class Tmf212Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.6.20';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //endregion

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
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmf212/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmf212Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13062, 3);
            //・変数初期化処理
            $dao = new Tmf212Dao($this);
            //検索初期値
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            $requestData = $this->request->getData();
            $requestData += [
                'minYear' => DateTimeUtility::MIN_YEAR,
                'maxYear' => DateTimeUtility::MAX_YEAR,
            ];
            //Tmf210からの引継ぎ
            $requestData += [
                'shoriMode'              => ShokuzaiMasterShoriMode::INSERT,
                'shoriPhase'             => ShoriPhase::INPUT_PHASE,
                'shokuzaiId'             => '0',
                'shiiresakiShokuzaiCode' => '',
                'shiiresakiShokuzaiName' => '',
                'kigyoCode'              => '0',
                'applyStartDate'         => date_create_immutable()->format(DateTimeUtility::DATE),
                'applyEndDate'           => '',
            ];
            // Tmf210の処理フェーズを引き回す
            $isUpdateMode = $this->isUpdateMode($requestData);
            $isInputPhase = $this->isInputPhase($requestData);

            //・設定リストの取得
            $settingList = $dao->selectSettingList($requestData['kigyoCode']);

            //・利用可能チェック
            if ($settingList['店舗毎単価使用区分'] !== '1') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ご指定の企業では店舗毎の単価設定はできません。');
                return;
            }

            //・登録対象食材情報の取得
            $shokuzaiInfo = $dao->selectShokuzaiInfo($requestData);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmf212', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tmf212', 'updateRecords');
            $this->addJsUrlParameter('URL_UPDATE_WORK_RECORDS', 'tmf212', 'updateWorkRecords');
            $this->addJsNumberParameter('MIN_YEAR', $requestData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $requestData['maxYear']);
            $this->addJsBoolParameter('IS_AUTO_REFLECT_TENPO_TANKA', $settingList['店舗単価強制自動反映区分'] === '1');

            //・画面固有View変数の初期化
            $this->set(compact('requestData', 'isUpdateMode', 'isInputPhase', 'pageLimit', 'shokuzaiInfo'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf212Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf212/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmf212Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf212Dao($this);
        $pagingData = new PagingItem();

        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'tenpoKubun'     => $this->getTenpoKubun(),
            'baseDate'       => $this->getBaseDate(),
            'kigyoTenpo'     => $this->getKigyoTenpo(),
        ];
        $createDateTime = $requestData['createDateTime'];
        // Tmf210の処理フェーズを引き回す
        $isUpdateMode = $this->isUpdateMode($requestData);
        $isInputPhase = $this->isInputPhase($requestData);

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tmf212Controller->loadMeisai：[WM_業者企業食材_店舗毎_一時保存]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData, $isInputPhase);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tmf212Controller->loadMeisai：[WM_業者企業食材_店舗毎_一時保存]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmf212Controller->loadMeisai：[WM_業者企業食材_店舗毎_一時保存]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf212Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //TODO: ▼▼▼ ここから
        if ($isInputPhase) {
            $settingKubunList = [Tmf212Define::SETTING_ADD, Tmf212Define::SETTING_CANCEL];
            if ($isUpdateMode) {
                $settingKubunList += [Tmf212Define::SETTING_EXISTS, Tmf212Define::SETTING_DELETE, Tmf212Define::SETTING_DELETABLE];
            }
        } else {
            $settingKubunList = [Tmf212Define::SETTING_EXISTS, Tmf212Define::SETTING_NOT_EXISTS];
        }
        $protoPagingData = new PagingItem();
        $protoPagingData->limit = $pagingData->limit;
        $protoPagingData->page = $pagingData->page;
        $count = 999;
        $protoData = [];
        $protoData[] = [
            '設定区分'               => $isUpdateMode ? Tmf212Define::SETTING_EXISTS : Tmf212Define::SETTING_CANCEL,
            '業態CD'                 => 1,
            '業態名称'               => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参業態1",
            '地区CD'                 => 2,
            '地区名称'               => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参地区2",
            '店舗CD'                 => '1000',
            '店舗名称'               => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参1000",
            '業者取扱開始日'         => date_create_immutable("+1 day")->format(DateTimeUtility::DATE),
            '業者取扱終了日'         => date_create_immutable("+2 day")->format(DateTimeUtility::DATE),
            '業者本部旧売価'         => 9999999,
            '業者店舗旧売価'         => 999999,
            '業者店舗旧単価適用区分' => TankaKubun::FIX_VALUE,
            '業者新単価開始日'       => date_create_immutable("+3 day")->format(DateTimeUtility::DATE),
            '業者本部新売価'         => 99999,
            '業者店舗新売価'         => 100,
            '業者店舗新単価適用区分' => TankaKubun::UP_RATE,
            '取扱開始日'             => date_create_immutable("+4 day")->format(DateTimeUtility::DATE),
            '取扱終了日'             => date_create_immutable("+5 day")->format(DateTimeUtility::DATE),
            '企業本部旧売価'         => 9999,
            '企業店舗旧売価'         => 999,
            '企業店舗旧単価適用区分' => TankaKubun::UP_VALUE,
            '企業新単価開始日'       => date_create_immutable("+6 day")->format(DateTimeUtility::DATE),
            '企業本部新売価'         => 99,
            '企業店舗新売価'         => 1,
            '企業店舗新単価適用区分' => TankaKubun::UP_RATE,
        ];
        for ($i = 1; $i <= $count; $i++) {
            $settingKubun = $settingKubunList[array_rand($settingKubunList)];

            $gyotai = rand(10, 20);
            $chiku = rand(30, 40);
            $protoData[] = [
                '設定区分'               => $settingKubun,
                '業態CD'                 => $gyotai,
                '業態名称'               => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参業態$gyotai",
                '地区CD'                 => $chiku,
                '地区名称'               => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参地区$chiku",
                '店舗CD'                 => (string)(8999 + $i),
                '店舗名称'               => "壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参$i",
                '業者取扱開始日'         => date_create_immutable("+$i day")->format(DateTimeUtility::DATE),
                '業者取扱終了日'         => date_create_immutable("+$i day")->format(DateTimeUtility::DATE),
                '業者本部旧売価'         => 9999999,
                '業者店舗旧売価'         => 9999999,
                '業者店舗旧単価適用区分' => TankaKubun::FIX_VALUE,
                '業者新単価開始日'       => date_create_immutable("+$i day")->format(DateTimeUtility::DATE),
                '業者本部新売価'         => 9999999,
                '業者店舗新売価'         => 100,
                '業者店舗新単価適用区分' => TankaKubun::UP_RATE,
                '取扱開始日'             => date_create_immutable("+$i day")->format(DateTimeUtility::DATE),
                '取扱終了日'             => date_create_immutable("+$i day")->format(DateTimeUtility::DATE),
                '企業本部旧売価'         => 9999999,
                '企業店舗旧売価'         => 9999999,
                '企業店舗旧単価適用区分' => TankaKubun::FIX_VALUE,
                '企業新単価開始日'       => date_create_immutable("+$i day")->format(DateTimeUtility::DATE),
                '企業本部新売価'         => 9999999,
                '企業店舗新売価'         => 100,
                '企業店舗新単価適用区分' => TankaKubun::UP_RATE,
            ];
        }
        $protoPagingData->total = count($protoData);
        $protoPagingData->page = min($protoPagingData->page, $protoPagingData->maxpage);
        $protoPagingData->data = array_slice($protoData, $protoPagingData->rowNumberFrom() - 1, $protoPagingData->limit);

        $detailData = array_reduce($protoPagingData->data, function ($carry, $item) use ($requestData) {
            $code = '';
            $text = '';
            switch ($requestData['displayOrder']) {
                case '1': // 業態コード
                    $code = $item['業態CD'];
                    $text = $item['業態名称'];
                    break;
                case '2': // 地区コード
                    $code = $item['地区CD'];
                    $text = $item['地区名称'];
                    break;
                case '3': // 店舗コード
                    break;
            }
            if (!array_key_exists($code, $carry)) {
                $carry[$code] = ['text' => $text];
            }
            $carry[$code]['list'][] = $item;
            // 店舗並び替え
            switch ($requestData['displayOrder']) {
                case '1': // 業態コード
                    $sort = array_column($carry[$code]['list'], '業態CD');
                    array_multisort($sort, $carry[$code]['list']);
                    break;
                case '2': // 地区コード
                    $sort = array_column($carry[$code]['list'], '地区CD');
                    array_multisort($sort, $carry[$code]['list']);
                    break;
                case '3': // 店舗コード
                    $sort = array_column($carry[$code]['list'], '店舗CD');
                    array_multisort($sort, $carry[$code]['list']);
                    break;
            }
            return $carry;
        }, []);
        // 業態・地区並び替え
        asort($detailData);

        $protoPagingData->data = $detailData;

        //TODO:※ $protoPagingData->data は以下の想定
        //TODO:※ Dtoから取得する際はこの構成とする
        //TODO:※ 店舗コード
        //TODO: $protoPagingData->data = [
        //TODO:    業態CD・地区CD1 = {
        //TODO:       'text' => 業態名称・地区名称1,
        //TODO:       'list' => [
        //TODO:           行インデックス1 = {
        //TODO:               '店舗CD' => 9998,
        //TODO:               '業者本部旧売価' => 120,
        //TODO:               ・・・,
        //TODO:           },
        //TODO:           行インデックス2 = {
        //TODO:               '店舗CD' => 9999,
        //TODO:               '業者本部旧売価' => 120,
        //TODO:               ・・・,
        //TODO:           },
        //TODO:       ],
        //TODO:    },
        //TODO:    業態CD・地区CD2 = {
        //TODO:       'text' => 業態名称・地区名称2,
        //TODO:       'list' => [
        //TODO:           行インデックス1 = {
        //TODO:               ・・・,
        //TODO:           },
        //TODO:       ],
        //TODO:    },
        //TODO: ]

        //TODO: ▲▲▲ ここまでダミー

        // 明細画面を切替える
        $this->viewBuilder()->setTemplate($isInputPhase ? 'load_meisai' : 'load_meisai_confirm');

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'isUpdateMode', 'isInputPhase', 'pagingData', 'protoPagingData'));
    }

    /**
     * 全明細一括反映処理。
     *
     * TODO : まだupdateRecordsの複製
     *
     * URL:/ASPIT_BASE/food/master/tmf212/updateWorkRecords で呼ばれる。
     */
    public function updateWorkRecords()
    {
        $this->logger->operation('全明細一括反映処理');
        $this->logger->debug('Tmf212Controller->updateWorkRecords：全明細一括反映処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tmf212Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tmf212Controller->updateRecords：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmf212Controller->updateRecords：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmf212Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf212Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf212/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmf212Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tmf212Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tmf212Controller->updateRecords：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmf212Controller->updateRecords：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmf212Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf212Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //region privateメソッド

    /**
     * 更新系の処理モード判定
     *
     * TODO:説明を詳しくする（後で検討
     *
     * @param array $requestData 引継ぎ値
     * @return bool 更新系の処理モードの場合true
     */
    private function isUpdateMode(array $requestData): bool
    {
        switch ($requestData['shoriMode']) {
            case ShokuzaiMasterShoriMode::UPDATE_SHOKUZAI:
            case ShokuzaiMasterShoriMode::UPDATE_WITH_SOFT_MERIT:
            case ShokuzaiMasterShoriMode::COMPLETE:
                return true;
            default:
                return false;
        }
    }

    /**
     * 登録系の処理フェーズ判定
     *
     * TODO:説明を詳しくする（後で検討
     *
     * @param array $requestData 引継ぎ値
     * @return bool 更新系の処理モードの場合true
     */
    private function isInputPhase(array $requestData): bool
    {
        switch ($requestData['shoriPhase']) {
            case ShoriPhase::INPUT_PHASE:
                return true;
            default:
                return false;
        }
    }
    //endregion


    //region 画面の仕様に合わせて実装が必要な４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SELECTION;
    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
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
