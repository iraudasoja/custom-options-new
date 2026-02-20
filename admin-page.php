<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( __( 'You do not have sufficient permissions to access this page.', 'custom-options-new' ) );
}

global $wpdb;
$table_name = $wpdb->prefix . 'custom_options_plus';
$message    = '';
$edit_item  = null;

// Handle form submissions.
if ( isset( $_POST['con_action'] ) && check_admin_referer( 'con_nonce_action', 'con_nonce' ) ) {
    $action = sanitize_text_field( $_POST['con_action'] );

    if ( 'add' === $action || 'update' === $action ) {
        $label = sanitize_text_field( $_POST['con_label'] );
        $name  = sanitize_text_field( $_POST['con_name'] );
        $value = sanitize_textarea_field( $_POST['con_value'] );

        if ( empty( $name ) ) {
            $message = '<div class="notice notice-error"><p>' . esc_html__( 'The Name field is required.', 'custom-options-new' ) . '</p></div>';
        } elseif ( 'add' === $action ) {
            $result = $wpdb->insert(
                $table_name,
                array(
                    'label' => $label,
                    'name'  => $name,
                    'value' => $value,
                ),
                array( '%s', '%s', '%s' )
            );
            $message = $result
                ? '<div class="notice notice-success"><p>' . esc_html__( 'Option added.', 'custom-options-new' ) . '</p></div>'
                : '<div class="notice notice-error"><p>' . esc_html__( 'Insert failed. Make sure the name is unique.', 'custom-options-new' ) . '</p></div>';
        } elseif ( 'update' === $action && ! empty( $_POST['con_id'] ) ) {
            $id     = absint( $_POST['con_id'] );
            $result = $wpdb->update(
                $table_name,
                array(
                    'label' => $label,
                    'name'  => $name,
                    'value' => $value,
                ),
                array( 'id' => $id ),
                array( '%s', '%s', '%s' ),
                array( '%d' )
            );
            $message = false !== $result
                ? '<div class="notice notice-success"><p>' . esc_html__( 'Option updated.', 'custom-options-new' ) . '</p></div>'
                : '<div class="notice notice-error"><p>' . esc_html__( 'Update failed.', 'custom-options-new' ) . '</p></div>';
        }
    }
}

// Handle delete (POST only).
if ( isset( $_POST['con_action'] ) && 'delete' === $_POST['con_action'] && check_admin_referer( 'con_delete_action', 'con_delete_nonce' ) ) {
    if ( current_user_can( 'manage_options' ) && ! empty( $_POST['con_delete_id'] ) ) {
        $wpdb->delete( $table_name, array( 'id' => absint( $_POST['con_delete_id'] ) ), array( '%d' ) );
        $message = '<div class="notice notice-success"><p>' . esc_html__( 'Option deleted.', 'custom-options-new' ) . '</p></div>';
    }
}

// Handle edit mode.
if ( isset( $_GET['con_edit'] ) ) {
    $edit_id   = absint( $_GET['con_edit'] );
    $edit_item = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $edit_id ) );
}

// Get all options.
$options = $wpdb->get_results( "SELECT * FROM $table_name ORDER BY name ASC" );

?>
<div class="wrap">
    <h1><?php esc_html_e( 'Custom Options', 'custom-options-new' ); ?></h1>

    <?php echo $message; ?>

    <h2><?php echo $edit_item ? esc_html__( 'Edit option', 'custom-options-new' ) : esc_html__( 'Add new option', 'custom-options-new' ); ?></h2>

    <form method="post" action="">
        <?php wp_nonce_field( 'con_nonce_action', 'con_nonce' ); ?>

        <?php if ( $edit_item ) : ?>
            <input type="hidden" name="con_action" value="update">
            <input type="hidden" name="con_id" value="<?php echo esc_attr( $edit_item->id ); ?>">
        <?php else : ?>
            <input type="hidden" name="con_action" value="add">
        <?php endif; ?>

        <table class="form-table">
            <tr>
                <th><label for="con_label"><?php esc_html_e( 'Label', 'custom-options-new' ); ?></label></th>
                <td><input type="text" id="con_label" name="con_label" class="regular-text"
                           value="<?php echo $edit_item ? esc_attr( $edit_item->label ) : ''; ?>"></td>
            </tr>
            <tr>
                <th><label for="con_name"><?php esc_html_e( 'Name', 'custom-options-new' ); ?></label></th>
                <td><input type="text" id="con_name" name="con_name" class="regular-text" required
                           value="<?php echo $edit_item ? esc_attr( $edit_item->name ) : ''; ?>"></td>
            </tr>
            <tr>
                <th><label for="con_value"><?php esc_html_e( 'Value', 'custom-options-new' ); ?></label></th>
                <td><textarea id="con_value" name="con_value" class="large-text" rows="3"><?php
                    echo $edit_item ? esc_textarea( $edit_item->value ) : '';
                ?></textarea></td>
            </tr>
        </table>

        <?php submit_button( $edit_item ? __( 'Update', 'custom-options-new' ) : __( 'Add', 'custom-options-new' ) ); ?>

        <?php if ( $edit_item ) : ?>
            <a href="<?php echo esc_url( admin_url( 'options-general.php?page=custom-options-new' ) ); ?>"><?php esc_html_e( 'Cancel', 'custom-options-new' ); ?></a>
        <?php endif; ?>
    </form>

    <hr>

    <h2><?php
        /* translators: %d: number of options */
        printf( esc_html__( 'All options (%d)', 'custom-options-new' ), count( $options ) );
    ?></h2>

    <?php if ( $options ) : ?>
        <table class="widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 20%;"><?php esc_html_e( 'Label', 'custom-options-new' ); ?></th>
                    <th style="width: 20%;"><?php esc_html_e( 'Name', 'custom-options-new' ); ?></th>
                    <th style="width: 40%;"><?php esc_html_e( 'Value', 'custom-options-new' ); ?></th>
                    <th style="width: 20%;"><?php esc_html_e( 'Actions', 'custom-options-new' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $options as $option ) : ?>
                    <tr>
                        <td><?php echo esc_html( $option->label ); ?></td>
                        <td><code><?php echo esc_html( $option->name ); ?></code></td>
                        <td><?php echo esc_html( $option->value ); ?></td>
                        <td>
                            <a href="<?php echo esc_url( add_query_arg( 'con_edit', $option->id ) ); ?>"><?php esc_html_e( 'Edit', 'custom-options-new' ); ?></a>
                            |
                            <form method="post" action="" style="display:inline;">
                                <?php wp_nonce_field( 'con_delete_action', 'con_delete_nonce' ); ?>
                                <input type="hidden" name="con_action" value="delete">
                                <input type="hidden" name="con_delete_id" value="<?php echo esc_attr( $option->id ); ?>">
                                <button type="submit" class="button-link" style="color:#a00;"
                                    onclick="return confirm('<?php echo esc_js(
                                        /* translators: %s: option name */
                                        sprintf( __( 'Delete option "%s"?', 'custom-options-new' ), $option->name )
                                    ); ?>');"><?php esc_html_e( 'Delete', 'custom-options-new' ); ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else : ?>
        <p><?php esc_html_e( 'No options found.', 'custom-options-new' ); ?></p>
    <?php endif; ?>
</div>
