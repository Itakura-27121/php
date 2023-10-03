<?php
//インポート
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の入力画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $fdbFixedColumns
 * @var array         $fdbTabColumns
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */

//TODO: とりあえずベタ書き M_FDB承認ルートから取得？
//承認ルートセレクトの<option>
$shoninList = [];
for ($i = 1000; $i < 1010; $i++) {
    $shoninList[] = [
        'code' => $i,
        'name' => "承認ルート_$i"
    ];
}
$shoninOptions = [];
$shoninOptions[0] = '選択してください';
$shoninOptions[99999] = '承認機能を使用しない';
foreach ($shoninList as $item) {
    $shoninOptions[$item['code']] = $item['name'];
}

/**
 * [M_FDBﾏｽﾀ項目名管理].[必須区分]を元に必須アイコンを返却する
 *
 * @param array $item [M_FDBﾏｽﾀ項目名管理]レコ―ド
 * @return string input要素(HTML)
 */
$getRequiredIcon = function (array $item): string {
    if ($item['必須区分'] === '1') {
        return $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']);
    }
    return "";
};

/**
 * [M_FDBﾏｽﾀ項目名管理].[要素]を元にinput要素を返却する
 *
 * @param array $item [M_FDBﾏｽﾀ項目名管理]レコ―ド
 * @return string input要素(HTML)
 */
$getInput = function (array $item): string {
    //必須項目でない場合、セレクトボックスに空欄を追加
    if (count($item['codeList']) > 0 && $item['必須区分'] !== '1') {
        $item['codeList'] = array_merge(['' => ''], $item['codeList']);
    }
    //非活性項目かどうか判定する TODO:更新判定？、メーカ―ログイン？ -> 仕入先ﾛｸﾞｲﾝ時の関連ﾕｰｻﾞIDも見てる → [M_ﾕｰｻﾞ関連付け].[関連ﾕｰｻﾞID]が存在
    $disabled = Fmf020Define::isDisabledColumn($item['ﾏｽﾀ識別CD'], $item['項目連番'], false, false);

    if ($item['要素'] === '1') {
        // セレクトボックス
        return $this->AspitFood->select("select_{$item['uniqueKey']}", $item['codeList'], ['disabled' => $disabled]);
    } elseif ($item['要素'] === '2') {
        // テキストエリア
        return $this->AspitFood->textarea("textarea_{$item['uniqueKey']}", 2, ['disabled' => $disabled]);
    } else {
        if ($item['型区分'] === '2') {
            //年月日
            return $this->AspitFood->nengappi("nengappi_{$item['uniqueKey']}", DateTimeUtility::MIN_YEAR, DateTimeUtility::MAX_YEAR, '',
                ['unlimitedYear' => true, 'disabled' => $disabled]);
        } else {
            // テキスト
            $html = $this->AspitFood->text("text_{$item['uniqueKey']}", $item['ﾁｪｯｸ用桁数'],
                ['class' => "numeric-{$item['ﾁｪｯｸ用桁数']}", 'placeholder' => $item['ﾌﾟﾚｰｽﾎﾙﾀﾞ'], 'disabled' => $disabled]);
            if (count($item['codeList']) > 0) {
                // セレクトボックス を追加で表示する場合がある。非活性判定はしない
                $html .= $this->AspitFood->select("select_{$item['uniqueKey']}", $item['codeList']);
            }
            return $html;
        }
    }
};

?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
<div id="criteriaHeaderArea_loadData">
    <div class="flexbox-center">
        <span class="notice-message">各タブの入力が完了したら「次へ」ボタンを押してください。</span>
    </div>
