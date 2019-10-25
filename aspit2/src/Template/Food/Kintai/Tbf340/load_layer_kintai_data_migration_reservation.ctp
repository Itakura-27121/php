<?php
//インポート
use App\Controller\Food\Kintai\Tbf340Controller;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $insertFormData
 * @var mixed[]       $targetTimeList
 * @var mixed[]       $fcOwnerKigyoList
 * @var mixed[]       $svrUserList
 */
?>

<div id="layerContainer_loadLayerKintaiDataMigrationReservation">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠データ移行予約設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerKintaiDataMigrationReservation"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerKintaiDataMigrationReservation" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerKintaiDataMigrationReservation" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerKintaiDataMigrationReservation', 'type' => 'post']); ?>
    <div>
        <?= $this->AspitFood->hidden('reserveNo', ['val' => h($insertFormData['reserveNo'])]); ?>
        <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($insertFormData['kigyoCode'])]); ?>
        <?= $this->AspitFood->hidden('pastDataMigrationStatus', ['val' => h($insertFormData['pastDataMigrationStatus'])]); ?>
    </div>
    <div id="detailArea_loadLayerKintaiDataMigrationReservation">
        <table id="kigyoInfo">
            <tr>
                <td class="item-name base-color">企業コード</td>
                <td class="item-value">
                    <span><?= h($insertFormData['kigyoCode']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="item-name base-color">企業名称</td>
                <td class="item-value">
                    <span><?= h($insertFormData['kigyoName']) ?></span>
                </td>
            </tr>
        </table>
        <div class="flexbox-space-between">
            <table id="reserveInfo">
                <tr>
                    <td class="item-name base-color">予約日</td>
                    <td class="item-value">
                        <?= $this->AspitFood->nengappi('targetDateForInsertForm', $insertFormData['minYear'], $insertFormData['maxYear'], $insertFormData['reserveDate'], ['prependBlank' => true, 'unlimitedYear' => true, 'withoutWeek' => false, 'disabled' => false]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="item-name base-color">予約時刻</td>
                    <td class="item-value">
                        <?= $this->AspitFood->numberselect('targetTimeForInsertForm', $targetTimeList, ['val' => $insertFormData['reserveTime']]); ?>
                        時
                    </td>
                </tr>
            </table>
            <?php if ($insertFormData['recentDataMigrationStatus'] !== Tbf340Controller::DATA_MIGRATION_TREATED && $insertFormData['kintaiUseKubun'] !== Tbf340Controller::KINTAI_USE_KUBUN_AFTER): ?>
                <?php if ($insertFormData['reserveTime'] === ''): ?>
                    <div class="text-button command-button"
                         id="actionInsert_loadLayerKintaiDataMigrationReservation">
                        登録
                    </div>
                <?php else: ?>
                    <div class="text-button command-button"
                         id="actionUpdate_loadLayerKintaiDataMigrationReservation">
                        更新
                    </div>
                    <div class="text-button command-button"
                         id="actionDelete_loadLayerKintaiDataMigrationReservation">
                        削除
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div id="cautionMessage">
            <div id="cautionMessageTitle">
                ◇◆注意事項◆◇
            </div>
            <div class="line-space"></div>
            <div>
                　・データ移行処理中は勤怠の入力機能（タイムレコーダー、勤怠入力、応援入力、違算人件費/再計算）<br>
                　　は利用できません。（データ移行処理の目安時間：1時間）<br>
            </div>
            <div class="line-space"></div>
            <div>
                　・一度データ移行すると旧バージョンでの勤怠に戻すことは基本的にはできませんので注意が必要です。<br>
            </div>
            <div class="line-space"></div>
            <div>
                　・単価時間設定など新しい機能は新勤怠以外では考慮されないため、シフトやＦＬ管理を利用している<br>
                　　ユーザーについてのデータ移行は注意が必要です。<br>
                　　（シフトの人件費と勤怠の人件費が一致しない場合があるため、ＦＬなどの予実比較で影響があります）<br>
            </div>
            <div class="line-space"></div>
            <div>
                　・データ移行により移行対象企業に関連する企業やユーザー（下記参照）について、モジュールメニュー<br>
                　　の付け替えや追加などを行ないます。
            </div>
        </div>
        <div id="fcOwnerKigyoInfo">
            ◆データ移行企業の店舗のFCオーナー企業の一覧<br>
            　以下のFCオーナー企業に新勤怠2019用のモジュールが追加されます。<br>
            <div class="line-space"></div>
            <table id="fcOwnerKigyoTable" class="detail-table">
                <thead>
                <tr>
                    <td></td>
                    <td>オーナー企業コード</td>
                    <td>企業名称</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($fcOwnerKigyoList as $key => $row): ?>
                    <tr>
                        <td>
                            <span><?= h($row['複数跨ぎ']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['FCｵｰﾅｰ企業CD']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['FCｵｰﾅｰ企業名称']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div id="svrUserInfo">
            ◆データ移行企業の店舗を管理するSVRユーザーの一覧<br>
            　以下のSVRユーザーIDに新勤怠2019用のモジュールが追加されます。
            <div class="line-space"></div>
            <table id="svrUserTable" class="detail-table">
                <thead>
                <tr>
                    <td>SVR企業コード</td>
                    <td>企業名称</td>
                    <td>SVRユーザーID</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($svrUserList as $key => $row): ?>
                    <tr>
                        <td>
                            <span><?= h($row['ﾛｸﾞｲﾝ企業CD']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['企業名称']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['ﾛｸﾞｲﾝﾕｰｻﾞID']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <input type="hidden" id="resultCode_loadLayerKintaiDataMigrationReservation" value="<?= h($resultCode) ?>"/>
