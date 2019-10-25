<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @var array         $convertList
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
?>
<div class="flexbox-space-between">
    <div class="title-main">勤怠データ変換表設定（明細）</div>
    <div>
        <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>
</div>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'convertDetailForm', 'type' => 'post']); ?>
<div id="viewConvertDetail">
    <div class="flexbox-space-between">
        <div id="detailArea_loadLayerConvertDetail">
            <table class="criteria-table convert-kubun">
                <tr>
                    <td class="criteria-cell-label">変換区分</td>
                    <td>
                        <?php if ($meisaiFormData['convertKubun'] === ''): ?>
                            <?= $this->AspitFood->text('newConvertKubun', 4, ['class' => 'width-full', 'value' => '']); ?>
                        <?php else: ?>
                            <span><?= h($meisaiFormData['convertKubun']) ?></span>
                            <?= $this->AspitFood->hidden('hidConvertKubun', ['val' => $meisaiFormData['convertKubun']]); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">変換区分名</td>
                    <td>
                        <?= $this->AspitFood->text('convertKubunName', 30, ['class' => 'width-full', 'value' => $meisaiFormData['convertKubunName']]); ?>
                    </td>
                </tr>
            </table>
            <table id="detailTable_loadLayerConvertDetail" class="detail-table">
                <thead>
                    <tr>
                        <td>ASPITコード</td>
                        <td>勤怠データ側コード・名称</td>
                        <td>削除</td>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($convertList as $key => $row): ?>
                        <tr>
                            <td>
                                <span><?= h($row['変換元CD']) ?></span>
                                <?= $this->AspitFood->hidden('convertMotoCode_' . $key, ['val' => $row['変換元CD']]); ?>
                            </td>
                            <td>
                                <?= $this->AspitFood->text('convertSakiCode_' . $key, 30, ['class' => 'width-full', 'value' => $row['変換先CD']]); ?>
                            </td>
                            <td>
                                <div id="deleteFlag_<?= h($key) ?>" class="reset-criteria-button text-button delete-button delete-convert-kubun-sub">
                                    削除
                                </div>
                                <input type="hidden" class="key" value="<?= h($key) ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="aspit-code-notes">
            <table class="detail-table">
                <thead>
                    <tr>
                        <td>ASPITｺｰﾄﾞ補足</td>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            ●従業員区分<br/>
                            　0:社員、1:パート、2:アルバイト<br/>
                            ●曜日区分<br/>
                            　0:日、1:月、2:火、3:水、4:木、5:金、6:土<br/>
                            ●祝日区分<br/>
                            　0:平日 1:祝日
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="add-row">
        <div id="addRowForConvertSub" class="reset-criteria-button text-button">
            行追加
        </div>
    </div>
    <div id="saveForConvertSub" class="request-action-button text-button">
        更新
    </div>
    <table id="templateTableForConvertSub" class="display-none">
        <tbody>
            <tr>
                <td>
                    <?= $this->AspitFood->text('convertSubAspitCode', 30, ['class' => 'convertSubAspitCode width-full', 'disabled' => true]); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('convertSubCode', 30, ['class' => 'convertSubCode width-full', 'disabled' => true]); ?>
                </td>
                <td>
                    <input type="hidden" class="key" value="">
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->hidden('resultCode_loadLayerConvertDetail', ['val' => h($resultCode)]); ?>

<div id="messageContainerForConvertSub" class="display-none">
    <div class="flexbox-center">
        <span id="messageTextForConvertSub" class="notice-message"></span>
    </div>
</div>
