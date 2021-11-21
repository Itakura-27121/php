<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var mixed[]       $approveList
 * @var mixed[]       $deleteList
 * @var string        $employeeCodeList
 * @version Rev 18.4.9   No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version Rev 18.11.29 No.17_088 勤怠大改修PJ_2次 アップロード、ダウンロード機能追加 by 岩武
 * @version Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisai_'); ?>
    </div>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>従業員コード</td>
                <td>氏名</td>
                <td>区分</td>
                <?php if ($meisaiFormData['fcmode'] === FcMode::FC_SEE): ?>
                    <td>企業名</td>
                <?php endif; ?>
                <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                    <td>店舗名</td>
                <?php endif; ?>
                <td>部署名</td>
                <td>入社日</td>
                <?php if ($meisaiFormData['承認フラグ']): ?>
                    <td>承認</td>
                <?php endif; ?>
                <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                    <td>削除</td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php $beforeKigyoCode = 'beforeKigyoCode'; ?>
            <?php $beforeHeader = 'beforeHeader'; ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php if ($meisaiFormData['showGroupHeader']): ?>
                    <?php if ($meisaiFormData['fcmode'] === FcMode::FC_SEE): ?>
                        <?php if ($beforeKigyoCode !== h($row['企業CD'])): ?>
                            <?php $beforeKigyoCode = h($row['企業CD']); ?>
                            <?php $beforeHeader = 'beforeHeader'; ?>
                            <tr>
                                <td colspan=<?= h($meisaiFormData['colSpan']) ?> class="group-header-kigyo">
                                    <span><?= h($row['企業名']) ?></span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($beforeHeader !== h($row['グループヘッダー名'])): ?>
                        <?php $beforeHeader = h($row['グループヘッダー名']); ?>
                        <tr>
                            <td colspan=<?= h($meisaiFormData['colSpan']) ?> class="group-header">
                                <span><?= h($row['グループヘッダー名']) ?></span>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
                <tr>
                    <td class="employee-code">
                        <span class="<?= ($this->getAspitSession()->workUserType() === UserType::TENPO && h($row['区分']) === '社員') ? '' : 'link-text link-to-tmf611' ?>">
                            <?= h($row['表示用社員CD']) ?>
                            <?= $this->AspitFood->hidden('', ['val' => $row['企業CD'], 'class' => 'kigyo-code']); ?>
                            <?= $this->AspitFood->hidden('', ['val' => $row['従業員コード'], 'class' => 'shain-code']); ?>
                        </span>
                    </td>
                    <td class="table-cell-left">
                        <span class="<?= ($this->getAspitSession()->workUserType() === UserType::TENPO && h($row['区分']) === '社員') ? '' : 'link-text link-to-tmf611' ?>">
                            <?= h($row['氏名']) ?>
                            <?= $this->AspitFood->hidden('', ['val' => $row['企業CD'], 'class' => 'kigyo-code']); ?>
                            <?= $this->AspitFood->hidden('', ['val' => $row['従業員コード'], 'class' => 'shain-code']); ?>
                        </span>
                    </td>
                    <td class="shain-kubun">
                        <span><?= h($row['区分']) ?></span>
                    </td>
                    <?php if ($meisaiFormData['fcmode'] === FcMode::FC_SEE): ?>
                        <td class="table-cell-left">
                            <span><?= h($row['企業名']) ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                        <td class="table-cell-left">
                            <span><?= h($row['店舗名']) ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-left">
                        <span><?= h($row['部署名']) ?></span>
                    </td>
                    <td class="hire-date">
                        <span><?= h($row['入社日']) ?></span>
                    </td>
                    <?php if ($meisaiFormData['承認フラグ']): ?>
                        <td class="approve-flag">
                            <?= $this->AspitFood->checkbox('approveFlag_' . $key, ['class' => 'approveFlag', 'checked' => $approveList[$row['企業CD社員CD']]]); ?>
                            <?= $this->AspitFood->hidden('', ['val' => $row['企業CD社員CD'], 'class' => $row['企業CD社員CD']]); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                        <td class="delete-flag">
                            <?php if ($row['削除フラグ']): ?>
                                <?= $this->AspitFood->checkbox('deleteFlag_' . $key, ['class' => 'deleteFlag', 'checked' => $deleteList[$row['企業CD社員CD']]]); ?>
                                <?= $this->AspitFood->hidden('', ['val' => $row['企業CD社員CD'], 'class' => $row['企業CD社員CD']]); ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="kigyo" value="<?= h($meisaiFormData['kigyo']) ?>"/>
    <input type="hidden" name="tenpo" value="<?= h($meisaiFormData['tenpo']) ?>"/>
    <input type="hidden" name="tenpoPkey" value="<?= h($meisaiFormData['tenpoPkey']) ?>"/>
    <input type="hidden" name="busho" value="<?= $meisaiFormData['busho'] ?>"/>
    <input type="hidden" name="kanriKubunConditions" value="<?= h($meisaiFormData['kanriKubunConditions']) ?>"/>
    <input type="hidden" name="kanriKubun" value="<?= $meisaiFormData['kanriKubun'] ?>"/>
    <input type="hidden" name="kanriKubun1" value="<?= $meisaiFormData['kanriKubun1'] ?>"/>
    <input type="hidden" name="kanriKubun2" value="<?= $meisaiFormData['kanriKubun2'] ?>"/>
    <input type="hidden" name="kanriKubun3" value="<?= $meisaiFormData['kanriKubun3'] ?>"/>
    <input type="hidden" name="employeeCodeFrom" value="<?= h($meisaiFormData['employeeCodeFrom']) ?>"/>
    <input type="hidden" name="employeeCodeTo" value="<?= h($meisaiFormData['employeeCodeTo']) ?>"/>
    <input type="hidden" name="employeeCodeMethod" value="<?= h($meisaiFormData['employeeCodeMethod']) ?>"/>
    <input type="hidden" name="employeeName" value="<?= h($meisaiFormData['employeeName']) ?>"/>
    <input type="hidden" name="employeeNameMethod" value="<?= h($meisaiFormData['employeeNameMethod']) ?>"/>
    <input type="hidden" name="ageBaseDate" value="<?= h($meisaiFormData['ageBaseDate']) ?>"/>
    <input type="hidden" name="age" value="<?= h($meisaiFormData['age']) ?>"/>
    <input type="hidden" name="ageConditions" value="<?= h($meisaiFormData['ageConditions']) ?>"/>
    <input type="hidden" name="kintaiDataMonth" value="<?= h($meisaiFormData['kintaiDataMonth']) ?>"/>
    <input type="hidden" name="retireeDisplay" value="<?= h($meisaiFormData['retireeDisplay']) ?>"/>
    <input type="hidden" name="approvalResult" value="<?= h($meisaiFormData['approvalResult']) ?>"/>
    <input type="hidden" name="foreignerDisplay" value="<?= h($meisaiFormData['foreignerDisplay']) ?>"/>
    <input type="hidden" name="expirationDate" value="<?= h($meisaiFormData['expirationDate']) ?>"/>
    <input type="hidden" name="displayOrder" value="<?= h($meisaiFormData['displayOrder']) ?>"/>
    <input type="hidden" name="fcmode" value="<?= h($meisaiFormData['fcmode']) ?>"/>
    <input type="hidden" name="colSpan" value="<?= h($meisaiFormData['colSpan']) ?>"/>
    <input type="hidden" name="appPassword" value="<?= h($meisaiFormData['appPassword']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>
    <input type="hidden" id="employeeCodeList" name="employeeCodeList" value="<?= h($employeeCodeList) ?>"/>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?php if ($meisaiFormData['承認フラグ']): ?>
        <?php foreach ($approveList as $name => $value): ?>
            <?= $this->AspitFood->hidden('approve_' . $name, ['val' => ($value === '1') ? 'approve' : 'notApprove', 'class' => 'approve-list']); ?>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
        <?php foreach ($deleteList as $name => $value): ?>
            <?= $this->AspitFood->hidden('delete_' . $name, ['val' => ($value === '1') ? 'delete' : 'notDelete', 'class' => 'delete-list']); ?>
        <?php endforeach; ?>
    <?php endif; ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="underPaginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_'); ?>
    </div>
<?php endif; ?>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('fileName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('filePath', ['val' => '']); ?>
<?= $this->Form->end(); ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
