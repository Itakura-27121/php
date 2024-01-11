<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」の非公開商品制御のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array[]       $selectFormData
 * @var array[]       $privateShohinListData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>
<div id="detailArea_loadMeisai" class="gridLayout">
    <div>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'privateSearchForm', 'type' => 'post']); ?>
        <div class="criteria-group-header">商品情報絞込</div>
        <div class="border-box">
            <table id="narrowTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">商品絞込み</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="bg_color_2">メーカーコード</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('makerCodeFrom', 10, ['class' => 'input-short']); ?>
                        ～
                        <?= $this->AspitFood->text('makerCodeTo', 10, ['class' => 'input-short']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_color_2">メーカープライベートコード</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('makerPrivateCodeFrom', 13, ['class' => 'input-short']); ?>
                        ～
                        <?= $this->AspitFood->text('makerPrivateCodeTo', 13, ['class' => 'input-short']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_color_2">共通商品コード</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('commonShohinCodeFrom', 13, ['class' => 'input-short']); ?>
                        ～
                        <?= $this->AspitFood->text('commonShohinCodeTo', 13, ['class' => 'input-short']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_color_2">メーカー名</td>
                </tr>
                <tr>
                    <td>＊<?= $this->AspitFood->text('makerName', 50, ['class' => 'input-search-text']); ?>＊</td>
                </tr>
                <tr>
                    <td class="bg_color_2">商品名</td>
                </tr>
                <tr>
                    <td>＊<?= $this->AspitFood->text('shohinName', 100, ['class' => 'input-search-text']); ?>＊</td>
                </tr>
                <tr>
                    <td class="bg_color_2">企業食材コード</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('kigyoShokuzaiCodeFrom', 13, ['class' => 'input-short']); ?>
                        ～
                        <?= $this->AspitFood->text('kigyoShokuzaiCodeTo', 13, ['class' => 'input-short']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_color_2">企業食材名称</td>
                </tr>
                <tr>
                    <td>＊<?= $this->AspitFood->text('kigyoShokuzaiName', 50, ['class' => 'input-search-text']); ?>＊</td>
                </tr>
                <tr>
                    <td id="comSearch" class="bg_skin criteria-cell-label-search">
                        <label>仕入先<?= $this->AspitFood->loupeIcon(); ?></label>
                    </td>
                </tr>
                <tr>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->select("shiiresaki", [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_color_2">PB/NB</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->radio('pb_nbCode', ['0' => '全商品', '2' => 'PB商品', '1' => 'NB商品'], ['value' => '0']) ?>
                        <div id="narrowButtonArea" class="flexbox-center">
                            <div id="actionPrivateSearch" class="reset-criteria-button text-button">
                                検索
                            </div>
                            <div class="reset-criteria-button text-button">
                                リセット
                            </div>
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    </div>

    <div id="privateResultContainer"></div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'setForm', 'type' => 'post']); ?>
    <div id="privateSetContainer">
        <div class="criteria-group-header">非公開商品一覧</div>
        <div class="border-box">
            <div class="right-block">
                <div id="releaseAll_top" class="text-button input-button normal-color-button">全て解除</div>
            </div>
            <table id="setTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">商品名称</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($privateShohinListData as $key => $row): ?>
                    <tr>
                        <td class="itemName"><?= h($row['商品名']) ?></td>
                        <td class="center select">
                            <div class="text-button select-button normal-color-button"
                                 data-release="<?= h($row['業者CD']) . '_' . h($row['メーカーコード']) . '_' . h($row['メーカープライベートコード']) . '_' . h($row['共通商品コード']) ?>">
                                解除
                            </div>
                            <?= $this->AspitFood->hidden('shohinInfoGyoshaCode[]', ["value" => $row['業者CD']]); ?>
                            <?= $this->AspitFood->hidden('makerCode[]', ["value" => $row['メーカーコード']]); ?>
                            <?= $this->AspitFood->hidden('makerPrivateCode[]', ["value" => $row['メーカープライベートコード']]); ?>
                            <?= $this->AspitFood->hidden('commonShohinCode[]', ["value" => $row['共通商品コード']]); ?>
                            <?= $this->AspitFood->hidden('kigyoEntryFlag[]', ["value" => $row['企業登録ﾌﾗｸﾞ']]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="right-block">
                <div id="releaseAll_bottom" class="text-button input-button normal-color-button">全て解除</div>
            </div>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
</div>

<input type="hidden" id="resultCode_loadMeisaiPrivate" value="<?= h($resultCode) ?>"/>

