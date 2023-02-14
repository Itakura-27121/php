<script>
  editData = <?= json_encode($objPagingData->data) ?>;
</script>
<?php
  //画面毎のcss、jsはここで指定
  $this->append('localCss', $this->Html->css('food/seikyu/asuw008.css',['timestamp' => 'force']));
  $this->append('localScripts', $this->Html->script('food/seikyu/asuw008.js',['timestamp' => 'force']));
  $json_arrCheckedList = json_encode($arrCheckedList);
  $json_arrHakkoKaiso2CdList = json_encode($arrHakkoKaiso2CdList);
?>
<script type="text/javascript">
  js_arrCheckedList = <?php echo $json_arrCheckedList; ?>;
  js_arrHakkoKaiso2CdList = <?php echo $json_arrHakkoKaiso2CdList; ?>;
  //検索条件
  strHakkoKaiso2Cd = '<?=$strHakkoKaiso2Cd ?>';
  //デフォルト承認メッセージ
  strDefaultSyoninMsg = '<?=$strDefaultSyoninMsg ?>';
</script>
<div class="main_inner">
  <div class="tabs">
    <div class="contents">
      <div class="contents_inner">
        <?php //相関エラー表示 ?>
        <?php if(!empty($arrErrorList['area'])): ?>
        <div class='error_area'>
          <ul>
            <li><?= implode('</li><li>', $arrErrorList['area']) ?></li>
          </ul>
        </div>
        <?php elseif(!empty($arrSuccessList)): ?>
          <div class='success_area'>
            <ul>
              <li><?= implode('</li><li>', $arrSuccessList) ?></li>
            </ul>
          </div>
        <?php endif; ?>
        <?php ///相関エラー表示 ?>
        <?= $this->AspitFood->formCreate('search_form', ['type' => 'post', 'id' => 'search_form', 'class' => 'search_form']); ?>
          <input type="hidden" name="now_page" id="now_page" value="<?= h($objPagingData->page) ?>">
          <input type="hidden" name="hid_Asuw008_now_page" id="now_page" value="<?= h($objPagingData->page) ?>">

          <input type="hidden" name="hid_seikyusyo_no" id="hid_seikyusyo_no" value="">
          <input type="hidden" name="hid_kaitei_no" id="hid_kaitei_no" value="">
          <input type="hidden" name="hid_kaiso1_cd" id="hid_kaiso1_cd" value="">
          <input type="hidden" name="hid_riyosya_kbn" id="hid_riyosya_kbn" value="">
          <input type="hidden" name="form_type" id="form_type" value="">
          <input type="hidden" name="json_arrCheckedList" id="json_arrCheckedList" value="">
          <input type="hidden" name="hid_Asuw008_arrCheckedList" id="hid_Asuw008_arrCheckedList" value="">
          <input type="hidden" name="hid_tenpu_download_uuid" id="hid_tenpu_download_uuid" value="">

          <?php //検索結果があれば検索フォームをたたむ ?>
          <?php if($arrSearchParams['bol_searched']): ?>
          <div class='search_conditions_area' style="display: none;">
          <?php else: ?>
          <div class='search_conditions_area'>
          <?php endif; ?>
          <dl class="table_input">
            <dt>
              表示件数
            </dt>
            <dd class="item1 flex">
              <div class="cp_ipselect cp_sl02 w10">
                <?php if($objPagingData->limitList): ?>
                  <?= $this->AspitSeikyu->viewListLine('sel_DispNum', 'sel_DispNum', 'js-select', $arrSearchParams['sel_DispNum']) ?>
                <?php endif; ?>
              </div>
              <?php if(!empty($arrErrorList['fields']['search']['sel_DispNum'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_DispNum']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Asuw008_DispNum" value="<?= $arrSearchParams['sel_DispNum'] ?>">
            </dd>
            <?php if($bolAllKaisoFlg): ?>
              <dt>
                階層２
                <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
              </dt>
              <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_Kaiso2Cd" name="sel_Kaiso2Cd" class='js_kaiso2cd'>
                    <option value='0' data-name=''>&nbsp;</option>
                    <?php foreach($arrKaiso2CDList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_Kaiso2Cd']) echo "selected" ?>><?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                      <span class='select_label'></span>
                      <?php if(!empty($arrErrorList['fields']['search']['sel_Kaiso2Cd'])): ?>
                      <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_Kaiso2Cd']) ?></span>
                      <?php endif; ?>
                </div>
                <input type="hidden" name="hid_Asuw008_Kaiso2Cd" value="<?= $arrSearchParams['sel_Kaiso2Cd'] ?>">
              </dd>
            <?php endif; ?>
            <dt>
            発行側　階層１
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?>
            </dt>
            <dd class="item1 selbox_relative">
              <div class="w91">
                <select id="sel_HakkoKaiso1Cd" name="sel_HakkoKaiso1Cd" class='js_hakko_kaiso1cd'>
                  <option value='' data-name=''>&nbsp;</option>
                  <?php foreach($arrHakkoKaiso1CdList as $row): ?>
                  <option value="<?= h($row['階層1CD']) ?>,<?= h($row['利用者区分']) ?>" data-name='<?= h($row['名称']) ?>' <?php if($row['階層1CD'] == explode(',',$arrSearchParams['sel_HakkoKaiso1Cd'])[0]) echo "selected" ?>><?= h($row['名称']) ?></option>
                  <?php endforeach; ?>
                </select>
                <span class='select_label'></span>
                <?php if(!empty($arrErrorList['fields']['search']['sel_HakkoKaiso1Cd'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_HakkoKaiso1Cd']) ?></span>
                <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Asuw008_HakkoKaiso1Cd" value="<?= explode(',',$arrSearchParams['sel_HakkoKaiso1Cd'])[0] ?>">
            </dd>
            <dt>
            発行側　階層２
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "3") ?>
            </dt>
            <dd class="item1 selbox_relative">
              <div class="w91">
                <?= $this->Form->control('sel_HakkoKaiso2Cd', [
                  'type' => 'select',
                  'id' => 'sel_HakkoKaiso2Cd',
                  'class' => 'js_hakko_kaiso2cd',
                  'label' => false,
                ]) ?>
                <?php if(!empty($arrErrorList['fields']['search']['sel_HakkoKaiso2Cd'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_HakkoKaiso2Cd']) ?></span>
                <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Asuw008_HakkoKaiso2Cd" value="<?= $arrSearchParams['sel_HakkoKaiso2Cd'] ?>">
            </dd>
            <dt>
              発行日
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_HakkouDateSt', [
                'type' => 'text',
                'id' => 'txt_HakkouDateSt',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_HakkouDateSt'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>　　～　
              <?= $this->Form->control('txt_HakkouDateEd', [
                'type' => 'text',
                'id' => 'txt_HakkouDateEd',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_HakkouDateEd'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_HakkouDateSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_HakkouDateSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Asuw008_HakkouDateSt" value="<?= $arrSearchParams['txt_HakkouDateSt'] ?>">
              <input type="hidden" name="hid_Asuw008_HakkouDateEd" value="<?= $arrSearchParams['txt_HakkouDateEd'] ?>">
            </dd>
            <dt>
              締日
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_ShimeDateSt', [
                'type' => 'text',
                'id' => 'txt_ShimeDateSt',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_ShimeDateSt'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>　　～　
              <?= $this->Form->control('txt_ShimeDateEd', [
                'type' => 'text',
                'id' => 'txt_ShimeDateEd',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_ShimeDateEd'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_ShimeDateSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_ShimeDateSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Asuw008_ShimeDateSt" value="<?= $arrSearchParams['txt_ShimeDateSt'] ?>">
              <input type="hidden" name="hid_Asuw008_ShimeDateEd" value="<?= $arrSearchParams['txt_ShimeDateEd'] ?>">
            </dd>
            <dt>
              入金期限
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_NyukinlimDateSt', [
                'type' => 'text',
                'id' => 'txt_NyukinlimDateSt',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_NyukinlimDateSt'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>　　～　
              <?= $this->Form->control('txt_NyukinlimDateEd', [
                'type' => 'text',
                'id' => 'txt_NyukinlimDateEd',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_NyukinlimDateEd'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_NyukinlimDateSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_NyukinlimDateSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Asuw008_NyukinlimDateSt" value="<?= $arrSearchParams['txt_NyukinlimDateSt'] ?>">
              <input type="hidden" name="hid_Asuw008_NyukinlimDateEd" value="<?= $arrSearchParams['txt_NyukinlimDateEd'] ?>">
            </dd>
            <dt>
              請求書番号
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_SeikyuNoSt', [
                'type' => 'text',
                'id' => 'txt_SeikyuNoSt',
                'class' => 'txt w15',
                'label' => false,
                'value' => $arrSearchParams['txt_SeikyuNoSt'],
                'maxlength' => "20",
                'templates' => ['inputContainer' => '{{content}}'],
              ]) ?>　　～　
              <?= $this->Form->control('txt_SeikyuNoEd', [
                'type' => 'text',
                'id' => 'txt_SeikyuNoEd',
                'class' => 'txt w15',
                'label' => false,
                'value' => $arrSearchParams['txt_SeikyuNoEd'],
                'maxlength' => "20",
                'templates' => ['inputContainer' => '{{content}}'],
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_SeikyuNoSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_SeikyuNoSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Asuw008_SeikyuNoSt" value="<?= $arrSearchParams['txt_SeikyuNoSt'] ?>">
              <input type="hidden" name="hid_Asuw008_SeikyuNoEd" value="<?= $arrSearchParams['txt_SeikyuNoEd'] ?>">
            </dd>
            <dt>
              請求金額(税込)
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_SeikyukinSt', [
                'type' => 'text',
                'id' => 'txt_SeikyukinSt',
                'class' => 'txt w12 txt_kin',
                'label' => false,
                'value' => $arrSearchParams['txt_SeikyukinSt'],
                'maxlength' => "14",
                'templates' => ['inputContainer' => '{{content}}'],
              ]) ?>　　～　
              <?= $this->Form->control('txt_SeikyukinEd', [
                'type' => 'text',
                'id' => 'txt_SeikyukinEd',
                'class' => 'txt w12 txt_kin',
                'label' => false,
                'value' => $arrSearchParams['txt_SeikyukinEd'],
                'maxlength' => "14",
                'templates' => ['inputContainer' => '{{content}}'],
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_SeikyukinSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_SeikyukinSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Asuw008_SeikyukinSt" value="<?= $arrSearchParams['txt_SeikyukinSt'] ?>">
              <input type="hidden" name="hid_Asuw008_SeikyukinEd" value="<?= $arrSearchParams['txt_SeikyukinEd'] ?>">
            </dd>
            <dt>
              確認状況
            </dt>
            <dd class="item1">
              <ul>
                <?= $this->Form->control('chk_kakunin_st', [
                    'type' => 'select',
                    'multiple' => 'checkbox',
                    'id' => 'chk_kakunin_st',
                    'class' => 'checkbox_input',
                    'options'=>$arrKakuninStList,
                    'label' => false,
                    'value' => $arrSearchParams['chk_kakunin_st'],
                    'templates' => [ 'checkboxWrapper' => '{{label}}',
                                    'inputContainer' => '{{content}}',
                                    'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                    "{{input}}<span class='checkbox_dummy_input'></span>".
                                    "<span class='checkbox_text'>{{text}}</span></label></li>",
                                  ],
                ]) ?>

                <div class="hidden_area">
                  <?= $this->Form->control('hid_Asuw008_kakunin_st', [
                      'type' => 'select',
                      'multiple' => 'checkbox',
                      'id' => 'hid_Asuw008_kakunin_st',
                      'class' => 'checkbox_input',
                      'options'=>$arrKakuninStList,
                      'label' => false,
                      'value' => $arrSearchParams['chk_kakunin_st'],
                      'templates' => [ 'checkboxWrapper' => '{{label}}',
                                      'inputContainer' => '{{content}}',
                                      'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                      "{{input}}<span class='checkbox_dummy_input'></span>".
                                      "<span class='checkbox_text'>{{text}}</span></label></li>",
                                    ],
                  ]) ?>

                </div>
              </ul>
            </dd>
            <dt>
              承認状況
            </dt>
            <dd class="item1">
              <ul>
                <?= $this->Form->control('chk_syonin_st', [
                    'type' => 'select',
                    'multiple' => 'checkbox',
                    'id' => 'chk_syonin_st',
                    'class' => 'checkbox_input',
                    'options'=>$arrSyoninStList,
                    'label' => false,
                    'value' => $arrSearchParams['chk_syonin_st'],
                    'templates' => [ 'checkboxWrapper' => '{{label}}',
                                    'inputContainer' => '{{content}}',
                                    'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                    "{{input}}<span class='checkbox_dummy_input'></span>".
                                    "<span class='checkbox_text'>{{text}}</span></label></li>",
                                  ],
                ]) ?>

                <div class="hidden_area">
                  <?= $this->Form->control('hid_Asuw008_syonin_st', [
                      'type' => 'select',
                      'multiple' => 'checkbox',
                      'id' => 'hid_Asuw008_syonin_st',
                      'class' => 'checkbox_input',
                      'options'=>$arrSyoninStList,
                      'label' => false,
                      'value' => $arrSearchParams['chk_syonin_st'],
                      'templates' => [ 'checkboxWrapper' => '{{label}}',
                                      'inputContainer' => '{{content}}',
                                      'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                      "{{input}}<span class='checkbox_dummy_input'></span>".
                                      "<span class='checkbox_text'>{{text}}</span></label></li>",
                                    ],
                  ]) ?>

                </div>
              </ul>
            </dd>
            <dt>
            承認担当者
            </dt>
            <dd class="item1 selbox_relative">
              <div class="w91">
                <select id="sel_Tanto" name="sel_Tanto" class='js_tanto'>
                  <option value='' data-name=''>&nbsp;</option>
                  <?php foreach($arrUserList as $key => $item): ?>
                  <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_Tanto']) echo "selected" ?>> <?= h($item) ?></option>
                  <?php endforeach; ?>
                </select>
                <span class='select_label'></span>
                <?php if(!empty($arrErrorList['fields']['search']['sel_Tanto'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_Tanto']) ?></span>
                <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Asuw008_Tanto" value="<?= $arrSearchParams['sel_Tanto'] ?>">
            </dd>
            <dt>
            承認有無
            </dt>
            <dd class="item1 selbox_relative">
                <div class="w91">
                  <select id="sel_SyoninUmu" name="sel_SyoninUmu" class='js_syoninumu'>
                    <option value='' data-name=''>&nbsp;</option>
                    <?php foreach($arrSyoninUmuList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if((string)$key === (string)$arrSearchParams['sel_SyoninUmu']) echo "selected" ?>> <?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                <?php if(!empty($arrErrorList['fields']['search']['sel_SyoninUmu'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_SyoninUmu']) ?></span>
                <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Asuw008_SyoninUmu" value="<?= $arrSearchParams['sel_SyoninUmu'] ?>">
            </dd>
            <dt>
              削除済請求書
            </dt>
            <dd class="item1">
              <ul>
                <?= $this->Form->control('chk_sakujo_flg', [
                    'type' => 'select',
                    'multiple' => 'checkbox',
                    'id' => 'chk_sakujo_flg',
                    'class' => 'checkbox_input',
                    'options'=>$arrSakujoFlg,
                    'label' => false,
                    'value' => $arrSearchParams['chk_sakujo_flg'],
                    'templates' => [ 'checkboxWrapper' => '{{label}}',
                                    'inputContainer' => '{{content}}',
                                    'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                    "{{input}}<span class='checkbox_dummy_input'></span>".
                                    "<span class='checkbox_text'>{{text}}</span></label></li>",
                                  ],
                ]) ?>

                <div class="hidden_area">
                  <?= $this->Form->control('hid_Asuw008_sakujo_flg', [
                      'type' => 'select',
                      'multiple' => 'checkbox',
                      'id' => 'hid_Asuw008_sakujo_flg',
                      'class' => 'checkbox_input',
                      'options'=>$arrSakujoFlg,
                      'label' => false,
                      'value' => $arrSearchParams['chk_sakujo_flg'],
                      'templates' => [ 'checkboxWrapper' => '{{label}}',
                                      'inputContainer' => '{{content}}',
                                      'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                      "{{input}}<span class='checkbox_dummy_input'></span>".
                                      "<span class='checkbox_text'>{{text}}</span></label></li>",
                                    ],
                  ]) ?>

                </div>
              </ul>
            </dd>
          </div>
          <div class="search_btn_area">
            <a href="javascript:searchFormSubmit();" class="btn btn_green btn_search">検索</a>
            <?php //リクエスト結果を表示時は検索フォームをたたむ ?>
            <?php if($arrSearchParams['bol_searched']): ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions close no_loading">▼詳細条件を表示する</a>
            <?php else: ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions open no_loading">▲詳細条件を非表示にする</a>
            <?php endif ?>
          </div>
          <div class="nop">&nbsp;</div>
          <!-- オーバーレイ -->
          <div id="overlay" class="overlay"></div>
          <!-- モーダルウィンドウ -->
          <div class="modal_window_confirm">
            <span class="form_message">選択された請求書を一括で既読にします。</span>
            <dl>
              <dd>
                <label class="checkbox_label modal_checkbox_label">
                    <input class="checkbox_input" type="checkbox" name="chk_ok_confirm">
                    <span class="checkbox_dummy_input"></span>
                    <span class="checkbox_text">内容に相違がないことを確認済みです。</span>
                </label>
                <span class="check_message">※チェックすると「確認」ボタンが活性化します。</span>
              </dd>
            </dl>
            <div class="modal_btn">
              <a href="javascript:void(0);" class="btn btn_gray transition no_loading" id="btn_confirm">確認</a>
              <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
            </div>
          </div>
          <div class="modal_window_approval">
            <span class="form_message">選択された請求書を一括で承認します。</span>
            <dl>
              <dt class="font_bold">承認コメント</dt>
              <dd>
                  <?= $this->Form->control('txt_approval_message', [
                    'type' => 'text',
                    'id' => 'txt_approval_message',
                    'class' => 'txt w100',
                    'maxlength' => "50",
                    'label' => false,
                    'value' => '',
                    'templates' => ['inputContainer' => '{{content}}'],
                  ]) ?>
              </dd>
              <dd>
                <label class="checkbox_label modal_checkbox_label">
                    <input class="checkbox_input" type="checkbox" name="chk_ok_approval">
                    <span class="checkbox_dummy_input"></span>
                    <span class="checkbox_text">内容に相違がないことを確認済みです。</span>
                </label>
                <span class="check_message">※チェックすると「承認」ボタンが活性化します。</span>
              </dd>
            </dl>
            <div class="modal_btn">
              <a href="javascript:void(0);" class="btn btn_gray transition no_loading" id="btn_approval">承認</a>
              <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
            </div>
          </div>
          <div class="modal_window_pdf">
            <div class="pdf_preview_div" id="pdf_preview_div">
            </div>
            <dl id="tenpu_file_hakko">
              <dt class="font_bold">添付ファイル（発行側）</dt>
              <dd>
                  <a hfef="javascript:void();">・XXXXXXX.pdf</a>
              </dd>
              <dd>
                  <a hfef="javascript:void();">・XXXXXXX.pdf</a>
              </dd>
            </dl>
            <dl id="tenpu_file_uketori">
              <dt class="font_bold">添付ファイル（受取側）</dt>
              <dd>
                  <a hfef="javascript:void();">・XXXXXXX.pdf</a>
              </dd>
            </dl>
            <div class="modal_btn">
              <input type="hidden" name="hid_riyosyakbn_pdf" id="hid_riyosyakbn_pdf" value="">
              <input type="hidden" name="hid_kaiso1cd_pdf" id="hid_kaiso1cd_pdf" value="">
              <input type="hidden" name="hid_seikyusyono_pdf" id="hid_seikyusyono_pdf" value="">
              <input type="hidden" name="hid_kaiteino_pdf" id="hid_kaiteino_pdf" value="">
              <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
            </div>
          </div>
        <?php //リクエストがあったら表示 ?>
        <?php if($arrSearchParams['bol_searched']): ?>
            <?php //検索結果が無い場合は、表示部中央赤文字「検索データはありませんでした。」を表示 ?>
            <?php if(!count($objPagingData->data)): ?>
            <div class="nodata">検索データはありませんでした。</div>
            <?php else: ?>
            <div class='btn_area'>
              <ul>
                <li>
                  <a href="javascript:void(0);" class="btn btn_green js_open_confirm no_loading">一括確認</a>
                </li>
                <li>
                  <a href="javascript:void(0);" class="btn btn_green js_open_approval no_loading">一括承認</a>
                </li>
                <li>
                  <a href="javascript:void(0);" class="btn btn_green no_loading" id="btn_output_csv">CSV出力</a>
                </li>
              </ul>
            </div>
            <div class='area_seikyu_kingaku_sum'>
              <table class="table_seikyu_kingaku_sum">
                <tr>
                  <th>請求合計金額（税込）</th>
                </tr>
                <tr>
                  <td><?= $strKingakuSum ?></td>
                </tr>
              </table>
            </div>
            <?= $this->AspitSeikyu->viewPageIndex() ?>
          <div class='list_area'>
            <table>
              <colgroup>
                <col class='w5'><!-- 選択 -->
                <col class='w10'><!-- 請求書番号 -->
                <col class='w10'><!-- コード -->
                <col class='w20'><!-- 営業所名 -->
                <col class='w20'><!-- 名称 -->
                <col class='w8'><!-- 日付 -->
                <col class='w10'><!-- ご請求金額（税込） -->
                <col class='w7'><!-- 処理状況 -->
                <col class='w5'><!-- 添付資料（発行側） -->
                <col class='w5'><!-- ODF -->
              </colgroup>
              <thead>
                <tr>
                  <th rowspan="4">
                      <label class="checkbox_label checkrow">
                        <input class="checkbox_input" type="checkbox" id="chk_Select_all">
                        <span class="checkbox_dummy_input"></span>
                      </label>
                  </th>
                  <th class="border_bottom_none">請求書番号</th>
                  <th class="border_bottom_none">階層2コード</th>
                  <th rowspan="4">階層2名称</th>
                  <th class="border_bottom_none">発行側階層1名称</th>
                  <th class="border_bottom_none">発行日</th>
                  <th rowspan="4">ご請求金額（税込）</th>
                  <th class="border_bottom_none">確認状況</th>
                  <th class="border_bottom_none">添付資料（発行側）</th>
                  <th rowspan="4"> </th>
                </tr>
                <tr>
                  <th class="border_topbottom_none">改訂番号</th>
                  <th class="border_topbottom_none">発行側階層1コード</th>
                  <th class="border_topbottom_none">発行側階層2名称</th>
                  <th class="border_topbottom_none">締日</th>
                  <th class="border_topbottom_none">承認状況</th>
                  <th class="border_topbottom_none">添付資料</th>
                </tr>
                <tr>
                  <th class="border_topbottom_none"> </th>
                  <th class="border_topbottom_none">発行側階層2コード</th>
                  <th class="border_topbottom_none">発行側階層3名称</th>
                  <th class="border_topbottom_none">入金期限</th>
                  <th class="border_topbottom_none">承認担当</th>
                  <th class="border_topbottom_none"> </th>
                </tr>
                <tr>
                  <th class="border_topbottom_none"> </th>
                  <th class="border_topbottom_none">発行側階層3コード</th>
                  <th class="border_topbottom_none"> </th>
                  <th class="border_topbottom_none"> </th>
                  <th class="border_topbottom_none"> </th>
                  <th class="border_topbottom_none"> </th>
                </tr>
              </thead>
              <tbody>
                <?php $cnt = 0; ?>
                <?php foreach ($objPagingData->data as $row): ?>
                  <?php switch(true):
                    case (int)$row['削除行フラグ'] === 1:
                      $strTrHtml = "<tr class='odd row4 deleted_row'>";
                      $strTrHtmlTopNone = "<tr class='odd row4 border_top_none deleted_row'>";
                  ?>
                  <?php break; ?>
                  <?php case (int)$row['未読行フラグ'] === 1:
                      $strTrHtml = "<tr class='odd row4 unread_row'>";
                      $strTrHtmlTopNone = "<tr class='odd row4 border_top_none unread_row'>";
                  ?>
                  <?php break; ?>
                  <?php default:
                      $strTrHtml = "<tr class='odd row4'>";
                      $strTrHtmlTopNone = "<tr class='odd row4 border_top_none'>";
                  ?>
                  <?php break; ?>
                  <?php endswitch; ?>
                  <?php echo $strTrHtml; ?>
                    <td rowspan="4">
                      <label class="checkbox_label checkrow">
                        <?php if((int)$row['チェックボックス非表示フラグ'] === 0): ?>
                          <input class="checkbox_input" type="checkbox" data-seikyuno="<?= h($row['請求書番号']) ?>" name="chk_Select[]" value="<?= h($row['利用者区分']) ?>,<?= h($row['階層1CD']) ?>,<?= h($row['請求書番号']) ?>"
                            <?php if($arrCheckedList[$row['請求書番号']]['check'] === 1): ?>
                              checked
                            <?php endif; ?>
                             >
                          <span class="checkbox_dummy_input"></span>
                        <?php endif; ?>
                      </label>
                    </td>
                    <td class="border_bottom_none"><a class="link" href="javascript:gotoSyosai('<?= h($row['請求書番号']) ?>',<?= h($row['改訂番号']) ?>,<?= h($row['階層1CD']) ?>,<?= h($row['利用者区分']) ?>);"><?= h($row['請求書番号']) ?></a></td>
                    <td class="border_bottom_none"><?= ($row['受取先階層2CD'] !== "0") ? h($row['受取先階層2CD']): "" ?></td>
                    <td rowspan="4"><?= h($row['受取先階層2名称']) ?></td>
                    <td class="border_bottom_none"><?= h($row['発行側階層1名称']) ?></td>
                    <td class="border_bottom_none">発:<?= h($row['発行日']) ?></td>
                    <td rowspan="4" class="kingaku_row"><?= h($row['請求金額']) ?></td>
                    <td class="border_bottom_none"><?= h($row['確認状況']) ?></td>
                    <td class="border_bottom_none"><?= h($row['添付資料_発行']) ?></td>
                    <td rowspan="4" class="pdf_cell"
                      data-riyosyakbn="<?= h($row['利用者区分']) ?>"
                      data-kaiso1cd="<?= h($row['階層1CD']) ?>"
                      data-seikyusyono="<?= h($row['請求書番号']) ?>"
                      data-kaiteino="<?= h($row['改訂番号']) ?>"
                      data-hakkotenpu_nm1="<?= h($row['発行添付ファイル1']) ?>"
                      data-hakkotenpu_nm2="<?= h($row['発行添付ファイル2']) ?>"
                      data-hakkotenpu_nm3="<?= h($row['発行添付ファイル3']) ?>"
                      data-hakkotenpu_nm4="<?= h($row['発行添付ファイル4']) ?>"
                      data-hakkotenpu_nm5="<?= h($row['発行添付ファイル5']) ?>"
                      data-uketoritenpu_nm1="<?= h($row['受取添付ファイル1']) ?>"
                      data-uketoritenpu_nm2="<?= h($row['受取添付ファイル2']) ?>"
                      data-uketoritenpu_nm3="<?= h($row['受取添付ファイル3']) ?>"
                      data-uketoritenpu_nm4="<?= h($row['受取添付ファイル4']) ?>"
                      data-uketoritenpu_nm5="<?= h($row['受取添付ファイル5']) ?>"
                      data-hakkotenpu_uuid1="<?= h($row['発行添付UUID1']) ?>"
                      data-hakkotenpu_uuid2="<?= h($row['発行添付UUID2']) ?>"
                      data-hakkotenpu_uuid3="<?= h($row['発行添付UUID3']) ?>"
                      data-hakkotenpu_uuid4="<?= h($row['発行添付UUID4']) ?>"
                      data-hakkotenpu_uuid5="<?= h($row['発行添付UUID5']) ?>"
                      data-uketoritenpu_uuid1="<?= h($row['受取添付UUID1']) ?>"
                      data-uketoritenpu_uuid2="<?= h($row['受取添付UUID2']) ?>"
                      data-uketoritenpu_uuid3="<?= h($row['受取添付UUID3']) ?>"
                      data-uketoritenpu_uuid4="<?= h($row['受取添付UUID4']) ?>"
                      data-uketoritenpu_uuid5="<?= h($row['受取添付UUID5']) ?>"
                    >
                    </td>
                  </tr>
                  <?php echo $strTrHtml; ?>
                    <td class="border_bottom_none"><?= h($row['改訂番号']) ?></td>
                    <td class="border_bottom_none"><?= h($row['階層1CD']) ?></td>
                    <td class="border_bottom_none"><?= h($row['発行側階層2名称']) ?></td>
                    <td class="border_bottom_none">締:<?= h($row['締日']) ?></td>
                    <td class="border_bottom_none"><?= h($row['承認状況']) ?></td>
                    <td class="border_bottom_none border_right_none"><?= h($row['添付資料']) ?></td>
                  </tr>
                  <?php echo $strTrHtmlTopNone; ?>
                    <td class="border_bottom_none"> </td>
                    <td class="border_bottom_none"><?= ($row['階層2CD'] !== "0") ? h($row['階層2CD']): "" ?></td>
                    <td class="border_bottom_none"><?= h($row['発行側階層3名称']) ?></td>
                    <td class="border_bottom_none">入:<?= h($row['入金期限']) ?></td>
                    <td class="border_bottom_none"><?= h($row['承認担当']) ?></td>
                    <td class="border_bottom_none border_right_none"> </td>
                  </tr>
                  <?php echo $strTrHtmlTopNone; ?>
                    <td> </td>
                    <td><?= ($row['階層3CD'] !== "0") ? h($row['階層3CD']): "　" ?></td>
                    <td> </td>
                    <td> </td>
                    <td> </td>
                    <td class="border_right_none"> </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        <?php endif; ?>
        <?= $this->AspitFood->formEnd(); ?>
          <?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAsuw009Form', 'type' => 'post', 'target' => '',
                                      'url' => $this->Url->build(['controller' => 'asyw008', 'prefix' => 'food/seikyu', '_base' =>false])]); ?>
            <?= $this->AspitFood->hidden('form_type', ['val' => "back"]); ?>
            <?php foreach($arrHandoverListSearchParams as $hidId => $key){ ?>
              <?= $this->AspitFood->hidden($hidId, ['val' => $key[2]]); ?>
            <?php } ?>
          <?= $this->AspitFood->formEnd(); ?>
      </div>
    </div>
  </div>
</div>

