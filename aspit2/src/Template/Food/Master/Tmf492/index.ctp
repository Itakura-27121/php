<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「ダウンロード出力項目設定」の初期表示画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $showTable_All
 * @var array         $showTable_Setting
 * @var array         $showTable_Default
 * @var array         $showTable_All_PerTenpo
 * @var array         $showTable_Setting_PerTenpo
 * @var bool          $isDisplayPerTenpoDownloadButton
 * @var bool          $isChoai
 * @var array         $settingList
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 23.5.25  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.12.25  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 中間
 */

$formatList = [0 => '', 1 => '""で括る', 2 => '"[]"で括る'];
/**
 * 出力フォーマットの値から画面表示ストリングを返す
 *
 * @param string $format 出力フォーマット
 * @return string 出力フォーマット（画面表示）
 */
$formatStringFunc = function (string $format) use ($formatList): string {
    if (array_key_exists($format, $formatList)) {
        return $formatList[$format];
    } else {
        return '';
    }
};
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandBackToIndex" class="text-button command-button">検索画面に戻る</li>
<?php if (!$isChoai): ?>
    <li id="commandInsertNewData" class="text-button command-button">新規登録</li>
    <li id="commandConfigureDisplayItem" class="text-button command-button">表示項目<br>設定</li>
<?php endif; ?>
<li id="commandConfigureDownloadOutputItem" class="text-button command-button">ﾀﾞｳﾝﾛｰﾄﾞ<br>出力項目<br>設定</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdate" class="text-button command-button command-important">更新</li>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->

