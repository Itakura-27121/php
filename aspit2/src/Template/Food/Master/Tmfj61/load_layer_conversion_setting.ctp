<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「変換表設定」の変換表設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerConversionSetting">
    <div class="flexbox-space-between">
        <div class="title-main">売上報告メール変換表設定(明細)</div>
        <div>
            <div id="actionCloseLayer_loadLayerConversionSetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerConversionSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerConversionSetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'convertDetailForm', 'type' => 'post']); ?>
        <div id="viewConvertDetail">
            <div class="flexbox-space-between">
                <div id="detailArea_loadLayerConvertDetail">
                    <table class="criteria-table convert-kubun">
                        <tr>
                            <td class="criteria-cell-label">変換区分</td>
                            <td>
                                <?php //if ($meisaiFormData['convertKubun'] === ''): ?>
                                <?= $this->AspitFood->text('newConvertKubun', 4, ['class' => 'width-full', 'value' => '']); ?>
                                <?php //else: ?>
                                <?php //endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">変換区分名</td>
                            <td>
                                <?= $this->AspitFood->text('convertKubunName', 30, ['class' => 'width-full', 'value' => '変換区分名ららら']); ?>
                            </td>
                        </tr>
                    </table>
                    <table id="detailTable_loadLayerConvertDetail" class="detail-table">
                        <thead>
                        <tr>
                            <td>ASPITコード</td>
                            <td>売上報告メール側コード・名称</td>
                            <td>削除</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php //foreach ($convertList as $key => $row): ?>
                        <tr>
                            <td>
                                <span>0</span>

                            </td>
                            <td>
                                <?= $this->AspitFood->text('convertSakiCode_', 30, ['class' => 'width-full', 'value' => '0']); ?>
                            </td>
                            <td>
                                <div id="deleteFlag_0"
                                     class="reset-criteria-button text-button delete-button delete-convert-kubun-sub">
                                    削除
                                </div>
                                <input type="hidden" class="key" value="">
                            </td>
                        </tr>
                        <?php //endforeach; ?>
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
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerConversionSetting" value="<?= h($resultCode) ?>"/>
