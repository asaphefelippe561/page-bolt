<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$presells = get_posts( array(
    'post_type'      => 'pagebolt_presell',
    'posts_per_page' => -1,
    'post_status'    => array( 'publish', 'draft' ),
    'orderby'        => 'date',
    'order'          => 'DESC',
) );
?>
<div class="pagebolt-wrap">
    <div class="pagebolt-header">
        <h1>PageBolt AI</h1>
        <p class="pagebolt-subtitle">Minhas Páginas</p>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">+ Criar Nova Página</a>
    </div>

    <?php if ( empty( $presells ) ) : ?>
        <div class="pagebolt-empty-state">
            <p>Você ainda não criou nenhuma página.</p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create' ) ); ?>" class="pagebolt-btn pagebolt-btn-primary">Crie sua primeira página</a>
        </div>
    <?php else : ?>
        <div class="pagebolt-table-wrap">
            <table class="pagebolt-table">
                <thead>
                    <tr>
                        <th>Página</th>
                        <th>Template</th>
                        <th>Status</th>
                        <th>Visualizações</th>
                        <th>Cliques</th>
                        <th>CTR</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $presells as $presell ) :
                        $template = get_post_meta( $presell->ID, '_pagebolt_template', true );
                        $stats    = PageBolt_Analytics::get_stats( $presell->ID );
                        $status   = $presell->post_status;

                        $template_labels = array(
                            'simple' => 'Simples',
                            'cookie' => 'Consentimento de Cookies',
                            'age'    => 'Verificação de Idade',
                            'robust' => 'Robusta',
                            'review' => 'Review',
                        );
                    ?>
                        <tr data-post-id="<?php echo esc_attr( $presell->ID ); ?>">
                            <td>
                                <strong><?php echo esc_html( $presell->post_title ); ?></strong>
                                <br><small><?php echo esc_html( get_permalink( $presell->ID ) ); ?></small>
                            </td>
                            <td><?php echo esc_html( $template_labels[ $template ] ?? $template ); ?></td>
                            <td>
                                <span class="pagebolt-status pagebolt-status-<?php echo esc_attr( $status ); ?>">
                                    <?php echo $status === 'publish' ? 'Publicada' : 'Rascunho'; ?>
                                </span>
                            </td>
                            <td><?php echo esc_html( number_format( $stats['views'] ) ); ?></td>
                            <td><?php echo esc_html( number_format( $stats['clicks'] ) ); ?></td>
                            <td><?php echo esc_html( $stats['ctr'] ); ?>%</td>
                            <td>
                                <div class="pagebolt-actions">
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=pagebolt-create&edit=' . $presell->ID ) ); ?>" class="pagebolt-action-link">Editar</a>
                                    <button type="button" class="pagebolt-action-link pagebolt-duplicate-btn" data-id="<?php echo esc_attr( $presell->ID ); ?>">Duplicar</button>
                                    <a href="<?php echo esc_url( get_permalink( $presell->ID ) ); ?>" target="_blank" class="pagebolt-action-link">Visualizar</a>
                                    <button type="button" class="pagebolt-action-link pagebolt-copy-url" data-url="<?php echo esc_url( get_permalink( $presell->ID ) ); ?>">Copiar URL</button>
                                    <button type="button" class="pagebolt-action-link pagebolt-toggle-status" data-id="<?php echo esc_attr( $presell->ID ); ?>"><?php echo $status === 'publish' ? 'Despublicar' : 'Publicar'; ?></button>
                                    <button type="button" class="pagebolt-action-link pagebolt-delete-btn" data-id="<?php echo esc_attr( $presell->ID ); ?>">Excluir</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
