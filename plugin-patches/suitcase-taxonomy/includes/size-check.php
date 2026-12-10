<?php
/**
 * 1.1.0 サイズ判定ツール（[suitcase_size_check]）
 *
 * スーツケースの3辺（キャスター・ハンドルを含む外寸）と重さを1回入れると、
 *   - 飛行機の機内持ち込み・預け入れ（公式ページで確かめた航空会社だけ）
 *   - 新幹線の手回り品・特大荷物
 *   - 宅配便（ヤマト・佐川・ゆうパック）のサイズ区分
 * がまとめて出る。泊数を入れると、メーカーの容量の目安も出る。
 *
 * 規定は各社の公式ページで確かめた内容だけを持つ（出典URLと確認日を画面に出す）。
 * 規定を足すときは suitcase_size_rules() だけを直す。計算は画面側（JS）で行い、送信はしない。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function suitcase_size_rules() {
	$checked = '2026年12月10日';
	return array(
		'checked'  => $checked,
		// 機内持ち込み: dims＝各辺の上限（並べ替えて比べる）、sum＝3辺合計の上限、kg＝重さの上限と説明
		'carryon'  => array(
			array(
				'name' => 'スカイマーク',
				'dims' => array( 55, 40, 25 ),
				'sum'  => 115,
				'kg'   => 10,
				'kg_note' => '身の回り品を含めた2個の合計',
				'src'  => 'https://help.skymark.co.jp/fa/answers/web/knowledge1666.html',
			),
			array(
				'name' => 'スプリング・ジャパン（国内線）',
				'dims' => array( 56, 36, 23 ),
				'sum'  => 115,
				'kg'   => 7,
				'kg_note' => '身の回り品とお手荷物の合計',
				'src'  => 'https://jp.ch.com/help/dom/IJ/baggage-inflight',
			),
			array(
				'name' => 'ZIPAIR',
				'dims' => array( 55, 40, 25 ),
				'sum'  => 0,
				'kg'   => 7,
				'kg_note' => '持ち込む2個の合計（40×25×55cmのスペースに納まるもの）',
				'src'  => 'https://corporate.zipair.net/ja/yakkan/',
			),
		),
		// 預け入れ: sum＝3辺合計の上限、dims＝各辺の上限（どちらかに収まれば可の会社は alt_sum）、kg＝1個の上限
		'checked_bag' => array(
			array(
				'name'    => 'スカイマーク',
				'dims'    => array( 120, 60, 50 ),
				'alt_sum' => 230,
				'kg'      => 32,
				'note'    => '無料で預けられるのはお一人様20kgまで',
				'src'     => 'https://help.skymark.co.jp/fa/answers/web/knowledge1739.html',
			),
			array(
				'name' => 'ZIPAIR',
				'sum'  => 203,
				'kg'   => 30,
				'note' => '受託手荷物は1つ目から有料',
				'src'  => 'https://corporate.zipair.net/ja/yakkan/',
			),
		),
		'shinkansen' => array(
			'tedomari_sum' => 250,
			'tedomari_len' => 200,
			'tedomari_kg'  => 30,
			'tokudai_over' => 160,
			'lines'        => '東海道・山陽・九州・西九州新幹線',
			'src'          => 'https://www.jrkyushu.co.jp/railway/ticket/rule/tokudai_baggage/',
			'src2'         => 'https://www.jrkyushu.co.jp/railway/ticket/rule/07/',
		),
		'delivery' => array(
			'yamato' => array(
				'sizes' => array( array( 60, 2 ), array( 80, 5 ), array( 100, 10 ), array( 120, 15 ), array( 140, 20 ), array( 160, 25 ), array( 180, 30 ), array( 200, 30 ) ),
				'max_side' => 170,
				'src'  => 'https://www.kuronekoyamato.co.jp/ytc/customer/send/search/payment/size/',
			),
			'sagawa' => array(
				'normal' => array( 160, 30 ),
				'large'  => array( 260, 50 ),
				'src'    => 'https://www.sagawa-exp.co.jp/customer/send/service/takuhai/',
			),
			'yupack' => array(
				'sum' => 170,
				'kg'  => 25,
				'heavy_kg' => 30,
				'src' => 'https://www.post.japanpost.jp/service/send/domestic/delivery/yu-pack/',
			),
		),
		'capacity' => array(
			array(
				'name'  => 'サムソナイト',
				'rule'  => 'per_night',
				'per'   => 10,
				'text'  => '1泊＝10リットルがおおよその目安',
				'src'   => 'https://www.samsonite.co.jp/first_suitcase.html',
			),
			array(
				'name'  => 'レジェンドウォーカー',
				'rule'  => 'bands',
				'bands' => array(
					array( 0, 1, '26L以下（機内持込）' ),
					array( 1, 2, '27〜41L（機内持込）' ),
					array( 3, 5, '42〜59L' ),
					array( 5, 7, '60〜79L' ),
					array( 7, 999, '80〜99L' ),
					array( 10, 999, '100L〜' ),
				),
				'src'   => 'https://legend-walker.com/pages/knowledge',
			),
			array(
				'name'  => 'プロテカ（エース）',
				'rule'  => 'bands_days',
				'bands' => array(
					array( 1, 2, '総外寸100cm以内' ),
					array( 2, 3, '総外寸101〜115cm' ),
					array( 3, 5, '〜59L' ),
					array( 5, 7, '60〜79L' ),
					array( 7, 10, '80〜99L' ),
				),
				'src'   => 'https://www.proteca.jp/product/size/',
			),
		),
		'pending' => 'JAL・ANA・Peach・ジェットスターは、公式ページで規定を確かめてから追加します。',
	);
}

add_shortcode( 'suitcase_size_check', function () {
	$rules = suitcase_size_rules();
	wp_register_style( 'suitcase-size-check', false, array(), SUITCASE_TAX_VERSION );
	wp_enqueue_style( 'suitcase-size-check' );
	wp_add_inline_style( 'suitcase-size-check', suitcase_size_check_css() );
	wp_register_script( 'suitcase-size-check', false, array(), SUITCASE_TAX_VERSION, true );
	wp_enqueue_script( 'suitcase-size-check' );
	wp_add_inline_script( 'suitcase-size-check', 'window.SUITCASE_SIZE_RULES=' . wp_json_encode( $rules ) . ';' . suitcase_size_check_js() );

	ob_start();
	?>
	<div class="sc-sizecheck" data-sc-sizecheck>
		<p class="sc-sizecheck__lead">スーツケースの外寸（キャスターとハンドルを含めたいちばん外側の寸法）を入れると、飛行機・新幹線・宅配便でどう扱われるかが出ます。</p>
		<div class="sc-sizecheck__inputs">
			<label>高さ<input type="number" inputmode="decimal" min="0" step="0.1" data-k="h" placeholder="55">cm</label>
			<label>幅<input type="number" inputmode="decimal" min="0" step="0.1" data-k="w" placeholder="40">cm</label>
			<label>奥行き<input type="number" inputmode="decimal" min="0" step="0.1" data-k="d" placeholder="25">cm</label>
			<label>重さ<input type="number" inputmode="decimal" min="0" step="0.1" data-k="kg" placeholder="7">kg</label>
			<label>泊数<input type="number" inputmode="numeric" min="0" step="1" data-k="nights" placeholder="3">泊</label>
		</div>
		<p class="sc-sizecheck__hint">重さは荷物を入れた状態の重さです。空欄なら重さの判定は省きます。泊数は容量の目安を出すときだけ使います。</p>
		<div class="sc-sizecheck__out" data-out aria-live="polite"></div>
		<p class="sc-sizecheck__note">各社の公式ページを<?php echo esc_html( $rules['checked'] ); ?>に確かめた内容です。規定は変わることがあるので、乗る前・送る前に出典のページでもご確認ください。<?php echo esc_html( $rules['pending'] ); ?></p>
	</div>
	<?php
	return ob_get_clean();
} );

function suitcase_size_check_css() {
	return '.sc-sizecheck{border:1px solid rgba(0,0,0,.15);border-radius:10px;padding:18px 18px 8px;margin:1.5em 0;background:rgba(0,0,0,.02)}'
		. '.sc-sizecheck__inputs{display:flex;flex-wrap:wrap;gap:10px 14px}'
		. '.sc-sizecheck__inputs label{display:flex;align-items:center;gap:6px;font-size:16px}'
		. '.sc-sizecheck__inputs input{width:5.5em;padding:6px 8px;font-size:16px;border:1px solid rgba(0,0,0,.3);border-radius:6px}'
		. '.sc-sizecheck__hint,.sc-sizecheck__note{font-size:14px;opacity:.8}'
		. '.sc-sizecheck__out h3{font-size:17px;margin:1.2em 0 .4em}'
		. '.sc-sizecheck__out table{width:100%;border-collapse:collapse;font-size:15px}'
		. '.sc-sizecheck__out th,.sc-sizecheck__out td{border:1px solid rgba(0,0,0,.12);padding:6px 8px;text-align:left;vertical-align:top}'
		. '.sc-sizecheck__out .ok{color:#1b7a3a;font-weight:700}.sc-sizecheck__out .ng{color:#b42318;font-weight:700}.sc-sizecheck__out .warn{color:#9a6700;font-weight:700}'
		. '.sc-sizecheck__out a{font-size:13px}';
}

function suitcase_size_check_js() {
	return <<<'JS'
(function(){
var R=window.SUITCASE_SIZE_RULES;if(!R)return;
function n(v){v=parseFloat(String(v).replace(/[^0-9.]/g,''));return isFinite(v)&&v>0?v:0;}
function fmt(x){return (Math.round(x*10)/10).toString();}
function src(u){return '<a href="'+u+'" target="_blank" rel="noopener">出典</a>';}
function fitDims(d,lim){var a=d.slice().sort(function(x,y){return y-x;}),b=lim.slice().sort(function(x,y){return y-x;});var over=[];for(var i=0;i<3;i++){if(a[i]>b[i])over.push(fmt(a[i])+'cm（上限'+b[i]+'cm）');}return over;}
function mark(s,t){return '<span class="'+s+'">'+t+'</span>';}
function render(box){
 var v={};box.querySelectorAll('input[data-k]').forEach(function(i){v[i.dataset.k]=n(i.value);});
 var out=box.querySelector('[data-out]');var d=[v.h,v.w,v.d];var hasDims=v.h&&v.w&&v.d;var html='';
 if(hasDims){
  var sum=v.h+v.w+v.d,len=Math.max(v.h,v.w,v.d);
  html+='<p>3辺の合計は<strong>'+fmt(sum)+'cm</strong>です。</p>';
  html+='<h3>飛行機に機内持ち込み</h3><table><tr><th>航空会社</th><th>判定</th><th>上限</th></tr>';
  R.carryon.forEach(function(a){var over=fitDims(d,a.dims);var why=[];if(over.length)why.push('辺が超える: '+over.join('、'));if(a.sum&&sum>a.sum)why.push('3辺合計が'+a.sum+'cmを超える');var kgx=v.kg&&v.kg>a.kg;
   var res=why.length?mark('ng','持ち込めない')+'<br>'+why.join('<br>'):(kgx?mark('warn','大きさは収まる・重さが超える'):mark('ok','大きさは収まる'));
   html+='<tr><td>'+a.name+'</td><td>'+res+'</td><td>'+a.dims.join('×')+'cm'+(a.sum?'・3辺合計'+a.sum+'cm':'')+'<br>重さ'+a.kg+'kg（'+a.kg_note+'） '+src(a.src)+'</td></tr>';});
  html+='</table>';
  html+='<h3>飛行機に預ける</h3><table><tr><th>航空会社</th><th>判定</th><th>上限</th></tr>';
  R.checked_bag.forEach(function(a){var ok=true,why=[];
   if(a.dims){var over=fitDims(d,a.dims);if(over.length&&!(a.alt_sum&&sum<=a.alt_sum)){ok=false;why.push('辺が超え、3辺合計も'+a.alt_sum+'cmを超える');}}
   if(a.sum&&sum>a.sum){ok=false;why.push('3辺合計が'+a.sum+'cmを超える');}
   if(v.kg&&v.kg>a.kg){ok=false;why.push('重さが1個'+a.kg+'kgを超える');}
   var lim=(a.dims?a.dims.join('×')+'cm以内（超えても3辺合計'+a.alt_sum+'cmまで）':'3辺合計'+a.sum+'cmまで')+'・1個'+a.kg+'kgまで';
   html+='<tr><td>'+a.name+'</td><td>'+(ok?mark('ok','預けられる大きさ'):mark('ng','預けられない')+'<br>'+why.join('<br>'))+'</td><td>'+lim+'。'+a.note+' '+src(a.src)+'</td></tr>';});
  html+='</table>';
  var S=R.shinkansen,sh;
  if(sum>S.tedomari_sum||len>S.tedomari_len||(v.kg&&v.kg>S.tedomari_kg)){sh=mark('ng','手回り品の上限を超える')+'（3辺合計'+S.tedomari_sum+'cm・長さ'+S.tedomari_len/100+'m・'+S.tedomari_kg+'kgまで）';}
  else if(sum>S.tokudai_over){sh=mark('warn','特大荷物')+'：'+S.lines+'では「特大荷物スペースつき座席」の予約が必要です。予約せずに持ち込むと有料の持込手数料がかかります。';}
  else{sh=mark('ok','予約なしで持ち込める大きさ')+'（3辺合計'+S.tokudai_over+'cm以下はおおむね荷物棚に収まる大きさです）';}
  html+='<h3>新幹線に持ち込む</h3><p>'+sh+' '+src(S.src)+'</p>';
  var D=R.delivery,rows='';
  var yz=null;D.yamato.sizes.forEach(function(s){if(!yz&&sum<=s[0]&&(!v.kg||v.kg<=s[1]))yz=s;});
  rows+='<tr><td>ヤマト運輸（宅急便）</td><td>'+(len>D.yamato.max_side?mark('ng','1辺が'+D.yamato.max_side+'cmを超える'):yz?mark('ok',yz[0]+'サイズ'):mark('ng','200サイズを超える'))+'</td><td>'+src(D.yamato.src)+'</td></tr>';
  var sg=(sum<=D.sagawa.normal[0]&&(!v.kg||v.kg<=D.sagawa.normal[1]))?mark('ok','飛脚宅配便'):(sum<=D.sagawa.large[0]&&(!v.kg||v.kg<=D.sagawa.large[1]))?mark('warn','飛脚ラージサイズ宅配便'):mark('ng','宅配便の上限を超える');
  rows+='<tr><td>佐川急便</td><td>'+sg+'</td><td>'+src(D.sagawa.src)+'</td></tr>';
  var yp=sum>D.yupack.sum?mark('ng','3辺合計が'+D.yupack.sum+'cmを超える'):(v.kg&&v.kg>D.yupack.heavy_kg)?mark('ng','重さが'+D.yupack.heavy_kg+'kgを超える'):(v.kg&&v.kg>D.yupack.kg)?mark('warn','重量ゆうパック（取扱所への持ち込みは不可）'):mark('ok','ゆうパック');
  rows+='<tr><td>日本郵便（ゆうパック）</td><td>'+yp+'</td><td>'+src(D.yupack.src)+'</td></tr>';
  html+='<h3>宅配便で送る</h3><table><tr><th>会社</th><th>区分</th><th></th></tr>'+rows+'</table>';
  if(!v.kg)html+='<p class="sc-sizecheck__hint">重さを入れると、重さの上限もあわせて判定します。</p>';
 }
 if(v.nights){
  var c='';R.capacity.forEach(function(m){var t='';
   if(m.rule==='per_night'){t='約'+(m.per*v.nights)+'L（'+m.text+'）';}
   else{var nn=m.rule==='bands_days'?v.nights+1:v.nights;var hit=m.bands.filter(function(b){return nn>=b[0]&&nn<=b[1];});t=hit.length?hit.map(function(b){return b[2];}).join(' または '):'区分の外';}
   c+='<tr><td>'+m.name+'</td><td>'+t+'</td><td>'+src(m.src)+'</td></tr>';});
  html+='<h3>'+v.nights+'泊の容量の目安</h3><table><tr><th>メーカー</th><th>目安</th><th></th></tr>'+c+'</table><p class="sc-sizecheck__hint">プロテカは日数（'+v.nights+'泊なら'+(v.nights+1)+'日）で区分しています。</p>';
 }
 out.innerHTML=html||'<p class="sc-sizecheck__hint">3辺を入れると判定が出ます。</p>';
}
document.querySelectorAll('[data-sc-sizecheck]').forEach(function(box){box.addEventListener('input',function(){render(box);});render(box);});
})();
JS;
}
