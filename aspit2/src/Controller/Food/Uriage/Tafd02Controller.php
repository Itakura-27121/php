<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tafd02Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「販売チャネル別利益管理　科目設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tafd02/ と対応。
 *
 * TODO: コード生成後最初にやるべきこと
 * TODO: １．説明コメントの基本情報の修正（RevisionのＸＸを修正者名に）
 * TODO: ２．画面Revision定数の修正（'YY.M.D'を@versionと同じ値に）
 * TODO: ３．masterブランチへのマージ
 * TODO:     （１以外の修正なしに作業ブランチにコミット→プッシュ→backlogにてプルリクエストを作成した後、担当者にマージしてもらう）
 *
 * TODO: 次にやるべきこと
 * TODO: １．メニュー定義へのプログラムの登録（不要な場合もあります。詳細設計を確認してください）
 * TODO: ２．Tafd02Controller->initialize() の整備（詳細設計を確認してください）
 * TODO: ３．ＵＲＬアクセスによる画面表示確認（レイアウトはまだ修正しないでください）
 *
 * TODO: 以降は、以下の手順での作業を推奨します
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
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
class Tafd02Controller extends BaseAspitUriageController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
        //TODO: 対応不可端末がある場合、以下のうち必要な行を有効にしてそれ以外を削除すること。 そうでない場合、この行と以下の行をコメントごと削除すること。
        $this->AspitAuth->disableSmartphone();
        //TODO: 通常のプログラムは、メニュー定義にプログラムを登録して、この行と次の行をコメントごと削除すること。
        //$this->AspitAuth->disableAuthorizeValidator();
    }


    /**
     * 販売チャネル別利益管理　科目設定初期表示。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd02/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('販売チャネル別利益管理　科目設定初期表示');
        $this->logger->debug('Tafd02Controller->index：販売チャネル別利益管理　科目設定初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            //TODO: mainTitleは[MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ﾌﾟﾛｸﾞﾗﾑ名]でなければならないので、通常は上記の引数を修正後に以下を削除すること
            $this->mainTitle = '販売チャネル別利益管理　科目設定';

            //・変数初期化処理
            $dao = new Tafd02Dao($this);
            $kigyoCode = $this->getWorkComCode();
            //販売チャネル　科目データ取得
            $saleChannelKamokuHyo = $dao->selectsSaleChannelKamokuHyo($kigyoCode);

            //販売チャネル　データ取得
            $saleChannelList = $dao->selectsSaleChannelData($kigyoCode);

            //分析帳票出力項目　データ作成(セレクトボックス用)
            $analysisReportOutputItems = [
                '0' => '選択なし',
            ];
            foreach ($saleChannelList as $item) {
                $id = '1' . sprintf('%04d', $item['販売チャネルCD']);
                $value = $item['販売チャネル名称'] . ' 販売手数料';
                $analysisReportOutputItems += [
                    $id => $value,
                ];
            }
            $analysisReportOutputItems += [
                '20000' => '固定費',
                '30000' => '減価償却費',
                '40000' => '諸経費',
            ];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'tafd02', 'update');


            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('saleChannelKamokuHyo', 'analysisReportOutputItems'));
        } catch (AspitException $e) {
            $this->logger->error('Tafd02Controller->index：販売チャネル別利益管理　科目設定初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafd02/update で呼ばれる。
     *
     */
    public function update()
    {
        $this->logger->operation('変換表更新');
        $this->logger->debug('Tafd02Controller->update：更新処理実行：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tafd02Dao($this);
        $data = $this->request->getData();
        $data['userId'] = $this->getLogonUserId();
        $data['updateDateTime'] = date_create('now')->format('Y/m/d H:i:s');
        $data['kigyoCode'] = $this->getWorkComCode();
        //[M_科目_販売チャネル別損益管理設定]データ更新
        try {
            $this->transaction(function () use ($dao, $data) {
                $selectCount = (int)$data['selectCount'];

                //☆登録されているデータの個数(行数)分ループ
                for ($i = 0; $i < $selectCount; $i++) {
                    $data['selectKamokuCode'] = $data['saleChannelKamokuCode_' . $i];
                    //分析帳票出力項目セレクトボックスを値を分割（頭1文字:出力項目区分、後4文字：販売チャネルCD）
                    $data['analysisReportOutputItem'] = $data['analysisReportOutputItem_' . $i];
                    $data['OutputItemKubun'] = substr($data['analysisReportOutputItem'], 0, 1);
                    $data['selectSaleChannelCode'] = substr($data['analysisReportOutputItem'], 1, 4) - 0;

                    //データの存在チェック
                    $this->logger->debug('Tafd02Controller->update：存在チェック');
                    if ($dao->selectExistSaleChannelKamoku($data)) {                        //元々登録されていたデータのupdate処理
                        //更新処理
                        $this->logger->debug('Tafd02Controller->update：更新');
                        $dao->updateSaleChannelKamokuHyo($data);
                    } else {
                        //登録処理
                        $this->logger->debug('Tafd02Controller->update：登録');
                        $dao->insertSaleChannelKamokuHyo($data);
                    }
                }
            }, $dao->getConnectionNo());
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);;
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tafd02Controller->update：dao->失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        //if ($this->isSmartphone()) {
        //    $this->viewTheme = 'Smartphone';
        //}
        //if ($this->isTablet()) {
        //    $this->viewTheme = 'Tablet';
        //}
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

//TODO: 仕入先ログオンの場合に必要。そうでない場合は削除してください。
//    /**
//     * 企業店舗選択の返却。
//     *
//     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
//     *
//     * @return string 企業店舗選択。
//     * @see BaseAspitFoodController
//     */
//    public function getKigyoTenpo(): string
//    {
//        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO;
//    }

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
        //TODO: 仕入先ログオンの場合は以下のような固定記述で良い
        //TODO: return FcMode::NORMAL;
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
            //TODO: 企業ユーザログオンの場合、決算日を元に閉店基点日を求める以下のような実装も定番
            //$dao = new MKigyoDao($this);
            //try {
            //    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            //} catch (AspitException $e) {
            //    $this->baseDate = '';
            //}
        }
        return $this->baseDate;
    }

    //endregion
}
