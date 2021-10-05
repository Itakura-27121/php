<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「勤怠承認」の詳細情報レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerDetail" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">詳細情報</div>
        <div>
            <div id="actionCloseLayer_loadLayerDetail" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <table id="summaryTable_loadLayerDetail" class="detail-table">
            <thead>
            <tr>
                <td class="datetime">申請日時</td>
                <td class="status">ステータス</td>
                <td class="date">日付</td>
                <td class="name">氏名</td>
                <td class="kubun">区分</td>
            </tr>
            </thead>
            <tbody>
            <?php
            //TODO: ベタ打ちから修正
            $row['年月日'] = '2021/07/21';
            $row['申請日時'] = '2021/07/27 15:00:00';
            $row['承認ステータス名称'] = '未承認';
            $row['氏名'] = '社員名称';
            $row['従業員区分名称'] = '社員';
            ?>
            <tr>
                <td class="datetime">
                    <?= h($row['申請日時']) ?>
                </td>
                <td class="status">
                    <?= h($row['承認ステータス名称']) ?>
                </td>
                <td class="date">
                    <?= h($row['年月日']) ?>
                </td>
                <td class="name">
                    <?= h($row['氏名']) ?>
                </td>
                <td class="kubun">
                    <?= h($row['従業員区分名称']) ?>
                </td>
            </tr>
            </tbody>
        </table>

        <div id="actualResultArea_loadLayerDetail">
            <div class="layer-subtitle">実績情報</div>
            <table id="actualResultTable_loadLayerDetail" class="detail-table">
                <thead>
                <tr>
                    <td rowspan="2">店舗名</td>
                    <td rowspan="2">部署名</td>
                    <td rowspan="2">出勤</td>
                    <td rowspan="2">退勤</td>
                    <td colspan="2">休憩１</td>
                    <td colspan="2">休憩２</td>
                    <td colspan="2">休憩３</td>
                </tr>
                <tr>
                    <td>開始</td>
                    <td>終了</td>
                    <td>開始</td>
                    <td>終了</td>
                    <td>開始</td>
                    <td>終了</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>店舗Ａ</td>
                    <td>部署Ａ</td>
                    <td class="time">09:00</td>
                    <td class="time">18:00</td>
                    <td class="time">12:00</td>
                    <td class="time">13:00</td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                </tr>
                <tr>
                    <td>店舗Ｂ</td>
                    <td>部署Ｂ</td>
                    <td class="time">13:00</td>
                    <td class="time">18:00</td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                </tr>
                </tbody>
            </table>
        </div>

        <div id="applyDataArea_loadLayerDetail">
            <div class="layer-subtitle">申請情報</div>
            <table id="applyReasonTable_loadLayerDetail" class="detail-table">
                <thead>
                <tr>
                    <td>申請理由</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <?= '申請理由あれこれ'; ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <table id="applyDataTable_loadLayerDetail" class="detail-table">
                <thead>
                <tr>
                    <td rowspan="2">店舗名</td>
                    <td rowspan="2">部署名</td>
                    <td rowspan="2">出勤</td>
                    <td rowspan="2">退勤</td>
                    <td colspan="2">休憩１</td>
                    <td colspan="2">休憩２</td>
                    <td colspan="2">休憩３</td>
                </tr>
                <tr>
                    <td>開始</td>
                    <td>終了</td>
                    <td>開始</td>
                    <td>終了</td>
                    <td>開始</td>
                    <td>終了</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>店舗Ａ</td>
                    <td>部署Ａ</td>
                    <td class="time">09:00</td>
                    <td class="time different">20:00</td>
                    <td class="time">12:00</td>
                    <td class="time">13:00</td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                </tr>
                <tr>
                    <td>店舗Ｂ</td>
                    <td>部署Ｂ</td>
                    <td class="time">13:00</td>
                    <td class="time">18:00</td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                    <td class="time"></td>
                </tr>
                <tr>
                    <td class="different">店舗Ｃ</td>
                    <td class="different">部署Ｃ</td>
                    <td class="time different">18:00</td>
                    <td class="time different">20:00</td>
                    <td class="time different"></td>
                    <td class="time different"></td>
                    <td class="time different"></td>
                    <td class="time different"></td>
                    <td class="time different"></td>
                    <td class="time different"></td>
                </tr>
                </tbody>
            </table>
        </div>

        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDetail', 'type' => 'post']); ?>
        <div id="reasonArea_loadLayerDetail">
            <table id="criteriaTable_loadLayerDetail" class="detail-table">
                <thead>
                <tr>
                    <td>却下理由</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('reason', 30, ['id' => 'reason_loadLayerDetail', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
        <div id="buttonArea_loadLayerDetail" class="flexbox-center">
            <div class="text-button command-important command-button" id="actionApprove_loadLayerDetail">
                承認
            </div>
            <div class="text-button command-button" id="actionReject_loadLayerDetail">
                却下
            </div>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDetail" value="<?= h($resultCode) ?>"/>
