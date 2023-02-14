<html>

<head>
    <META HTTP-EQUIV="Content-Type" Content="text/html; charset=x-sjis"> <META NAME="GENERATOR"  Content="Microsoft Visual Studio 6.0">
    <title>ＡＳＰＩＴ管理用メニュー</title>
</head>
<script language="JavaScript">
<!--
//ブラウザの戻るボタンを無効化
history.forward();
//-->
</script>
<frameset rows="135,*,45" BORDER="1" frameborder="1" frameborder="YES" border="0" framespacing="0" rows="*">
    <frame name="hed" src="<?= $FRAME_TOP ?>" scrolling="no"  marginheight="0px" marginwidth="0px">
        <frameset cols="160,*" BORDER="1" frameborder="1">
            <frame name="contents" src="<?= $FRAME_CONTENTS ?>?hidFraMenu=<?= $FRAME_MENU ?>" target="main" marginheight="0px" marginwidth="0px"  scrolling=auto>
                <frame name="main" src="null.asp" marginheight="5px" marginwidth="5px">
        </frameset>
        <frame name="bottom" src="<?= $FRAME_BOTTOM ?>" marginheight="0px" marginwidth="5px">
</frameset>
</html>