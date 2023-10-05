<?php

namespace App\Controller\Food\Safety\Item;

use App\Common\Enum\Food\Safety\MasterKeyCode;

/**
 * 「商品情報登録」画面用のFDB関連情報のアイテムクラス。
 *
 * @category Item
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
class Fmf020FdbData
{
    //region フィールド
    /** @var string ﾏｽﾀ識別CD */
    private $masterKeyCode;
    /** @var string 固定項目のヘッダタイトル */
    private $fixedHeaderLabel;
    /** @var array [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リスト */
    private $categoryList = [];
    /** @var array [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リスト */
    private $codeList = [];
    /** @var array 固定項目リスト */
    private $fdbFixedList = [];
    /** @var array タブ項目リスト */
    private $fdbTabList = [];
    //endregion

    //region コンストラクタ
    /**
     * コンストラクタ。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD
     */
    public function __construct(string $masterKeyCode)
    {
        $this->masterKeyCode = $masterKeyCode;
        switch ($masterKeyCode) {
            case MasterKeyCode::SHOHIN:
                $this->fixedHeaderLabel = '商品情報';
                break;
            case MasterKeyCode::ITF:
                $this->fixedHeaderLabel = 'ITF情報';
                break;
            case MasterKeyCode::UCHIWAKE:
                $this->fixedHeaderLabel = '内訳情報';
                break;
            case MasterKeyCode::IMAGE:
                $this->fixedHeaderLabel = '画像・添付ファイル情報';
                break;
        }
    }
    //endregion

    //region setter
    /**
     * M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理を設定
     *
     * @param array $list M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理
     */
    public function setCategoryList(array $list)
    {
        $this->categoryList = $list;
    }

    /**
     * M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄを設定
     *
     * @param array $list M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ
     */
    public function setCodeList(array $list)
    {
        $this->codeList = $list;
    }

    /**
     * M_FDBﾏｽﾀ項目名管理を設定
     *
     * @param array $list M_FDBﾏｽﾀ項目名管理
     */
    public function setColumnList(array $list)
    {
        switch ($this->masterKeyCode) {
            case MasterKeyCode::SHOHIN:
            case MasterKeyCode::ITF:
            case MasterKeyCode::UCHIWAKE:
                $this->fdbFixedList = array_filter($list, function ($column) {
                    return $column['ｶﾃｺﾞﾘｰCD'] == 0;
                });
                $this->fdbTabList = array_filter($list, function ($column) {
                    return $column['ｶﾃｺﾞﾘｰCD'] != 0;
                });
                break;
            case MasterKeyCode::IMAGE:
                $this->fdbFixedList = array_filter($list, function ($column) {
                    return in_array($column['項目連番'], [1, 2, 3, 4]);
                });

                $columnList = [];
                $tempList = array_filter($list, function ($column) {
                    return !in_array($column['項目連番'], [1, 2, 3, 4, 5]);
                });
                foreach (Fmf020Define::getCategoriesInImageTab() as $category => $name) {
                    foreach ($tempList as $item) {
                        $columnList[] = array_merge($item, ['ｶﾃｺﾞﾘｰCD' => $category]);
                    }
                }
                $this->fdbTabList = $columnList;
        }
    }
    //endregion

    //region getter
    /**
     * ﾏｽﾀ識別CDを取得
     *
     * TODO:見直し予定
     *
     * @return string ﾏｽﾀ識別CD
     */
    public function getMasterKeyCode(): string
    {
        return $this->masterKeyCode;
    }

    /**
     * 固定項目のヘッダタイトルを取得
     *
     * @return string 固定項目のヘッダタイトル
     */
    public function getFixedHeaderTitle(): string
    {
        return $this->fixedHeaderLabel;
    }

    /**
     * [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リストを取得
     *
     * @return array M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理リスト
     */
    public function getCategoryList(): array
    {
        return $this->categoryList;
    }

    /**
     * 固定項目リストを取得
     *
     * @return array 固定項目リスト
     */
    public function getFixedList(): array
    {
        return $this->fdbFixedList;
    }

    /**
     * タブ項目リストを取得
     *
     * @param string $category 指定カテゴリCD
     * @return array タブ項目リスト
     */
    public function getTabListByCategory(string $category): array
    {
        return array_filter($this->fdbTabList, function ($item) use ($category) {
            return $item['ｶﾃｺﾞﾘｰCD'] === $category;
        });
    }

    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]セレクトボックス用リストを取得
     *
     * @param string $number 指定項目連番
     * @return array M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ
     */
    public function getCodeListForSelect(string $number): array
    {
        $list = [];
        foreach ($this->codeList as $item) {
            if ($item['項目連番'] === $number) {
                $list += [$item['ｺｰﾄﾞ値'] => $item['ｺｰﾄﾞ名称']];
            }
        }
        return $list;
    }
    //endregion
}
