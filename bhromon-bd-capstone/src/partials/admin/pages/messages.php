<?php
/**
 * Admin contact messages.
 *
 * @var list<array<string,mixed>> $messages
 * @var int $new
 * @var int $total
 */

declare( strict_types=1 );
?>
<div class="mb-3">
	<h1 class="h3 mb-1">Messages</h1>
	<p class="text-secondary mb-0">
		<?php echo e( plural( $total, 'message' ) ); ?>, <?php echo e( (string) $new ); ?> unread.
		Nothing here is emailed — the contact form writes to the database and this page reads it.
	</p>
</div>

<?php if ( array() === $messages ) : ?>
	<div class="empty-state card">
		<div class="card-body text-center py-5">
			<p class="display-6 mb-2" aria-hidden="true"><i class="bi bi-envelope"></i></p>
			<h2 class="h5">No messages yet</h2>
			<p class="text-secondary mb-0">Messages sent through the contact form appear here.</p>
		</div>
	</div>
<?php else : ?>
	<div class="vstack gap-3">
		<?php foreach ( $messages as $message ) : ?>
			<?php $state = (string) $message['status']; ?>
			<article class="card">
				<div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
					<div>
						<strong><?php echo e( (string) $message['subject'] ); ?></strong>
						<?php if ( 'new' === $state ) : ?>
							<span class="badge text-bg-primary ms-1">new</span>
						<?php elseif ( 'archived' === $state ) : ?>
							<span class="badge text-bg-secondary ms-1">archived</span>
						<?php endif; ?>
						<div class="small text-secondary">
							<?php echo e( (string) $message['name'] ); ?> &lt;<?php echo e( (string) $message['email'] ); ?>&gt; ·
							<?php echo e( nice_date( (string) $message['created_at'] ) ); ?>
						</div>
					</div>

					<div class="d-flex gap-2">
						<?php
						$actions = array();
						if ( 'new' === $state ) {
							$actions['read'] = array( 'label' => 'Mark read', 'class' => 'btn-outline-primary' );
						}
						if ( 'new' !== $state ) {
							$actions['unread'] = array( 'label' => 'Mark unread', 'class' => 'btn-outline-secondary' );
						}
						if ( 'archived' !== $state ) {
							$actions['archive'] = array( 'label' => 'Archive', 'class' => 'btn-outline-secondary' );
						}
						?>
						<?php foreach ( $actions as $action => $button ) : ?>
							<form method="post" action="<?php echo e( url( '/admin/messages.php' ) ); ?>">
								<?php echo Csrf::field(); ?>
								<input type="hidden" name="id" value="<?php echo e( (string) (int) $message['id'] ); ?>">
								<input type="hidden" name="action" value="<?php echo e( (string) $action ); ?>">
								<button class="btn btn-sm <?php echo e( $button['class'] ); ?>" type="submit"><?php echo e( $button['label'] ); ?></button>
							</form>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="card-body">
					<p class="mb-0" style="white-space: pre-line"><?php echo e( (string) $message['message'] ); ?></p>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
