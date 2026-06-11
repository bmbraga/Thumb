<?php
/**
 * Plugin Name: Hide Categories
 * Description: Selecione categorias para ocultar do menu e da listagem da home.
 * Version: 1.0.0
 * Author: bmbraga
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'HIDE_CATS_OPTION', 'hide_categories_list' );

// --- Admin settings page ---

add_action( 'admin_menu', function() {
    add_options_page(
        'Ocultar Categorias',
        'Ocultar Categorias',
        'manage_options',
        'hide-categories',
        'hide_categories_settings_page'
    );
} );

function hide_categories_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    if ( isset( $_POST['hide_cats_nonce'] ) && wp_verify_nonce( $_POST['hide_cats_nonce'], 'hide_cats_save' ) ) {
        $selected = isset( $_POST['hidden_categories'] ) ? array_map( 'absint', $_POST['hidden_categories'] ) : [];
        update_option( HIDE_CATS_OPTION, $selected );
        echo '<div class="updated"><p>Configurações salvas.</p></div>';
    }

    $saved    = (array) get_option( HIDE_CATS_OPTION, [] );
    $cats     = get_categories( [ 'hide_empty' => false ] );
    ?>
    <div class="wrap">
        <h1>Ocultar Categorias</h1>
        <form method="post">
            <?php wp_nonce_field( 'hide_cats_save', 'hide_cats_nonce' ); ?>
            <p>Marque as categorias que devem ser ocultadas do menu e da listagem da home.</p>
            <table class="widefat" style="max-width:500px">
                <thead><tr><th>Ocultar</th><th>Categoria</th></tr></thead>
                <tbody>
                <?php foreach ( $cats as $cat ) : ?>
                    <tr>
                        <td><input type="checkbox" name="hidden_categories[]" value="<?php echo esc_attr( $cat->term_id ); ?>"
                            <?php checked( in_array( $cat->term_id, $saved ) ); ?>></td>
                        <td><?php echo esc_html( $cat->name ); ?> <small>(<?php echo $cat->count; ?> posts)</small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p><?php submit_button( 'Salvar', 'primary', 'submit', false ); ?></p>
        </form>
    </div>
    <?php
}

// --- Hide from nav menus ---

add_filter( 'wp_nav_menu_objects', function( $items ) {
    $hidden = (array) get_option( HIDE_CATS_OPTION, [] );
    if ( empty( $hidden ) ) return $items;

    return array_filter( $items, function( $item ) use ( $hidden ) {
        return ! ( $item->type === 'taxonomy' && $item->object === 'category'
                   && in_array( (int) $item->object_id, $hidden ) );
    } );
} );

// --- Hide posts on home/blog listing ---

add_action( 'pre_get_posts', function( $query ) {
    if ( is_admin() || ! $query->is_main_query() ) return;

    if ( ! ( $query->is_home() || $query->is_archive() ) ) return;

    $hidden = (array) get_option( HIDE_CATS_OPTION, [] );
    if ( empty( $hidden ) ) return;

    $existing = $query->get( 'category__not_in' );
    if ( ! is_array( $existing ) ) $existing = $existing ? [ $existing ] : [];

    $query->set( 'category__not_in', array_unique( array_merge( $existing, $hidden ) ) );
} );
