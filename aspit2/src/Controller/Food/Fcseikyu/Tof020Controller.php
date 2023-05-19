<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Fcseikyu;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitFcseikyuController;
use App\Controller\Food\Fcseikyu\Dao\Tof020Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「FC入金入力」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/fcseikyu/tof020/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: ★★★１．masterブランチでないことの確認
 * TODO: ★★★２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ★★★３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: ★★★１．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ★★★２．Tof020Controller->initialize() の整備（詳細設計を確認してください）
 * TODO: ★★★３．ＵＲＬアクセスによる画面表示確認（レイアウトはまだ修正しないでください）
 *
 * TODO: 以降は、以下の手順での作業を「推奨」します
 * TODO: ・★★★4「CTPファイル＆CSSファイル」だけを修正し、CTPファイルに書いたダミー値で見た目だけ作成 → コミット
 * TODO: ・★★★5「CTPファイル＆CSSファイル＆JSファイル」だけを修正し、見た目の動きを作成＆修正 → コミット
 * TODO: ・★★★6「CTPファイル＆Controller」だけを修正し、CTPファイルに書いたダミー値をController側へ引っ越し＆簡単なController処理を実装 → コミット
 * TODO: ・★★★7「JSファイル＆Controller」だけを修正し、JSファイルとControllerの入出力を定義 → コミット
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
 * @version  Rev 23.4.27  V2A9-72 FC請求の適格請求書対応 新規作成 by 鷺山
 */
class Tof020Controller extends BaseAspitFcseikyuController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.4.27';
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
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof020/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tof020Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(15001, 0);

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $dao = new Tof020Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;
            $minYear = date_create()->modify('-2 year')->format('Y');
            $maxYear = date_create()->modify('+1 year')->format('Y');
            $searchFormData = date_create()->format('Y/m/d');
            $kigyoList = [];

            //・必須マスタ存在チェック
            // TODO：[ $criteriaSQL ] に必要なものあれば追加、また、以下不要なら削除
            $criteria = [
                'fcmode' => $this->getFCMode(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate' => $this->getBaseDate()];
            //-->対象FCｼﾞｰ企業の存在チェック
            $this->logger->operation('対象企業取得');
            $this->logger->debug('Tof020Controller->index：対象企業取得');
            try {
                $kigyoList = $dao->selectFCseeList($criteria);
                if ($kigyoList) {
                    $resultCode = CODE_SUCCESSFUL;
                    $resultMessage = "";
                }
                else {
                    $resultCode = CODE_NO_RECORD;
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', "残高管理機能を利用している企業が存在しません。");
                }
            } catch (AspitDatabaseException $e) {
                $this->logger->error('Tof020Controller->index：対象企業取得処理失敗', $e);
                $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
                $resultMessage = $e->getMessage();
            }
            $this->logger->debug('Tjf210Controller->loadMeisai：対象企業取得：END：' . $resultCode);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tof020', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_NYUKIN', 'tof020', 'updateNyukin');
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);

            //・画面固有View変数の初期化
            $this->set(compact('pageLimit','minYear', 'maxYear', 'searchFormData', 'kigyoList', 'resultMessage'));
        } catch (AspitException $e) {
            $this->logger->error('Tof020Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面表示処理HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof020/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面表示処理HTML読み込み処理');
        $this->logger->debug('Tof020Controller->loadMeisai：明細画面表示処理HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tof020Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tof020Controller->loadMeisai：[WO_入金2020]ワークデータ作成');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tof020Controller->loadMeisai：[WO_入金2020]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・今回の入金予定額計算用項目を取得
            $this->logger->debug('Tof020Controller->loadMeisai：今回入金予定額計算用項目取得');
            $calcItem = $dao->selectCalcItem($createDateTime);
//            $calcItem = $dao->selectCalcItem();

            //・今回の入金予定額を取得
            $this->logger->debug('Tof020Controller->loadMeisai：今回入金予定額取得');
            $nyukinYoteigaku = $dao->selectNyukinYoteigaku($createDateTime, $calcItem) ?? '0';
//            $nyukinYoteigaku = $dao->selectNyukinYoteigaku($calcItem) ?? '0';

            //・ワークデータ更新
            $this->logger->debug('Tof020Controller->loadMeisai：[WO_入金2020]ワークデータ更新');
            $dao->updateWorkByNyukinYoteigaku($createDateTime, $requestData, $nyukinYoteigaku);

            //・明細データを取得
            $this->logger->debug('Tof020Controller->loadMeisai：明細データを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tof020Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        $pagingData->data = [
            ['企業名称'=>'企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業企業','入金予定残額'=>99999999, '入金金額'=>999999999, '振込手数料'=>99999555, '調整金額'=>99999999],
            ['企業名称'=>'企業<br>B', '入金予定残額'=>888088888, '入金金額'=>888088888, '振込手数料'=>888088888, '調整金額'=>888088888],
            ['企業名称'=>'企業C','入金予定残額'=>777977777, '入金金額'=>777977777, '振込手数料'=>777977777, '調整金額'=>777977777],
            ['企業名称'=>'企業D', '入金予定残額'=>666668666, '入金金額'=>666668666, '振込手数料'=>666668666, '調整金額'=>666668666]
        ];

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 入金予定額更新処理。
     *
     * URL:/ASPIT_BASE/food/fcseikyu/tof020/updateNyukin で呼ばれる。
     */
    public function updateNyukin()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('入金予定額更新処理');
        $this->logger->debug('Tof020Controller->updateNyukin：入金予定額更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tof020Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tof020Controller->updateNyukin：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tof020Controller->updateNyukin：入金予定額更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tof020Controller->updateNyukin：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tof020Controller->updateNyukin：入金予定額更新処理エラー', $e);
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
        return FcMode::FC_SER;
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
