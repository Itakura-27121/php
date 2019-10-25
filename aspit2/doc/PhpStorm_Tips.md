#PhpStorm Tips

#Favolitesを活用

 * ##Favoriteへの登録
        ・Alt + 2  にて Favoritesを表示
        
        ・「＋」 マークをクリックし、入力欄に適当に名前を入れる
           例：「Tmf610(従業員マスタ)」 など  
        
          1. 名前をつけたプログラムに関するファイルを開く
          2. 右クリック
          3. Add To Favorites
          4. (新規作成したFavorites)
          で使うファイルをお気に入り登録する
  
 * ##「Inspect Code」でコードチェックを行う
       ・Favorite欄で自分が作成したFavoritesを右クリック
       ・「Inspect Code」を選択
       ・「Custom Scope」を選択し、セレクトで自分が作成したFavoriteを選択
       ・「OK」をクリック
       
       これで、コードチェックを行ってくれる。
       
       コードに違反などがある場合はリスト表示され、
       １件も違反がなければ、画面最下部のステータスバーに
       「No suspicious code found.」のメッセージが表示される。
       
 #Projectビューの設定を活用
 * ##Autoscroll From Sourceをオンにする
        ・Projectビューの右上の歯車マークをクリック
        ・「Autoscroll From Source」にチェックをつける
        
        これで右側のファイルビューで参照しているファイルをProjectビューでも
        選択してくれる（連動したような形となる）
        
        もちろん設定を解除する場合は上手順からチェックを外せばよい

#省入力
 * ##Emmetの活用
        「table>tbody>tr*2>td*3」のように入力後、Tab。
        ↓のように自動的に展開される。

        <table>
            <tbody>
            <tr>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            </tbody>
        </table>
