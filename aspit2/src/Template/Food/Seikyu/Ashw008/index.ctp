<?php
  $json_arrInsertData = isset($arrInsertData) ? json_encode($arrInsertData) : '';
  $json_arrInsertTantoData = isset($arrInsertTantoData) ? json_encode($arrInsertTantoData) : '';
?>
<script>
  js_arrInsertData = <?= json_encode($json_arrInsertData) ?>;
  js_arrInsertTantoData = <?= json_encode($json_arrInsertTantoData) ?>;
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/ashw008.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw008.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
    <div class="contents">
      <div class="contents_inner">
        <?php //相関エラー表示 ?>
        <?php if(!empty($arrErrorList['area'])): ?>
        <div class='error_area'>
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
        <?php ///相関エラー表示 ?>
        <?= $this->AspitFood->formCreate('search_form', ['type' => 'post', 'id' => 'search_form', 'class' => 'search_form']); ?>
        <input type='hidden' name='strFormType' id='strFormType' value='<?= isset($arrDataParams['strFormType']) ? $arrDataParams['strFormType'] : '' ?>'>
        <input type='hidden' name='hid_rolestate' id='hid_rolestate' value = '<?= isset($arrDataParams['hid_rolestate']) ? $arrDataParams['hid_rolestate'] : '' ?>'>
        <dl class="table_input">
          <dt style="height: 35px">
            ロール名
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
          </dt>
          <dd class="item1">
          <?php if($arrDataParams['hid_rolestate'] === 'select'): ?>
            <div class="roleField">
              <input name="roleText" type="text" class="roleText" id="roleText" value="">
              <div class="cp_ipselect cp_sl02 selRole w20">
                <?= $this->Form->control('sel_RoleCd', [
                  'type' => 'select',
                  'id' => 'sel_RoleCd',
                  'class' => 'js-select',
                  'label' => false,
                  'options' => $arrRoleNameList,
                ]) ?>
              </div>
              <a href="javascript:createRole();" class="btn btn_green large" id="btn_createRole">権限新規登録</a>
            </div>
          <?php elseif($arrDataParams['hid_rolestate'] === 'create' || $arrDataParams['hid_rolestate'] === 'noRoleData'): ?>
            <div class="roleField">
              <input name="roleText" type="text" class="roleText" id="roleText" value="<?= isset($arrDataParams['roleText']) ? $arrDataParams['roleText'] : '' ?>">
              <?php if($arrDataParams['hid_rolestate'] === 'create'): ?>
              <a href="javascript:selectRole();" class="btn btn_green large" id="btn_selectRole">権限編集</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <?php if(!empty($arrErrorList['fields']['insert']['roleText'])): ?>
            <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['insert']['roleText']) ?></span>
          <?php endif; ?>
          </dd>
        </dl>
        <div class='btn_area'>
          <ul>
          <?php if($arrDataParams['hid_rolestate'] === 'select'): ?>
            <?php if(!$bolDisabledRole): ?>
              <li>
                <a href="javascript:insertRole();" class="btn btn_green" id="btn_Register">更新</a>
              </li>
              <li>
                <a href="javascript:void(0);" class="btn btn_green no_loading" id="btn_Delete">削除</a>
              </li>
            <?php endif; ?>
            <li>
              <a href="javascript:void(0);" class="btn btn_green large js-open no_loading">担当者紐づけ</a>
            </li>
          <?php elseif($arrDataParams['hid_rolestate'] === 'create' || $arrDataParams['hid_rolestate'] === 'noRoleData'): ?>
            <li>
              <a href="javascript:newinsertRole();" class="btn btn_green" id="btn_NewRegister">登録</a>
            </li>
          <?php endif; ?>
          </ul>
        </div>

        <!-- オーバーレイ -->
        <div id="overlay" class="overlay"></div>
        <!-- モーダルウィンドウ -->
        <div class="modal-window">
          <dl class="table_input">
            <dt class="roleName">
              ロール名
              <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
            </dt>
            <dd>
              <input type="hidden" name="txt_RoleCd" id="txt_RoleCd" value="">
              <p id="txt_RoleName"></p>
            </dd>
          </dl>
          <div class="modal_btn">
            <a href="javascript:void(0);" class="btn btn-close no_loading">閉じる</a>
            <a href="javascript:void(0);" class="btn btn_green btn-touroku no_loading">登録</a>
          </div>

          <div class='list_area'>
          <table class="tanto_table">
              <colgroup>
                <col class="w80"><!-- 選択 -->
                <col class="w85"><!-- ﾕｰｻﾞ名 -->
              </colgroup>
              <thead>
                <tr>
                  <th class="col_Sentaku">
                    <label class="checkbox_label contentCenter">
                      <input class="checkbox_input" type="checkbox" name="chkTantoAll" id="chkTantoAll">
                      <span class="checkbox_dummy_input"></span>
                    </label>
                  </td>
                  </th class="col_User">
                  <th>ユーザ名</th>
                </tr>
              </thead>
              <tbody>
              <?php $i = 0;?>
              <?php foreach ($arrUserDataList as $key=>$value): ?>
                <tr class='odd' id="<?= $i ?>">
                  <td class="col_Sentaku">
                    <label class="checkbox_label contentCenter">
                      <input class="checkbox_input checks2" type="checkbox" name="chkTanto<?= $i ?>" id="chkTanto<?= $i ?>" <?= $value['checked'] ? 'checked' : '' ?>>
                      <span class="checkbox_dummy_input"></span>
                    </label>
                  </td>
                  <td class="col_User">
                    <input type="hidden" name="User<?= $i ?>" id="User<?= $i ?>" value="<?= h($key) ?>">
                    (<?= $key ?>)&nbsp;<?= h($value['ﾕｰｻﾞ名']) ?>
                  </td>
                </tr>
              <?php $i++;?>
              <?php endforeach; ?>
              <input type="hidden" name="insertTantoData" id="insertTantoData">
              </tbody>
            </table>
          </div>
        </div>

        <div class="all_etsuran">
          <dl class="table_input">
            <dt>
              全階層閲覧
            </dt>
            <dd class="item1 flex">
              <div class="w10">
                <label class="checkbox_label">
                    <?php if($arrDataParams['chkKengen_all'] === 1): ?>
                      <input class="checkbox_input" type="checkbox" name="chkKengen_all" id="chkKengen_all"checked="checked" <?= $bolDisabledRole ? 'disabled' : '' ?>>
                    <?php else: ?>
                      <input class="checkbox_input" type="checkbox" name="chkKengen_all" id="chkKengen_all" <?= $bolDisabledRole ? 'disabled' : '' ?>>
                    <?php endif; ?>
                  <span class="checkbox_dummy_input"></span>
                </label>
              </div>
            </dd>
          </dl>
        </div>

        <div class='list_area'>
          <table id="role_table">
            <colgroup>
            <col class="w65"><!-- 機能名 -->
              <col class="w7"><!-- 参照権限 -->
              <col class="w7"><!-- 更新権限 -->
              <col class="w7"><!-- 承認権限 -->
              <col class="w7"><!-- 公開権限 -->
              <col class="w7"><!-- DL権限 -->
            </colgroup>
            <thead>
              <tr>
                <th>機能名</th>
                <th>参照権限</th>
                <th>更新権限</th>
                <th>承認権限</th>
                <th>公開権限</th>
                <th>DL権限</th>
              </tr>
            </thead>
            <tbody>
            <?php $i = 0;?>
            <?php foreach ($arrRoleSetteiData as $idx => $row): ?>
              <tr class="<?= (($idx + 1) % 2 === 0) ? 'even' : 'odd' ?>" id="<?= $i ?>">
                <td>
                  <input type="hidden" name="kinouID<?= $i ?>" id="kinouID" value="<?= h($row['機能ID']) ?>">
                  <?= h($arrKinouNameList[$row['機能ID']]) ?>
                </td>
                <td class="col_Sentaku">
                  <input type="hidden" name="flgSansho<?= $i ?>" id="flgSansho<?= $i ?>" value="<?= $arrKinouKengen[$row['機能ID']]['参照フラグ'] === "1" ? h($row['参照フラグ']) : ''?>">
                  <?php if($arrKinouKengen[$row['機能ID']]['参照フラグ'] === "1"): ?>
                  <label class="checkbox_label contentCenter">
                    <input class="checkbox_input" type="checkbox" name="chkSansho<?= $i ?>" id="chkSansho<?= $i ?>" <?= $bolDisabledRole ? 'disabled' : '' ?>>
                    <span class="checkbox_dummy_input"></span>
                  </label>
                  <?php endif ?>
                </td>
                <td class="col_Sentaku">
                  <input type="hidden" name="flgTouroku<?= $i ?>" id="flgTouroku<?= $i ?>" value="<?= $arrKinouKengen[$row['機能ID']]['登録フラグ'] === "1" ? h($row['登録フラグ']) : ''?>">
                  <?php if($arrKinouKengen[$row['機能ID']]['登録フラグ'] === "1"): ?>
                  <label class="checkbox_label contentCenter">
                    <input class="checkbox_input" type="checkbox" name="chkTouroku<?= $i ?>" id="chkTouroku<?= $i ?>" <?= $bolDisabledRole ? 'disabled' : '' ?>>
                    <span class="checkbox_dummy_input"></span>
                  </label>
                  <?php endif ?>
                </td>
                <td class="col_Sentaku">
                  <input type="hidden" name="flgShounin<?= $i ?>" id="flgShounin<?= $i ?>" value="<?= $arrKinouKengen[$row['機能ID']]['承認フラグ'] === "1" ? h($row['承認フラグ']) : ''?>">
                  <?php if($arrKinouKengen[$row['機能ID']]['承認フラグ'] === "1"): ?>
                  <label class="checkbox_label contentCenter">
                    <input class="checkbox_input" type="checkbox" name="chkShounin<?= $i ?>" id="chkShounin<?= $i ?>" <?= $bolDisabledRole ? 'disabled' : '' ?>>
                    <span class="checkbox_dummy_input"></span>
                  </label>
                  <?php endif ?>
                </td>
                <td class="col_Sentaku">
                  <input type="hidden" name="flgKoukai<?= $i ?>" id="flgKoukai<?= $i ?>" value="<?= $arrKinouKengen[$row['機能ID']]['公開フラグ'] === "1" ? h($row['公開フラグ']) : ''?>">
                  <?php if($arrKinouKengen[$row['機能ID']]['公開フラグ'] === "1"): ?>
                  <label class="checkbox_label contentCenter">
                    <input class="checkbox_input" type="checkbox" name="chkKoukai<?= $i ?>" id="chkKoukai<?= $i ?>" <?= $bolDisabledRole ? 'disabled' : '' ?>>
                    <span class="checkbox_dummy_input"></span>
                  </label>
                  <?php endif ?>
                </td>
                <td class="col_Sentaku">
                  <input type="hidden" name="flgDl<?= $i ?>" id="flgDl<?= $i ?>" value="<?= $arrKinouKengen[$row['機能ID']]['DLフラグ'] === "1" ? h($row['DLフラグ']) : ''?>">
                  <?php if($arrKinouKengen[$row['機能ID']]['DLフラグ'] === "1"): ?>
                  <label class="checkbox_label contentCenter">
                    <input class="checkbox_input" type="checkbox" name="chkDl<?= $i ?>" id="chkDl<?= $i ?>" <?= $bolDisabledRole ? 'disabled' : '' ?>>
                    <span class="checkbox_dummy_input"></span>
                  </label>
                  <?php endif ?>
                </td>
              </tr>
            <?php $i++;?>
            <?php endforeach; ?>
            <input type="hidden" name="insertData" id="insertData">
            <?= $this->AspitFood->formEnd(); ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