</div>
<?php /* ▼▼▼ 固定項目 ▼▼▼ */ ?>
<div id="criteriaFixedArea_loadData">
    <table id="criteriaFixedTable" class="criteria-table">
        <?php
        //TODO: $this->element('名称') で各固定項目を作成した方がよいか検討
        ?>
        <?php /* ★商品情報の領域・ココカラ */ ?>
        <tr class="criteria-fixed-group-shohin">
            <td class="criteria-cell-label table-cell-center" colspan="2">
                商品情報
            </td>
        </tr>
        <?php foreach ($fdbFixedColumns[MasterKeyCode::SHOHIN]['columnList'] as $number => $item): ?>
            <tr class="criteria-fixed-group-shohin">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <?= h($item['項目名']); ?>
                    <?= $getRequiredIcon($item); ?>
                    <input type="hidden" class="id" value="description_category">
                    <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                </td>
                <td>
                    <div class="input-fdb-column flexbox-flex-start">
                        <div><?= $getInput($item); ?></div>
                        <span><?= h($item['注釈']); ?></span>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php /* ★商品情報の領域・ココマデ */ ?>

        <?php /* ★ITF情報の領域・ココカラ */ ?>
        <tr class="criteria-fixed-group-itf display-none">
            <td class="criteria-cell-label table-cell-center" colspan="2">
                ITF情報
            </td>
        </tr>
        <?php foreach ($fdbFixedColumns[MasterKeyCode::ITF]['columnList'] as $number => $item): ?>
            <tr class="criteria-fixed-group-itf display-none">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <?= h($item['項目名']); ?>
                    <?= $getRequiredIcon($item); ?>
                    <input type="hidden" class="id" value="description_category">
                    <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                </td>
                <td>
                    <div class="input-fdb-column flexbox-flex-start">
                        <div><?= $getInput($item); ?></div>
                        <?php if ($item['項目連番'] === '1'): //ITFコード ?>
                            <div id="actionAddItf_<?= h($item['uniqueKey']) ?>"
                                 class="input-addition-button text-button base-color-button">ITF･新規追加
                            </div>
                            <div id="actionDeleteItf_<?= h($item['uniqueKey']) ?>"
                                 class="input-addition-button text-button base-color-button">表示ITF削除
                            </div>
                        <?php endif; ?>
                        <span><?= h($item['注釈']); ?></span>
                    </div>
                    <?php if ($item['項目連番'] === '1'): //ITFコード リンク表示 ?>
                        <?php
                        //TODO : ITFコード ダミー
                        $itfCodes = [];
                        for ($i = 0; $i < 5; $i++) {
                            $itfCodes[] = '12345678901234' . str_pad($i, 2, '0');
                        }
                        ?>
                        <div class="link-text-group">
                            <?php foreach ($itfCodes as $code): ?>
                                <span class="link-text"><?= h($code) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php /* ★ITF情報の領域・ココマデ */ ?>

        <?php /* ★内訳情報の領域・ココカラ */ ?>
        <tr class="criteria-fixed-group-uchiwake display-none">
            <td class="criteria-cell-label table-cell-center" colspan="2">
                内訳情報
            </td>
        </tr>
        <?php foreach ($fdbFixedColumns[MasterKeyCode::UCHIWAKE]['columnList'] as $number => $item): ?>
            <tr class="criteria-fixed-group-uchiwake display-none">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <?= h($item['項目名']); ?>
                    <?= $getRequiredIcon($item); ?>
                    <input type="hidden" class="id" value="description_category">
                    <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                </td>
                <td>
                    <div class="input-fdb-column flexbox-flex-start">
                        <div><?= $getInput($item); ?></div>
                        <?php if ($item['項目連番'] === '5'): //内訳商品のメーカープライベートコード ?>
                            <div id="actionAddUchiwake_<?= h($item['uniqueKey']) ?>"
                                 class="input-addition-button text-button base-color-button">内訳･新規追加
                            </div>
                            <div id="actionDeleteUchiwake_<?= h($item['uniqueKey']) ?>"
                                 class="input-addition-button text-button base-color-button">表示内訳削除
                            </div>
                        <?php endif; ?>
                        <span><?= h($item['注釈']); ?></span>
                    </div>
                    <?php if ($item['項目連番'] === '5'): //内訳商品のメーカープライベートコード リンク表示 ?>
                        <?php
                        //TODO : 内訳商品のメーカープライベートコード ダミー
                        $uchiwakeCodes = [];
                        for ($i = 0; $i < 5; $i++) {
                            $uchiwakeCodes[] = '12345678901234' . str_pad($i, 2, '0');
                        }
                        ?>
                        <div class="link-text-group">
                            <?php foreach ($uchiwakeCodes as $code): ?>
                                <span class="link-text"><?= h($code) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php /* ★内訳情報の領域・ココマデ */ ?>

        <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
        <tr class="criteria-fixed-group-image display-none">
            <td class="criteria-cell-label table-cell-center" colspan="2">
                画像・添付ファイル情報
            </td>
        </tr>
        <?php foreach ($fdbFixedColumns[MasterKeyCode::IMAGE]['columnList'] as $number => $item): ?>
            <tr class="criteria-fixed-group-image display-none">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <?= h($item['項目名']); ?>
                    <?= $getRequiredIcon($item); ?>
                    <input type="hidden" class="id" value="description_category">
                    <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                </td>
                <td>
                    <div class="input-fdb-column flexbox-flex-start">
                        <div><?= $getInput($item); ?></div>
                        <span><?= h($item['注釈']); ?></span>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php /* ★画像・添付ファイル情報の領域・ココマデ */ ?>

        <?php //TODO: 承認機能を利用する場合のみ表示する。 ?>
        <tr>
            <td class="criteria-cell-label table-cell-center" colspan="2">
                承認情報
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                承認ルート
                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->select('shonin-route', $shoninOptions); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label table-cell-center" colspan="2">
                表示項目の絞り込み
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="flexbox-flex-start">
                    <div id="filter_toggleOn" class="toggle-checkbox-button text-button normal-color-button">全選択</div>
                    <div id="filter_toggleOff" class="toggle-checkbox-button text-button normal-color-button">全選択解除</div>
                    <div id="actionFilterColumns" class="toggle-checkbox-button text-button base-color-button">選択した内容で表示項目を絞り込む</div>
                </div>
                <div id="filterColumnsContent">
                    <?php foreach (Fmf020Define::getFilterColumns('filterColumn', $requestData) as $item): ?>
                        <div>
                            <label>
                                <?= $this->AspitFood->checkbox($item['name'], ['checked' => $item['checked']]); ?>
                                <?= h($item['label']); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </td>
        </tr>
    </table>
