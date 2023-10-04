<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」の非公開商品制御のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array[]       $selectFormData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<div id="detailArea_loadMeisai" class="gridLayout">
    <div>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'selectForm', 'type' => 'post']); ?>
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
                    <td class="bg_skin">メーカーコード</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('makerCodeFrom', 13, ['class' => 'input-short']); ?>
                        ～
                        <?= $this->AspitFood->text('makerCodeTo', 13, ['class' => 'input-short']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_skin">メーカープライベートコード</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('makerPrivateCodeFrom', 13, ['class' => 'input-short']); ?>
                        ～
                        <?= $this->AspitFood->text('makerPrivateCodeTo', 13, ['class' => 'input-short']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_skin">共通商品コード</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('commonShohinCodeFrom', 13, ['class' => 'input-short']); ?>
                        ～
                        <?= $this->AspitFood->text('commonShohinCodeTo', 13, ['class' => 'input-short']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_skin">メーカー名</td>
                </tr>
                <tr>
                    <td>＊<?= $this->AspitFood->text('textShohinName', 80, ['class' => 'input-search-text']); ?>＊</td>
                </tr>
                <tr>
                    <td class="bg_skin">商品名</td>
                </tr>
                <tr>
                    <td>＊<?= $this->AspitFood->text('textShohinName', 80, ['class' => 'input-search-text']); ?>＊</td>
                </tr>
                <tr>
                    <td class="bg_skin">企業食材コード</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('kigyoShokuzaiCodeFrom', 13, ['class' => 'input-short']); ?>
                        ～
                        <?= $this->AspitFood->text('kigyoShokuzaiCodeTo', 13, ['class' => 'input-short']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_skin">企業食材名称</td>
                </tr>
                <tr>
                    <td>＊<?= $this->AspitFood->text('textShohinName', 20, ['class' => 'input-search-text']); ?>＊</td>
                </tr>
                <tr>
                    <td id="testSearch" class="bg_skin criteria-cell-label-search">
                        <label>仕入先<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList("shiiresaki"); ?>
                    </td>
                </tr>
                <tr>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->select("shiiresaki", [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="bg_skin">PB/NB</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->radio('pb_nb', ['0' => '全商品', '1' => 'PB商品', '2' => 'NB商品'], ['val' => $selectFormData['notShonin']]) ?>
                        <div id="narrowButtonArea" class="flexbox-center">
                            <div class="reset-criteria-button text-button">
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

    <div>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
        <div class="criteria-group-header">商品選択</div>
        <div class="border-box">
            <div id="addAll_top" class="text-button input-button normal-color-button">全て選択</div>
            <div id="paginationArea_loadMeisaiPrivate" class="flexbox-space-between">
                <?= $this->AspitPaginator->createMini($pagingData, 'loadMeisaiPrivate_'); ?>
            </div>
            <table id="selectTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">商品名称</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>aa</td>
                    <td class="center select">済</td>
                </tr>
                <tr>
                    <td>aaa</td>
                    <td class="center select">
                        <div class="text-button select-button normal-color-button">追加</div>
                    </td>
                </tr>
                </tbody>
            </table>
            <div id="addAll_bottom" class="text-button input-button normal-color-button">全て選択</div>
        </div>
        <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
        <?= $this->AspitFood->formEnd(); ?>
    </div>

    <div>
        <div class="criteria-group-header">非公開商品一覧</div>
        <div class="border-box">
            <div id="releaseAll_top" class="text-button input-button normal-color-button">全て解除</div>
            <table id="selectTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">商品名称</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>aa</td>
                    <td class="center select">済</td>
                </tr>
                <tr>
                    <td>aaa</td>
                    <td class="center">
                        <div class="text-button select-button normal-color-button select">追加</div>
                    </td>
                </tr>
                </tbody>
            </table>
            <div id="releaseAll_bottom" class="text-button input-button normal-color-button">全て解除</div>
        </div>
    </div>
</div>
<input type="hidden" id="resultCode_loadMeisaiPrivate" value="<?= h($resultCode) ?>"/>

