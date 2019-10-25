<?php

namespace App\Controller\Food\Xxx02mock;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;


/**
 * 新デザイン検討のためのモック画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx02mock/thf020/ と対応。
 *
 * @category Controller
 * @version  Rev 17.10.26 No.17_034 PHP共通処理 新規作成 by 吉村
 */
class Thf020Controller extends BaseAspitXxx02mockController
{
    /** 画面Revision。 */
    const REVISION = '17.10.26';

    /** @var string FCMode。 */
    private $fcMode = NULL;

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
     * URL:/ASPIT_BASE/food/xxx02mock/thf020/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('モック画面初期表示');
        $this->logger->debug('Thf020Controller->index：初期表示画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        //・モック用で上書き
        $this->browserTitle = 'モック画面・ブラウザタイトル';
        $this->mainTitle = '発注入力';
        $this->subTitle = '仕入業者へ発注入力を行います。';

        //・画面固有View変数の初期化
        $detailData = [
            ['食材名'  => '人参銀杏切 200g',
             '規格'   => '200g',
             '発注単位' => '袋',
             '納品日'  => '09/27',
             '単価'   => 500,
            ],
            ['食材名'  => '玉葱みじぎり 500g',
             '規格'   => '2',
             '発注単位' => '個',
             '納品日'  => '09/25',
             '単価'   => 100,
            ],
            ['食材名'  => 'チンゲン菜 角切 100g',
             '規格'   => '9',
             '発注単位' => '袋',
             '納品日'  => '09/27',
             '単価'   => 600,
            ],
            ['食材名'  => '胡瓜 千切 200g',
             '規格'   => '',
             '発注単位' => 'ケース',
             '納品日'  => '09/27',
             '単価'   => 500,
            ],
            ['食材名'  => 'レタスシュレッド 500g',
             '規格'   => '500g',
             '発注単位' => '袋',
             '納品日'  => '09/24',
             '単価'   => 200,
            ],
            ['食材名'  => '人参銀杏切 200g',
             '規格'   => '200g',
             '発注単位' => '袋',
             '納品日'  => '09/26',
             '単価'   => 200,
            ],
            ['食材名'  => '人参千切 200g',
             '規格'   => '',
             '発注単位' => '袋',
             '納品日'  => '09/27',
             '単価'   => 70,
            ],
            ['食材名'  => 'パプリカ（赤） 角切',
             '規格'   => 'a',
             '発注単位' => '袋',
             '納品日'  => '09/27',
             '単価'   => 170,
            ],
            ['食材名'  => '玉葱みじぎり 500g',
             '規格'   => '',
             '発注単位' => '個',
             '納品日'  => '09/27',
             '単価'   => 200,
            ],
            ['食材名'  => 'パプリカ 黄7mm 100g',
             '規格'   => '',
             '発注単位' => '個',
             '納品日'  => '09/27',
             '単価'   => 148,
            ],
        ];
        $this->set(compact('detailData'));
    }

    //↓以下の３つは各画面で個別に実装する事。

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodOldBackupController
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
     * @see \App\Controller\Food\BaseAspitFoodOldBackupController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see \App\Controller\Food\BaseAspitFoodOldBackupController
     */
    public function getBaseDate(): string
    {
        return '';
    }
}
