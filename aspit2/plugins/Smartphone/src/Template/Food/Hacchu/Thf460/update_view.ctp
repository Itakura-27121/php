<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var string[]      $updateMessageList
 * @var mixed[]       $errorListOfNotExistShimeTime  発注締時間なしのリスト
 * @var mixed[]       $errorListOfShimeTimeTimeOver  締時間跨ぎのリスト
 * @var mixed[]       $errorListOfExistShimeFinished 食材単位の締済みのリスト
 * @var mixed[]       $errorListOfExistUpdatedOther  他ユーザ更新のリスト
 * @var mixed[]       $errorListOfUpdateHacchu       レコード更新失敗のリスト
 * @version  Rev 22.5.17  V2A9-291 売上予測発注のスマホ・タブレット対応（s-1132） 新規作成 by 横尾
 */
?>
<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandToggleCriteria" class="text-button command-button">条件表示</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>
<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <div class="flexbox-center">
        <div class="view04ContainerTable">
            <?php foreach ($updateMessageList as $row): ?>
                <div>
                    <span class="notice-message"><?= lfToBr(h($row)) ?></span>
                </div>
            <?php endforeach; ?>
            <div>
                <span class="notice-message">
                    引続き売上予測発注を行う場合、検索条件を指定して「検索」ボタンを押下してください。<br/>
                    入力済みの食材を確認する場合、「発注入力済検索」ボタンを押下してください。
                </span>
            </div>
            <?php if ($errorListOfNotExistShimeTime): ?>
                <div>
                    <span
                        class="notice-message"><?= lfToBr(h("以下配送パターンの締時間が取得できなかったため更新できませんでした。\n検索処理から再度行ってください。")) ?></span>
                    <table class="detail-table view04Table">
                        <thead>
                        <tr>
                            <td>仕入先(配送部門)名</td>
                            <td>配送パターン名</td>
                            <td>納品日</td>
                            <td>締時間</td>
                            <td>対象件数</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($errorListOfNotExistShimeTime as $key => $row): ?>
                            <tr>
                                <td><?= h($row["仕入先配送部門名"]) ?></td>
                                <td><?= h($row["配送パターン名"]) ?></td>
                                <td><?= h($row["納品日"]) ?></td>
                                <td><?= h($row["締時間"]) ?></td>
                                <td><?= h($row["対象件数"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php if ($errorListOfShimeTimeTimeOver): ?>
                <div>
                    <span class="notice-message"><?= lfToBr(h("締時間を跨いで入力した以下条件の発注データは更新できませんでした。")) ?></span>
                    <table class="detail-table view04Table">
                        <thead>
                        <tr>
                            <td>仕入先(配送部門)名</td>
                            <td>配送パターン名</td>
                            <td>納品日</td>
                            <td>締時間</td>
                            <td>対象件数</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($errorListOfShimeTimeTimeOver as $key => $row): ?>
                            <tr>
                                <td><?= h($row["仕入先配送部門名"]) ?></td>
                                <td><?= h($row["配送パターン名"]) ?></td>
                                <td><?= h($row["納品日"]) ?></td>
                                <td><?= h($row["締時間"]) ?></td>
                                <td><?= h($row["対象件数"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php if ($errorListOfExistShimeFinished): ?>
                <div>
                    <span
                        class="notice-message"><?= lfToBr(h("以下条件のデータは一部の食材が既に締められていたため更新できませんでした。\n検索処理から再度行ってください。")) ?></span>
                    <table class="detail-table view04Table">
                        <thead>
                        <tr>
                            <td>仕入先(配送部門)名</td>
                            <td>配送パターン名</td>
                            <td>納品日</td>
                            <td>締時間</td>
                            <td>対象件数</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($errorListOfExistShimeFinished as $key => $row): ?>
                            <tr>
                                <td><?= h($row["仕入先配送部門名"]) ?></td>
                                <td><?= h($row["配送パターン名"]) ?></td>
                                <td><?= h($row["納品日"]) ?></td>
                                <td><?= h($row["締時間"]) ?></td>
                                <td><?= h($row["対象件数"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php if ($errorListOfExistUpdatedOther): ?>
                <div>
                    <span class="notice-message"><?= lfToBr(h("他ユーザからの更新があったため更新できませんでした。\n検索処理から再度行ってください。")) ?></span>
                    <table class="detail-table view04Table">
                        <thead>
                        <tr>
                            <td>仕入先(配送部門)名</td>
                            <td>配送パターン名</td>
                            <td>納品日</td>
                            <td>締時間</td>
                            <td>対象件数</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($errorListOfExistUpdatedOther as $key => $row): ?>
                            <tr>
                                <td><?= h($row["仕入先配送部門名"]) ?></td>
                                <td><?= h($row["配送パターン名"]) ?></td>
                                <td><?= h($row["納品日"]) ?></td>
                                <td><?= h($row["締時間"]) ?></td>
                                <td><?= h($row["対象件数"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php if ($errorListOfUpdateHacchu): ?>
                <div>
                    <span class="notice-message"><?= lfToBr(h("以下条件の発注データの更新処理に失敗しました。\n検索処理から再度行ってください。")) ?></span>
                    <table class="detail-table view04Table">
                        <thead>
                        <tr>
                            <td>仕入先(配送部門)名</td>
                            <td>配送パターン名</td>
                            <td>納品日</td>
                            <td>締時間</td>
                            <td>対象件数</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($errorListOfUpdateHacchu as $key => $row): ?>
                            <tr>
                                <td><?= h($row["仕入先配送部門名"]) ?></td>
                                <td><?= h($row["配送パターン名"]) ?></td>
                                <td><?= h($row["納品日"]) ?></td>
                                <td><?= h($row["締時間"]) ?></td>
                                <td><?= h($row["対象件数"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="flexbox-center">
        <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
<?php endif; ?>

