<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $fcTenpoSetting
 * @var array         $kintaiData
 * @var array         $meisaiData
 * @var array         $className
 * @var string        $resultMessage
 * @version  Rev 21.7.12 No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 */
?>

<div id="layerContainer_loadLayerKintaiMaster">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠基本マスタ（基本情報）変更履歴詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerKintaiMaster" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerKintaiBaseDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerKintaiBaseDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerKintaiMaster', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerKintaiMaster">
        <div class="base-color-border layer-header">
            <table>
                <tr>
                    <td class="item-name" nowrap>従業員コード</td>
                    <td class="item-colon">：</td>
                    <td class="item" nowrap>
                        <span><?= h($requestData['displayShainCode']) ?></span>
                    </td>
                    <td class="item-name" nowrap>対象月度</td>
                    <td class="item-colon">：</td>
                    <td class="item" nowrap>
                        <span><?= h($requestData['targetGetsudo']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="item-name" nowrap>従業員氏名</td>
                    <td class="item-colon">：</td>
                    <td nowrap>
                        <span><?= h($requestData['shainName']) ?></span>
                    </td>
                </tr>
            </table>
        </div>
        <table id="detailTable_loadLayerKintaiBaseDetail" class="criteria-table">
            <tr>
                <td colspan="2">
                </td>
                <td class="record-cell-kintai-time table-cell-center">
                    月度開始時設定
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="record-cell-kintai-time table-cell-center">
                        <span><?= h($row['更新日付']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="record-cell-kintai-time table-cell-center">
                    最新設定
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="record-cell-kintai-time">
                    勤怠締日
                </td>
                <td class="record-cell-kintai-time">
                    社員
                </td>
                <td class="<?= h($className['締日']) ?>">
                    <span><?= h($kintaiData['old']['締日']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['締日']) ?>">
                        <span><?= h($row['締日']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['締日']) ?>">
                    <span><?= h($kintaiData['new']['締日']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    PA
                </td>
                <td class="<?= h($className['締日PA']) ?>">
                    <span><?= h($kintaiData['old']['締日PA']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['締日PA']) ?>">
                        <span><?= h($row['締日PA']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['締日PA']) ?>">
                    <span><?= h($kintaiData['new']['締日PA']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    人件費適用
                </td>
                <td class="<?= h($className['人件費適用区分']) ?>">
                    <span><?= h($kintaiData['old']['人件費適用区分']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['人件費適用区分']) ?>">
                        <span><?= h($row['人件費適用区分']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['人件費適用区分']) ?>">
                    <span><?= h($kintaiData['new']['人件費適用区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    人件費まるめ
                </td>
                <td class="<?= h($className['人件費まるめ区分']) ?>">
                    <span><?= h($kintaiData['old']['人件費まるめ区分']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['人件費まるめ区分']) ?>">
                        <span><?= h($row['人件費まるめ区分']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['人件費まるめ区分']) ?>">
                    <span><?= h($kintaiData['new']['人件費まるめ区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    人件費端数
                </td>
                <td class="<?= h($className['金額計算端数']) ?>">
                    <span><?= h($kintaiData['old']['金額計算端数']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['金額計算端数']) ?>">
                        <span><?= h($row['金額計算端数']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['金額計算端数']) ?>">
                    <span><?= h($kintaiData['new']['金額計算端数']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    月給計上
                </td>
                <td class="<?= h($className['月給計上']) ?>">
                    <span><?= h($kintaiData['old']['月給計上']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['月給計上']) ?>">
                        <span><?= h($row['月給計上']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['月給計上']) ?>">
                    <span><?= h($kintaiData['new']['月給計上']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    月給単価算出
                </td>
                <td class="<?= h($className['月給単価算出']) ?>">
                    <span><?= h($kintaiData['old']['月給単価算出']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['月給単価算出']) ?>">
                        <span><?= h($row['月給単価算出']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['月給単価算出']) ?>">
                    <span><?= h($kintaiData['new']['月給単価算出']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    交通費計上
                </td>
                <td class="<?= h($className['交通費計上']) ?>">
                    <span><?= h($kintaiData['old']['交通費計上']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['交通費計上']) ?>">
                        <span><?= h($row['交通費計上']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['交通費計上']) ?>">
                    <span><?= h($kintaiData['new']['交通費計上']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    社員研修期間区分
                </td>
                <td class="<?= h($className['社員研修期間区分']) ?>">
                    <span><?= h($kintaiData['old']['社員研修期間区分']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['社員研修期間区分']) ?>">
                        <span><?= h($row['社員研修期間区分']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['社員研修期間区分']) ?>">
                    <span><?= h($kintaiData['new']['社員研修期間区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    社員研修在籍期間月日区分
                </td>
                <td class="<?= h($className['社員研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['old']['社員研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['old']['社員研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['社員研修在籍期間月日区分']) ?>">
                        <?php If ( h($row['社員研修期間区分']) === '在籍期間' ) : ?>
                            <span><?= h($row['社員研修在籍期間月日区分']) ?></span>
                        <?php Endif; ?>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['社員研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['new']['社員研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['new']['社員研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    社員研修期間
                </td>
                <td class="<?= h($className['社員研修期間']) ?>">
                    <span><?= h($kintaiData['old']['社員研修期間']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['社員研修期間']) ?>">
                        <span><?= h($row['社員研修期間']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['社員研修期間']) ?>">
                    <span><?= h($kintaiData['new']['社員研修期間']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ﾊﾟｰﾄ研修期間区分
                </td>
                <td class="<?= h($className['ﾊﾟｰﾄ研修期間区分']) ?>">
                    <span><?= h($kintaiData['old']['ﾊﾟｰﾄ研修期間区分']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['ﾊﾟｰﾄ研修期間区分']) ?>">
                        <span><?= h($row['ﾊﾟｰﾄ研修期間区分']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['ﾊﾟｰﾄ研修期間区分']) ?>">
                    <span><?= h($kintaiData['new']['ﾊﾟｰﾄ研修期間区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ﾊﾟｰﾄ研修在籍期間月日区分
                </td>
                <td class="<?= h($className['ﾊﾟｰﾄ研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['old']['ﾊﾟｰﾄ研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['old']['ﾊﾟｰﾄ研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['ﾊﾟｰﾄ研修在籍期間月日区分']) ?>">
                        <?php If ( h($row['ﾊﾟｰﾄ研修期間区分']) === '在籍期間' ) : ?>
                            <span><?= h($row['ﾊﾟｰﾄ研修在籍期間月日区分']) ?></span>
                        <?php Endif; ?>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['ﾊﾟｰﾄ研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['new']['ﾊﾟｰﾄ研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['new']['ﾊﾟｰﾄ研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ﾊﾟｰﾄ研修期間
                </td>
                <td class="<?= h($className['ﾊﾟｰﾄ研修期間']) ?>">
                    <span><?= h($kintaiData['old']['ﾊﾟｰﾄ研修期間']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['ﾊﾟｰﾄ研修期間']) ?>">
                        <span><?= h($row['ﾊﾟｰﾄ研修期間']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['ﾊﾟｰﾄ研修期間']) ?>">
                    <span><?= h($kintaiData['new']['ﾊﾟｰﾄ研修期間']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ｱﾙﾊﾞｲﾄ研修期間区分
                </td>
                <td class="<?= h($className['ｱﾙﾊﾞｲﾄ研修期間区分']) ?>">
                    <span><?= h($kintaiData['old']['ｱﾙﾊﾞｲﾄ研修期間区分']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['ｱﾙﾊﾞｲﾄ研修期間区分']) ?>">
                        <span><?= h($row['ｱﾙﾊﾞｲﾄ研修期間区分']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['ｱﾙﾊﾞｲﾄ研修期間区分']) ?>">
                    <span><?= h($kintaiData['new']['ｱﾙﾊﾞｲﾄ研修期間区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ｱﾙﾊﾞｲﾄ研修在籍期間月日区分
                </td>
                <td class="<?= h($className['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['old']['ｱﾙﾊﾞｲﾄ研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['old']['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?>">
                        <?php If ( h($row['ｱﾙﾊﾞｲﾄ研修期間区分']) === '在籍期間' ) : ?>
                            <span><?= h($row['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?></span>
                        <?php Endif; ?>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['new']['ｱﾙﾊﾞｲﾄ研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['new']['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ｱﾙﾊﾞｲﾄ研修期間
                </td>
                <td class="<?= h($className['ｱﾙﾊﾞｲﾄ研修期間']) ?>">
                    <span><?= h($kintaiData['old']['ｱﾙﾊﾞｲﾄ研修期間']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['ｱﾙﾊﾞｲﾄ研修期間']) ?>">
                        <span><?= h($row['ｱﾙﾊﾞｲﾄ研修期間']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['ｱﾙﾊﾞｲﾄ研修期間']) ?>">
                    <span><?= h($kintaiData['new']['ｱﾙﾊﾞｲﾄ研修期間']) ?></span>
                </td>
            </tr>
            <tr>
                <td rowspan="3" class="record-cell-kintai-time">
                    端数処理
                </td>
                <td class="record-cell-kintai-time">
                    出勤時間
                </td>
                <td class="<?= h($className['端数処理_出勤時間']) ?>">
                    <span><?= h($kintaiData['old']['端数処理_出勤時間']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['端数処理_出勤時間']) ?>">
                        <span><?= h($row['端数処理_出勤時間']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['端数処理_出勤時間']) ?>">
                    <span><?= h($kintaiData['new']['端数処理_出勤時間']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    退勤時間
                </td>
                <td class="<?= h($className['端数処理_退勤時間']) ?>">
                    <span><?= h($kintaiData['old']['端数処理_退勤時間']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['端数処理_退勤時間']) ?>">
                        <span><?= h($row['端数処理_退勤時間']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['端数処理_退勤時間']) ?>">
                    <span><?= h($kintaiData['new']['端数処理_退勤時間']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    休憩時間
                </td>
                <td class="<?= h($className['端数処理_休憩時間']) ?>">
                    <span><?= h($kintaiData['old']['端数処理_休憩時間']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['端数処理_休憩時間']) ?>">
                        <span><?= h($row['端数処理_休憩時間']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['端数処理_休憩時間']) ?>">
                    <span><?= h($kintaiData['new']['端数処理_休憩時間']) ?></span>
                </td>
            </tr>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadLayerKintaiBaseDetail', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('resultMessage_loadLayerKintaiBaseDetail', ['val' => h($resultMessage)]); ?>
