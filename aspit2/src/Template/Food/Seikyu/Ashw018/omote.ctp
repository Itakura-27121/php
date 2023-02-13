<script type="text/javascript">
  arrPostParams = <?= json_encode($arrPostParams) ?>;
  arrOmoteData = <?= json_encode($arrOmoteData) ?>;
  objHelperPagingData_data = <?= json_encode($objHelperPagingData->data) ?>;
  intFileCounter = <?= $intFileCounter ?>;
  strFileInfo = <?= json_encode($strFileInfo) ?>;
  strTitleName = <?= json_encode($strTitleName) ?>;
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/ashw018.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw018.js',['timestamp' => 'force']));
?>
<script type="text/javascript">
  //検索条件
  intUploadSizeData = <?=$strUploadSizeData ?>;
  //デフォルトメッセージ
  strDefaultKoukaiMsg = '<?=$strDefaultKoukaiMsg ?>';
</script>
      <div class="main_inner">

        <div class="tabs">
          <div style="display: flex; justify-content: space-between;">
            <div style="display: flex;">
              <label class="tab_item active">請求書おもて</label>
              <label class="tab_item" onclick="move('tenpo');">店舗・部門明細</label>
              <label class="tab_item" onclick="move('shohin');">商品明細</label>
              <label class="tab_item" onclick="move('rireki');">改訂履歴</label>
            </div>
            <div style="display: flex; gap: 30px;">
              <?php if(!$arrOmoteData['削除ﾌﾗｸﾞ']): ?>
              <a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>');">プレビュー</a>
              <?php endif ?>
              <a href="javascript:void(0);" id="btn_back" name="btn_back" class="btn btn_lightgray">戻る</a>
            </div>
          </div>

          <div class="contents">
            <div class="contents_inner">
              <?php //相関エラー表示 ?>
              <?php if(!empty($arrErrorList['area'])): ?>
                <div class='error_area' style="font-size: 2em;">
                  <ul>
                    <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
                  </ul>
                </div>
              <?php elseif(!empty($arrSuccessList)): ?>
                <div class='success_area'>
                  <ul>
                    <li><?= implode('</li><li>', $arrSuccessList) ?></li>
                  </ul>
                </div>
              <?php endif; ?>
              <?php //受取側差戻ｺﾒﾝﾄ表示 ?>
              <?php if(!empty($arrOmoteData['受取差戻ｺﾒﾝﾄ'])): ?>
                <div class='error_area_item' style="font-size: 2em;">
                  受取側より以下理由で差し戻されています<br/>
                  「<?= h($arrOmoteData['受取差戻ｺﾒﾝﾄ']) ?>」
                </div>
              <?php endif; ?>

              <div style="display: flex;">
                <div class='search_conditions_area nomargin' style="flex-basis: 50%;">
                  <dl class="table_input">
                    <dt>
                      営業所
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrOmoteData['営業所CD'] !== "0") ? h($arrOmoteData['営業所CD'] . " " . $arrOmoteData['営業所名']): "" ?>" readonly>
                    </dd>
                    <dt>
                      受取側 企業
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= h($arrOmoteData['受取側企業CD'] . " " . $arrOmoteData['受取側企業名']) ?>" readonly>
                    </dd>
                    <dt>
                      受取側 店舗
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrOmoteData['受取側店舗CD'] !== "0") ? h($arrOmoteData['受取側店舗CD'] . " " . $arrOmoteData['受取側店舗名']): "" ?>" readonly>
                    </dd>
                    <dt>
                      受取側 部門
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrOmoteData['受取側部門CD'] !== "0")? h($arrOmoteData['受取側部門CD'] . " " . $arrOmoteData['受取側部門名']): "" ?>" readonly>
                    </dd>
                  </dl>
                  <dl class="table_input table_margin">
                    <dt>
                      請求書番号
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w30 disabled" value="<?= h($arrOmoteData['請求書番号']) ?>" readonly>
                      <input type="text" class="txt w10 disabled" value="<?= h($arrOmoteData['改訂番号']) ?>" readonly>
                    </dd>
                    <dt>
                      公開日時
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w40 disabled" value="<?= h($arrOmoteData['公開日時']) ?>" readonly>
                      &nbsp;
                      <?php if($arrOmoteData['請求書公開（公開取消）'] === "請求書公開"): ?>
                        <a href="javascript:void(0);" id="btn_SeikyuKokai" name="btn_SeikyuKokai" class="btn btn_green no_loading">請求書公開</a>
                      <?php elseif($arrOmoteData['請求書公開（公開取消）'] === "公開取消"): ?>
                        <a href="javascript:void(0);" id="btn_KokaiTorikeshi" name="btn_KokaiTorikeshi" class="btn btn_green no_loading">公開取消</a>
                      <?php endif; ?>
                    </dd>
                    <dt>
                      書式
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w80 disabled" value="<?= h($arrOmoteData['書式']) ?>" readonly>
                    </dd>
                    <dt>
                      消費税計算単位
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w80 disabled" value="<?= h($arrOmoteData['消費税計算単位']) ?>" readonly>
                    </dd>
                  </dl>
                </div>
                <div class="list_area" style="flex-basis: 50%;">
                  <div>
                    <?php
                    switch($arrOmoteData['ステータスラベル']):
                      case "公開予約":
                        $color = "deepskyblue";
                        break;
                      case "公開済":
                        $color = "blue";
                        break;
                      case "差戻":
                        $color = "magenta";
                        break;
                      case "既読":
                        $color = "green";
                        break;
                      case "未読":
                        $color = "gold";
                        break;
                        case "削除":
                        $color = "red";
                        break;
                      default:
                        $color = "white";
                    endswitch;
                    ?><div class="statuslabel" style="background-color: <?= $color ?>;"><?= h($arrOmoteData['ステータスラベル']) ?></div>
                  </div>
                  <?php $strUpdateShouninflowId = "" //担当者更新用承認ﾌﾛｰIDセット変数 ?>
                  <?php if($arrOmoteData['承認ﾌﾛｰ利用有無'] === "1"): ?>
                  <div style="width: 0; margin-left: auto;">
                    <?php $intShoninRootDataCount = count($arrShoninRoot) ?>
                    <?php foreach($arrShoninRoot as $arrShoninRootData): ?>
                      <?php
                      //担当者更新用承認ﾌﾛｰIDセット＊最終のIDがセットされる
                      $strUpdateShouninflowId = $arrShoninRootData['ID'];
                      $bolNewTag = false;
                      if((int)$arrShoninRootData['ﾘﾋﾞｼﾞｮﾝ'] === $intShoninRootDataCount) $bolNewTag = true;
                      ?>
                      <div class="shoninrootdiv" style="z-index: <?= $arrShoninRootData['ﾘﾋﾞｼﾞｮﾝ'] ?>;">
                        <div class="shoninroottag <?php if($bolNewTag) echo "activeTag" ?>" style="margin-left: <?= ($arrShoninRootData['ﾘﾋﾞｼﾞｮﾝ'] - 1) * 50 ?>px;"><?= $arrShoninRootData['ﾘﾋﾞｼﾞｮﾝ'] ?></div>
                        <table style="background-color: white;">
                          <colgroup>
                            <col class='w65'><!-- 承認担当者 -->
                            <col class='w15'><!-- 状態 -->
                            <col class='w10'><!-- ｺﾒﾝﾄ -->
                            <col class='w10'><!-- ボタン -->
                          </colgroup>
                          <thead class="table_thead">
                            <tr>
                              <th>承認担当者</th>
                              <th>状態</th>
                              <th>ｺﾒﾝﾄ</th>
                              <th>&nbsp;</th>
                            </tr>
                          </thead>
                          <tbody class='table_body odd'>
                            <?php for($i=1; $i<6; $i++): ?>
                            <tr class='table_tr'>
                              <td style="padding: 2px;">
                                <?= $arrShoninRootData['承認担当者名_' . $i] ?>
                              </td>
                              <td style="padding: 2px;">
                                <?= $arrShoninRootData['状態_' . $i] ?>
                              </td>
                              <td class="txt_center" style="padding: 2px;">
                              <?php if($arrShoninRootData['コメント_' . $i] !== ''): ?>
                                    <div class="syonin_comment tooltip" title="<?= h(nl2br($arrShoninRootData['コメント_' . $i])) ?>"></div>
                                <?php else: ?>
                                  <div style="width: 25px; height: 25px;">&nbsp;</div>
                                <?php endif ?>
                              </td>
                              <td style="padding: 2px;">
                                <?php if($this->AspitSeikyu->chkFncAuth("ashw018", "app")): ?>
                                  <?php if(($i === 1 || $arrShoninRootData['承認担当者名_' . $i] !== '') && $bolNewTag && $arrShoninRootData['状態_' . $i] === ""): ?>
                                    <a href="javascript:void(0);" class="btn btn_gray no_loading tanto_change<?= $i ?>" style="width: 40px; height: 20px;">変更</a>
                                  <?php else: ?>
                                    <div style="width: 40px; height: 20px;">&nbsp;</div>
                                  <?php endif ?>
                                <?php endif ?>
                              </td>
                            </tr>
                            <?php endfor ?>
                          </tbody>
                        </table>
                      </div>
                    <?php endforeach ?>
                  </div>
                  <?php endif ?>
                </div>
              </div>

              <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
                <?php foreach($arrPostParams as $strKey => $strValue): ?>
                <input type='hidden' name='<?= h($strKey) ?>' id='<?= h($strKey) ?>' value='<?= h($strValue) ?>'>
                <?php endforeach ?>
                <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
                  <?php if (is_array($key[2]) === true) : ?>
                    <?php foreach($key[2] as $strVal): ?>
                      <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
                    <?php endforeach ?>
                  <?php else : ?>
                    <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
                  <?php endif ?>
                <?php endforeach ?>
                <input type='hidden' name='hid_seikyushoKokai' id='hid_seikyushoKokai' value='0'>
                <input type='hidden' name='hid_shoninmodoshi' id='hid_shoninmodoshi' value='0'>
                <input type='hidden' name='hid_fileUpload' id='hid_fileUpload' value='0'>
                <input type='hidden' name='hid_shoninflow_id' id='hid_shoninflow_id' value='<?= h($strUpdateShouninflowId) ?>'>
                <input type='hidden' name='hid_tantosha_henko_no' id='hid_tantosha_henko_no' value=''>
                <input type='hidden' name='hid_tantosha_henko_id' id='hid_tantosha_henko_id' value=''>
                <input type='hidden' name='hid_KoukaiDT' id='hid_KoukaiDT' value=''>
                <input type='hidden' name='hid_release_message' id='hid_release_message' value=''>
                <input type='hidden' name='hid_nyuryoku_kbn' id='hid_nyuryoku_kbn' value=''>
                <input type='hidden' name='hid_uketori_kigyomei' id='hid_uketori_kigyomei' value=''>
                <input type='hidden' name='hid_uketori_tenpomei' id='hid_uketori_tenpomei' value=''>
                <input type='hidden' name='hid_uketori_bumonmei' id='hid_uketori_bumonmei' value=''>
                <input type='hidden' name='hid_goseikyu_kingaku' id='hid_goseikyu_kingaku' value=''>
                <input type='hidden' name='hid_zenkai_goseikyu' id='hid_zenkai_goseikyu' value=''>
                <input type='hidden' name='hid_zenkai_gonyukin' id='hid_zenkai_gonyukin' value=''>
                <input type='hidden' name='hid_tyosei_kingaku' id='hid_tyosei_kingaku' value=''>
                <input type='hidden' name='hid_kurikoshi_kingaku' id='hid_kurikoshi_kingaku' value=''>
                <input type='hidden' name='hid_sonota1' id='hid_sonota1' value=''>
                <input type='hidden' name='hid_sonota2' id='hid_sonota2' value=''>
                <input type='hidden' name='hid_sonota3' id='hid_sonota3' value=''>
                <input type='hidden' name='hid_sonota4' id='hid_sonota4' value=''>
                <input type='hidden' name='hid_sonota5' id='hid_sonota5' value=''>
                <input type='hidden' name='hid_sonota6' id='hid_sonota6' value=''>
                <input type='hidden' name='hid_biko' id='hid_biko' value=''>
                <input type='hidden' name='hid_seikyu_mongon' id='hid_seikyu_mongon' value=''>
                <input type='hidden' name='hid_nyukin_houhou_kbn' id='hid_nyukin_houhou_kbn' value=''>
                <input type='hidden' name='hid_nyukin_houhou' id='hid_nyukin_houhou' value=''>
                <input type='hidden' name='hid_sonota1_title' id='hid_sonota1_title' value=''>
                <input type='hidden' name='hid_sonota2_title' id='hid_sonota2_title' value=''>
                <input type='hidden' name='hid_sonota3_title' id='hid_sonota3_title' value=''>
                <input type='hidden' name='hid_sonota4_title' id='hid_sonota4_title' value=''>
                <input type='hidden' name='hid_sonota5_title' id='hid_sonota5_title' value=''>
                <input type='hidden' name='hid_sonota6_title' id='hid_sonota6_title' value=''>
                <input type='hidden' name='hid_nyukin_kigen_title' id='hid_nyukin_kigen_title' value=''>
                <input type='hidden' name='hid_goseikyu_kingaku_title' id='hid_goseikyu_kingaku_title' value=''>
                <input type='hidden' name='hid_zenkai_goseikyu_title' id='hid_zenkai_goseikyu_title' value=''>
                <input type='hidden' name='hid_zenkai_gonyukin_title' id='hid_zenkai_gonyukin_title' value=''>
                <input type='hidden' name='hid_tyosei_kingaku_title' id='hid_tyosei_kingaku_title' value=''>
                <input type='hidden' name='hid_kurikoshi_kingaku_title' id='hid_kurikoshi_kingaku_title' value=''>
                <input type='hidden' name='hid_shounin_riyou_umu' id='hid_shounin_riyou_umu' value='<?= h($arrOmoteData['承認ﾌﾛｰ利用有無']) ?>'>
                <input type='hidden' name='hid_tenpu_download_uuid' id='hid_tenpu_download_uuid' value=''>


                <div class="nopadding" >
                  <dl class="table_input">
                    <dt>
                      振込先
                    </dt>
                    <dd class="item1 table">
                      <div class="flex">
                        <table class="table_label">
                          <colgroup>
                            <col class='w25'><!-- 金融機関 -->
                            <col class='w25'><!-- 支店 -->
                            <col class='w12'><!-- 預金種別 -->
                            <col class='w19'><!-- 口座番号 -->
                            <col class='w19'><!-- 預金者名 -->
                          </colgroup>
                          <thead class="table_thead">
                            <tr>
                              <th>金融機関</th>
                              <th>支店</th>
                              <th>口座種別</th>
                              <th>口座番号</th>
                              <th>預金者名</th>
                            </tr>
                          </thead>
                          <tbody class='table_body odd'>
                            <tr class='table_tr'>
                              <td style="border: none;"><input type="text" class="txt disabled" value="(<?= h($arrOmoteData['振込先金融機関CD']) ?>) <?= h($arrOmoteData['振込先金融機関名']) ?>" readonly></td>
                              <td style="border: none;"><input type="text" class="txt disabled" value="(<?= h($arrOmoteData['振込先支店CD']) ?>) <?= h($arrOmoteData['振込先支店名']) ?>" readonly></td>
                              <td style="border: none;"><input type="text" class="txt disabled" value="<?= h($arrOmoteData['振込先口座種別']) ?>" readonly></td>
                              <td style="border: none;"><input type="text" class="txt disabled" value="<?= h($arrOmoteData['振込先口座番号']) ?>" readonly></td>
                              <td style="border: none;"><input type="text" class="txt disabled" value="<?= h($arrOmoteData['振込先口座名']) ?>" readonly></td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </dd>
                    <dt>
                      入金方法
                    </dt>
                    <dd class="item1 flex notable">
                      <input type="text" class="txt w15 disabled" value="<?= h($arrOmoteData['入金方法']) ?>" readonly>
                    </dd>
                    <dt>
                      締日
                    </dt>
                    <dd class="item1 flex notable">
                      <input type="text" class="txt w15 disabled" value="<?= h($arrOmoteData['締日']) ?>" readonly>
                    </dd>
                    <dt>
                      <?= h($arrOmoteData['入金期限（タイトル）']) ?>
                    </dt>
                    <dd class="item1 flex notable">
                      <input type="text" class="txt w15 disabled" value="<?= h($arrOmoteData['入金期限']) ?>" readonly>
                    </dd>
                    <dt>
                      請求書文言
                    </dt>
                    <dd class="item1 flex notable">
                      <input type="text" class="txt w100 disabled" value="<?= h($arrOmoteData['請求書文言']) ?>" readonly>
                    </dd>
                  </dl>
                  <dl class="table_input table_margin">
                    <dt>
                      <?= h($arrOmoteData['請求金額（タイトル）']) ?>
                    </dt>
                    <dd class="item1 flex">
                      <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                      <input type="text" id="goseikyu_kingaku" class="txt w30 txt_area2 font_size2 disabled txt_right" value="<?= h(number_format($arrDataParams['ご請求金額（税込）'])) ?>" readonly>
                      <?php else: ?>
                      <input type="text" id="goseikyu_kingaku" class="txt w30 txt_area2 font_size2 disabled txt_right" value="<?= h(number_format($arrOmoteData['ご請求金額（税込）'])) ?>" readonly>
                      <?php endif; ?>
                    </dd>
                  </dl>
                  <dl class="table_input nolabel table_margin">
                    <dd class="item1 table" style="width: 100%; padding-left: 0;">
                      <div class="flex">
                        <div>
                          <table class="w100 table_label">
                            <colgroup>
                              <col class='w20'><!-- 前回ご請求金額 -->
                              <col class='w20'><!-- 前回ご入金金額 -->
                              <col class='w20'><!-- 調整金額 -->
                              <col class='w20'><!-- 差引繰越金額 -->
                              <col class='w20'><!-- *************** -->
                            </colgroup>
                            <thead class="table_thead">
                              <tr>
                                <th><?= h($arrOmoteData['前回請求金額（タイトル）']) ?></th>
                                <th><?= h($arrOmoteData['前回入金額（タイトル）']) ?></th>
                                <th><?= h($arrOmoteData['調整金額（タイトル）']) ?></th>
                                <th><?= h($arrOmoteData['差引繰越金額（タイトル）']) ?></th>
                                <th><?= h(empty($arrOmoteData['その他金額１（タイトル）'])? "**********": $arrOmoteData['その他金額１（タイトル）']) ?></th>
                              </tr>
                            </thead>
                            <tbody class='table_body odd'>
                              <tr class='table_tr'>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                                  <input type="text" id="zenkai_goseikyu"   class="txt txt_right txt_kin" value="<?= h(number_format($arrDataParams['前回ご請求金額'])) ?>">
                                  <?php else: ?>
                                  <input type="text" id="zenkai_goseikyu"   class="txt txt_right txt_kin" value="<?= h(number_format($arrOmoteData['前回ご請求金額'])) ?>">
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_zenkai_goseikyu'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_zenkai_goseikyu']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                                  <input type="text" id="zenkai_gonyukin"   class="txt txt_right txt_kin" value="<?= h(number_format($arrDataParams['前回ご入金額'])) ?>">
                                  <?php else: ?>
                                  <input type="text" id="zenkai_gonyukin"   class="txt txt_right txt_kin" value="<?= h(number_format($arrOmoteData['前回ご入金額'])) ?>">
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_zenkai_gonyukin'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_zenkai_gonyukin']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                                  <input type="text" id="tyosei_kingaku"    class="txt txt_right txt_kin" value="<?= h(number_format($arrDataParams['調整金額'])) ?>">
                                  <?php else: ?>
                                  <input type="text" id="tyosei_kingaku"    class="txt txt_right txt_kin" value="<?= h(number_format($arrOmoteData['調整金額'])) ?>">
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_tyosei_kingaku'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_tyosei_kingaku']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                                  <input type="text" id="kurikoshi_kingaku" class="txt txt_right disabled" value="<?= h(number_format($arrDataParams['差引繰越金額'])) ?>" readonly>
                                  <?php else: ?>
                                  <input type="text" id="kurikoshi_kingaku" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['差引繰越金額'])) ?>" readonly>
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_kurikoshi_kingaku'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_kurikoshi_kingaku']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                                  <input type="text" id="sonota1"           class="txt <?= empty($arrOmoteData['その他金額１（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額１（タイトル）'])? "----------": number_format($arrDataParams['その他金額１'])) ?>" <?= empty($arrOmoteData['その他金額１（タイトル）'])? 'readonly': '' ?>>
                                  <?php else: ?>
                                  <input type="text" id="sonota1"           class="txt <?= empty($arrOmoteData['その他金額１（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額１（タイトル）'])? "----------": number_format($arrOmoteData['その他金額１'])) ?>" <?= empty($arrOmoteData['その他金額１（タイトル）'])? 'readonly': '' ?>>
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_sonota1'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_sonota1']) ?></span>
                                  <?php endif; ?>
                                </td>
                              </tr>
                            </tbody>
                            <thead class="table_thead">
                              <tr>
                                <th><?= h(empty($arrOmoteData['その他金額２（タイトル）'])? "**********": $arrOmoteData['その他金額２（タイトル）']) ?></th>
                                <th><?= h(empty($arrOmoteData['その他金額３（タイトル）'])? "**********": $arrOmoteData['その他金額３（タイトル）']) ?></th>
                                <th><?= h(empty($arrOmoteData['その他金額４（タイトル）'])? "**********": $arrOmoteData['その他金額４（タイトル）']) ?></th>
                                <th><?= h(empty($arrOmoteData['その他金額５（タイトル）'])? "**********": $arrOmoteData['その他金額５（タイトル）']) ?></th>
                                <th><?= h(empty($arrOmoteData['その他金額６（タイトル）'])? "**********": $arrOmoteData['その他金額６（タイトル）']) ?></th>
                              </tr>
                            </thead>
                            <tbody class='table_body odd'>
                              <tr class='table_tr'>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                                  <input type="text" id="sonota2"            class="txt <?= empty($arrOmoteData['その他金額２（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額２（タイトル）'])? "----------": number_format($arrDataParams['その他金額２'])) ?>" <?= empty($arrOmoteData['その他金額２（タイトル）'])? 'readonly': '' ?>>
                                  <?php else: ?>
                                  <input type="text" id="sonota2"            class="txt <?= empty($arrOmoteData['その他金額２（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額２（タイトル）'])? "----------": number_format($arrOmoteData['その他金額２'])) ?>" <?= empty($arrOmoteData['その他金額２（タイトル）'])? 'readonly': '' ?>>
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_sonota2'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_sonota2']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                                  <input type="text" id="sonota3"            class="txt <?= empty($arrOmoteData['その他金額３（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額３（タイトル）'])? "----------": number_format($arrDataParams['その他金額３'])) ?>" <?= empty($arrOmoteData['その他金額３（タイトル）'])? 'readonly': '' ?>>
                                  <?php else: ?>
                                  <input type="text" id="sonota3"            class="txt <?= empty($arrOmoteData['その他金額３（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額３（タイトル）'])? "----------": number_format($arrOmoteData['その他金額３'])) ?>" <?= empty($arrOmoteData['その他金額３（タイトル）'])? 'readonly': '' ?>>
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_sonota3'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_sonota3']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                                  <input type="text" id="sonota4"            class="txt <?= empty($arrOmoteData['その他金額４（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額４（タイトル）'])? "----------": number_format($arrDataParams['その他金額４'])) ?>" <?= empty($arrOmoteData['その他金額４（タイトル）'])? 'readonly': '' ?>>
                                  <?php else: ?>
                                  <input type="text" id="sonota4"            class="txt <?= empty($arrOmoteData['その他金額４（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額４（タイトル）'])? "----------": number_format($arrOmoteData['その他金額４'])) ?>" <?= empty($arrOmoteData['その他金額４（タイトル）'])? 'readonly': '' ?>>
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_sonota4'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_sonota4']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?> 
                                  <input type="text" id="sonota5"            class="txt <?= empty($arrOmoteData['その他金額５（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額５（タイトル）'])? "----------": number_format($arrDataParams['その他金額５'])) ?>" <?= empty($arrOmoteData['その他金額５（タイトル）'])? 'readonly': '' ?>>
                                  <?php else: ?>
                                  <input type="text" id="sonota5"            class="txt <?= empty($arrOmoteData['その他金額５（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額５（タイトル）'])? "----------": number_format($arrOmoteData['その他金額５'])) ?>" <?= empty($arrOmoteData['その他金額５（タイトル）'])? 'readonly': '' ?>>
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_sonota5'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_sonota5']) ?></span>
                                  <?php endif; ?>
                                </td>
                                <td>
                                  <?php if(!empty($arrErrorList['fields']['insert']) || !empty($arrErrorList['area'])): ?>
                                  <input type="text" id="sonota6"            class="txt <?= empty($arrOmoteData['その他金額６（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額６（タイトル）'])? "----------": number_format($arrDataParams['その他金額６'])) ?>" <?= empty($arrOmoteData['その他金額６（タイトル）'])? 'readonly': '' ?>>
                                  <?php else: ?>
                                  <input type="text" id="sonota6"            class="txt <?= empty($arrOmoteData['その他金額６（タイトル）'])? 'disabled txt_center': 'txt_kin txt_right' ?>" value="<?= h(empty($arrOmoteData['その他金額６（タイトル）'])? "----------": number_format($arrOmoteData['その他金額６'])) ?>" <?= empty($arrOmoteData['その他金額６（タイトル）'])? 'readonly': '' ?>>
                                  <?php endif; ?>
                                  <?php if(!empty($arrErrorList['fields']['insert']['hid_sonota6'])): ?>
                                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_sonota6']) ?></span>
                                  <?php endif; ?>
                                </td>
                              </tr>
                            </tbody>
                          </table>
                        </div>
                        <div>
                          <table class="w100 table_label">
                            <colgroup>
                              <col class='w15'><!-- 消費税区分 -->
                              <col class='w20'><!-- 請求金額 (税抜) -->
                              <col class='w20'><!-- 消費税額 -->
                              <col class='w20'><!-- 請求金額 (税込) -->
                              <col class='w25'><!-- 請求金額 (税込) 合計 -->
                            </colgroup>
                            <thead class="table_thead2">
                              <tr>
                                <th>消費税区分</th>
                                <th>今回<br>請求金額 (税抜)</th>
                                <th>消費税額</th>
                                <th>今回<br>請求金額 (税込)</th>
                                <th>今回<br>請求金額 (税込) 合計</th>
                              </tr>
                            </thead>
                            <?php
                            //今回請求金額 (税込) 合計枠計算
                            $intRowspan = 5 - (!empty($arrOmoteData['税区分３消費税区分']) && $arrOmoteData['税区分３今回請求金額（税抜）'] !== "0"? 0: 1) - (!empty($arrOmoteData['税区分４消費税区分']) && $arrOmoteData['税区分４今回請求金額（税込）'] !== "0"? 0: 1) - (!empty($arrOmoteData['税区分５消費税区分']) && $arrOmoteData['税区分５今回請求金額（税抜）'] !== "0"? 0: 1);
                            $intRowHeight = $intRowspan * 33;
                            ?>
                            <tbody class='table_body odd'>
                              <tr class='table_tr'>
                                <td class="td_div disabled txt_center"><?= h($arrOmoteData['税区分１消費税区分']) ?></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分１今回請求金額（税抜）'])) ?>" readonly></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分１消費税額'])) ?>" readonly></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分１今回請求金額（税込）'])) ?>" readonly></td>
                                <td rowspan="<?= $intRowspan ?>"><input type="text" id="konkai_seikyukingaku_gokei" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['今回請求金額（税込）合計'])) ?>" readonly style="height: <?= $intRowHeight ?>px;"></td>
                              </tr>
                              <tr class='table_tr'>
                                <td class="td_div disabled txt_center"><?= h($arrOmoteData['税区分２消費税区分']) ?></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分２今回請求金額（税抜）'])) ?>" readonly></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分２消費税額'])) ?>" readonly></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分２今回請求金額（税込）'])) ?>" readonly></td>
                              </tr>
                              <?php if(!empty($arrOmoteData['税区分３消費税区分']) && $arrOmoteData['税区分３今回請求金額（税抜）'] !== "0"): ?>
                              <tr class='table_tr'>
                                <td class="td_div disabled txt_center"><?= h($arrOmoteData['税区分３消費税区分']) ?></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分３今回請求金額（税抜）'])) ?>" readonly></td>
                                <td><input type="text" class="txt txt_center disabled" value="-" readonly></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分３今回請求金額（税込）'])) ?>" readonly></td>
                              </tr>
                              <?php endif ?>
                              <?php if(!empty($arrOmoteData['税区分４消費税区分']) && $arrOmoteData['税区分４今回請求金額（税抜）'] !== "0"): ?>
                              <tr class='table_tr'>
                                <td class="td_div disabled txt_center"><?= h($arrOmoteData['税区分４消費税区分']) ?></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分４今回請求金額（税抜）'])) ?>" readonly></td>
                                <td><input type="text" class="txt txt_center disabled" value="-" readonly></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分４今回請求金額（税込）'])) ?>" readonly></td>
                              </tr>
                              <?php endif ?>
                              <?php if(!empty($arrOmoteData['税区分５消費税区分']) && $arrOmoteData['税区分５今回請求金額（税抜）'] !== "0"): ?>
                              <tr class='table_tr'>
                                <td class="td_div disabled txt_center"><?= h($arrOmoteData['税区分５消費税区分']) ?></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分５今回請求金額（税抜）'])) ?>" readonly></td>
                                <td><input type="text" class="txt txt_center disabled" value="-" readonly></td>
                                <td><input type="text" class="txt txt_right disabled" value="<?= h(number_format($arrOmoteData['税区分５今回請求金額（税込）'])) ?>" readonly></td>
                              </tr>
                              <?php endif ?>
                            </tbody>
                          </table>
                        </div>
                      </div>
                    </dd>
                  </dl>
                  <dl class="table_input table_margin">
                    <dt>
                      備考
                    </dt>
                    <dd class="item1">
                      <?php if(!empty($arrErrorList['fields']['insert'])): ?>
                      <textarea class="txt w100 txt_area2" id="txt_Biko" name="txt_Biko"><?= h($arrDataParams['備考']) ?></textarea>
                      <?php else: ?>
                      <textarea class="txt w100 txt_area2" id="txt_Biko" name="txt_Biko"><?= h($arrOmoteData['備考']) ?></textarea>
                      <?php endif; ?>
                      <?php if(!empty($arrErrorList['fields']['insert']['hid_biko'])): ?>
                      <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['hid_biko']) ?></span>
                      <?php endif; ?>
                    </dd>
                  </dl>
                  <dl class="table_input table_margin">
                    <dt>
                      添付資料
                    </dt>
                    <dd class="item1 flex" style="flex-direction: column;">
                      <div style="display: flex; flex-direction: row;">
                        <div class="txt w30 font_bold">
                          <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID1'])): ?>
                            <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID1'] ?>");'><?= $arrOmoteData['添付資料１名称'] ?></a>
                          <?php else: ?>&nbsp;<?php endif ?>
                        </div>
                        <?php if(!empty($arrOmoteData['資料添付ボタン'])): ?>
                        &nbsp;<a href="javascript:void(0);" id="btn_tenpu" name="btn_tenpu" class="btn btn_green js_open_temp no_loading">資料添付</a>
                        <?php endif ?>
                      </div>
                      <div class="txt w30 font_bold">
                        <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID2'])): ?>
                          <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID2'] ?>");'><?= $arrOmoteData['添付資料２名称'] ?></a>
                        <?php else: ?>&nbsp;<?php endif ?>
                      </div>
                      <div class="txt w30 font_bold">
                        <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID3'])): ?>
                          <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID3'] ?>");'><?= $arrOmoteData['添付資料３名称'] ?></a>
                        <?php else: ?>&nbsp;<?php endif ?>
                      </div>
                      <div class="txt w30 font_bold">
                        <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID4'])): ?>
                          <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID4'] ?>");'><?= $arrOmoteData['添付資料４名称'] ?></a>
                        <?php else: ?>&nbsp;<?php endif ?>
                      </div>
                      <div class="txt w30 font_bold">
                        <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID5'])): ?>
                          <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID5'] ?>");'><?= $arrOmoteData['添付資料５名称'] ?></a>
                        <?php else: ?>&nbsp;<?php endif ?>
                      </div>
                    </dd>
                  </dl>
                  <?php if($arrOmoteData['承認ﾌﾛｰ利用有無'] === "1"): ?>
                  <?php if($arrOmoteData['最新ﾌﾗｸﾞ'] && $shouninUserChk): ?>
                  <dl class="table_input table_margin">
                    <dt>
                      承認コメント
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" id="txt_shonin_comment" name="txt_shonin_comment" class="txt w100 font_bold" value="<?= h($strDefaultSyoninMsg) ?>">
                    </dd>
                  </dl>
                  <?php endif ?>
                  <?php endif ?>

                  <?php if($objHelperPagingData->data): ?>
                  <?= $this->AspitSeikyu->viewPageIndex('page_index_goto_page_ashw018', '行数') ?>
                  <?php
                  switch($arrOmoteData['消費税計算単位'])
                  {
                    case "企業単位":
                    case "店舗部門単位":
                  ?>
                  <div class='list_area'>
                    <table>
                      <colgroup>
                        <col class='w60'><!-- 摘要 -->
                        <col class='w10'><!-- 8%軽 対象 -->
                        <col class='w10'><!-- 10% 対象 -->
                        <col class='w10'><!-- 課税対象外 -->
                        <col class='w10'><!-- 金額(税抜) -->
                      </colgroup>
                      <thead>
                        <tr>
                          <th>摘要</th>
                          <th>8%軽 対象</th>
                          <th>10% 対象</th>
                          <th>課税対象外</th>
                          <th>金額(税抜)</th>
                        </tr>
                      </thead>
                      <tbody class="odd">
                        <?php
                        $strKaiso1 = "";
                        $strKaiso1Old = "";
                        $strKaiso2 = "";
                        $strKaiso2Old = "";
                        $strGokei = "";
                        $strGokeiOld = "";
                        foreach ($objHelperPagingData->data as $row):
                          $strKaiso1 = $row['摘要集計１階層CD'] . " " . $row['摘要集計１階層名称'];
                          if($strKaiso1Old === $strKaiso1) $strKaiso1 = "";
                          else $strKaiso1Old = $strKaiso1;
                          $strKaiso2 = $row['摘要集計２階層CD（１段ネスト）'] . " " . $row['摘要集計２階層名称（１段ネスト）'];
                          if($strKaiso2Old === $strKaiso2) $strKaiso2 = "";
                          else $strKaiso2Old = $strKaiso2;
                          $strGokei = $row['合計タイトル'];
                          if($strGokeiOld === $strGokei) $strGokei = "";
                          else $strGokeiOld = $strGokei;
                          ?>
                          <tr>
                            <?php if($row['ﾚｺｰﾄﾞ区分'] == 9): ?>
                            <td class="txt_right">
                            <?php else: ?>
                            <td>
                            <?php endif ?>
                              <?php if($row['ﾚｺｰﾄﾞ区分'] == 3) echo "　"; ?>
                              <?= h($strKaiso1) ?>
                              <?= h($strKaiso2) ?>
                              <?= h($strGokei) ?>
                              <?php if($row['ﾚｺｰﾄﾞ区分'] == 9) echo "　"; ?>
                            </td>
                            <?php if(empty($row['軽減税率対象金額']) && empty($row['標準税率対象金額']) && empty($row['課税対象外対象金額']) && empty($row['金額（税抜）'])): ?>
                              <td>&nbsp;</td>
                              <td>&nbsp;</td>
                              <td>&nbsp;</td>
                              <td>&nbsp;</td>
                            <?php elseif(in_array($row['ﾚｺｰﾄﾞ区分'], [1, 2, 3])): ?>
                              <td class="txt_right"><?= (empty($row['軽減税率対象金額']))?   '&nbsp;': h(number_format((int)$row['軽減税率対象金額'])) ?></td>
                              <td class="txt_right"><?= (empty($row['標準税率対象金額']))?   '&nbsp;': h(number_format((int)$row['標準税率対象金額'])) ?></td>
                              <td class="txt_right"><?= (empty($row['課税対象外対象金額']))? '&nbsp;': h(number_format((int)$row['課税対象外対象金額'])) ?></td>
                              <td class="txt_right"><?= (empty($row['金額（税抜）']))?       '&nbsp;': h(number_format((int)$row['金額（税抜）'])) ?></td>
                            <?php else: ?>
                              <td class="txt_right"><?= h(number_format((int)$row['軽減税率対象金額'])) ?></td>
                              <td class="txt_right"><?= h(number_format((int)$row['標準税率対象金額'])) ?></td>
                              <td class="txt_right"><?= h(number_format((int)$row['課税対象外対象金額'])) ?></td>
                              <td class="txt_right"><?= h(number_format((int)$row['金額（税抜）'])) ?></td>
                            <?php endif ?>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                  <?php
                      break;
                    case "伝票単位":
                  ?>
                  <div class='list_area'>
                    <table>
                      <colgroup>
                        <col class='w40'><!-- 摘要 -->
                        <col class='w10'><!-- 伝票日付 -->
                        <col class='w10'><!-- 伝票番号 -->
                        <col class='w10'><!-- 8%軽 対象 -->
                        <col class='w10'><!-- 10% 対象 -->
                        <col class='w10'><!-- 課税対象外 -->
                        <col class='w10'><!-- 金額(税抜) -->
                      </colgroup>
                      <thead>
                        <tr>
                          <th>摘要</th>
                          <th>伝票日付</th>
                          <th>伝票番号</th>
                          <th>8%軽 対象</th>
                          <th>10% 対象</th>
                          <th>課税対象外</th>
                          <th>金額(税抜)</th>
                        </tr>
                      </thead>
                      <tbody class="odd">
                        <?php
                        $strKaiso1 = "";
                        $strKaiso1Old = "";
                        $strKaiso2 = "";
                        $strKaiso2Old = "";
                        $strGokei = "";
                        $strGokeiOld = "";
                        foreach ($objHelperPagingData->data as $row):
                          $strKaiso1 = $row['摘要集計１階層CD'] . " " . $row['摘要集計１階層名称'];
                          if($strKaiso1Old === $strKaiso1) $strKaiso1 = "";
                          else $strKaiso1Old = $strKaiso1;
                          $strKaiso2 = $row['摘要集計２階層CD（１段ネスト）'] . " " . $row['摘要集計２階層名称（１段ネスト）'];
                          if($strKaiso2Old === $strKaiso2) $strKaiso2 = "";
                          else $strKaiso2Old = $strKaiso2;
                          $strGokei = $row['合計タイトル'];
                          if($strGokeiOld === $strGokei) $strGokei = "";
                          else $strGokeiOld = $strGokei;
                          ?>
                          <tr>
                            <?php if($row['ﾚｺｰﾄﾞ区分'] == 9): ?>
                            <td class="txt_right">
                            <?php else: ?>
                            <td>
                            <?php endif ?>
                              <?php if($row['ﾚｺｰﾄﾞ区分'] == 3) echo "　"; ?>
                              <?= h($strKaiso1) ?>
                              <?= h($strKaiso2) ?>
                              <?= h($strGokei) ?>
                            </td>
                            <td class="txt_center"><?= h($row['伝票日付']) ?></td>
                            <td class="txt_center"><?= h($row['伝票番号']) ?></td>
                            <?php if(empty($row['軽減税率対象金額']) && empty($row['標準税率対象金額']) && empty($row['課税対象外対象金額']) && empty($row['金額（税抜）'])): ?>
                              <td>&nbsp;</td>
                              <td>&nbsp;</td>
                              <td>&nbsp;</td>
                              <td>&nbsp;</td>
                            <?php elseif(in_array($row['ﾚｺｰﾄﾞ区分'], [1, 2, 3])): ?>
                              <td class="txt_right"><?= (empty($row['軽減税率対象金額']))?   '&nbsp;': h(number_format((int)$row['軽減税率対象金額'])) ?></td>
                              <td class="txt_right"><?= (empty($row['標準税率対象金額']))?   '&nbsp;': h(number_format((int)$row['標準税率対象金額'])) ?></td>
                              <td class="txt_right"><?= (empty($row['課税対象外対象金額']))? '&nbsp;': h(number_format((int)$row['課税対象外対象金額'])) ?></td>
                              <td class="txt_right"><?= (empty($row['金額（税抜）']))?       '&nbsp;': h(number_format((int)$row['金額（税抜）'])) ?></td>
                            <?php else: ?>
                              <td class="txt_right"><?= h(number_format((int)$row['軽減税率対象金額'])) ?></td>
                              <td class="txt_right"><?= h(number_format((int)$row['標準税率対象金額'])) ?></td>
                              <td class="txt_right"><?= h(number_format((int)$row['課税対象外対象金額'])) ?></td>
                              <td class="txt_right"><?= h(number_format((int)$row['金額（税抜）'])) ?></td>
                            <?php endif ?>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                  <?php
                      break;
                  }
                  ?>
                </div>
                <?php else: ?>
                <div class="nodata">データはありません。</div>
                <?php endif; ?>
                <div class='btn_area_commit'>
                  <ul style="display: flex; flex-direction: row; gap: 10px;">
                    <?php if(!$arrOmoteData['削除ﾌﾗｸﾞ']): ?>
                      <li><a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>');">プレビュー</a></li>
                      <li>　　　</li>
                    <?php endif ?>
                  <?php if($arrOmoteData['承認ﾌﾛｰ利用有無'] === "1"): ?>
                    <?php if($arrOmoteData['最新ﾌﾗｸﾞ'] && $shouninUserChk): ?>
                      <li><a href="javascript:void(0);" id="btn_shonin" name="btn_shonin" class="btn btn_green">承認</a></li>
                      <li><a href="javascript:void(0);" id="btn_sashimodoshi" name="btn_sashimodoshi" class="btn btn_green no_loading">差戻</a></li>
                    <?php endif ?>
                  <?php endif ?>
                  </ul>
                </div>

                <!-- オーバーレイ -->
                <div id="overlay" class="overlay"></div>
                <!-- モーダルウィンドウ -->
                <div id="modal_window_temp_area" class="modal_window_temp">
                  <div id="upfile_area">
                    <div id="input_file_area">
                      <!-- ドラッグ&ドロップエリア -->
                      <p id="drop_area">ここにファイルをドロップしてください<br>または</p>
                      <!-- 通常のinput[type=file] -->
                      <div id="upload_area">
                        <!-- <input type="file" name="fil_upload" id="fil_upload"> -->
                        <input type="file" name="fil_upload" id="fil_upload" >
                        <div id="btn_select_file"><span>ファイルを選択する</span></div>
                      </div>
                    </div>
                  </div>
                  <div class="file_data_area"></div>
                  <div class="modal_btn">
                    <a href="javascript:void(0);" class="btn btn_green btn_confirm no_loading">確定</a>
                    <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
                  </div>
                </div>

                <div class="modal_window_tantousha" style="display: none;">
                  <dl>
                    <dt class="font_bold">承認担当者</dt>
                    <dd>
                        <?= $this->Form->control('sel_approval_manager', [
                          'type' => 'select',
                          'id' => 'sel_approval_manager',
                          'class' => 'w300',
                          'label' => false,
                          'value' => '',
                          'options' => $arrTantoshaList
                        ]) ?>
                    </dd>
                  </dl>
                  <div class="modal_btn" style="gap: 30px;">
                    <a href="javascript:void(0);" class="btn btn_green no_loading" id="change_tantosha">変更</a>
                    <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
                  </div>
                </div>

                <div class="modal_window_release" style="display: none;">
                  <dl>
                    <dd>
                        <input type="radio" name="reception_status" value="1" id="reception_status1" checked>
                        <label for="reception_status1" class="radio_label">即時公開</label>
                    </dd>
                    <dd>
                        <input type="radio" name="reception_status" value="2" id="reception_status2">
                        <label for="reception_status2" class="radio_label">公開日時指定</label>
                    </dd>
                    <dd class="modal_window_release_flex">
                      <?= $this->Form->control('txt_KoukaiDate', [
                        'type' => 'text',
                        'id' => 'txt_KoukaiDate',
                        'class' => 'txt txt_calendar w90',
                        'label' => false,
                        'value' => '',
                        'templates' => ['inputContainer' => '{{content}}'],
                        'autocomplete' => 'off',
                        'disabled' => true,
                      ]) ?>

                      <div class="cp_ipselect cp_sl02 modal_window_release_flex_margin ">
                      <?= $this->Form->control('sel_Hour', [
                        'type' => 'select',
                        'id' => 'sel_Hour',
                        'class' => 'js-select',
                        'label' => false,
                        'options' => $arrHourList,
                        'disabled' => true,
                      ]); ?>
                      </div>
                      ：
                      <div class="cp_ipselect cp_sl02 ">
                      <?= $this->Form->control('sel_Minits', [
                        'type' => 'select',
                        'id' => 'sel_Minits',
                        'class' => 'js-select',
                        'label' => false,
                        'options' => $arrMinitsList,
                        'disabled' => true,
                      ]); ?>
                      </div>
                    </dd>
                    <dt class="font_bold" style="margin-top: 10px;">公開コメント</dt>
                    <dd>
                        <?= $this->Form->control('txt_release_message', [
                          'type' => 'text',
                          'id' => 'txt_release_message',
                          'class' => 'txt w100',
                          'maxlength' => "50",
                          'label' => false,
                          'value' => '',
                          'templates' => ['inputContainer' => '{{content}}'],
                        ]) ?>
                    </dd>
                  </dl>
                  <div class="modal_btn" style="gap: 20px;">
                    <a href="javascript:void(0);" class="btn btn_green no_loading" id="change_release">公開</a>
                    <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
                  </div>
                </div>

                <div class="modal_window_pdf">
                  <div class="pdf_preview_div" id="pdf_preview_div"></div>
                  <br /><br />
                  <div class="modal_btn">
                    <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
                  </div>
                </div>
              <?= $this->AspitFood->formEnd(); ?>
              <?= $this->AspitFood->formCreate(NULL, [
                'id'  => 'gotoAshw017Form', 'type' => 'post', 'target' => '',
                'url' => $this->Url->build(['controller' => 'ashw017', 'prefix' => 'food/seikyu', '_base' =>false])
              ]); ?>
                <?= $this->AspitFood->hidden('form_type', ['val' => "back"]); ?>
                <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
                  <?php if (is_array($key[2]) === true) : ?>
                    <?php foreach($key[2] as $strVal): ?>
                      <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
                    <?php endforeach ?>
                  <?php else : ?>
                    <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
                  <?php endif ?>
                <?php endforeach ?>
              <?= $this->AspitFood->formEnd(); ?>
            </div><!-- <div class="contents_inner"></div> -->
          </div><!-- <div class="contents"> -->
        </div><!-- <div class="tabs"></div> -->
      </div>