<div class="criteria-none-tab">
    <div class="criteria-group-header">
        DL出力項目設定
    </div>
    <div class="criteria-group-content">
        <?php if ($isChoai): ?>
            <table id="fileKbnTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label table-cell-center">ファイル区分</td>
                    <td>
                        店舗毎単価
                        <?= $this->AspitFood->hidden('fileKbn', ['val' => 2]); ?>
                    </td>
                </tr>
            </table>
        <?php elseif ($isDisplayPerTenpoDownloadButton): ?>
            <table id="fileKbnTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label table-cell-center">ファイル区分</td>
                    <td>
                        <?= $this->AspitFood->radio('fileKbn', [1 => '食材', 2 => '店舗毎単価'], ['val' => 1]); ?>
                    </td>
                </tr>
            </table>
        <?php endif; ?>
        <div class="item-area">
            <?php /* 項目追加元の領域（左側） */ ?>
            <div class="criteria-group-content">
                <div class="criteria-table-header">
                    <div id="addAll" class="text-button input-button normal-color-button">全て追加</div>
                </div>
                <table id="defaultSetTable" class="criteria-table">
                    <thead>
                    <tr>
                        <td class="criteria-cell-label table-cell-center">No</td>
                        <td class="criteria-cell-label table-cell-center">項目名</td>
                        <td class="criteria-cell-label table-cell-center">
                            <label class="description">
                                選択必須<br/>項目
                                <input type="hidden" class="id" value="description_required">
                            </label>
                        </td>
                        <td class="criteria-cell-label table-cell-center">選択</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($showTable_All as $key => $value): ?>
                        <tr class="default-row-<?= h($key); ?>">
                            <td class="table-cell-right">
                                <?= h($key + 1); ?>
                                <?= $this->AspitFood->hidden('backup_' . $key,
                                    ['class' => 'colId', 'val' => $value['項目ID']]); ?>
                                <?= $this->AspitFood->hidden('colName_' . $key,
                                    ['class' => 'column-name', 'val' => $value['表示項目名']]); ?>
                                <?= $this->AspitFood->hidden('formatDefault_' . $key,
                                    ['class' => 'format-default', 'val' => $value['出力ﾌｫｰﾏｯﾄ']]); ?>
                                <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                            </td>
                            <td class="table-cell-left"><?= h($value['表示項目名']); ?></td>
                            <td class="table-cell-center cell-required"><?= $value['選択必須項目区分'] === '1' ? '●' : ''; ?></td>
                            <td class="table-cell-center">
                                <?php if ($value['選択必須項目区分'] !== '1'): ?>
                                    <div
                                        class="add-button text-button add_remove-button normal-color-button <?= ($value['設定有無']) ? 'display-none' : ''; ?>">
                                        追加
                                    </div>
                                    <label class="<?= !$value['設定有無'] ? 'display-none' : ''; ?>">済</label>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($isDisplayPerTenpoDownloadButton or $isChoai): /* 店舗毎単価テーブル */ ?>
                    <table id="defaultSetTablePerTenpo" class="criteria-table">
                        <thead>
                        <tr>
                            <td class="criteria-cell-label table-cell-center">No</td>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">
                                <label class="description">
                                    選択必須<br/>項目
                                    <input type="hidden" class="id" value="description_required">
                                </label>
                            </td>
                            <td class="criteria-cell-label table-cell-center">選択</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($showTable_All_PerTenpo as $key => $value): ?>
                            <tr class="default-row-<?= h($key); ?>">
                                <td class="table-cell-right">
                                    <?= h($key + 1); ?>
                                    <?= $this->AspitFood->hidden('backup_' . $key,
                                        ['class' => 'colId', 'val' => $value['項目ID']]); ?>
                                    <?= $this->AspitFood->hidden('colName_' . $key,
                                        ['class' => 'column-name', 'val' => $value['表示項目名']]); ?>
                                    <?= $this->AspitFood->hidden('formatDefault_' . $key,
                                        ['class' => 'format-default', 'val' => $value['出力ﾌｫｰﾏｯﾄ']]); ?>
                                    <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                                </td>
                                <td class="table-cell-left"><?= h($value['表示項目名']); ?></td>
                                <td class="table-cell-center cell-required"><?= $value['選択必須項目区分'] === '1' ? '●' : ''; ?></td>
                                <td class="table-cell-center">
                                    <?php if ($value['選択必須項目区分'] !== '1'): ?>
                                        <div
                                            class="add-button text-button add_remove-button normal-color-button <?= ($value['設定有無']) ? 'display-none' : ''; ?>">
                                            追加
                                        </div>
                                        <label class="<?= !$value['設定有無'] ? 'display-none' : ''; ?>">済</label>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                <div class="criteria-table-header">
                    <div id="addAll_bottom" class="text-button input-button normal-color-button">全て追加</div>
                </div>
            </div>
        </div>
        <div class="item-area">
            <?php /* 項目追加先の領域（右側） */ ?>
            <div class="criteria-group-content display-none" id="settingArea">
                <div class="criteria-table-header between show-view">
                    <div id="startSetting" class="text-button input-button base-color-button">出力項目設定を行う</div>
                    <div id="setting_caption">※ASPITでの標準項目です。</div>
                </div>
                <div class="criteria-table-header between edit-view">
                    <div id="resetSetting" class="text-button input-button base-color-button">標準表示項目に戻す</div>
                    <div id="removeAll" class="text-button input-button normal-color-button">全て解除</div>
                </div>
                <?= $this->AspitFood->formCreate(NULL, ['id' => 'updateForm', 'type' => 'post']); ?>
                <table id="settingTable" class="criteria-table">
                    <thead>
                    <tr>
                        <td class="criteria-cell-label table-cell-center">項目順</td>
                        <td class="criteria-cell-label table-cell-center">項目名</td>
                        <td class="criteria-cell-label table-cell-center">
                            <label class="description">
                                出力フォーマット
                                <input type="hidden" class="id" value="description_fixedRow">
                            </label>
                        </td>
                        <td class="criteria-cell-label table-cell-center">選択</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($showTable_Setting as $key => $value): ?>
                        <tr class="show-row-<?= h($key); ?> show-view">
                            <td class="table-cell-right">
                                <?= h($value['表示順']); ?>
                                <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                            </td>
                            <td class="table-cell-left"><?= h($value['表示項目名']); ?></td>
                            <td class="table-cell-center"><?= h($formatStringFunc($value['出力ﾌｫｰﾏｯﾄ'])); ?></td>
                            <td></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php
                    $maxKey = 0;
                    ?>
                    <?php foreach ($showTable_Setting as $key => $value): ?>
                        <tr class="edit-row-<?= h($key); ?> edit-view">
                            <td class="table-cell-center">
                                <?= $this->AspitFood->text('seq_' . $key, 4,
                                    ['class' => 'seq numeric-4', 'val' => $value['表示順'] * 10]); ?>
                                <?= $this->AspitFood->hidden('id_' . $key,
                                    ['class' => 'colId', 'val' => $value['項目ID']]); ?>
                                <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                            </td>
                            <td class="table-cell-left">
                                <?= h($value['表示項目名']); ?>
                            </td>
                            <td class="table-cell-center">
                                <?= $this->AspitFood->select('format_' . $key, $formatList,
                                    ['class' => 'format', 'val' => $value['出力ﾌｫｰﾏｯﾄ']]); ?>
                            </td>
                            <td class="table-cell-center">
                                <?php if ($value['選択必須項目区分'] === '1'): ?>
                                    必須
                                <?php else: ?>
                                    <div class="button-<?= h($key); ?> remove-button text-button add_remove-button normal-color-button">
                                        解除
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php
                        $maxKey = $key;
                        ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?= $this->AspitFood->hidden('maxKey', ['val' => $maxKey]); ?>
                <?= $this->AspitFood->hidden('isEdited', ['val' => $settingList['項目設定']]); ?>
                <?= $this->AspitFood->hidden('mode', ['val' => 'download']); ?>
                <?= $this->AspitFood->formEnd(); ?>
                <?php if ($isDisplayPerTenpoDownloadButton or $isChoai): /* 店舗毎単価テーブル */ ?>
                    <?= $this->AspitFood->formCreate(NULL, ['id' => 'updateFormPerTenpo', 'type' => 'post']); ?>
                    <table id="settingTablePerTenpo" class="criteria-table">
                        <thead>
                        <tr>
                            <td class="criteria-cell-label table-cell-center">項目順</td>
                            <td class="criteria-cell-label table-cell-center">項目名</td>
                            <td class="criteria-cell-label table-cell-center">
                                <label class="description">
                                    出力フォーマット
                                    <input type="hidden" class="id" value="description_fixedRow">
                                </label>
                            </td>
                            <td class="criteria-cell-label table-cell-center">選択</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($showTable_Setting_PerTenpo as $key => $value): ?>
                            <tr class="show-row-<?= h($key); ?> show-view">
                                <td class="table-cell-right">
                                    <?= h($value['表示順']); ?>
                                    <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                                </td>
                                <td class="table-cell-left"><?= h($value['表示項目名']); ?></td>
                                <td class="table-cell-center"><?= h($formatStringFunc($value['出力ﾌｫｰﾏｯﾄ'])); ?></td>
                                <td></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php
                        $maxKey = 0;
                        ?>
                        <?php foreach ($showTable_Setting_PerTenpo as $key => $value): ?>
                            <tr class="edit-row-<?= h($key); ?> edit-view">
                                <td class="table-cell-center">
                                    <?= $this->AspitFood->text('seq_' . $key, 4,
                                        ['class' => 'seq numeric-4', 'val' => $value['表示順'] * 10]); ?>
                                    <?= $this->AspitFood->hidden('id_' . $key,
                                        ['class' => 'colId', 'val' => $value['項目ID']]); ?>
                                    <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                                </td>
                                <td class="table-cell-left">
                                    <?= h($value['表示項目名']); ?>
                                </td>
                                <td class="table-cell-center">
                                    <?= $this->AspitFood->select('format_' . $key, $formatList,
                                        ['class' => 'format', 'val' => $value['出力ﾌｫｰﾏｯﾄ']]); ?>
                                </td>
                                <td class="table-cell-center">
                                    <?php if ($value['選択必須項目区分'] === '1'): ?>
                                        必須
                                    <?php else: ?>
                                        <div class="button-<?= h($key); ?> remove-button text-button add_remove-button normal-color-button">
                                            解除
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php
                            $maxKey = $key;
                            ?>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?= $this->AspitFood->hidden('maxKeyPerTenpo', ['val' => $maxKey]); ?>
                    <?= $this->AspitFood->hidden('isEditedPerTenpo', ['val' => $settingList['項目設定']]); ?>
                    <?= $this->AspitFood->hidden('mode', ['val' => 'perTenpoDl']); ?>
                    <?= $this->AspitFood->formEnd(); ?>
                <?php endif; ?>
                <div class="criteria-table-header left edit-view">
                    <div id="removeAll_bottom" class="text-button input-button normal-color-button">全て解除</div>
                </div>
            </div>
        </div>
    </div>

    <div class="display-none">
        <?php /* 「標準表示項目に戻す」用の非表示のバックアップ（左側） */ ?>
        <table id="defaultSetTableBackup" class="criteria-table">
            <thead>
            <tr>
                <td class="criteria-cell-label table-cell-center">No</td>
                <td class="criteria-cell-label table-cell-center">項目名</td>
                <td class="criteria-cell-label table-cell-center">
                    <label class="description">
                        選択必須<br/>項目
                        <input type="hidden" class="id" value="description_required">
                    </label>
                </td>
                <td class="criteria-cell-label table-cell-center">選択</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($showTable_All as $key => $value): ?>
                <tr class="default-row-<?= h($key); ?>">
                    <td class="table-cell-right">
                        <?= h($key + 1); ?>
                        <?= $this->AspitFood->hidden('backup_' . $key,
                            ['class' => 'colId', 'val' => $value['項目ID']]); ?>
                        <?= $this->AspitFood->hidden('colName_' . $key,
                            ['class' => 'column-name', 'val' => $value['表示項目名']]); ?>
                        <?= $this->AspitFood->hidden('formatDefault_' . $key,
                            ['class' => 'format-default', 'val' => $value['出力ﾌｫｰﾏｯﾄ']]); ?>
                        <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                    </td>
                    <td class="table-cell-left"><?= h($value['表示項目名']); ?></td>
                    <td class="table-cell-center cell-required"><?= $value['選択必須項目区分'] === '1' ? '●' : ''; ?></td>
                    <td class="table-cell-center">
                        <?php if ($value['選択必須項目区分'] !== '1'): ?>
                            <div class="add-button text-button add_remove-button normal-color-button <?= ($value['標準有無']) ? 'display-none' : ''; ?>">
                                追加
                            </div>
                            <label class="<?= !$value['標準有無'] ? 'display-none' : ''; ?>">済</label>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php /* 「追加」用の非表示のバックアップ（右側） */ ?>
        <table id="copyBaseTable" class="criteria-table">
            <tbody>
            <tr class="edit-view">
                <td class="table-cell-center">
                    <?= $this->AspitFood->text('seq_', 4,
                        ['class' => 'seq numeric-4', 'val' => 0]); ?>
                    <?= $this->AspitFood->hidden('id_',
                        ['class' => 'colId', 'val' => '']); ?>
                    <input type="hidden" class="rowNum" value="0">
                </td>
                <td class="table-cell-left">
                </td>
                <td class="table-cell-center">
                    <?= $this->AspitFood->select('format_', $formatList, ['class' => 'format', 'val' => 0]); ?>
                </td>
                <td class="table-cell-center">
                    <div class="remove-button text-button add_remove-button normal-color-button">
                        解除
                    </div>
                </td>
            </tr>
            </tbody>
        </table>
        <?php /* 「標準表示項目に戻す」用の非表示のバックアップ（右側） */ ?>
        <table id="settingTableBackup" class="criteria-table">
            <thead>
            <tr>
                <td class="criteria-cell-label table-cell-center">項目順</td>
                <td class="criteria-cell-label table-cell-center">項目名</td>
                <td class="criteria-cell-label table-cell-center">
                    <label class="description">
                        出力フォーマット
                        <input type="hidden" class="id" value="description_fixedRow">
                    </label>
                </td>
                <td class="criteria-cell-label table-cell-center">選択</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($showTable_Default as $key => $value): ?>
                <tr class="show-row-<?= h($key); ?> show-view">
                    <td class="table-cell-right">
                        <?= h($value['表示順']); ?>
                        <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                    </td>
                    <td class="table-cell-left"><?= h($value['表示項目名']); ?></td>
                    <td class="table-cell-center"><?= h($formatStringFunc($value['出力ﾌｫｰﾏｯﾄ'])); ?></td>
                    <td></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($showTable_Default as $key => $value): ?>
                <tr class="edit-row-<?= h($key); ?> edit-view">
                    <td class="table-cell-center">
                        <?= $this->AspitFood->text('seq_' . $key, 4,
                            ['class' => 'seq numeric-4', 'val' => $value['表示順'] * 10]); ?>
                        <?= $this->AspitFood->hidden('id_' . $key,
                            ['class' => 'colId', 'val' => $value['項目ID']]); ?>
                        <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                    </td>
                    <td class="table-cell-left">
                        <?= h($value['表示項目名']); ?>
                    </td>
                    <td class="table-cell-center">
                        <?= $this->AspitFood->select('format_' . $key, $formatList, ['val' => $value['出力ﾌｫｰﾏｯﾄ']]); ?>
                    </td>
                    <td class="table-cell-center">
                        <?php if ($value['選択必須項目区分'] === '1'): ?>
                            必須
                        <?php else: ?>
                            <div class="button-<?= h($key); ?> remove-button text-button add_remove-button normal-color-button">
                                解除
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($isDisplayPerTenpoDownloadButton or $isChoai): /* 店舗毎単価テーブル */ ?>
            <?php /* 「標準表示項目に戻す」用の非表示のバックアップ（左側） */ ?>
            <table id="defaultSetTablePerTenpoBackup" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label table-cell-center">No</td>
                    <td class="criteria-cell-label table-cell-center">項目名</td>
                    <td class="criteria-cell-label table-cell-center">
                        <label class="description">
                            選択必須<br/>項目
                            <input type="hidden" class="id" value="description_required">
                        </label>
                    </td>
                    <td class="criteria-cell-label table-cell-center">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($showTable_All_PerTenpo as $key => $value): ?>
                    <tr class="default-row-<?= h($key); ?>">
                        <td class="table-cell-right">
                            <?= h($key + 1); ?>
                            <?= $this->AspitFood->hidden('backup_' . $key,
                                ['class' => 'colId', 'val' => $value['項目ID']]); ?>
                            <?= $this->AspitFood->hidden('colName_' . $key,
                                ['class' => 'column-name', 'val' => $value['表示項目名']]); ?>
                            <?= $this->AspitFood->hidden('formatDefault_' . $key,
                                ['class' => 'format-default', 'val' => $value['出力ﾌｫｰﾏｯﾄ']]); ?>
                            <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                        </td>
                        <td class="table-cell-left"><?= h($value['表示項目名']); ?></td>
                        <td class="table-cell-center cell-required"><?= $value['選択必須項目区分'] === '1' ? '●' : ''; ?></td>
                        <td class="table-cell-center">
                            <?php if ($value['選択必須項目区分'] !== '1'): ?>
                                <div
                                    class="add-button text-button add_remove-button normal-color-button <?= ($value['標準有無']) ? 'display-none' : ''; ?>">
                                    追加
                                </div>
                                <label class="<?= !$value['標準有無'] ? 'display-none' : ''; ?>">済</label>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php /* 「追加」用の非表示のバックアップ（右側） */ ?>
            <table id="copyBaseTablePerTenpo" class="criteria-table">
                <tbody>
                <tr class="edit-view">
                    <td class="table-cell-center">
                        <?= $this->AspitFood->text('seq_', 4,
                            ['class' => 'seq numeric-4', 'val' => 0]); ?>
                        <?= $this->AspitFood->hidden('id_',
                            ['class' => 'colId', 'val' => '']); ?>
                        <input type="hidden" class="rowNum" value="0">
                    </td>
                    <td class="table-cell-left">
                    </td>
                    <td class="table-cell-center">
                        <?= $this->AspitFood->select('format_', $formatList, ['class' => 'format', 'val' => 0]); ?>
                    </td>
                    <td class="table-cell-center">
                        <div class="remove-button text-button add_remove-button normal-color-button">
                            解除
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>
            <?php /* 「標準表示項目に戻す」用の非表示のバックアップ（右側） */ ?>
            <table id="settingTablePerTenpoBackup" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label table-cell-center">項目順</td>
                    <td class="criteria-cell-label table-cell-center">項目名</td>
                    <td class="criteria-cell-label table-cell-center">
                        <label class="description">
                            出力フォーマット
                            <input type="hidden" class="id" value="description_fixedRow">
                        </label>
                    </td>
                    <td class="criteria-cell-label table-cell-center">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($showTable_All_PerTenpo as $key => $value): ?>
                    <tr class="show-row-<?= h($key); ?> show-view">
                        <td class="table-cell-right">
                            <?= h($value['表示順']); ?>
                            <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                        </td>
                        <td class="table-cell-left"><?= h($value['表示項目名']); ?></td>
                        <td class="table-cell-center"><?= h($formatStringFunc($value['出力ﾌｫｰﾏｯﾄ'])); ?></td>
                        <td></td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($showTable_All_PerTenpo as $key => $value): ?>
                    <tr class="edit-row-<?= h($key); ?> edit-view">
                        <td class="table-cell-center">
                            <?= $this->AspitFood->text('seq_' . $key, 4,
                                ['class' => 'seq numeric-4', 'val' => $value['表示順'] * 10]); ?>
                            <?= $this->AspitFood->hidden('id_' . $key,
                                ['class' => 'colId', 'val' => $value['項目ID']]); ?>
                            <input type="hidden" class="rowNum" value="<?= h($key); ?>">
                        </td>
                        <td class="table-cell-left">
                            <?= h($value['表示項目名']); ?>
                        </td>
                        <td class="table-cell-center">
                            <?= $this->AspitFood->select('format_' . $key, $formatList, ['val' => $value['出力ﾌｫｰﾏｯﾄ']]); ?>
                        </td>
                        <td class="table-cell-center">
                            <?php if ($value['選択必須項目区分'] === '1'): ?>
                                必須
                            <?php else: ?>
                                <div class="button-<?= h($key); ?> remove-button text-button add_remove-button normal-color-button">
                                    解除
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_required">
    <div class="flexbox-space-between">
        <div class="title-main">「選択必須項目」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ●の項目は選択必須項目となります。
    </div>
</div>
<div class="layer-description" id="description_fixedRow">
    <div class="flexbox-space-between">
        <div class="title-main">「出力フォーマット」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        CSVファイルとしてダウンロードする際の出力フォーマットを選択してください。
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmf210Form', 'type' => 'post', 'target' => 'windowTmf210', 'url' => $this->Url->build(['controller' => 'tmf210', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="shoriMode" value="10">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'toTmf490Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tmf490', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'toTmf491Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tmf491', 'prefix' => 'food/master', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'toTmf492Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tmf492', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?= $this->AspitFood->formEnd(); ?>
