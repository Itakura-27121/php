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
                    <span class="background-color-blue"></span>：&nbsp;&nbsp; 上段に企業が設定した内容、下段に仕入先が設定した内容が表示されます
                </div>
                <div>
                    <span class="background-color-red"></span>：&nbsp;&nbsp; 企業と仕入先で内容が異なる場合、背景色が変わります
                </div>
            </div>
            <table id="criteriaTable_loadLayerDetails" class="detail-table">
                <thead>
                <tr>
                    <?php
                    //TODO: 画面内容が確定したら作成。
                    ?>
                    <td class="application-no" colspan="2">申請No</td>
                    <td class="irisu" rowspan="2">入数</td>
                    <td class="normal-net" rowspan="2">通常NET</td>
                    <td class="condition-amount" rowspan="2">条件額</td>
                    <td class="final-net" rowspan="2">最終NET</td>
                    <td class="continuation-distinction">継続区分</td>
                    <td class="begin-date" rowspan="2">開始日</td>
                    <td class="end-date" rowspan="2">終了日</td>
                    <td class="comment" rowspan="2">コメント</td>
                    <td class="representative" rowspan="2">担当者</td>
                </tr>
                <tr>
                    <td class="status">状態</td>
                    <td class="update-date">更新日時</td>
                    <td class="period-months">期間(月)</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($settingList->data as $key => $row): ?>
                    <?php $rowGroupClass = ($key % 2 === 0) ? 'row-group-even' : 'row-group-odd'; ?>
                    <tr class="<?= $rowGroupClass ?>">
                        <td class="application-no" colspan="2">
                            123456789-1
                            <?= h($row['申請No'] . ($row['枝番'] === '0' ? '' : '-' . $row['枝番'])) ?>
                        </td>
                        <td class="irisu" rowspan="2">
                            123456.123
                            <?= $row['入数'] ?>
                        </td>
                        <td class="normal-net difference-item"><?php //TODO:difference-itemは例。JS値を見比べてでつける？controllerで渡しておく？ ?>
                            123456.123
                            <?= $row['通常NET'] ?>
                        </td>
                        <td class="condition-amount">
                            123456.123
                            <?= $row['条件額'] ?>
                        </td>
                        <td class="final-net">
                            123456.123
                            <?= $row['最終NET'] ?>
                        </td>
                        <td class="continuation-distinction">

                            <?= h($row['継続区分'] === '0' ? 'スポット' : '自動継続') ?>
                        </td>
                        <td class="begin-date">
                            2025年10月10日
                            <?= $row['開始日'] ?>
                        </td>
                        <td class="end-date">
                            2025年10月10日
                            <?= $row['終了日'] ?>
                        </td>
                        <td class="comment">
                            コメントーーーーーーーーーーーーーーーーーーーーーーーーーーーーーー
                            <?= $row['コメント'] ?>
                        </td>
                        <td class="representative">
                            担当者ーーーーーーーーーーーーーーーーーーーーーーーーーーーーーーー
                            <?= $row['担当者'] ?>
                        </td>
                    </tr>
                    <tr class="<?= $rowGroupClass ?>">
                        <td class="status">
                            承認待ち
                            <?php switch ($row['ステータスCD']) {
                                case '1': ?>
                                    未割当
                                    <?php break;
                                case '2': ?>
                                    未確認
                                    <?php break;
                                case '3': ?>
                                    確認中
                                    <?php break;
                                case '4': ?>
                                    承認待ち
                                    <?php break;
                                case '5': ?>
                                    完了
                                    <?php break;
                            }
                            ?>
                        </td>
                        <td class="update-date">
                            2025/06/17 17:00
                            <?= $row['更新日時'] ?>
                        </td>
                        <td class="shiiresaki-normal-net">
                            <?= $row['仕入先_通常NET'] ?>
                        </td>
                        <td class="shiiresaki-condition-amount">
                            <?= $row['仕入先_条件額'] ?>
                        </td>
                        <td class="shiiresaki-final-net">
                            <?= $row['仕入先_最終NET'] ?>
                        </td>
                        <td class="period-months">
                            <?= $row['期間(月)'] ?>
                        </td>
                        <td class="shiiresaki-begin-date">
                            <?= $row['仕入先_開始日'] ?>
                        </td>
                        <td class="shiiresaki-end-date">
                            <?= $row['仕入先_終了日'] ?>
                        </td>
                        <td class="shiiresaki-comment">
                            <?= $row['仕入先_コメント'] ?>
                        </td>
                        <td class="shiiresaki-representative">
                            <?= $row['仕入先担当者'] ?>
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
