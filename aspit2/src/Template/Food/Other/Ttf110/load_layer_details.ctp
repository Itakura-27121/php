<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「得意先特別条件承認・確認画面」の詳細レイヤ画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 25.5.19  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerDetails">
    <div class="flexbox-space-between">
        <div class="title-main">得意先特別条件履歴画面</div>
        <div>
            <div id="actionCloseLayer_loadLayerDetails" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDetails" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDetails" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDetails', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerDetails">
            <table id="criteriaTable_loadLayerDetails_header" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">申請No</td>
                    <td>
                        申請No
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">企業名</td>
                    <td>
                        企業名
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">得意先</td>
                    <td>
                        得意先
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">商品</td>
                    <td>
                        商品
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="cell-background-color">
                <div>
                    <label
                        class="background-color-blue"></label><span>：&nbsp;&nbsp; 上段に企業が設定した内容、下段に仕入先が設定した内容が表示されます</span>
                </div>
                <div>
                    <label class="background-color-red"></label><span>：&nbsp;&nbsp; 企業と仕入先で共通項目になります</span>
                </div>
            </div>
            <table id="criteriaTable_loadLayerDetails" class="detail-table">
                <thead>
                <tr>
                    <?php
                    //TODO: 画面内容が確定したら作成。
                    ?>
                    <td class="application-no" colspan="2">申請No</td>
                    <td class="regular-client-name" colspan="4">得意先名</td>
                    <td class="product-name" colspan="4">商品名</td>
                    <td class="kigyo-name">企業名</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($settingList->data as $key => $row): ?>
                    <tr>
                        <td class="application-no" colspan="2">
                        <span class="link-text" data-application-no="<?= h($row['申請No']); ?>" data-sub-no="<?= h($row['枝番']); ?>">
                            <?= $row['申請No'] ?>
                        </span>
                        </td>
                        <td class="regular-client-name" colspan="4">
                            <?= $row['得意先名'] ?>
                        </td>
                        <td class="product-name" colspan="4">
                            <?= $row['商品名'] ?>
                        </td>
                        <td class="kigyo-name">
                            <?= $row['企業名'] ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDetails" value="<?= h($resultCode) ?>"/>
