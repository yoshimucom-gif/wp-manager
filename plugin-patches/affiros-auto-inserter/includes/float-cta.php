<?php
/**
 * 見出し連動の追従CTA (v0.23.0)
 *
 * 設定は本体の affiros_ai_settings とは別のオプションに置く。
 * サイトごとのオン・オフを外から書くとき、APIキー入りの設定を触らずに済ませるため。
 * 既定はどちらもオフ＝更新しただけでは何も変わらない。
 */

if (!defined('ABSPATH')) exit;

define('AFFIROS_AI_FLOAT_KEY', 'affiros_ai_float');

function affiros_ai_float_settings() {
    $saved = get_option(AFFIROS_AI_FLOAT_KEY, []);
    if (!is_array($saved)) $saved = [];
    return [
        'sp' => ($saved['sp'] ?? 'no') === 'yes' ? 'yes' : 'no',
        'pc' => ($saved['pc'] ?? 'no') === 'yes' ? 'yes' : 'no',
    ];
}

function affiros_ai_float_sanitize($input) {
    if (!is_array($input)) $input = [];
    return [
        'sp' => ($input['sp'] ?? 'no') === 'yes' ? 'yes' : 'no',
        'pc' => ($input['pc'] ?? 'no') === 'yes' ? 'yes' : 'no',
    ];
}

add_action('admin_init', function () {
    register_setting('affiros_ai_group', AFFIROS_AI_FLOAT_KEY, [
        'sanitize_callback' => 'affiros_ai_float_sanitize',
    ]);
});

add_action('wp_enqueue_scripts', function () {
    $s = affiros_ai_float_settings();
    if ($s['sp'] !== 'yes' && $s['pc'] !== 'yes') return;
    if (!affiros_ai_is_target_singular() || affiros_ai_current_post_hidden()) return;
    wp_enqueue_style('affiros-ai-float', AFFIROS_AI_URL . 'assets/float-cta.css', [], AFFIROS_AI_VERSION);
    wp_enqueue_script('affiros-ai-float', AFFIROS_AI_URL . 'assets/float-cta.js', [], AFFIROS_AI_VERSION, true);
    wp_add_inline_script(
        'affiros-ai-float',
        'window.AffirosAIFloat=' . wp_json_encode(['sp' => $s['sp'] === 'yes', 'pc' => $s['pc'] === 'yes']) . ';',
        'before'
    );
});

function affiros_ai_float_settings_fields() {
    $s = affiros_ai_float_settings();
    ?>
            <h2>見出し連動の追従CTA（おすすめ記事）</h2>
            <table class="form-table">
                <tr>
                    <th>出す画面</th>
                    <td>
                        <label><input type="checkbox" name="<?php echo esc_attr(AFFIROS_AI_FLOAT_KEY); ?>[sp]" value="yes" <?php checked($s['sp'], 'yes'); ?>> スマホ・タブレット（画面下の固定バー）</label><br>
                        <label><input type="checkbox" name="<?php echo esc_attr(AFFIROS_AI_FLOAT_KEY); ?>[pc]" value="yes" <?php checked($s['pc'], 'yes'); ?>> パソコン（右下のカード。サイドバーに商品カードがある記事では出ない）</label>
                        <p class="description">読んでいる商品に合わせて、画像・商品名・ボタンが切り替わる。「H3の商品名＋Amazonリンク付きの画像」が3つ以上ある記事だけで動き、記事の本文は変えない。</p>
                    </td>
                </tr>
            </table>
    <?php
}
