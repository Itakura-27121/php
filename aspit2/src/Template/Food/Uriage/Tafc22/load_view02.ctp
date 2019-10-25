<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $meisaiLayerHenkanHyoData
 * @var string        $meisaiLayerHenkanKubunName
 * @var string        $meisaiLayerHenkanKubun
 * @var string        $meisaiLayerHenkanKubunKey
 * @var string        $resultMessage
 *
 */
?>
<div id="henkanHyoView02Layer">
    <div class="flexbox-space-between">
        <div class="title-main">売上データアップロード変換表設定（明細）</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view02MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view02MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultMessage === ""): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->Form->create(NULL, ['id' => 'layerHenkanHyoForm', 'type' => 'post']); ?>
        <div id="view02HenkanHyoMeisai">
            <table class="criteria-table" id="view02selectHenkanKubun">
                <tr>
                    <td class="criteria-cell-label">
                        <label for="view02_protoCode">変換区分</label>
                    </td>
                    <td>
                        <label><?= h($meisaiLayerHenkanKubunName) ?></label>
                    </td>
                </tr>
            </table>
            <table>
                <tr>
                    <td id="view02MeisaiTdTable">
                        <table class="criteria-table" id="view02MeisaiTable">
                            <thead>
                            <tr>
                                <td class="criteria-cell-label table-cell-center">入力コード・名称</td>
                                <td class="criteria-cell-label table-cell-center">ASPITコード</td>
                                <?php if ($meisaiLayerHenkanKubun !== "99999"):/*自社店舗CDが登録されていない場合*/ ?>
                                    <td class="criteria-cell-label table-cell-center">削除</td>
                                <?php endif; ?>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($meisaiLayerHenkanHyoData as $key => $row): ?>
                                <tr>
                                    <td>
                                        <span><?= h($row['変換元CD']) ?> </span>
                                        <?= $this->AspitFood->hidden('henkanMotoCode_' . $key, ['val' => $row['変換元CD']]); ?>
                                    </td>
                                    <?php if ($meisaiLayerHenkanKubun === "99999"):/*自社店舗CDが登録されている場合*/ ?>
                                        <td>
                                            <span><?= h($row['変換先CD']) ?> </span>
                                            <?= $this->AspitFood->hidden('henkanSakiCode_' . $key, ['val' => $row['変換先CD']]); ?>
                                        </td>
                                    <?php else:/*自社店舗CDが登録されていない場合*/ ?>
                                        <td>
                                            <?= $this->AspitFood->text('henkanSakiCode_' . $key, 30, ['class' => 'width-full', 'val' => $row['変換先CD']]); ?>
                                        </td>
                                        <td>
                                            <?= $this->Form->checkbox('deleteCheckbox_' . $key, ["checked" => false]); ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            <?= $this->AspitFood->hidden('LayerSelectCount', ['val' => count($meisaiLayerHenkanHyoData)]); ?>
                            </tbody>
                        </table>
                    </td>
                    <td id="view02CodeTdTable">
                        <table id="view02CodeTable" class="criteria-table">
                            <thead>
                            <tr>
                                <td class="criteria-cell-label">ASPITコード補足</td>
                            </tr>
                            </thead>
                            <tr>
                                <td>
                                    ●天候<br>
                                    &nbsp; &nbsp; &nbsp; &nbsp;0:未入力 1:晴 2:曇 3:雨 4:雪 5:その他
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td>
                    </td>
                </tr>
            </table>
        </div>
        <?= $this->AspitFood->hidden('layerAddRowCount', ['val' => '0']); ?>
        <?= $this->AspitFood->hidden('layerHenkanKubun', ['val' => $meisaiLayerHenkanKubun]); ?>
        <?= $this->AspitFood->hidden('layerHenkanKubunKey', ['val' => $meisaiLayerHenkanKubunKey]); ?>
        <?= $this->Form->end(); ?>

        <?php /*行追加処理でclone()元になる空テーブル*/ ?>
        <table id="view02MeisaiSubTable" class="display-none">
            <tbody>
            <tr>
                <td>
                    <?= $this->AspitFood->text('', 30, ['class' => 'width-full henkan-moto-sub-code']); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('', 30, ['class' => 'width-full henkan-saki-sub-code']); ?>
                </td>
                <td>&nbsp;</td>
            </tr>
            </tbody>
        </table>
        <?php if ($meisaiLayerHenkanKubun !== "99999"):/*自社店舗CDが登録されていない場合*/ ?>
            <div class="layer-button-space">
                <div id="addRowLeftSpace">
                </div>
                <div id="actionAddRow" class="request-action-button text-button">
                    行追加
                </div>
                <div id="actionUpLoad" class="layer-meisai-insert-button command-important text-button">
                    保存
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultMessage_View02" value="<?= h($resultMessage) ?>"/>
