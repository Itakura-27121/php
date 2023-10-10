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
    /** @var array FDB情報リスト */
    private $fdbDataList = [];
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
     * [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リストを設定
     *
     * @param array $list [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リスト
     */
    public function setCategoryList(array $list)
    {
        $this->categoryList = $list;
    }

    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リストを設定
     *
     * @param array $list [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リスト
     */
    public function setCodeList(array $list)
    {
        $this->codeList = $list;
    }

    /**
     * [M_FDBﾏｽﾀ項目名管理]リストを設定
     *
     * @param array $list [M_FDBﾏｽﾀ項目名管理]リスト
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
                //・画像情報はカテゴリCDで分けられない -> 固定の項目連番
                $this->fdbFixedList = array_filter($list, function ($column) {
                    return in_array($column['項目連番'], [1, 2, 3, 4]);
                });

                //・画像情報のカテゴリCDは getCategoryInImage() 参照。
                //・カテゴリCD × 項目連番(1~5以外) となるので以下の通りとする。
                $columnList = [];
                $tempList = array_filter($list, function ($column) {
                    return !in_array($column['項目連番'], [1, 2, 3, 4, 5]);
                });
                foreach (Fmf020FdbData::getCategoryInImage() as $category => $name) {
                    foreach ($tempList as $item) {
                        //SQLより取得済みデータを上書き
                        $columnList[] = array_merge($item, [
                            'uniqueKey' => MasterKeyCode::IMAGE . '_' . $category . '_' . $item['項目連番'],
                            'ﾏｽﾀ識別CD' => MasterKeyCode::IMAGE,
                            'ｶﾃｺﾞﾘｰCD'  => $category,
                        ]);
                    }
                }
                $this->fdbTabList = $columnList;
        }
    }

    /**
     * FDB情報リストを設定
     *
     * @param array $list FDB情報リスト
     */
    public function setDataList(array $list)
    {
        $this->fdbDataList = $list;
    }
    //endregion

    //region getter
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
     * @return array [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リスト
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
    public function getFixedColumnList(): array
    {
        return $this->fdbFixedList;
    }

    /**
     * [M_FDBﾏｽﾀ項目名管理]リストを取得
     *
     * @param string $category 指定カテゴリCD
     * @return array [M_FDBﾏｽﾀ項目名管理]リスト
     */
    public function getTabColumnListByCategory(string $category): array
    {
        return array_filter($this->fdbTabList, function ($item) use ($category) {
            return $item['ｶﾃｺﾞﾘｰCD'] === $category;
        });
    }

    /**
     * 項目名を取得
     *
     * @param string $number 指定項目連番
     * @return array [M_FDBﾏｽﾀ項目名管理]リスト
     */
    public function getColumnName(string $number): array
    {
        return $this->fdbTabList[$number]['項目名'];
    }

    /**
     * FDB情報を取得
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return string 項目名のFDB情報
     */
    public function getData(array $column): string
    {
        $table = $column['登録ﾃｰﾌﾞﾙ名'] ?: '';
        if ($table === '') {
            return '';
        }

        $data = $this->fdbDataList[$table];
        //画像情報のタブ内カテゴリCDは構造が違う。（参考）$dao->selectFdbImageDataList()
        if ($this->masterKeyCode === MasterKeyCode::IMAGE) {
            if (substr($column['ｶﾃｺﾞﾘｰCD'], 0, 1) === 'G') {
                $data = $data[$column['ｶﾃｺﾞﾘｰCD']];
            }
        }
        if (count($data) === 0) {
            return '';
        }

        return $data[$column['項目名']] ?: '';
    }

    /**
     * FDB情報（表示用）を取得
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return string 項目名のFDB情報
     */
    public function getDataLabel(array $column): string
    {
        $data = $this->getData($column);
        if ($data === '') {
            return '';
        }
        if ($column['要素'] === '1') {
            //セレクトボックスは置き替え
            return $this->getCodeList($column['項目連番'])[$data];
        }
        return $data;
    }

    /**
     * 画像情報の存在チェック
     *
     * @param string $category 指定カテゴリCD
     * @return bool true:存在する／false:存在しない
     */
    public function isExistImage(string $category): bool
    {
        if ($this->masterKeyCode !== MasterKeyCode::IMAGE) {
            return false;
        }
        //コピーして先頭を取得（fdbDataList -> [M_FDB画像情報 -> [G01 -> [], G02 -> [], …
        $copy = $this->fdbDataList;
        $table = array_shift($copy);
        //指定カテゴリにデータ件数有り
        return count($table[$category]) > 0;
    }

    /**
     * セレクトボックス用リストを取得
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return array セレクトボックス用リスト
     */
    public function getCodeList(array $column): array
    {
        $list = [];
        foreach ($this->codeList as $item) {
            if ($item['項目連番'] === $column['項目連番']) {
                $list += [$item['ｺｰﾄﾞ値'] => $item['ｺｰﾄﾞ名称']];
            }
        }
        //必須項目でない場合、セレクトボックスに空欄を追加
        if (count($list) > 0 && $column['必須項目'] !== '1') {
            $list = array_merge(['' => ''], $list);
        }
        return $list;
    }

    /**
     * 項目連番の非活性判定処理
     *
     * TODO: ※ASPコピペ
     * TODO: 判定はテーブルに無いと項目連番が変わった際に一気に崩れる
     * TODO: ・非活性区分：活性=0、常時=1、更新時のみ=2、メーカーログイン時のみ=3、更新時またはメーカーログイン時のみ=4
     *
     * @param string $number   項目連番
     * @param bool   $isUpdate 更新フラグ
     * @param bool   $isMaker  メーカーログオン
     * @return bool true:活性／false:非活性
     */
    public function isDisabledColumn(string $number, bool $isUpdate, bool $isMaker): bool
    {
        $disabled = false;

        //・必ず非活性になる項目
        switch ($this->masterKeyCode) {
            case MasterKeyCode::SHOHIN:
                $disabled = in_array($number, [15, 54, 61, 66, 69, 70, 91, 92, 93, 109, 133, 313, 340, 354]);
                break;
            case MasterKeyCode::ITF:
                $disabled = in_array($number, [8, 86, 87, 92]);
                break;
            case MasterKeyCode::UCHIWAKE:
                break;
            case MasterKeyCode::IMAGE:
                $disabled = $number == 27;
                break;
        }
        //・更新の場合、キー項目が非活性
        if ($isUpdate) {
            switch ($this->masterKeyCode) {
                case MasterKeyCode::SHOHIN:
                case MasterKeyCode::UCHIWAKE:
                case MasterKeyCode::IMAGE:
                    $disabled = in_array($number, [0, 1, 2, 3]);
                    break;
                case MasterKeyCode::ITF:
                    $disabled = in_array($number, [1, 2, 3, 4]);
                    break;
            }
        }
        //・メーカーログインの場合、メーカー情報が非活性
        if ($isMaker) {
            switch ($this->masterKeyCode) {
                case MasterKeyCode::SHOHIN:
                    $disabled = in_array($number, [1, 2, 73, 74]);
                    break;
                case MasterKeyCode::ITF:
                    $disabled = in_array($number, [2, 3]);
                    break;
                case MasterKeyCode::UCHIWAKE:
                case MasterKeyCode::IMAGE:
                    $disabled = in_array($number, [1, 2]);
                    break;
            }
        }
        return $disabled;
    }

    /**
     * 表入力ボタンを表示する項目連番の判定処理
     *
     * TODO: ※ASPコピペ
     * TODO: 判定はテーブルに無いと項目連番が変わった際に一気に崩れる
     * TODO: ・表入力区分：表入力無し=0、合計表示なし=1、合計表示あり=2
     *
     * @param string $number 項目連番
     * @return bool true:表入力表示／false:表示しない
     */
    public function isInputInTableLayer(string $number): bool
    {
        if ($this->masterKeyCode === MasterKeyCode::SHOHIN) {
            if (in_array($number, [309, 310])) { //使用資材
                return true;
            }
            if (in_array($number, [366, 367, 368])) { //品質規格
                return true;
            }
            if (in_array($number, [336, 337, 338])) { //産地表示
                return true;
            }
            if (in_array($number, [351, 352])) { //原材料
                return true;
            }
        }
        return false;
    }

    /**
     * 表入力ボタンを表示する項目連番の判定処理
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return array 表入力パラメータ
     */
    public function getInputInTableLayer(array $column): array
    {
        $number = $column['項目連番'];
        if ($this->masterKeyCode === MasterKeyCode::SHOHIN) {
            if (in_array($number, [309, 310])) { //使用資材
                return [
                    'title1'   => $this->getColumnName('309'),
                    'title2'   => $this->getColumnName('310'),
                    'title3'   => '',
                    'valueId1' => '309',
                    'valueId2' => '310',
                    'valueId3' => '',
                ];
            }
            if (in_array($number, [366, 367, 368])) { //品質規格
                return [];
            }
            if (in_array($number, [336, 337, 338])) { //産地表示
                return [];
            }
            if (in_array($number, [351, 352])) { //原材料
                return [];
            }
        }
        return [];
    }
    //endregion

    //region staticメソッド
    /**
     * 画像情報のタブ内カテゴリCDリストの取得処理
     *
     * @return array 画像情報カテゴリCDリスト
     */
    public static function getCategoryInImage(): array
    {
        return [
            'G01' => '外観情報',
            'G02' => '棚割画像(正面)',
            'G03' => '棚割画像(上面)',
            'G04' => '棚割画像(右側面)',
            'G05' => '棚割画像(左側面)',
            'G06' => '棚割画像(裏面)',
            'G07' => '棚割画像(底面)',
            'G08' => '高精細画像',
            'G09' => '製造工程図',
            'G10' => '品質規格と管理基準',
            'G11' => 'ケース外観画像',
            'G12' => '調理済み外観画像',
            'G13' => '原型バラ画像',
            'G99' => 'その他添付',
        ];
    }

    /**
     * 画像以外の拡張子が登録できるカテゴリの取得処理
     *
     * @return array 画像情報カテゴリCDリスト
     */
    public static function getImageCategoryToOtherExtension(): array
    {
        return [
            'G09',
            'G10',
            'G99',
        ];
    }
    //endregion
}
