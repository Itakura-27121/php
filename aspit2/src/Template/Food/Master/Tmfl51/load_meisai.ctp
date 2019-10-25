<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiData
 * @var array         $meisaiFormData
 * @var int           $routeRelationUserExistFlg
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?php if (count($meisaiData) !== 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai">
        <div id="detailHeaderContainer">
            <table id="detailHeader" class="detail-table">
                <thead>
                <tr>
                    <td class="col-relation-setting">関連付け設定</td>
                    <td class="col-user-id">ユーザID</td>
                    <td class="col-user-information">本部名(ユーザ名)</td>
                    <td class="col-shonintanto-relation-setting">他、食材承認担当との関連付け設定</td>
                </tr>
            </table>
        </div>
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="col-relation-setting">関連付け設定</td>
                <td class="col-user-id">ユーザID</td>
                <td class="col-user-information">本部名(ユーザ名)</td>
                <td class="col-shonintanto-relation-setting">他、食材承認担当との関連付け設定</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($meisaiData as $key => $row): ?>
                <tr>
                    <td class="setting">
                        <?= $this->AspitFood->checkbox('relationSetting' . $key, ['id' => 'relationSetting' . $key, 'class' => 'deleteFlag', 'checked' => $row['関連付け設定有無']]); ?>
                        <?= $this->AspitFood->hidden('hiddenRelationSetting' . $key, ['val' => $row['関連付け設定有無']]); ?>
                    </td>
                    <td class="id">
                        <span><?= h($row['ﾕｰｻﾞID']) ?></span>
                        <?= $this->AspitFood->hidden('relationUserId' . $key, ['val' => $row['ﾕｰｻﾞID']]); ?>
                    </td>
                    <td class="name">
                        <span><?= h($row['本部名']) ?>
                            <?php if ($row['ﾕｰｻﾞ名']): ?>
                                (<?= h($row['ﾕｰｻﾞ名']) ?>)
                            <?php endif; ?>
                         </span>
                    </td>
                    <td class="relation">
                        <?php if ($row['他関連付け設定有無'] !== '0'): ?>
                            <span class="link-text shonintanto-relation" id="relationLink<?= h($key) ?>">有</span>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('relation' . $key, ['val' => $row['他関連付け設定有無']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>

    <?= $this->AspitFood->hidden('routeRelationUserExistFlg', ['val' => $routeRelationUserExistFlg]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

