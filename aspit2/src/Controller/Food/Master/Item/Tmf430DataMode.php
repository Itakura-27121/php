<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Item;

/**
 * 企業食材マスタ画面のデータモード管理用アイテムクラス。
 * 各処理モードに加えて、企業食材データの有無まで考慮した区分値。
 *
 * @category Item
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 */
class Tmf430DataMode
{
    /* 新規（企業食材が存在しない） */
    Const INSERT_NOT_EXISTS = "1";
    /* 新規（企業食材が存在する） */
    Const INSERT_EXISTS = "2";
    /* 更新（旧仕入先） */
    Const UPDATE = "3";
    /* 一覧遷移時新規（企業食材が存在しない） */
    Const INSERT_NOT_EXISTS_FROM_TMF480 = "4";
    /* 一覧遷移時新規（企業食材が存在する） */
    Const INSERT_EXISTS_FROM_TMF480 = "5";
    /* 一覧遷移時更新（旧仕入先） */
    Const UPDATE_FROM_TMF480 = "6";
    /* 一覧遷移時更新（地区単価設定） */
    Const UPDATE_CHIKU_TANKA_FROM_TMF480 = "7";

    /* 現在のデータモード */
    private $currentDataMode;
    /* 元画面のデータモード（戻るコマンド用） */
    private $originalDataMode;

    /**
     * コンストラクタ。
     * @param string $dataMode データモード
     *                         データモードの初期化
     */
    public function __construct(string $dataMode)
    {
        $this->currentDataMode = $dataMode;
        $this->originalDataMode = $dataMode;
    }

    /**
     * 現在のデータモードの取得
     * @return string
     */
    public function getCurrentDataMode(): string
    {
        return $this->currentDataMode;
    }

    /**
     * 元画面のデータモードの取得
     * @return string
     */
    public function getOriginalDataMode(): string
    {
        return $this->originalDataMode;
    }

    /**
     * @param string $dataMode データモード
     */
    public function setDataMode(string $dataMode)
    {
        $this->currentDataMode = $dataMode;
        if ($this->originalDataMode === '') {
            //元画面のデータモードは未セットの場合のみセット
            $this->originalDataMode = $dataMode;
        }
    }

}