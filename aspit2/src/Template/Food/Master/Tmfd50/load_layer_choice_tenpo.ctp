<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「FC管理マスタ」の店舗一覧レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $pagingData
 *
 * @version  Rev 24.1.22  V2A9-862 FC請求の適格請求書対応（２次）（s-1264） 新規作成 by 阿部
 */
?>

<div id="layerContainer_loadLayerChoiceTenpo">
    <div class="flexbox-space-between">
        <div class="title-main">店舗一覧</div>
        <div class="layer-closer-2 layer-close-button text-button">
            閉じる
        </div>
    </div>
    <!--TODO この判定-->
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerChoiceTenpo', 'type' => 'post']); ?>

        <div id="paginationArea_loadMeisai" class="flexbox-space-between">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
        </div>
        <div id="detailArea_loadLayerChoiceTenpo">
            <table id="criteriaTable_loadLayerChoiceTenpo" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label table-cell-center">店舗コード</td>
                    <td class="criteria-cell-label table-cell-center">店舗名称</td>
                    <td class="criteria-cell-label table-cell-center">設定</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <tr>
                        <!-- TODO リンクでの遷移部分未実装-->
                        <td class="td-code">
                        <span class="link-text"
                              data-tenpo-code="<?= $row['店舗CD'] ?>"
                              data-tenpo-name="<?= $row['店舗名称'] ?>">
                            <?= h($row['店舗CD']); ?>
                        </span>
                        </td>
                        <td class="td-name">

                        <span class="link-text"
                              data-tenpo-code="<?= $row['店舗CD'] ?>"
                              data-tenpo-name="<?= $row['店舗名称'] ?>">
                            <?= h($row['店舗名称']); ?>
                        </span>
                        </td>
                        <!-- TODO 「設定」項目取得部分未実装-->
                        <td class="td-setting"><?= h($row['設定']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerChoiceTenpo" value="<?= h($resultCode) ?>"/>
