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
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?php if (count($meisaiData) > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai">
        <div id="detailHeaderContainer">
            <table id="detailHeader" class="detail-table">
                <thead>
                <tr>
                    <td class="col-shonintanto-code">食材承認担当コード</td>
                    <td class="col-shonintanto-name">食材承認担当名</td>
                    <td class="col-user-information">関連付けされているユーザ情報</td>
                    <td class="col-route-relation">食材承認ﾙｰﾄﾏｽﾀとの関連付け</td>
                </tr>
            </table>
        </div>
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="col-shonintanto-code">食材承認担当コード</td>
                <td class="col-shonintanto-name">食材承認担当名</td>
                <td class="col-user-information">関連付けされているユーザ情報</td>
                <td class="col-route-relation">食材承認ﾙｰﾄﾏｽﾀとの関連付け</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($meisaiData as $key => $row): ?>
                <tr>
                    <td class="shonintanto-code">
                        <span class="link-text link-to-tmfl51 code-link"
                              id="codeLink<?= h($key) ?>"><?= h($row['食材承認担当CD']) ?></span>
                        <?= $this->AspitFood->hidden('code' . $key, ['val' => $row['食材承認担当CD']]); ?>
                    </td>
                    <td class="shonintanto-name">
                        <span class="link-text link-to-tmfl51 name-link"
                              id="nameLink<?= h($key) ?>"><?= h($row['食材承認担当名']) ?></span>
                        <?= $this->AspitFood->hidden('name' . $key, ['val' => $row['食材承認担当名']]); ?>
                    </td>
                    <td class="user-information">
                        <?php $index = 0 ?>
                        <?php foreach ($row['ﾕｰｻﾞID'] as $userKey => $userRow): ?>
                            <?php if ($userKey): ?>
                                <span> [&nbsp;<?= h($userKey) ?>&nbsp;]&nbsp;：&nbsp;<?= h($userRow['本部名']) ?>
                                    <?php if ($userRow['ﾕｰｻﾞ名']): ?>
                                        &nbsp;(<?= h($userRow['ﾕｰｻﾞ名']) ?>)
                                    <?php endif; ?>
                                </span><br>
                                <?= $this->AspitFood->hidden('Information' . $key . '_' . $index++, ['val' => $userKey]); ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </td>
                    <td class="route-master-relation">
                        <?php if ($row['ルートマスタ関連付け'] !== '0'): ?>
                            <span class="link-text route-relation" id="relationLink<?= h($key) ?>">有</span>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('relation' . $key, ['val' => $row['ルートマスタ関連付け']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($meisaiData)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