</div>
<?php /* ▲▲▲ 固定項目 ▲▲▲ */ ?>

<?php /* ▼▼▼ タブ項目 ▼▼▼ */ ?>
<div id="tabArea_loadData" class="criteria-tab-area flexbox-flex-start">
    <div id="criteriaTab_shohin" class="criteria-tab-item criteria-tab-item-on" data-tab-type="shohin">
        商品情報
    </div>
    <div id="criteriaTab_itf" class="criteria-tab-item criteria-tab-item-off" data-tab-type="itf">
        ITF情報
    </div>
    <div id="criteriaTab_uchiwake" class="criteria-tab-item criteria-tab-item-off" data-tab-type="uchiwake">
        内訳情報
    </div>
    <div id="criteriaTab_image" class="criteria-tab-item criteria-tab-item-off" data-tab-type="image">
        画像・添付ファイル情報
    </div>
    <div class="criteria-tab-after"></div>
</div>
<?php
// TODO: 既存メモ
// TODO: １．更新時に非活性になる項目があるが、M_FDBﾏｽﾀ項目名管理.項目連番 を直接指定して非活性かどうか判定してる。。テーブルに非活性フラグを追加したいが。
// TODO: ２．


?>
<div id="criteriaTabArea_loadData">
    <?php /* ★商品情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_shohin" class="criteria-tab-content">
        <?php
        //TODO: $this->element('名称') で各タブ項目を作成した方がよいか検討
        ?>
        <div class="criteria-tab-content-header">
            <?php if (count($fdbTabColumns[MasterKeyCode::SHOHIN]) === 0): ?>
                <div class="flexbox-center">
                    <span>表示対象の項目が存在しません。</span>
                </div>
            <?php else: ?>
                <div id="actionResetCriteria_shohin" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            <?php endif; ?>
        </div>
        <table id="criteriaTabTable_shohin" class="criteria-table">
            <?php foreach ($fdbTabColumns[MasterKeyCode::SHOHIN] as $category): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $category['name'] ?: '';
                ?>
                <?php foreach ($category['columnList'] as $number => $item): ?>
                    <?php if ($groupContents > ''): ?>
                        <tr>
                            <td class="criteria-cell-label" colspan="2">
                                <div class="category-group-header flexbox-space-between">
                                    <label><?= h($groupContents) ?></label>
                                    <div id="actionToggleCategory_<?= h($category['uniqueKey']) ?>" class="image-button"
                                         data-category="<?= h($category['uniqueKey']) ?>">
                                        <?= $this->AspitFood->toggleIcons("categoryToggleIcon_{$category['uniqueKey']}"); ?>
                                    </div>
                                </div>
                                <input type="hidden" class="category-unique-key" value="<?= h($category['uniqueKey']) ?>">
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="category-group-<?= h($category['uniqueKey']) ?>">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['項目名']); ?>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="description_category">
                            <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                        </td>
                        <td>
                            <div class="input-fdb-column flexbox-flex-start">
                                <?php if (Fmf020Define::isInputInTableLayer($item['ﾏｽﾀ識別CD'], $item['項目連番'])): ?>
                                    <div id="actionLoadLayerTable_<?= h($item['uniqueKey']) ?>"
                                         class="input-addition-button text-button base-color-button">
                                        表入力
                                    </div>
                                <?php endif; ?>
                                <?php if ($item['項目連番'] === '13'): //ＪＩＣＦＳコード（標準分類） ?>
                                    <?php //TODO : 検索レイヤ ?>
                                    <div>
                                        <input type="text" id="jicfsSingleCode" name="jicfsSingleCode" value="">
                                        <input type="hidden" id="jicfsSingleName" name="jicfsSingleName" value="">
                                    </div>
                                    <div class="image-button" id="jicfsSearchSingle">
                                        <?= $this->AspitFood->loupeIcon(); ?>
                                    </div>
                                <?php else: ?>
                                    <?php // 汎用項目 ?>
                                    <div><?= $getInput($item); ?></div>
                                <?php endif; ?>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
                        </td>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
        </table>
    </div>
    <?php /* ★商品情報の領域・ココマデ */ ?>

    <?php /* ★ITF情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_itf" class="criteria-tab-content display-none">
        <div class="criteria-tab-content-header">
            <?php if (count($fdbTabColumns[MasterKeyCode::ITF]) === 0): ?>
                <div class="flexbox-center">
                    <span>表示対象の項目が存在しません。</span>
                </div>
            <?php else: ?>
                <div id="actionResetCriteria_itf" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            <?php endif; ?>
        </div>
        <table id="criteriaTabTable_itf" class="criteria-table">
            <?php foreach ($fdbTabColumns[MasterKeyCode::ITF] as $category): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $category['name'] ?: '';
                ?>
                <?php foreach ($category['columnList'] as $number => $item): ?>
                    <?php if ($groupContents > ''): ?>
                        <tr>
                            <td class="criteria-cell-label" colspan="2">
                                <div class="category-group-header flexbox-space-between">
                                    <label><?= h($groupContents) ?></label>
                                    <div id="actionToggleCategory_<?= h($category['uniqueKey']) ?>" class="image-button"
                                         data-category="<?= h($category['uniqueKey']) ?>">
                                        <?= $this->AspitFood->toggleIcons("categoryToggleIcon_{$category['uniqueKey']}"); ?>
                                    </div>
                                </div>
                                <input type="hidden" class="category-unique-key" value="<?= h($category['uniqueKey']) ?>">
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="category-group-<?= h($category['uniqueKey']) ?>">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['項目名']); ?>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="description_category">
                            <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                        </td>
                        <td>
                            <div class="input-fdb-column flexbox-flex-start">
                                <div><?= $getInput($item); ?></div>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
                        </td>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
        </table>
    </div>
    <?php /* ★ITF情報の領域・ココマデ */ ?>

    <?php /* ★内訳情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_uchiwake" class="criteria-tab-content display-none">
        <div class="criteria-tab-content-header">
            <?php if (count($fdbTabColumns[MasterKeyCode::UCHIWAKE]) === 0): ?>
                <div class="flexbox-center">
                    <span>表示対象の項目が存在しません。</span>
                </div>
            <?php else: ?>
                <div id="actionResetCriteria_uchiwake" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            <?php endif; ?>
        </div>
        <table id="criteriaTabTable_uchiwake" class="criteria-table">
            <?php foreach ($fdbTabColumns[MasterKeyCode::UCHIWAKE] as $category): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $category['name'] ?: '';
                ?>
                <?php foreach ($category['columnList'] as $number => $item): ?>
                    <?php if ($groupContents > ''): ?>
                        <tr>
                            <td class="criteria-cell-label" colspan="2">
                                <div class="category-group-header flexbox-space-between">
                                    <label><?= h($groupContents) ?></label>
                                    <div id="actionToggleCategory_<?= h($category['uniqueKey']) ?>" class="image-button"
                                         data-category="<?= h($category['uniqueKey']) ?>">
                                        <?= $this->AspitFood->toggleIcons("categoryToggleIcon_{$category['uniqueKey']}"); ?>
                                    </div>
                                </div>
                                <input type="hidden" class="category-unique-key" value="<?= h($category['uniqueKey']) ?>">
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="category-group-<?= h($category['uniqueKey']) ?>">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['項目名']); ?>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="description_category">
                            <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                        </td>
                        <td>
                            <div class="input-fdb-column flexbox-flex-start">
                                <div><?= $getInput($item); ?></div>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
                        </td>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
        </table>
    </div>
    <?php /* ★内訳情報の領域・ココマデ */ ?>

    <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_image" class="criteria-tab-content display-none">
        <div class="criteria-tab-content-header">
            <?php if (count($fdbTabColumns[MasterKeyCode::IMAGE]) === 0): ?>
                <div class="flexbox-center">
                    <span>表示対象の項目が存在しません。</span>
                </div>
            <?php else: ?>
                <div id="actionResetCriteria_image" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            <?php endif; ?>
        </div>
        <table id="criteriaTabTable_image" class="criteria-table">
            <?php foreach ($fdbTabColumns[MasterKeyCode::IMAGE] as $category): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $category['name'] ?: '';
                ?>
                <?php foreach ($category['columnList'] as $number => $item): ?>
                    <?php
                    $isExistImage = $item['isExistImage'] === '1';
                    ?>
                    <?php if ($groupContents > ''): ?>
                        <tr>
                            <td class="criteria-cell-label" colspan="2">
                                <div class="category-group-header flexbox-space-between">
                                    <label><?= h($groupContents) ?></label>
                                    <div class="flexbox-flex-end">
                                        <div id="actionEnableImage_<?= h($category['uniqueKey']) ?>"
                                             class="image-toggle-button text-button <?= h($isExistImage ? 'display-none' : '') ?>"
                                             data-category="<?= h($category['uniqueKey']) ?>">
                                            登録
                                        </div>
                                        <div id="actionDisableImage_<?= h($category['uniqueKey']) ?>"
                                             class="image-toggle-button text-button <?= h($isExistImage ? '' : 'display-none') ?>"
                                             data-category="<?= h($category['uniqueKey']) ?>">
                                            削除
                                        </div>
                                        <div id="actionToggleCategory_<?= h($category['uniqueKey']) ?>"
                                             class="image-button <?= h($isExistImage ? '' : 'display-none') ?>"
                                             data-category="<?= h($category['uniqueKey']) ?>">
                                            <?= $this->AspitFood->toggleIcons("categoryToggleIcon_{$category['uniqueKey']}"); ?>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" class="category-unique-key" value="<?= h($category['uniqueKey']) ?>">
                            </td>
                        </tr>
                        <tr class="category-group-<?= h($category['uniqueKey']) ?>">
                            <td class="criteria-cell-label">
                                画像ファイル
                            </td>
                            <td>
                                <?php //TODO : 画像は仮 ?>
                                <img src="../../img/Portal/common/透過ASPITロゴ.gif" alt="<?= h($category['name']) ?>">
                                <div id="actionLoadLayerImage_<?= h($item['uniqueKey']) ?>"
                                     class="input-addition-button text-button base-color-button">画像登録
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="category-group-<?= h($category['uniqueKey']) ?>">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['項目名']); ?>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="description_category">
                            <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                        </td>
                        <td>
                            <div class="input-fdb-column flexbox-flex-start">
                                <div><?= $getInput($item); ?></div>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
                        </td>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
        </table>
    </div>
    <?php /* ★画像・添付ファイル情報の領域・ココマデ */ ?>
</div>
<?php /* ▲▲▲ タブ項目 ▲▲▲ */ ?>

<?php /* ▼▼▼ 引継ぎパラメータ ▼▼▼ */ ?>
<?php
/**
 * inputFormに含まれる名称かどうか判定
 *
 * TODO: ↑にあるinput要素を $nameList に追加？
 * TODO: $includeFormName がそもそもいらないかも
 *
 * @param string $name 名称
 * @return bool inputFormに含まれる名称の場合true
 */
$includeFormName = function (string $name) {
    $nameList = ['page', 'limit', 'aspitDummy', 'key'];
    if (in_array($name, $nameList)) {
        return true;
    }
    return false;
};
?>
<?php foreach ($requestData as $name => $value): ?>
    <?php if (!$includeFormName($name)): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endif; ?>
<?php endforeach; ?>
<?php /*▲▲▲ 引継ぎパラメータ ▲▲▲*/ ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="viewType" value="<?= h($requestData['viewType']) ?>"/>
<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
