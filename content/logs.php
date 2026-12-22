<?php
/**
 * Yabi diagnostic logs view.
 *
 * @package yabi_wc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$log_items = isset( $logs_page['items'] ) && is_array( $logs_page['items'] ) ? $logs_page['items'] : array();
$log_total = isset( $logs_page['total'] ) ? (int) $logs_page['total'] : 0;
$log_page = max( 1, (int) $page );
$log_pages = max( 1, (int) ceil( $log_total / 50 ) );
$log_retention_days = isset( $log_retention_days ) ? (int) $log_retention_days : YABI_LOG_RETENTION_DAYS;
$standard_retention_days = array( 15, 30, 90 );
$custom_retention = 0 < $log_retention_days && ! in_array( $log_retention_days, $standard_retention_days, true );
?>
<section class="yabi-logs">
	<form id="yabi-log-retention-form" class="yabi-log-retention-form">
		<label for="yabi-log-retention"><?php esc_html_e( 'Log retention', 'yabi-wc' ); ?></label>
		<select id="yabi-log-retention" name="retention">
			<option value="15" <?php selected( 15, $log_retention_days ); ?>>15</option>
			<option value="30" <?php selected( 30, $log_retention_days ); ?>>30</option>
			<option value="90" <?php selected( 90, $log_retention_days ); ?>>90</option>
			<option value="never" <?php selected( 0, $log_retention_days ); ?>><?php esc_html_e( 'Never delete logs', 'yabi-wc' ); ?></option>
			<option value="custom" <?php selected( $custom_retention ); ?>><?php esc_html_e( 'Other number of days', 'yabi-wc' ); ?></option>
		</select>
		<input
			id="yabi-log-retention-custom"
			name="custom_days"
			type="number"
			min="1"
			max="<?php echo esc_attr( (string) YABI_LOG_MAX_RETENTION_DAYS ); ?>"
			step="1"
			value="<?php echo $custom_retention ? esc_attr( (string) $log_retention_days ) : ''; ?>"
			aria-label="<?php esc_attr_e( 'Log retention days', 'yabi-wc' ); ?>"
			<?php echo $custom_retention ? '' : 'hidden'; ?>
		/>
		<button type="submit" class="button"><?php esc_html_e( 'Save retention', 'yabi-wc' ); ?></button>
		<span id="yabi-log-retention-status" role="status" aria-live="polite"></span>
	</form>
	<p class="yabi-logs-retention-message">
		<?php
		if ( 0 === $log_retention_days ) {
			esc_html_e( 'Diagnostic logs are never deleted automatically.', 'yabi-wc' );
		} else {
			echo esc_html( sprintf( esc_html__( 'Diagnostic logs are kept for up to %d days.', 'yabi-wc' ), $log_retention_days ) );
		}
		?>
	</p>

	<?php if ( ! empty( $logs_page['error'] ) ) : ?>
		<div class="yabi-notice yabi-notice-error">
			<span class="yabi-notice-content"><?php esc_html_e( 'Unable to load diagnostic logs.', 'yabi-wc' ); ?></span>
		</div>
	<?php elseif ( empty( $log_items ) ) : ?>
		<p><?php esc_html_e( 'No diagnostic logs found.', 'yabi-wc' ); ?></p>
	<?php else : ?>
		<div class="yabi-table-wrapper">
			<table class="yabi-table yabi-logs-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date (UTC)', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'Level', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'Event', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'Outcome', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'Operation', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'Duration', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'Order', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'Invoice', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'HTTP status', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'API error', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'Summary', 'yabi-wc' ); ?></th>
						<th><?php esc_html_e( 'Recipient', 'yabi-wc' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $log_items as $log_item ) : ?>
						<tr class="yabi-log-entry">
							<td><?php echo esc_html( $log_item['created_at'] ?? '' ); ?></td>
							<td><?php echo esc_html( $log_item['level'] ?? '' ); ?></td>
							<td><?php echo esc_html( $log_item['event'] ?? '' ); ?></td>
							<td><?php echo esc_html( $log_item['outcome'] ?? '' ); ?></td>
							<td><?php echo esc_html( $log_item['operation'] ?? '' ); ?></td>
							<td>
								<?php
								if ( isset( $log_item['elapsed_ms'] ) ) {
									echo esc_html( (string) absint( $log_item['elapsed_ms'] ) . ' ms' );
								} else {
									echo '&mdash;';
								}
								?>
							</td>
							<td><?php echo isset( $log_item['order_id'] ) ? esc_html( (string) absint( $log_item['order_id'] ) ) : '&mdash;'; ?></td>
							<td><?php echo isset( $log_item['invoice_number'] ) ? esc_html( $log_item['invoice_number'] ) : '&mdash;'; ?></td>
							<td><?php echo isset( $log_item['http_status'] ) ? esc_html( (string) absint( $log_item['http_status'] ) ) : '&mdash;'; ?></td>
							<td>
								<?php
								$api_error = trim( ( $log_item['api_error_code'] ?? '' ) . ' ' . ( $log_item['api_error_type'] ?? '' ) );
								echo '' !== $api_error ? esc_html( $api_error ) : '&mdash;';
								?>
							</td>
							<td><?php echo esc_html( $log_item['summary'] ?? '' ); ?></td>
							<td><?php echo isset( $log_item['recipient'] ) ? esc_html( $log_item['recipient'] ) : '&mdash;'; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<nav class="yabi-logs-pagination" aria-label="<?php esc_attr_e( 'Diagnostic log pages', 'yabi-wc' ); ?>">
			<?php if ( 1 < $log_page ) : ?>
				<button type="button" class="button yabi-logs-page" data-page="<?php echo esc_attr( (string) ( $log_page - 1 ) ); ?>">
					<?php esc_html_e( 'Previous', 'yabi-wc' ); ?>
				</button>
			<?php endif; ?>
			<span><?php echo esc_html( sprintf( __( 'Page %1$d of %2$d', 'yabi-wc' ), $log_page, $log_pages ) ); ?></span>
			<?php if ( $log_page < $log_pages ) : ?>
				<button type="button" class="button yabi-logs-page" data-page="<?php echo esc_attr( (string) ( $log_page + 1 ) ); ?>">
					<?php esc_html_e( 'Next', 'yabi-wc' ); ?>
				</button>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
</section>
