<?php
/**
 * PLG-02 — License management screen.
 * Renders current state server-side; activate/deactivate/refresh run via AJAX
 * (admin/js/pagebolt-license.js) and reload to reflect the new state.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$state       = PageBolt_License::get_state();
$activated   = ! empty( $state['activated'] );
$can_premium = PageBolt_License::can_use_premium();

$status_labels = array(
    'active'     => 'Ativa',
    'past_due'   => 'Pagamento atrasado',
    'canceled'   => 'Cancelada (período pago)',
    'expired'    => 'Expirada',
    'refunded'   => 'Reembolsada',
    'chargeback' => 'Chargeback',
    'blocked'    => 'Bloqueada',
    'invalid'    => 'Inválida',
);

$status_key   = $state['status'];
$status_label = $status_key && isset( $status_labels[ $status_key ] ) ? $status_labels[ $status_key ] : ( $status_key ?: '—' );

$fmt_date = function( $value ) {
    if ( empty( $value ) ) {
        return null;
    }
    $ts = is_numeric( $value ) ? (int) $value : strtotime( $value );
    return $ts ? date_i18n( 'd/m/Y H:i', $ts ) : null;
};

$expires_label    = $state['expires_at'] ? $fmt_date( $state['expires_at'] ) : 'Vitalícia';
$last_check_label = $state['last_check'] ? $fmt_date( $state['last_check'] ) : '—';
?>
<div class="pagebolt-wrap">
    <?php PageBolt_Admin::render_header( 'Licença' ); ?>

    <?php if ( $activated && ! $can_premium ) : ?>
        <div class="notice notice-warning" style="margin-bottom:16px;">
            <p><strong>Modo restrito ativo.</strong> A licença está inválida ou expirada
            <?php echo $state['message'] ? '— ' . esc_html( $state['message'] ) : ''; ?>.
            Suas páginas já publicadas continuam no ar, mas você não pode criar ou publicar novas até regularizar.</p>
        </div>
    <?php endif; ?>

    <div class="pagebolt-card">
        <?php if ( ! $activated ) : ?>
            <h2>Ativar licença</h2>
            <p>Informe a chave que você recebeu por e-mail após a compra para liberar a criação e publicação de páginas.</p>

            <form class="pagebolt-form" id="pagebolt-license-form">
                <div class="pagebolt-form-group">
                    <label for="pagebolt-license-key">Chave de licença</label>
                    <input type="text" id="pagebolt-license-key" name="license_key"
                           placeholder="PAGEBOLT-XXXX-XXXX-XXXX-XXXX" autocomplete="off" spellcheck="false">
                </div>
                <div class="pagebolt-form-actions">
                    <button type="submit" class="pagebolt-btn pagebolt-btn-primary" id="pagebolt-license-activate">Ativar licença</button>
                </div>
            </form>
        <?php else : ?>
            <h2>Status da licença</h2>
            <table class="pagebolt-license-details">
                <tbody>
                    <tr>
                        <th>Status</th>
                        <td>
                            <span class="pagebolt-license-badge<?php echo $can_premium ? ' is-ok' : ' is-bad'; ?>"><?php echo esc_html( $status_label ); ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th>Plano</th>
                        <td><?php echo esc_html( $state['plan'] ?: '—' ); ?></td>
                    </tr>
                    <tr>
                        <th>Validade</th>
                        <td><?php echo esc_html( $expires_label ); ?></td>
                    </tr>
                    <tr>
                        <th>Domínio ativado</th>
                        <td><?php echo esc_html( $state['domain'] ?: PageBolt_License::get_domain() ); ?></td>
                    </tr>
                    <tr>
                        <th>Chave</th>
                        <td class="is-mono">•••• •••• <?php echo esc_html( $state['key_last_four'] ?: '••••' ); ?></td>
                    </tr>
                    <tr>
                        <th>Última verificação</th>
                        <td><?php echo esc_html( $last_check_label ); ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="pagebolt-form-actions">
                <button type="button" class="pagebolt-btn" id="pagebolt-license-refresh">Verificar agora</button>
                <button type="button" class="pagebolt-btn pagebolt-btn-danger" id="pagebolt-license-deactivate">Desativar neste site</button>
            </div>
        <?php endif; ?>
    </div>
</div>
