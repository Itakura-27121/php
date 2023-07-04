<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu;

// インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Controller\Food\BaseAspitJuchuController;
use App\Controller\Food\Juchu\Dao\Tjf370Dao;


/**
 * 「発注締状況一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/juchu/tjf370/ と対応。
 *
 * @category Controller
 * @version  Rev 17.12.8  No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 * @version  Rev 21.9.28  【保守対応】 No.290 発注締状況一覧で一度「済」になったものが「未」に戻る（help-7015） by 鈴木
 * @version  Rev 23.7.5   V2A9-488トーホー様買掛システム（1次フェーズ） by 山下
 */
class Tjf370Controller extends BaseAspitJuchuController
{
    /** 画面Revision。 */
    const REVISION = '21.9.28';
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
        //利用ユーザチェックは不要（M_ﾒﾆｭｰ定義には登録されないプログラムなので）
        $this->AspitAuth->disableAuthorizeValidator();
        //当画面はポップアップのみで動く（セッション切れの場合は「閉じる」ボタンのみ表示されるように設定）
        $this->setIsPopup();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf370/index で呼ばれる。
     *
     */
    public function index()
    {
        $this->logger->debug('発注締状況一覧画面初期表示');
        $this->logger->debug('Tjf370Controller->index：検索画面');
        //・CSSとJSのパス取得
        $programSubPath = str_replace('Controller', '', substr(get_class($this), 15));
        $this->programCss = str_replace(DS, '/', $programSubPath) . '.css';
        $this->programJs = str_replace(DS, '/', $programSubPath) . '.js';
        //・AspitFoodViewを指定
        $this->viewBuilder()->setClassName('AspitFood');

        // 仕入先以外のユーザの場合、メッセージ部に表示して終了
        if ($this->getAspitSession()->workUserType() !== UserType::SHIIRE) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', '当画面は利用できません。');
            return;
        }

        // 現在日時の文字列を取得
        $currentDateTime = date_create('now')->format('Y/m/d H:i:s');
        // 現在日時の12時間前を取得
        $twelveHoursAgo = date_create($currentDateTime)->modify('-12 hours');
        // 現在日時の3時間前を取得
        $threeHoursAgo = date_create($currentDateTime)->modify('-3 hours');
        // 現在日時の2時間前を取得
        $twoHoursAgo = date_create($currentDateTime)->modify('-2 hours');
        // TJF390画面遷移用Formのパラメータ
        $tjf390Form = [
            'workUserType'   => UserType::SHIIRE,
            'shiiresakiCode' => $this->getLogonKigyoCode(),
            'eigyoshoCode'   => $this->getLogonTenpoCode(),
        ];
        try {
            // 特殊発注企業のデータを取得する
            $dao = new Tjf370Dao($this);
            $specialKigyoDataList = $dao->selectSpecialKigyoDataList($this->getLogonKigyoCode(), $twelveHoursAgo);

            // ノーマル企業との取引があるか存在チェックを行う
            $existNormalKigyoData = $dao->selectExistNormalKigyoData($this->getLogonKigyoCode());

            // 「特殊発注企業無し」かつ「ノーマル企業との取引無し」の場合、メッセージ部に表示して終了
            if (!$specialKigyoDataList && !$existNormalKigyoData) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '取引対象の企業はありません。');
                return;
            }
            // 「ノーマル企業との取引有り」 の場合、発注締め状況データを取得する
            if ($existNormalKigyoData) {
                // まずは、表示用の7時間帯の枠だけ作成
                $normalKigyoDataList = [];
                $tmpTime = date_create(date_create($currentDateTime)->modify('-2 hours')->format('Y/m/d H:00:00'));
                for ($i = 0; $i < 7; $i++) {
                    $normalKigyoDataList[] = ['締可否' => TRUE, '締日' => '', '締時間' => $tmpTime->format('H:i'), '締処理' => '未'];
                    $tmpTime->modify('+30 minutes');
                }
                // 発注締め状況データを取得する
                $hacchuShimeDataList = $dao->selectHacchuShimeDataList($this->getLogonKigyoCode(), $this->getLogonTenpoCode(), $threeHoursAgo, $twoHoursAgo);

                // 取得した発注締め状況データよりノーマル企業データリストを作成
                foreach ($normalKigyoDataList as &$normalKigyoData) {
                    // 表示時間帯が「05:30 or 06:00 or 06:30」の場合⇒「－」を表示
                    if ($normalKigyoData['締時間'] === '05:30' || $normalKigyoData['締時間'] === '06:00' || $normalKigyoData['締時間'] === '06:30') {
                        $normalKigyoData['締可否'] = FALSE;
                        $normalKigyoData['締処理'] = '－';
                    } else {
                        foreach ($hacchuShimeDataList as $hacchuShimeData) {
                            // 表示時間帯と取得した時間帯が一致する場合⇒取得データの「締処理ステータス」を表示
                            if ($normalKigyoData['締時間'] === $hacchuShimeData['発注締時間']) {
                                $normalKigyoData['締日'] = $hacchuShimeData['発注締日'];
                                $normalKigyoData['締処理'] = $hacchuShimeData['締処理ステータス'];
                                break;
                            }
                        }
                    }
                }
            }
        } catch (AspitException $e) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $e->getMessage());
            return;
        }
        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsStringParameter('URL_BLANK', '/' . AspitPath::getBasePathOfPhp() . '/html/index.html');

        //・画面固有View変数の初期化
        $this->set(compact('specialKigyoDataList', 'existNormalKigyoData', 'normalKigyoDataList', 'currentDateTime', 'tjf390Form'));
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
}
