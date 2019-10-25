<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $finalEmployeeCodeData_kigyo
 * @var mixed[]       $tenpo
 * @var mixed[]       $finalEmployeeCodeData_tenpo
 * @var mixed[]       $requestData
 * @version Rev 18.4.9   No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
?>
<div id="view03LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">最終番号検索結果</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view03MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view03MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'insertForm', 'type' => 'post']); ?>
    <div style="margin-top: 10px">
        <table id="view03Table">
            <thead>
                <tr>
                    <td class="criteria-cell-label table-cell-center employee">
                        従業員区分
                    </td>
                    <td class="criteria-cell-label table-cell-center final-employee-code">
                        最終従業員コード
                    </td>
                </tr>
            </thead>
        </table>
        <div id="view03Meisai" class="<?= h($requestData['fcMode_className']); ?>">
            <table id="view03Table" class="criteria-table">
                <tbody>
                <?php foreach ($finalEmployeeCodeData_kigyo as $key => $row): ?>
                    <?php if ($requestData['fcMode'] === FcMode::FC_SEE): ?>
                        <tr class="kigyo-name">
                            <td>
                                <?= h($key); ?>
                            </td>
                            <td>
                                <?= h($row[0]['企業略称']); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="table-cell-left employee">
                            社員
                        </td>
                        <td class="table-cell-right final-employee-code">
                            <?= h($row[0]['企業社員最終番号']); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="table-cell-left">
                            ＰＡ
                        </td>
                        <td class="table-cell-right">
                            <?= h($row[0]['企業PA最終番号']); ?>
                        </td>
                    </tr>
                    <tr class="tenpo-name">
                        <td colspan="2">
                            <?php if ($this->getAspitSession()->workUserType() === UserType::TENPO): ?>
                                <?= h($tenpo[$key][0]); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->select('finalEmployeeCodeTenpoList_' . $key, $tenpo[$key], ['class' => 'width-full final-employee-code-tenpo-list']); ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="table-cell-left">
                            店舗社員
                        </td>
                        <td class="table-cell-right">
                            <span id="tenpoShain_<?= h($key); ?>"><?= h($row[0]['店舗社員最終番号']); ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="table-cell-left">
                            店舗ＰＡ
                        </td>
                        <td class="table-cell-right">
                            <span id="tenpoPA_<?= h($key); ?>"><?= h($row[0]['店舗PA最終番号']); ?></span>
                        </td>
                    </tr>
                    <?php foreach ($finalEmployeeCodeData_tenpo[$key] as $name => $value): ?>
                        <?= $this->AspitFood->hidden($name, ['val' => h($value)]); ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
</div>