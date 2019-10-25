<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed         $meisaiFormData
 * @var string        $resultCode
 * @var array         $uriageDataULHenkanKubunList
 * @var array         $mtFormat
 * @var array         $mUriageDataULPattern
 * @var array         $patternDetail
 * @var string        $flgKigyoSettingsNotExist
 */
?>
<?php if ($resultCode == CODE_SUCCESSFUL): ?>
    <div id="detailHeadMessage" class="notice-message">
        <?php if ($flgKigyoSettingsNotExist === "1"): ?>
            初期値は標準取込ファイルフォーマットです。内容を変更した後は「登録」ボタンを押下してください。<br/>
        <?php endif; ?>
        列番号が入っている項目が取込対象となります。
    </div>

    <?= $this->Form->create(NULL, ['id' => 'patternDetailForm', 'type' => 'post']); ?>
    <div class="flexbox-space-between detail-header-area">
        <div class="flexbox-flex-start">
            <div id="existFileHeader_settingArea">
                <?php /* ファイルヘッダ行ラジオボタン */ ?>
                <table class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label">ファイルヘッダ行</td>
                        <td class="cell-criteria-field">
                            <?= $this->AspitFood->radio('headerOutputOnOff', ["0" => "無し", "1" => "有り"], ['val' => $mUriageDataULPattern['ﾍｯﾀﾞ出力有無']]) ?>
                        </td>
                    </tr>
                </table>
            </div>
            <div id="fileFormatArea">
                <?php /* ファイル形式ラベル */ ?>
                <table class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label">ファイル形式</td>
                        <td class="cell-criteria-field">CSV(カンマ区切り)</td>
                    </tr>
                </table>
            </div>
            <div id="actionSortOrderNumberArea">
                <?php /* No順並び替えボタン */ ?>
                <div id="actionSortOrderNumber" class="request-action-button text-button">
                    No順並び替え
                </div>
            </div>
            <div id="actionSortOrderRowNumberArea">
                <?php /* 列番号順並び替えボタン */ ?>
                <div id="actionSortOrderRowNumber" class="request-action-button text-button">
                    列番号順並び替え
                </div>
            </div>
        </div>
        <div>
            <div>
                <?php /* 入力リセットボタン */ ?>
                <div class="action-reset-area">
                    <div id="actionResetUploadMain" class="action-reset-upload-main reset-criteria-button text-button">
                        <?= $this->AspitFood->resetIcon(); ?>入力リセット
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div>
        <?php /*  パターン詳細エリア(detail-table) */ ?>
        <?php if (COUNT($patternDetail) > 0): ?>
            <div id="detailArea">
                <div class="biko-label">
                    ※省略した項目は、0で登録されます
                </div>
                <div id="detailHeaderContainer">
                    <table id="detailHeader" class="detail-table">
                        <thead>
                        <tr>
                            <td class="col-number">No.</td>
                            <td class="col-torikomi-saki-item-name">取込先項目名</td>
                            <td class="col-header-item-name">ヘッダ項目名</td>
                            <td class="col-row-number">列番号</td>
                            <td class="col-henkan-kubun">変換区分</td>
                            <td class="col-format">フォーマット</td>
                            <td class="col-double-quotation-exist">ダブルコーテーション</td>
                            <td class="col-biko">備考</td>
                        </tr>
                        </thead>
                    </table>
                </div>
                <table id="detailTable" class="detail-table">
                    <thead>
                    <tr>
                        <td class="col-number">No.</td>
                        <td class="col-torikomi-saki-item-name">取込先項目名</td>
                        <td class="col-header-item-name">ヘッダ項目名</td>
                        <td class="col-row-number">列番号</td>
                        <td class="col-henkan-kubun">変換区分</td>
                        <td class="col-format">フォーマット</td>
                        <td class="col-double-quotation-exist">ダブルコーテーション</td>
                        <td class="col-biko">備考</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($patternDetail as $key => $row): ?>
                        <tr>
                            <td class="col-number">
                                <span><?= h($row['項目ID']) ?></span>
                                <?= $this->AspitFood->hidden("itemId_" . $key, ["value" => $row['項目ID']]) ?>
                            </td>
                            <td class="col-torikomi-saki-item-name">
                                <span><?= h($row['取込先項目名']) ?></span>
                                <?php if ($row['必須項目ﾌﾗｸﾞ'] === "1"): ?>
                                    <?= $this->AspitFood->requiredIcon() ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden("requiredFlg_" . $key, ["value" => $row['必須項目ﾌﾗｸﾞ']]) ?>
                            </td>
                            <td class="col-header-item-name">
                                <?= $this->AspitFood->text('headerItemName_' . $key, 50, ['class' => 'width-full', 'val' => $row['ﾍｯﾀﾞ項目名']]); ?>
                            </td>
                            <td class="col-row-number">
                                <?= $this->AspitFood->text('rowNumber_' . $key, 3, ['class' => 'width-full numeric-3', 'val' => ($row['列番号'] !== "9999" ? $row['列番号'] : '')]); ?>
                            </td>
                            <td class="col-henkan-kubun">
                                <?= $this->AspitFood->select('henkanKubun_' . $key, ["" => ""] + $uriageDataULHenkanKubunList, ["class" => "width-full", 'val' => $row['変換区分']]) ?>
                            </td>
                            <td class="col-format">
                                <?php /* フォーマット形式区分が 8：日付型の場合は、フォーマット選択リストを表示する */ ?>
                                <?php if ($row['ﾌｫｰﾏｯﾄ形式区分'] === "8"): ?>
                                    <?= $this->AspitFood->select('format_' . $key, $mtFormat, ['val' => $row['入力ﾌｫｰﾏｯﾄ']]) ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden("formatKubun_" . $key, ["value" => $row['ﾌｫｰﾏｯﾄ形式区分']]) ?>
                            </td>
                            <td class="col-double-quotation-exist">
                                <?= $this->AspitFood->radio('doubleQuotesExist_' . $key, ["0" => "無し", "1" => "有り"], ['val' => $row['ﾀﾞﾌﾞﾙｺｰﾃｰｼｮﾝ有無']]) ?>
                            </td>
                            <td class="col-biko">
                                <?= lfToBr(h($row['備考'])); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= $this->AspitFood->hidden('createDateTime', ['val' => $meisaiFormData['createDateTime']]); ?>
            <?= $this->AspitFood->hidden('detailCount', ['val' => count($patternDetail)]); ?>
            <?= $this->AspitFood->hidden('flgKigyoSettingsNotExist', ['val' => $flgKigyoSettingsNotExist]); ?>
            <?= $this->AspitFood->hidden('dataKind_patternDetailForm', ['val' => $meisaiFormData['dataKind']]); ?>
        <?php endif; ?>
    </div>
    <?= $this->Form->end(); ?>

    <div class="detail-footer-area">
        <div>
            <?php /* 入力リセットボタン */ ?>
            <div class="action-reset-area">
                <div id="actionResetUploadMain_under"
                     class="action-reset-upload-main reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>