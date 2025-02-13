<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「パターン設定」のパターン設定画面（ステップ２）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $Pattern
 * @var array         $itemList
 * @var array         $patternDetail
 * @var array         $searchFormData
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<?php /*TODO: ↓ここから勤怠データダウンロードのコピペ */ ?>
<div id="detailArea_loadSelectingItem">
    <div class="item-selection">
        <div class="flexbox-space-between">
            <div></div>
            <div class="flexbox-center">
                <table class="criteria-table pattern-name">
                    <tr>
                        <td class="criteria-cell-label">パターン名</td>
                        <td>パターン名称ららら</td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">出力形式</td>
                        <td>
                            <div class="item-radio">
                                <?= $this->AspitFood->radio('outputType', ['1' => 'メール本文', '2' => 'PDF添付', '3' => 'CSV添付'], ['val' => 1]) ?>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>
            <div></div>
        </div>
        <div class="flexbox-space-between">
            <div>
                <div id="backToStep1_top" class="reset-criteria-button text-button action-text-button backToStep1">
                    戻る
                </div>
            </div>
            <div>
                <div id="forwardToStep3_top" class="reset-criteria-button text-button action-text-button forwardToStep3">
                    詳細設定
                </div>
            </div>
        </div>
        <div class="flexbox-space-between sort-button">
            <div></div>
            <div id="sort" class="reset-criteria-button text-button action-text-button">
                並び替え
            </div>
        </div>
        <div class="flexbox-space-between item-selection-table">
            <div>
                <div class="flexbox-space-between all-action">
                    <div></div>
                    <div id="addItemAll" class="reset-criteria-button text-button action-text-button">
                        全て追加
                        <?php //TODO:表示制御 ?>
                    </div>
                </div>
                <table id="detailTable_loadSelectingItem_moto" class="detail-table">
                    <thead>
                    <tr>
                        <td>項目名</td>
                        <td>追加</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php //foreach ($itemList as $key => $row): ?>
                    <tr>
                        <td>
                            <span>項目名ららら</span>
                        </td>
                        <td>
                            <div id="key" class="reset-criteria-button text-button action-text-button addItem">
                                追加
                            </div>
                            <?php //TODO:必要な情報 ?>
                        </td>
                    </tr>
                    <?php //endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div>
                <div class="flexbox-space-between all-action">
                    <div>残り3項目選択可能です</div>
                    <div id="cancelItemAll" class="reset-criteria-button text-button action-text-button">
                        全て解除
                    </div>
                </div>
                <table id="detailTable_loadSelectingItem_selected" class="detail-table">
                    <thead>
                    <tr>
                        <td>項目順</td>
                        <td>項目名</td>
                        <td>選択</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php //foreach ($patternDetail as $key => $row): ?>
                    <tr id="trPatternMeisai_key">
                        <td>
                            10
                        </td>
                        <td>
                            <span class="itemName">選択済項目名</span>
                        </td>
                        <td>
                            <div id="key" class="reset-criteria-button text-button action-text-button cancelItem">
                                解除
                            </div>
                            <?php //TODO:必要な情報 ?>
                        </td>
                    </tr>
                    <?php //endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="flexbox-space-between">
            <div>
                <div id="backToStep1_bottom" class="reset-criteria-button text-button action-text-button backToStep1">
                    戻る
                </div>
            </div>
            <div>
                <div id="forwardToStep3_bottom" class="reset-criteria-button text-button action-text-button forwardToStep3">
                    詳細設定
                </div>
            </div>
        </div>
    </div>
    <table id="templateTable" class="display-none">
        <tbody>
        <tr>
            <td>
                <?= $this->AspitFood->text('itemOrder', 4, ['class' => 'numeric-4 itemOrder', 'disabled' => true]); ?>
            </td>
            <td>
                <span class="itemName"></span>
            </td>
            <td>
                <div id="" class="reset-criteria-button text-button action-text-button cancelItem">
                    解除
                </div>
                <?= $this->AspitFood->hidden('hidAddFlg', ['class' => 'hidAddFlg', 'val' => '1']); ?>
                <?= $this->AspitFood->hidden('hidItemNameAdd', ['class' => 'hidItemNameAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidViewItemNameAdd', ['class' => 'hidViewItemNameAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidItemTypeAdd', ['class' => 'hidItemTypeAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidFixOutputTypeAdd', ['class' => 'hidFixOutputTypeAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidFormatTargetAdd', ['class' => 'hidFormatTargetAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidFractionDisplayKubunAdd', ['class' => 'hidFractionDisplayKubunAdd', 'val' => '']); ?>
            </td>
        </tr>
        </tbody>
    </table>
</div>
<?php /*TODO: ↑ここまで勤怠データダウンロードのコピペ */ ?>
<input type="hidden" id="resultCode_loadSelectingItem" value="<?= h($resultCode) ?>"/>
